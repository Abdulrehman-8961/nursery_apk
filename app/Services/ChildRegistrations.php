<?php

namespace App\Services;

use App\Mail\ChildRegistrationLinkMail;
use App\Mail\NewChildRegistrationMail;
use App\Models\Child;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\User;
use App\Support\PersonName;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * New child registration link: one link per nursery that the nursery sends to new families.
 * A parent starts with the basics, which creates the child as "pending" (hidden everywhere), then
 * fills in the full enrolment form on the child's own parent link. Staff approve it with a room,
 * or reject it (the record and its files are removed).
 */
class ChildRegistrations
{
    public static function formUrl(Nursery $nursery): string
    {
        if (!$nursery->registration_token) {
            $nursery->forceFill(['registration_token' => Str::random(40)])->save();
        }

        return route('child-registration.show', $nursery->registration_token);
    }

    /** Validation for the first step of the public form. */
    public static function startRules(): array
    {
        return [
            'child_name' => ['required', 'string', 'max:120', \App\Support\SpamName::rule()],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today', 'after:' . now()->subYears(8)->toDateString()],
            'start_date' => ['nullable', 'date'],
            'parent_name' => ['required', 'string', 'max:120', \App\Support\SpamName::rule()],
            'parent_email' => ['required', 'email', 'max:255'],
            'parent_phone' => ['required', 'string', 'max:50'],
        ];
    }

    /** Creates the pending child and returns it; its parent link is where the full form is filled in. */
    public static function start(Nursery $nursery, array $data): Child
    {
        $child = new Child();
        $child->forceFill([
            'nursery_id' => $nursery->id,
            'room_id' => null,
            'registration_status' => Child::REGISTRATION_PENDING,
            'registered_at' => now(),
            'name' => PersonName::tidy($data['child_name']),
            'date_of_birth' => $data['date_of_birth'],
            'booking_period_from' => $data['start_date'] ?? null,
            'parent_name' => PersonName::tidy($data['parent_name']),
            'parent_email' => Str::lower(trim($data['parent_email'])),
            'parent_phone' => trim($data['parent_phone']),
            'parent_is_emergency_contact' => false,
            'allow_parent_edit' => true,
            'parent_form_token' => self::newParentToken(),
        ])->save();

        self::tellNursery($nursery, $child);
        self::sendParentLink($nursery, $child);

        return $child;
    }

    /** Children waiting for approval at this nursery, newest first. */
    public static function pending(Nursery $nursery): Collection
    {
        return Child::pendingRegistrations()
            ->where('nursery_id', $nursery->id)
            ->orderByDesc('registered_at')
            ->orderByDesc('id')
            ->get();
    }

    public static function pendingCount(Nursery $nursery): int
    {
        return Child::pendingRegistrations()->where('nursery_id', $nursery->id)->count();
    }

    public static function find(Nursery $nursery, int $id): Child
    {
        $child = Child::pendingRegistrations()->where('nursery_id', $nursery->id)->whereKey($id)->first();
        if (!$child) {
            abort(404);
        }

        return $child;
    }

    /**
     * Approves a registration: the child joins the chosen room and appears everywhere. When asked and
     * the parent gave an email, the parent is invited to the family area. Returns a note about the invite.
     */
    public static function approve(Child $child, Room $room, ?string $startDate, bool $inviteParent, ?User $by): ?string
    {
        if (!$child->isPendingRegistration()) {
            throw new RuntimeException('This registration has already been dealt with.');
        }
        if ((int) $room->nursery_id !== (int) $child->nursery_id) {
            throw new RuntimeException('Choose one of your own rooms.');
        }

        $child->forceFill([
            'registration_status' => null,
            'room_id' => $room->id,
            'booking_period_from' => $startDate ?: $child->booking_period_from,
        ])->save();

        if (!$inviteParent || !$child->parent_email) {
            return null;
        }
        try {
            FamilyArea::invite($child, $child->parent_email, $by);

            return __('The parent has been invited to the family area.');
        } catch (RuntimeException $e) {
            return __('The parent could not be invited: :reason', ['reason' => $e->getMessage()]);
        }
    }

    private static function newParentToken(): string
    {
        do {
            $token = Str::random(48);
        } while (Child::withoutGlobalScope('registered')->where('parent_form_token', $token)->exists());

        return $token;
    }

    /** Emails the parent their own link, so they can finish or change the form later. */
    private static function sendParentLink(Nursery $nursery, Child $child): void
    {
        try {
            Mail::to($child->parent_email)->send(new ChildRegistrationLinkMail($child->setRelation('nursery', $nursery)));
        } catch (\Throwable $e) {
            Log::warning('Child registration link email failed', ['child' => $child->id, 'error' => $e->getMessage()]);
        }
    }

    private static function tellNursery(Nursery $nursery, Child $child): void
    {
        $email = $nursery->owner?->email;
        if (!$email) {
            return;
        }
        try {
            Mail::to($email)->send(new NewChildRegistrationMail($child->setRelation('nursery', $nursery)));
        } catch (\Throwable $e) {
            Log::warning('New child registration email failed', ['child' => $child->id, 'error' => $e->getMessage()]);
        }
    }
}
