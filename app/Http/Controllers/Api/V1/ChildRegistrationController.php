<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ChildController;
use App\Models\Child;
use App\Models\Room;
use App\Services\ChildRegistrations;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/** The app's Children > New child registrations: the same as the website's ChildRegistrationController. */
class ChildRegistrationController extends ApiController
{
    public static function payload(Child $child): array
    {
        $days = fn (string $key) => collect((array) $child->{$key . '_days'})->map(fn ($d) => ucfirst($d))->join(', ');
        $sessions = collect(['booking_full_day' => 'Full day', 'booking_morning' => 'Morning', 'booking_afternoon' => 'Afternoon'])
            ->filter(fn ($label, $key) => $child->{$key})
            ->map(fn ($label, $key) => $label . ': ' . $days($key))
            ->values();

        return [
            'id' => $child->id,
            'name' => $child->name,
            'photo_url' => $child->photoUrl(),
            'date_of_birth' => $child->date_of_birth?->toDateString(),
            'gender' => $child->gender,
            'first_language' => $child->first_language,
            'start_date' => $child->booking_period_from ? \Carbon\Carbon::parse($child->booking_period_from)->toDateString() : null,
            'sessions' => $sessions,
            'parent_name' => $child->parent_name,
            'parent_email' => $child->parent_email,
            'parent_phone' => $child->parent_phone,
            'parent_address' => $child->parent_address,
            'emergency_contact' => trim($child->emergency_contact_name . ($child->emergency_contact_phone ? ' · ' . $child->emergency_contact_phone : '')) ?: null,
            'collection' => trim($child->collection_name . ($child->collection_phone ? ' · ' . $child->collection_phone : '')) ?: null,
            'has_allergies' => (bool) $child->has_allergies,
            'anaphylaxis_risk' => (bool) $child->anaphylaxis_risk,
            'has_medical_conditions' => (bool) $child->has_medical_conditions,
            'medical_notes' => $child->medical_notes,
            'additional_info' => $child->child_additional_info,
            'form_filled_in' => (bool) $child->parent_form_submitted_at,
            'form_filled_in_at' => $child->parent_form_submitted_at?->toDateString(),
            'form_url' => route('parent.children.edit', $child->parent_form_token),
            'registered_at' => $child->registered_at?->toDateString(),
        ];
    }

    public function index()
    {
        $nursery = $this->nursery();

        return ApiResponse::success([
            'form_url' => ChildRegistrations::formUrl($nursery),
            'items' => ChildRegistrations::pending($nursery)->map(fn (Child $c) => self::payload($c))->values(),
            'rooms' => Room::where('nursery_id', $nursery->id)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(int $registration)
    {
        return ApiResponse::success(self::payload(ChildRegistrations::find($this->nursery(), $registration)->load('doctors')));
    }

    public function approve(Request $request, int $registration)
    {
        $nursery = $this->nursery();
        $child = ChildRegistrations::find($nursery, $registration);
        $data = $request->validate([
            'room_id' => ['required', Rule::exists('rooms', 'id')->where('nursery_id', $nursery->id)],
            'start_date' => ['nullable', 'date'],
            'invite_parent' => ['nullable', 'boolean'],
        ]);
        try {
            $note = ChildRegistrations::approve($child, Room::findOrFail($data['room_id']), $data['start_date'] ?? null, $request->boolean('invite_parent'), $request->user());
        } catch (RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return ApiResponse::success(['child_id' => $child->id], trim($child->name . ' is approved and added. ' . $note));
    }

    public function destroy(int $registration)
    {
        $child = ChildRegistrations::find($this->nursery(), $registration);
        $name = $child->name;
        app(ChildController::class)->removeChildWithFiles($child);

        return ApiResponse::success(null, 'The registration for ' . $name . ' was rejected and deleted.');
    }
}
