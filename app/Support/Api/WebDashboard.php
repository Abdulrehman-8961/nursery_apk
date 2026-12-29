<?php

namespace App\Support\Api;

use App\Http\Controllers\HomeController;
use App\Models\Child;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use ReflectionMethod;

/**
 * The website dashboard's numbers for the app: top metrics (staff, ratio), "Needs
 * Attention" alerts, each child's status / last action, rooms overview and today's
 * compliance. It runs the website HomeController's own (private) calculations so the
 * app always shows exactly what the website shows, including future website changes.
 */
class WebDashboard
{
    /** Same labels the website uses for a child's "Last action" (home.blade.php). */
    private const ACTIVITY_LABELS = [
        'message' => 'Message', 'bottle' => 'Bottle', 'diaper' => 'Nappy', 'sleep' => 'Sleep',
        'activity' => 'Activity', 'photo' => 'Photo', 'diary' => 'Diary', 'solid' => 'Meal',
        'potty' => 'Potty', 'cup' => 'Drink', 'health' => 'Health', 'temperature' => 'Temperature',
        'medicine' => 'Medication', 'medicine_reminder' => 'Medication', 'vaccine' => 'Vaccine',
        'doctor_visit' => 'Doctor', 'height' => 'Height', 'weight' => 'Weight', 'head_size' => 'Head size',
        'teething' => 'Teething', 'mood' => 'Mood', 'milestone' => 'Milestone', 'document' => 'Document',
        'incident_report' => 'Incident', 'need' => 'Need', 'behavior' => 'Behaviour', 'lesson' => 'Lesson',
        'observation' => 'Observation', 'name_to_face' => 'Register', 'nursing' => 'Nursing',
        'pumping' => 'Pumping', 'bath' => 'Bath', 'sign' => 'Register',
    ];

    private HomeController $home;

    public function __construct()
    {
        $this->home = app(HomeController::class);
    }

    public function build(User $user, Nursery $nursery, ?string $date, ?int $roomId): array
    {
        $timezone = $nursery->timezone ?? config('app.timezone');
        $rooms = Room::where('nursery_id', $nursery->id)->orderBy('name')->get();
        $roomId = $this->call('resolveSelectedRoomId', $rooms, $roomId);
        $today = $this->call('resolveNurseryTodayDate', $nursery);
        $date = $date ?: $today;

        $children = Child::where('nursery_id', $nursery->id)
            ->when($roomId, fn ($query) => $query->where('room_id', $roomId))
            ->orderBy('name')
            ->get();
        $childIds = $children->pluck('id')->all();

        $enabled = $this->call('resolveEnabledActions', $nursery->id, $user->id, $roomId, array_keys($this->call('availableHomeActions')));
        $feed = $this->call('buildFeedItems', $nursery->id, $roomId, $date, $enabled, $timezone);
        $sleeps = $this->call('resolveActiveSleepsByChildIds', $nursery->id, $childIds, $date, $today);
        $reminders = $this->call('extractReminderItems', $feed, $date, $timezone)
            ->concat($this->call('buildPhaseFourReminderItems', $nursery, $date, $roomId, $user))
            ->values();
        $metrics = $this->call('dashboardTopMetrics', $nursery, $rooms, $roomId, $date, $children, $feed, $reminders, $sleeps);
        $alerts = $this->call('buildDashboardAlertItems', $reminders, $feed, $sleeps, $children, $timezone);
        $presentIds = collect($this->call('resolveSignedInChildIds', $nursery->id, $childIds, $roomId, $date))->map(fn ($id) => (int) $id);
        $sleepingIds = collect(array_keys($sleeps))->map(fn ($id) => (int) $id);

        return [
            'top_metrics' => $metrics,
            'alerts' => $alerts->map(fn (array $item) => $this->alertPayload($item))->values()->all(),
            'child_status' => $this->childStatus($children, $feed, $reminders, $presentIds, $sleepingIds),
            'room_overview' => $this->roomOverview($rooms, $roomId, $children, $presentIds, $sleepingIds),
            'compliance_rows' => $this->complianceRows($nursery, $date, $roomId, $metrics, $sleepingIds->count(), max($children->count() - $presentIds->count(), 0), $presentIds->count()),
            // Section 5: 9 quick action groups (each with its types, as the app's quick action keys).
            'quick_action_groups' => collect(\App\Support\QuickActionGroups::visible($enabled))->map(fn (array $group) => [
                'key' => $group['key'],
                'label' => __($group['label']),
                'icon' => $group['icon'],
                'types' => collect($group['types'])->map(fn (array $type) => [
                    'key' => $type['app_key'] ?? $type['key'],
                    'label' => __($type['label']),
                ])->values()->all(),
            ])->values()->all(),
            // Section 5: "Coming Up" is the next few events.
            'coming_up' => app(\App\Support\NurseryCalendar::class)
                ->events($nursery->id, now()->startOfDay(), now()->addDays(60)->endOfDay())
                ->where('completed', false)
                ->take(5)
                ->map(fn ($event) => [
                    'title' => $event['title'],
                    'date' => $event['date']->format('d/m/Y'),
                    'weekday' => $event['date']->format('l'),
                    'category' => $event['category'] ? str_replace('_', ' ', ucfirst($event['category'])) : null,
                ])->values()->all(),
            // Section 5: children marked absent today, with their reason.
            'absences' => \App\Models\ChildAbsence::where('nursery_id', $nursery->id)->whereDate('absence_date', $date)->get()
                ->mapWithKeys(fn ($absence) => [(string) $absence->child_id => __($absence->reasonLabel())])->all(),
            'absence_reasons' => collect(\App\Models\ChildAbsence::REASONS)->map(fn ($label, $key) => ['key' => $key, 'label' => __($label)])->values()->all(),
        ];
    }

    private function call(string $method, ...$arguments)
    {
        $reflection = new ReflectionMethod(HomeController::class, $method);
        $reflection->setAccessible(true);

        return $reflection->invoke($this->home, ...$arguments);
    }

    /** One "Needs Attention" row, worded like the website's home_reminders partial. */
    private function alertPayload(array $item): array
    {
        $type = $item['type'] ?? 'alert';
        // Formatted the way the website shows it (no extra timezone shift).
        $time = isset($item['time']) && $item['time'] ? Carbon::parse($item['time']) : null;
        $model = $item['model'] ?? null;
        $target = null;

        if ($type === 'medicine_reminder' && $model) {
            $names = $model->children->pluck('name')->implode(', ');
            $quantity = $model->quantity ? trim($model->quantity . ' ' . ($model->unit ?? '')) : '';
            $subject = trim(implode(' ', array_filter([$model->medicine, $quantity])));
            $repeatMode = method_exists($model, 'repeatMode') ? $model->repeatMode() : ($model->is_daily ? 'daily' : 'once');
            $repeatLabel = method_exists($model, 'repeatLabel') ? $model->repeatLabel() : ($model->is_daily ? 'Daily' : 'One time');
            $repeating = $repeatMode !== 'once';
            $title = $subject !== ''
                ? ($repeating ? "{$repeatLabel} Reminder: {$subject}" : "Reminder: {$subject}")
                : ($repeating ? "{$repeatLabel} Reminder" : 'Reminder');
            $meta = implode(' • ', array_filter([$names ?: null, optional($time)->format('g:i A'), $repeating ? $repeatLabel : null])) ?: 'No time set';
            $tone = 'pink';
            $target = ['type' => 'log', 'module' => 'medicine-reminders', 'id' => $model->id];
        } else {
            $title = $item['title'] ?? 'Alert';
            $meta = $item['meta'] ?? ($time ? 'Happened at ' . $time->format('g:i A') : 'Needs attention');
            $severity = $item['severity'] ?? null;
            $tone = $item['tone'] ?? ($severity === 'danger' ? 'red' : ($severity === 'info' ? 'blue' : 'orange'));
            $target = $this->alertTarget($type, (string) ($item['id'] ?? ''));
        }

        return [
            'id' => (string) ($item['id'] ?? ($model->id ?? '')),
            'type' => $type,
            'title' => $title,
            'meta' => $meta,
            'tone' => $tone,
            'severity' => $item['severity'] ?? null,
            'is_due' => (bool) ($item['is_due'] ?? true),
            'time' => optional($time)->toIso8601String(),
            'time_label' => optional($time)->format('g:i A'),
            'target' => $target,
        ];
    }

    /** Where tapping an alert goes in the app (the website links the same places). */
    private function alertTarget(string $type, string $id): ?array
    {
        return match (true) {
            $type === 'alert_sleep' => ['type' => 'logs', 'module' => 'sleeps'],
            $type === 'alert_incident_report' => ['type' => 'log', 'module' => 'incident-reports', 'id' => (int) substr($id, strlen('incident_report-'))],
            $type === 'alert_need' => ['type' => 'log', 'module' => 'needs', 'id' => (int) substr($id, strlen('need-'))],
            str_starts_with($id, 'low-stock-') => ['type' => 'native', 'target' => 'low_stock'],
            str_starts_with($id, 'dbs_expiry_date-'), str_starts_with($id, 'training_certificate_expiry_date-') => ['type' => 'native', 'target' => 'staff'],
            str_starts_with($id, 'funding-code-') => ['type' => 'child_records', 'target' => 'funding-codes'],
            str_starts_with($id, 'termly-tracking-') => ['type' => 'report', 'target' => 'child-logs'],
            default => null,
        };
    }

    /**
     * Per child, like the website's child cards: status (Sleeping, Medication Due,
     * Meal Due, Present, Absent) and the latest action today.
     */
    private function childStatus(Collection $children, Collection $feed, Collection $reminders, Collection $presentIds, Collection $sleepingIds): array
    {
        $latest = [];
        foreach ($feed as $item) {
            $model = $item['model'] ?? null;
            $type = $item['type'] ?? 'activity';
            $time = $item['time'] ?? ($model?->created_at ?? null);
            foreach (($model && isset($model->children) ? $model->children : collect()) as $child) {
                $latest[(int) $child->id] ??= [
                    'type' => $type,
                    'label' => self::ACTIVITY_LABELS[$type] ?? ucwords(str_replace('_', ' ', (string) $type)),
                    'time' => $time ? Carbon::parse($time)->toIso8601String() : null,
                    'time_label' => $time ? Carbon::parse($time)->format('g:i A') : null,
                ];
            }
        }

        $medicationIds = $reminders
            ->filter(fn ($item) => ($item['type'] ?? null) === 'medicine_reminder' && isset($item['model']))
            ->flatMap(fn ($item) => $item['model']->children?->pluck('id') ?? collect())
            ->map(fn ($id) => (int) $id)
            ->unique();

        return $children->mapWithKeys(function (Child $child) use ($latest, $medicationIds, $presentIds, $sleepingIds) {
            $id = (int) $child->id;
            $last = $latest[$id] ?? null;
            $present = $presentIds->contains($id);
            [$status, $label] = match (true) {
                $sleepingIds->contains($id) => ['sleeping', 'Sleeping'],
                $medicationIds->contains($id) => ['medication', 'Medication Due'],
                in_array($last['type'] ?? null, ['solid', 'bottle', 'cup'], true) => ['meal', 'Meal Due'],
                $present => ['present', 'Present'],
                default => ['absent', 'Absent'],
            };

            return [(string) $id => [
                'status' => $status,
                'status_label' => $label,
                'is_present' => $present,
                'last_action' => $last ?? [
                    'type' => null,
                    'label' => $sleepingIds->contains($id) ? 'Sleep' : ($present ? 'Checked in' : 'No update'),
                    'time' => null,
                    'time_label' => null,
                ],
            ]];
        })->all();
    }

    /** "Rooms Overview": children, present and staff per room, flagging rooms with no staff. */
    private function roomOverview(Collection $rooms, ?int $roomId, Collection $children, Collection $presentIds, Collection $sleepingIds): array
    {
        $allChildren = $roomId ? Child::whereIn('room_id', $rooms->pluck('id'))->get(['id', 'room_id']) : $children;

        return $rooms
            ->when($roomId, fn ($all) => $all->where('id', $roomId))
            ->map(function (Room $room) use ($allChildren, $presentIds, $sleepingIds) {
                $roomChildren = $allChildren->where('room_id', $room->id);
                $registered = $roomChildren->count();
                $present = $roomChildren->filter(fn ($child) => $presentIds->contains((int) $child->id))->count();
                $staff = $room->staff()->where('role', 'staff')->count();

                return [
                    'id' => $room->id,
                    'name' => $room->name,
                    'registered' => $registered,
                    'present' => $present,
                    'sleeping' => $roomChildren->filter(fn ($child) => $sleepingIds->contains((int) $child->id))->count(),
                    'staff' => $staff,
                    'percent' => $registered > 0 ? min(100, (int) round($present / $registered * 100)) : 0,
                    'ratio_issue' => $registered > 0 && $staff === 0,
                ];
            })
            ->values()
            ->all();
    }

    /** "Today's Compliance" rows: the same App\Support\TodayCompliance rows the website shows. */
    private function complianceRows(Nursery $nursery, string $date, ?int $roomId, array $metrics, int $sleeping, int $absent, int $present): array
    {
        return array_map(
            fn (array $row) => ['key' => $row['key'], 'label' => $row['label'], 'status' => $row['status'], 'tone' => $row['statusTone']],
            \App\Support\TodayCompliance::rows($nursery, $date, $roomId, $metrics, $sleeping, $absent, $present)
        );
    }
}
