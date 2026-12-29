<?php

namespace App\Services;

use App\Mail\ParentInvitationMail;
use App\Models\Child;
use App\Models\Invoice;
use App\Models\Nursery;
use App\Models\ParentInvitation;
use App\Models\ParentMessage;
use App\Models\Sign;
use App\Models\Sleep;
use App\Models\User;
use App\Support\Api\LogModuleRegistry;
use App\Support\FeedText;
use App\Support\Uploads;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Section 8, parent login: what a parent sees about their own children (the family area on the
 * website, and the parent screens in the app) and how the nursery invites parents.
 *
 * Parents never see: staff-only entries, private notes, other children's names, staff head counts,
 * reminders, documents, or anything scheduled for later.
 */
class FamilyArea
{
    /** Log types that are for staff only. */
    private const HIDDEN_MODULES = ['name-to-faces', 'medicine-reminders', 'documents', 'pumpings'];

    /** Fields that are never shown as details. */
    private const HIDDEN_FIELDS = [
        'child_ids', 'room_id', 'date', 'time', 'start_time', 'end_time', 'until_time', 'images', 'remove_images',
        'file', 'staff_only', 'private_notes', 'portfolio', 'add_to_portfolio', 'all_day', 'tooth_key',
        'note', 'extra_note', 'notes', 'body', 'title', 'description',
    ];

    public const PERMISSIONS = [
        'local_outings' => 'Local outings and short walks',
        'wider_outings_transport' => 'Outings that require transport',
        'photos_internal' => 'Photos for internal nursery records',
        'photos_external' => 'Photos for displays, website, or social media',
        'observation_sharing' => 'Observation and learning evidence sharing',
        'emergency_medical_treatment' => 'Emergency medical treatment',
        'first_aid' => 'First aid treatment',
        'medication' => 'Medication administration when authorised',
        'sunscreen' => 'Sunscreen application',
        'nappy_cream' => 'Nappy cream or barrier cream application',
        'food_tasting' => 'Food tasting and cooking activities',
        'face_paint' => 'Face paint, messy play, or similar activity materials',
    ];

    // ---------- Children ----------

    /** The parent's children, in nurseries that are not disabled. */
    public static function children(User $parent): Collection
    {
        return $parent->parentChildren()
            ->with(['room:id,name', 'nursery:id,name,timezone,disabled_at'])
            ->orderBy('name')
            ->get()
            ->filter(fn (Child $child) => $child->nursery && !$child->nursery->disabled_at)
            ->values();
    }

    /** One of the parent's children, or 404 (never another family's child). */
    public static function child(User $parent, int|string|null $childId): Child
    {
        $children = self::children($parent);
        $child = $childId ? $children->firstWhere('id', (int) $childId) : $children->first();
        abort_unless($child, 404);

        return $child;
    }

    public static function today(Child $child): string
    {
        return now($child->nursery?->timezone ?? config('app.timezone'))->toDateString();
    }

    // ---------- Daily feed ----------

    /** What happened to [child] on [date] (Y-m-d), newest first. */
    public static function feed(Child $child, string $date): array
    {
        $timezone = $child->nursery?->timezone ?? config('app.timezone');
        $items = collect();

        foreach (LogModuleRegistry::all() as $key => $module) {
            if (in_array($key, self::HIDDEN_MODULES, true)) {
                continue;
            }
            foreach (self::recordsFor($child, $module, $date, null) as $record) {
                $items->push(self::item($key, $module, $record, $child, $timezone));
            }
        }

        return $items->sortByDesc('sort_at')->values()->all();
    }

    /** Pictures of [child] from every log (newest first), each with what it came from. */
    public static function photos(Child $child, int $limit = 120): array
    {
        $timezone = $child->nursery?->timezone ?? config('app.timezone');
        $photos = collect();

        foreach (LogModuleRegistry::all() as $key => $module) {
            if (in_array($key, self::HIDDEN_MODULES, true) || !isset($module['fields']['images'])) {
                continue;
            }
            foreach (self::recordsFor($child, $module, null, 60) as $record) {
                $item = self::item($key, $module, $record, $child, $timezone);
                foreach ($item['images'] as $url) {
                    $photos->push(['url' => $url, 'title' => $item['title'], 'label' => $item['label'], 'time' => $item['time'], 'date' => $item['date'], 'sort_at' => $item['sort_at']]);
                }
            }
        }

        return $photos->sortByDesc('sort_at')->take($limit)->values()->all();
    }

    private static function recordsFor(Child $child, array $module, ?string $date, ?int $limit): Collection
    {
        $model = $module['model'];
        $timeField = $module['time_field'];
        $instance = new $model();
        $columns = \Illuminate\Support\Facades\Schema::getColumnListing($instance->getTable());

        $query = $model::query()
            ->where('nursery_id', $child->nursery_id)
            ->whereHas('children', fn ($q) => $q->where('children.id', $child->id));

        if (in_array('staff_only', $columns, true)) {
            $query->where(fn ($q) => $q->whereNull('staff_only')->orWhere('staff_only', false));
        }
        if ($module['key'] === 'messages') {
            // A message scheduled for later shows from that time.
            $query->where(fn ($q) => $q->whereNull('scheduled_for')->orWhere('scheduled_for', '<=', now()));
        }
        if ($date) {
            $query->whereDate($timeField, $date);
        }
        if ($limit) {
            $query->whereNotNull('image_paths')->where('image_paths', '!=', '[]')->limit($limit);
        }

        return $query->orderByDesc($timeField)->orderByDesc('id')->get();
    }

    private static function item(string $key, array $module, Model $record, Child $child, string $timezone): array
    {
        $timeField = $module['time_field'];
        $time = $record->{$timeField} ?: $record->created_at;
        if ($key === 'messages' && $record->scheduled_for) {
            $time = $record->scheduled_for;
        }
        if ($key === 'activities' && $record->start_time) {
            // The activity date has no time of day (it is saved as midnight).
            $time = $record->start_time;
        }
        // Log times are saved as the nursery's own clock time (as the website enters them): show them as saved.
        $time = $time ? Carbon::parse($time instanceof \DateTimeInterface ? $time->format('Y-m-d H:i:s') : $time) : null;

        $details = [];
        foreach ($module['fields'] as $apiKey => $field) {
            if (in_array($apiKey, self::HIDDEN_FIELDS, true) || !$field['attribute']) {
                continue;
            }
            $value = $record->{$field['attribute']} ?? null;
            if ($value === null || $value === '' || $value === [] || $value === false || $value === 0 || $value === '0') {
                continue;
            }
            $label = Str::headline($apiKey === 'type' ? $module['label'] : $apiKey);
            if ($value === true || $value === 1 || $value === '1') {
                $details[] = $label;
                continue;
            }
            if (is_array($value)) {
                $value = implode(', ', array_filter(array_map('strval', $value)));
            }
            $details[] = $label . ': ' . str_replace('_', ' ', (string) $value);
        }

        $text = collect(['body', 'title', 'description', 'notes', 'note', 'extra_note'])
            ->map(fn ($attribute) => trim((string) ($record->{$attribute} ?? '')))
            ->filter()
            ->unique()
            ->implode("\n");

        $title = match (true) {
            $record instanceof Sign => FeedText::signTitle($child->name, $record->sign_type, null),
            $record instanceof Sleep => $child->name . ' slept' . ($record->start_time && $record->end_time
                ? ' ' . $record->start_time->format('g:i A') . ' – ' . $record->end_time->format('g:i A')
                : ''),
            $key === 'messages' => 'Message from the nursery',
            default => match ($key) {
                'bottles' => 'Bottle', 'diapers' => 'Nappy', 'activities' => 'Activity', 'solids' => 'Meal',
                'cups' => 'Drink', 'photos' => 'Photo', 'healths' => 'Health', 'incident-reports' => 'Accident / incident',
                default => $module['label'],
            },
        };
        if ($record instanceof Sign) {
            $text = '';
        }

        $images = collect((array) ($record->image_paths ?? []))
            ->map(fn ($path) => Uploads::url(is_array($path) ? ($path['path'] ?? null) : $path))
            ->filter()
            ->values()
            ->all();

        return [
            'id' => $key . ':' . $record->id,
            'type' => $key,
            'sign_type' => $record instanceof Sign ? $record->sign_type : null,
            'label' => $module['label'],
            'group' => $module['group'],
            'title' => $title,
            'text' => $text,
            'details' => $details,
            'images' => $images,
            'time' => $time?->format('g:i A'),
            'date' => $time?->toDateString(),
            'sort_at' => $time?->timestamp ?? 0,
        ];
    }

    // ---------- Messages ----------

    public static function messages(Child $child, int $limit = 100): Collection
    {
        return ParentMessage::with('user:id,name')
            ->where('child_id', $child->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();
    }

    public static function sendMessage(Child $child, User $from, string $body, bool $fromParent): ParentMessage
    {
        return ParentMessage::create([
            'nursery_id' => $child->nursery_id,
            'child_id' => $child->id,
            'user_id' => $from->id,
            'from_parent' => $fromParent,
            'body' => trim($body),
        ]);
    }

    /** Mark the other side's messages as read by [reader]'s side. */
    public static function markRead(Child $child, bool $readerIsParent): void
    {
        ParentMessage::where('child_id', $child->id)
            ->where('from_parent', !$readerIsParent)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public static function unreadForParent(User $parent): int
    {
        $ids = self::children($parent)->pluck('id');

        return ParentMessage::whereIn('child_id', $ids)->where('from_parent', false)->whereNull('read_at')->count();
    }

    /** Conversations for the nursery's Parent messages page: one row per child, newest first. */
    public static function threads(Nursery $nursery): Collection
    {
        $latest = ParentMessage::where('nursery_id', $nursery->id)
            ->select('child_id', DB::raw('MAX(id) as last_id'), DB::raw('SUM(CASE WHEN from_parent = 1 AND read_at IS NULL THEN 1 ELSE 0 END) as unread'))
            ->groupBy('child_id')
            ->get()
            ->keyBy('child_id');
        $lastMessages = ParentMessage::whereIn('id', $latest->pluck('last_id'))->get()->keyBy('child_id');

        return Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $latest->keys())
            ->get(['id', 'name', 'room_id'])
            ->map(fn (Child $child) => [
                'child' => $child,
                'last' => $lastMessages->get($child->id),
                'unread' => (int) ($latest->get($child->id)->unread ?? 0),
            ])
            ->sortByDesc(fn ($row) => $row['last']?->id)
            ->values();
    }

    public static function unreadForNursery(Nursery $nursery): int
    {
        return ParentMessage::where('nursery_id', $nursery->id)->where('from_parent', true)->whereNull('read_at')->count();
    }

    /**
     * One "Needs Attention" row for unread parent messages, or null. It shows for every room and day
     * until the messages are read. The text of the message is left out: the dashboard is often on a
     * shared screen.
     */
    public static function unreadAlert(Nursery $nursery): ?array
    {
        $unread = ParentMessage::with(['child:id,name', 'user:id,name'])
            ->where('nursery_id', $nursery->id)
            ->where('from_parent', true)
            ->whereNull('read_at')
            ->whereHas('child')
            ->orderByDesc('id')
            ->get();
        if ($unread->isEmpty()) {
            return null;
        }

        $latest = $unread->first();
        $time = $latest->created_at->copy()->timezone($nursery->timezone ?: config('app.timezone'));
        $names = $unread->pluck('child.name')->unique()->values();
        $about = $names->take(2)->implode(', ') . ($names->count() > 2 ? ' ' . __('and :count more', ['count' => $names->count() - 2]) : '');

        return [
            'type' => 'alert_parent_message',
            'id' => 'parent-message-' . $latest->id,
            'time' => $time,
            'title' => $unread->count() === 1
                ? __('New message from :name', ['name' => $latest->user?->name ?? __('a parent')])
                : __(':count new messages from parents', ['count' => $unread->count()]),
            'meta' => __('About :names', ['names' => $about]) . ' - ' . $time->format($time->isToday() ? 'g:i A' : 'd/m/Y g:i A'),
            'tone' => 'blue',
            'icon' => 'fa-solid fa-comments',
            // Straight to the conversation, or to the inbox when there is more than one.
            'link' => $unread->unique('child_id')->count() === 1
                ? route('parent-messages.show', $latest->child_id)
                : route('parent-messages.index'),
        ];
    }

    // ---------- Permissions ----------

    public static function permissions(Child $child): array
    {
        $saved = (array) ($child->consent_permissions ?? []);

        return [
            'items' => collect(self::PERMISSIONS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'value' => (bool) ($saved[$key] ?? false)])->values()->all(),
            'signed_by' => $saved['signed_by'] ?? null,
            'signed_at' => $saved['signed_at'] ?? null,
        ];
    }

    /** The parent answers each permission; their name and today's date are saved as the signature. */
    public static function savePermissions(Child $child, User $parent, array $answers): void
    {
        $saved = (array) ($child->consent_permissions ?? []);
        foreach (array_keys(self::PERMISSIONS) as $key) {
            $saved[$key] = !empty($answers[$key]);
        }
        $saved['signed_by'] = $parent->name;
        $saved['signed_at'] = self::today($child);
        $child->forceFill(['consent_permissions' => $saved])->save();
    }

    // ---------- Invoices ----------

    public static function invoices(Child $child): Collection
    {
        return Invoice::where('child_id', $child->id)
            ->whereNotIn('status', ['draft', 'void'])
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->get();
    }

    // ---------- Invitations ----------

    /** Invite [email] to see [child]; a parent who already has an account is linked straight away. */
    public static function invite(Child $child, string $email, ?User $by): ParentInvitation
    {
        $email = Str::lower(trim($email));
        $existing = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if ($existing && !$existing->isParent()) {
            throw new RuntimeException('This email belongs to a staff or nursery account. Use a different email for the parent.');
        }

        ParentInvitation::where('child_id', $child->id)->where('email', $email)->whereNull('accepted_at')->delete();
        $invitation = ParentInvitation::create([
            'nursery_id' => $child->nursery_id,
            'child_id' => $child->id,
            'email' => $email,
            'invited_by' => $by?->id,
        ]);

        if ($existing) {
            $existing->parentChildren()->syncWithoutDetaching([$child->id]);
            $invitation->forceFill(['accepted_at' => now()])->save();
        }

        Mail::to($email)->send(new ParentInvitationMail($invitation->load('child', 'nursery'), (bool) $existing));

        return $invitation;
    }

    /** Create the parent account (or use the signed-in parent) and link the child. */
    public static function accept(ParentInvitation $invitation, ?User $signedIn, ?string $name, ?string $password): User
    {
        if (!$invitation->isUsable()) {
            throw new RuntimeException('This invitation has expired or was already used. Ask the nursery to send a new one.');
        }

        return DB::transaction(function () use ($invitation, $signedIn, $name, $password) {
            $user = $signedIn;
            if (!$user) {
                $user = User::whereRaw('LOWER(email) = ?', [$invitation->email])->first();
                if ($user) {
                    throw new RuntimeException('You already have an account with this email.');
                }
                $user = new User();
                $user->forceFill([
                    'name' => $name,
                    'email' => $invitation->email,
                    'password' => Hash::make((string) $password),
                    'role' => 'parent',
                    'nursery_id' => $invitation->nursery_id,
                    'email_verified_at' => now(),
                ])->save();
            } elseif (!$user->isParent()) {
                throw new RuntimeException('Sign out of your nursery account first, then open the invitation link again.');
            }

            $user->parentChildren()->syncWithoutDetaching([$invitation->child_id]);
            $invitation->forceFill(['accepted_at' => now()])->save();

            return $user;
        });
    }

    /** Remove a parent's access to one child (the account stays for their other children). */
    public static function removeAccess(Child $child, User $parent): void
    {
        $parent->parentChildren()->detach($child->id);
    }
}
