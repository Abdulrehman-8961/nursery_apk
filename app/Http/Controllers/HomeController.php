<?php

namespace App\Http\Controllers;

use App\Support\HandlesUploads;
use App\Models\Child;
use App\Models\Message;
use App\Models\Bottle;
use App\Models\Diaper;
use App\Models\Sleep;
use App\Models\Activity;
use App\Models\Sign;
use App\Models\Photo;
use App\Models\Diary;
use App\Models\Solid;
use App\Models\Potty;
use App\Models\Cup;
use App\Models\Health;
use App\Models\Temperature;
use App\Models\Medicine;
use App\Models\MedicineReminder;
use App\Models\Vaccine;
use App\Models\DoctorVisit;
use App\Models\Height;
use App\Models\Weight;
use App\Models\HeadSize;
use App\Models\Teething;
use App\Models\Mood;
use App\Models\Milestone;
use App\Models\Document;
use App\Models\IncidentReport;
use App\Models\Need;
use App\Models\Behavior;
use App\Models\Lesson;
use App\Models\Observation;
use App\Models\NameToFace;
use App\Models\Nursing;
use App\Models\Pumping;
use App\Models\Bath;
use App\Models\ChildMenuPlan;
use App\Models\HomeCustomization;
use App\Models\LowStockList;
use App\Models\Room;
use App\Models\User;
use App\Models\StaffActionLog;
use App\Models\WeeklyPlan;
use App\Models\WeeklyPlanCell;
use App\Support\DashboardEntityLogCleanup;
use App\Support\NurseryCalendar;
use App\Services\FamilyArea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;


class HomeController extends Controller
{
    use HandlesUploads;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */


    public function index()
    {
        $user = Auth::user();

        if ($user && ($user->role ?? null) === 'super_admin') {
            return redirect()->route('super_admin.index');
        }

        $nursery = $this->resolveNursery($user);
        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $rooms = Room::where('nursery_id', $nursery->id)->orderBy('name')->get();
        $selectedRoomId = request('room_id');
        $todayDate = $this->resolveNurseryTodayDate($nursery);
        $selectedDate = request('date') ?: $todayDate;
        $selectedRoomId = $this->resolveSelectedRoomId($rooms, $selectedRoomId);

        // Get ALL children (without sign-in filter) - FOR MODALS (both sign in AND sign out need all children)
        $allChildrenQuery = Child::where('nursery_id', $nursery->id)->orderBy('name');
        if ($selectedRoomId) {
            $allChildrenQuery->where('room_id', $selectedRoomId);
        }
        $allChildren = $allChildrenQuery->get();
        $dashboardMealMenuOptions = ChildMenuPlan::query()
            ->where('nursery_id', $nursery->id)
            ->whereIn('child_id', $allChildren->pluck('id'))
            ->latest('week_start')
            ->get(['meals'])
            ->flatMap(fn ($plan) => collect($plan->meals ?? [])->flatten())
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        // Get currently signed-in children IDs
        $signedInChildIds = $this->resolveSignedInChildIds($nursery->id, $allChildren->pluck('id')->all(), $selectedRoomId, $selectedDate);

        // For Activity Modals (message, bottle, diaper, etc.) - ONLY signed-in children
        $childrenForActivityModals = $allChildren->filter(function ($child) use ($signedInChildIds) {
            return in_array($child->id, $signedInChildIds, true);
        });

        // FOR SIGN MODALS - pass ALL children (filtering will be done by JavaScript)
        // We need both signed-in and signed-out children for sign modals
        $childrenForSignModals = $allChildren;

        $activeSleepsByChildId = $this->resolveActiveSleepsByChildIds($nursery->id, $allChildren->pluck('id')->all(), $selectedDate, $todayDate);
        $nameToFaceInChildIds = $signedInChildIds;
        $childrenForNameToFace = $allChildren->filter(function ($child) use ($signedInChildIds) {
    return in_array($child->id, $signedInChildIds, true);
});

        $availableActions = $this->availableHomeActions();
        $enabledActions = $this->resolveEnabledActions($nursery->id, $user->id, $selectedRoomId, array_keys($availableActions));
        $allFeedItems = $this->buildFeedItems(
            $nursery->id,
            $selectedRoomId,
            $selectedDate,
            $enabledActions,
            $nursery->timezone ?? config('app.timezone')
        );
        $reminderItems = $this->extractReminderItems(
            $allFeedItems,
            $selectedDate,
            $nursery->timezone ?? config('app.timezone')
        )->concat($this->buildPhaseFourReminderItems($nursery, $selectedDate, $selectedRoomId, $user))->values();
        $dashboardTopMetrics = $this->dashboardTopMetrics(
            $nursery,
            $rooms,
            $selectedRoomId ? (int) $selectedRoomId : null,
            $selectedDate,
            $allChildren,
            $allFeedItems,
            $reminderItems,
            $activeSleepsByChildId
        );
        $alertItems = $this->buildDashboardAlertItems(
            $reminderItems,
            $allFeedItems,
            $activeSleepsByChildId,
            $allChildren,
            $nursery->timezone ?? config('app.timezone')
        );
        $feedItems = $this->paginateFeedItems($this->extractTimelineItems($allFeedItems));
        $dashboardScheduleSlots = $this->dashboardScheduleSlots($nursery->id, $selectedDate);
        $calendarSummaryItems = app(NurseryCalendar::class)
            ->events($nursery->id, now()->startOfDay(), now()->addDays(60)->endOfDay())
            ->where('completed', false)
            ->take(5)
            ->values();
        try {
            $dashboardCalendarMonth = Carbon::parse($selectedDate ?: now()->toDateString())->startOfMonth();
        } catch (\Throwable $exception) {
            $dashboardCalendarMonth = now()->startOfMonth();
        }
        $dashboardCalendarItems = app(NurseryCalendar::class)
            ->events(
                $nursery->id,
                $dashboardCalendarMonth->copy()->startOfMonth(),
                $dashboardCalendarMonth->copy()->endOfMonth()
            )
            ->where('completed', false)
            ->values();

        // Section 5: children marked absent today, with their reason.
        $childAbsences = \App\Models\ChildAbsence::query()
            ->where('nursery_id', $nursery->id)
            ->whereDate('absence_date', $selectedDate ?: now($nursery->timezone ?: config('app.timezone'))->toDateString())
            ->get()
            ->keyBy('child_id');

        // Pass children for sign modals separately or combine in view
        return view('home', compact(
            'nursery',
            'rooms',
            'selectedRoomId',
            'selectedDate',
            'feedItems',
            'reminderItems',
            'nameToFaceInChildIds',
            'enabledActions',
            'activeSleepsByChildId',
            'allChildren',
            'dashboardMealMenuOptions',
            'childrenForNameToFace',
            'alertItems',
            'dashboardTopMetrics',
            'dashboardScheduleSlots',
            'calendarSummaryItems',
            'dashboardCalendarMonth',
            'dashboardCalendarItems',
            'childAbsences'
        ))->with('children', $childrenForActivityModals);  // Keep 'children' for activity modals
    }

    public function feed()
    {
        $user = Auth::user();
        if ($user && ($user->role ?? null) === 'super_admin') {
            return redirect()->route('super_admin.index');
        }
        $nursery = $this->resolveNursery($user);
        $rooms = Room::where('nursery_id', $nursery->id)->orderBy('name')->get();
        $selectedRoomId = $this->resolveSelectedRoomId($rooms, request('room_id'));
        $todayDate = $this->resolveNurseryTodayDate($nursery);
        $selectedDate = request('date') ?: $todayDate;

        $availableActions = $this->availableHomeActions();
        $enabledActions = $this->resolveEnabledActions($nursery->id, $user->id, $selectedRoomId, array_keys($availableActions));
        $allFeedItems = $this->buildFeedItems(
            $nursery->id,
            $selectedRoomId,
            $selectedDate,
            $enabledActions,
            $nursery->timezone ?? config('app.timezone')
        );
        $allChildren = Child::where('nursery_id', $nursery->id)
            ->when($selectedRoomId, fn ($query) => $query->where('room_id', $selectedRoomId))
            ->orderBy('name')
            ->get();
        $activeSleepsByChildId = $this->resolveActiveSleepsByChildIds(
            $nursery->id,
            $allChildren->pluck('id')->all(),
            $selectedDate,
            $todayDate
        );
        $reminderItems = $this->extractReminderItems(
            $allFeedItems,
            $selectedDate,
            $nursery->timezone ?? config('app.timezone')
        )->concat($this->buildPhaseFourReminderItems($nursery, $selectedDate, $selectedRoomId, $user))->values();
        $dashboardTopMetrics = $this->dashboardTopMetrics(
            $nursery,
            $rooms,
            $selectedRoomId,
            $selectedDate,
            $allChildren,
            $allFeedItems,
            $reminderItems,
            $activeSleepsByChildId
        );
        $alertItems = $this->buildDashboardAlertItems(
            $reminderItems,
            $allFeedItems,
            $activeSleepsByChildId,
            $allChildren,
            $nursery->timezone ?? config('app.timezone')
        );
        $feedItems = $this->paginateFeedItems($this->extractTimelineItems($allFeedItems));
        $dashboardScheduleSlots = $this->dashboardScheduleSlots($nursery->id, $selectedDate);

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'html' => view('partials.home_feed', compact('feedItems'))->render(),
                'reminders_html' => view('partials.home_reminders', ['reminderItems' => $alertItems, 'selectedDate' => $selectedDate])->render(),
                'alert_count' => $alertItems->count(),
                'alert_url' => route('home.alerts', array_filter(['room_id' => $selectedRoomId, 'date' => $selectedDate])),
                'top_metrics' => $dashboardTopMetrics,
                'quick_actions_html' => view('partials.home_quick_actions', ['enabledActions' => $enabledActions])->render(),
                'schedule_html' => view('partials.home_schedule', compact('dashboardScheduleSlots'))->render(),
                'schedule_date_label' => Carbon::parse($selectedDate)->format('d/m/Y'),
                'enabled_actions' => $enabledActions,
            ]);
        }

        return view('partials.home_feed', compact('feedItems'));
    }

    public function alerts()
    {
        $user = Auth::user();

        if ($user && ($user->role ?? null) === 'super_admin') {
            return redirect()->route('super_admin.index');
        }

        $nursery = $this->resolveNursery($user);
        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $rooms = Room::where('nursery_id', $nursery->id)->orderBy('name')->get();
        $selectedRoomId = $this->resolveSelectedRoomId($rooms, request('room_id'));

        $todayDate = $this->resolveNurseryTodayDate($nursery);
        $selectedDate = request('date') ?: $todayDate;
        $selectedRoom = $selectedRoomId ? $rooms->firstWhere('id', (int) $selectedRoomId) : null;
        $selectedRoomName = $selectedRoom?->name ?? 'All rooms';
        $timezone = $nursery->timezone ?? config('app.timezone');

        $allChildren = Child::where('nursery_id', $nursery->id)
            ->when($selectedRoomId, fn ($query) => $query->where('room_id', $selectedRoomId))
            ->orderBy('name')
            ->get();

        $availableActions = $this->availableHomeActions();
        $enabledActions = $this->resolveEnabledActions($nursery->id, $user->id, $selectedRoomId, array_keys($availableActions));
        $allFeedItems = $this->buildFeedItems(
            $nursery->id,
            $selectedRoomId,
            $selectedDate,
            $enabledActions,
            $timezone
        );
        $activeSleepsByChildId = $this->resolveActiveSleepsByChildIds(
            $nursery->id,
            $allChildren->pluck('id')->all(),
            $selectedDate,
            $todayDate
        );
        $reminderItems = $this->extractReminderItems(
            $allFeedItems,
            $selectedDate,
            $timezone
        )->concat($this->buildPhaseFourReminderItems($nursery, $selectedDate, $selectedRoomId, $user))->values();
        $alertItems = $this->buildDashboardAlertItems(
            $reminderItems,
            $allFeedItems,
            $activeSleepsByChildId,
            $allChildren,
            $timezone
        );

        return view('home_alerts', compact(
            'nursery',
            'rooms',
            'selectedRoomId',
            'selectedDate',
            'selectedRoomName',
            'todayDate',
            'alertItems'
        ));
    }

    //    public function children(Request $request)
    // {
    //     $user = Auth::user();
    //     if ($user && ($user->role ?? null) === 'super_admin') {
    //         return redirect()->route('super_admin.index');
    //     }

    //     $nursery = $this->resolveNursery($user);
    //     if (!$nursery) {
    //         abort(404);
    //     }

    //     $selectedRoomId = $request->query('room_id');
    //     $selectedRoomId = is_numeric($selectedRoomId) ? (int) $selectedRoomId : null;
    //     $todayDate = $this->resolveNurseryTodayDate($nursery);
    //     $selectedDate = $request->query('date') ?: $todayDate;

    //     if ($selectedRoomId) {
    //         $roomExists = Room::where('nursery_id', $nursery->id)
    //             ->whereKey($selectedRoomId)
    //             ->exists();

    //         if (!$roomExists) {
    //             abort(404);
    //         }
    //     }

    //     $childrenQuery = Child::where('nursery_id', $nursery->id)->orderBy('name');
    //     if ($selectedRoomId) {
    //         $childrenQuery->where('room_id', $selectedRoomId);
    //     }

    //     $children = $childrenQuery->get();
    //     $childIds = $children->pluck('id')->all();

    //     // Get currently signed-in children IDs
    //     $signedInChildIds = $this->resolveSignedInChildIds($nursery->id, $childIds, $selectedRoomId);

    //     $activeSleepsByChildId = $this->resolveActiveSleepsByChildIds($nursery->id, $childIds, $selectedDate, $todayDate);

    //     return response()->json([
    //         'children' => $children->map(function ($child) use ($signedInChildIds, $activeSleepsByChildId) {
    //             $activeSleep = $activeSleepsByChildId[$child->id] ?? null;
    //             $isSignedIn = in_array($child->id, $signedInChildIds, true);

    //             return [
    //                 'id' => $child->id,
    //                 'name' => $child->name,
    //                 'gender' => $child->gender,
    //                 'photo_url' => $child->photo_path ? asset('public/' . ltrim($child->photo_path, '/')) : null,
    //                 'is_signed_in' => $isSignedIn,  // Changed from 'is_in' to 'is_signed_in'
    //                 'is_sleeping' => $activeSleep !== null,
    //                 'active_sleep_id' => $activeSleep['id'] ?? null,
    //                 'active_sleep_start_date' => optional($activeSleep['started_at'] ?? null)->format('Y-m-d'),
    //                 'active_sleep_start_time' => optional($activeSleep['started_at'] ?? null)->format('H:i'),
    //                 'active_sleep_note' => $activeSleep['note'] ?? null,
    //             ];
    //         })->values(),
    //         'signed_in_child_ids' => $signedInChildIds,  // Changed from 'name_to_face_in_child_ids'
    //     ]);
    // }

    public function children(Request $request)
    {
        $user = Auth::user();
        if ($user && ($user->role ?? null) === 'super_admin') {
            return redirect()->route('super_admin.index');
        }

        $nursery = $this->resolveNursery($user);
        if (!$nursery) {
            abort(404);
        }

        $selectedRoomId = $request->query('room_id');
        $selectedRoomId = is_numeric($selectedRoomId) ? (int) $selectedRoomId : null;
        $todayDate = $this->resolveNurseryTodayDate($nursery);
        $selectedDate = $request->query('date') ?: $todayDate;

        if ($selectedRoomId) {
            $roomExists = Room::where('nursery_id', $nursery->id)
                ->whereKey($selectedRoomId)
                ->exists();

            if (!$roomExists) {
                $selectedRoomId = null;
            }
        }

        $childrenQuery = Child::where('nursery_id', $nursery->id)->orderBy('name');
        if ($selectedRoomId) {
            $childrenQuery->where('room_id', $selectedRoomId);
        }

        $children = $childrenQuery->get();
        $childIds = $children->pluck('id')->all();

        // Get currently signed-in children IDs
        $signedInChildIds = $this->resolveSignedInChildIds($nursery->id, $childIds, $selectedRoomId, $selectedDate);

        $activeSleepsByChildId = $this->resolveActiveSleepsByChildIds($nursery->id, $childIds, $selectedDate, $todayDate);

        return response()->json([
            'children' => $children->map(function ($child) use ($signedInChildIds, $activeSleepsByChildId) {
                $activeSleep = $activeSleepsByChildId[$child->id] ?? null;
                $isSignedIn = in_array($child->id, $signedInChildIds, true);

                return [
                    'id' => $child->id,
                    'name' => $child->name,
                    'gender' => $child->gender,
                    'room_id' => $child->room_id,
                    'photo_url' => $child->photo_path
                        ? \App\Support\Uploads::url($child->photo_path)
                        : null,
                    'is_in' => $isSignedIn,
                    'is_signed_in' => $isSignedIn,
                    'is_sleeping' => $activeSleep !== null,
                    'active_sleep_id' => $activeSleep['id'] ?? null,
                    'active_sleep_start_date' => optional($activeSleep['started_at'] ?? null)->format('Y-m-d'),
                    'active_sleep_start_time' => optional($activeSleep['started_at'] ?? null)->format('H:i'),
                    'active_sleep_note' => $activeSleep['note'] ?? null,
                ];
            })->values(),
            'signed_in_child_ids' => $signedInChildIds,
        ]);
    }

    public function clearLogs(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (($user->role ?? null) !== 'nursery') {
            abort(403);
        }

        $validated = $request->validate([
            'scope' => ['nullable', 'string', 'in:all,today'],
            'child_ids' => ['nullable', 'array'],
            'child_ids.*' => ['integer', 'distinct', 'exists:children,id'],
        ]);

        $scope = $validated['scope'] ?? 'all';
        $hasChildFilter = $request->has('child_ids');
        $childIds = null;

        if ($hasChildFilter) {
            $childIds = Child::where('nursery_id', $nursery->id)
                ->whereIn('id', $validated['child_ids'] ?? [])
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($childIds)) {
                return response()->json([
                    'message' => 'Select at least one valid child.',
                ], 422);
            }
        }

        $filesToDelete = [];
        $targetDate = $scope === 'today' ? $this->resolveNurseryTodayDate($nursery) : null;
        $nurseryTimezone = $nursery->timezone ?? config('app.timezone');

        $summary = DashboardEntityLogCleanup::withoutAutomaticCleanup(function () use (
            $nursery,
            $childIds,
            &$filesToDelete,
            $targetDate,
            $nurseryTimezone
        ) {
            return DB::transaction(function () use ($nursery, $childIds, &$filesToDelete, $targetDate, $nurseryTimezone) {
                return $this->clearDashboardLogRecords(
                    $nursery->id,
                    $childIds,
                    $filesToDelete,
                    $targetDate,
                    $nurseryTimezone
                );
            });
        });

        foreach (array_values(array_unique(array_filter($filesToDelete))) as $path) {
            $this->deletePublicUpload($path);
        }

        $message = $scope === 'today' ? 'Today dashboard logs cleared.' : 'All dashboard logs cleared.';
        $payload = [
            'message' => $message,
            'summary' => $summary,
        ];

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($payload);
        }

        return redirect()
            ->route('home')
            ->with('status', $message);
    }

    public function customize()
    {
        $user = Auth::user();
        if ($user && ($user->role ?? null) === 'super_admin') {
            return redirect()->route('super_admin.index');
        }
        $nursery = $this->resolveNursery($user);
        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $roomsQuery = Room::where('nursery_id', $nursery->id)->orderBy('name');
        if ($user->role === 'staff') {
            $roomsQuery->whereIn('id', $user->rooms()->pluck('rooms.id'));
        }
        $rooms = $roomsQuery->get();

        $actions = $this->availableHomeActionsMeta();
        $defaultKeys = array_keys($this->availableHomeActions());

        $customizations = HomeCustomization::where('nursery_id', $nursery->id)
            ->where('user_id', $user->id)
            ->get()
            ->keyBy(function ($row) {
                return (string) ($row->room_id ?? 'all');
            });

        return view('home_customize', [
            'nursery' => $nursery,
            'rooms' => $rooms,
            'actions' => $actions,
            'defaultKeys' => $defaultKeys,
            'customizations' => $customizations,
        ]);
    }

    public function saveCustomize(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $availableKeys = array_keys($this->availableHomeActions());

        $validated = $request->validate([
            'rooms' => ['required', 'array'],
            'rooms.*.present' => ['nullable', 'in:1'],
            'rooms.*.enabled' => ['nullable', 'array'],
            'rooms.*.enabled.*' => ['string'],
        ]);

        $roomsQuery = Room::where('nursery_id', $nursery->id);
        if ($user->role === 'staff') {
            $roomsQuery->whereIn('id', $user->rooms()->pluck('rooms.id'));
        }
        $allowedRoomIds = $roomsQuery->pluck('id')->all();

        foreach (($validated['rooms'] ?? []) as $roomId => $payload) {
            // "all" is the dashboard with no room selected (room_id null).
            $roomIdInt = (string) $roomId === 'all' ? null : (int) $roomId;
            if ($roomIdInt !== null && !in_array($roomIdInt, $allowedRoomIds, true)) {
                continue;
            }
            $enabled = array_values(array_intersect($payload['enabled'] ?? [], $availableKeys));
            HomeCustomization::updateOrCreate(
                [
                    'nursery_id' => $nursery->id,
                    'user_id' => $user->id,
                    'room_id' => $roomIdInt,
                ],
                [
                    'enabled_actions' => $enabled,
                    'action_order' => $enabled,
                ]
            );
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => 'Saved.']);
        }

        return redirect()->route('home.customize')->with('status', 'Home layout saved.');
    }

    public function copyCustomize(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $availableKeys = array_keys($this->availableHomeActions());

        $validated = $request->validate([
            // A room id, or "all" for the dashboard with no room selected.
            'source_room_id' => ['required', function ($attribute, $value, $fail) {
                if ((string) $value !== 'all' && !ctype_digit((string) $value)) {
                    $fail('The source room is invalid.');
                }
            }],
            'enabled' => ['nullable', 'array'],
            'enabled.*' => ['string'],
        ]);

        $roomsQuery = Room::where('nursery_id', $nursery->id);
        if ($user->role === 'staff') {
            $roomsQuery->whereIn('id', $user->rooms()->pluck('rooms.id'));
        }
        $allowedRoomIds = $roomsQuery->pluck('id')->all();

        $sourceRoomId = (string) $validated['source_room_id'] === 'all' ? null : (int) $validated['source_room_id'];
        if ($sourceRoomId !== null && !in_array($sourceRoomId, $allowedRoomIds, true)) {
            abort(403);
        }

        // Prefer payload (current UI state). Fallback to DB row, then to defaults.
        $enabled = $validated['enabled'] ?? null;
        if (!is_array($enabled)) {
            $row = HomeCustomization::where('nursery_id', $nursery->id)
                ->where('user_id', $user->id)
                ->where('room_id', $sourceRoomId)
                ->first();
            $enabled = is_array($row?->enabled_actions) ? $row->enabled_actions : array_keys($this->availableHomeActions());
        }
        $enabled = array_values(array_intersect($enabled, $availableKeys));

        // Copy to every other room and to the "All rooms" setting.
        $targetRoomIds = array_merge([null], array_map('intval', $allowedRoomIds));
        foreach ($targetRoomIds as $roomIdInt) {
            if ($roomIdInt === $sourceRoomId) {
                continue;
            }
            HomeCustomization::updateOrCreate(
                [
                    'nursery_id' => $nursery->id,
                    'user_id' => $user->id,
                    'room_id' => $roomIdInt,
                ],
                [
                    'enabled_actions' => $enabled,
                    'action_order' => $enabled,
                ]
            );
        }

        return response()->json([
            'message' => 'Copied.',
            'enabled' => $enabled,
            'rooms' => array_values(array_map('intval', $allowedRoomIds)),
        ]);
    }

    private function buildFeedItems(
        int $nurseryId,
        ?int $roomId,
        ?string $date = null,
        ?array $enabledActions = null,
        ?string $nurseryTimezone = null
    )
    {
        $messagesQuery = Message::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $bottlesQuery = Bottle::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $diapersQuery = Diaper::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $sleepsQuery = Sleep::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $activitiesQuery = Activity::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $signsQuery = Sign::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $photosQuery = Photo::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $diariesQuery = Diary::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $solidsQuery = Solid::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $pottiesQuery = Potty::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $cupsQuery = Cup::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $healthsQuery = Health::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $temperaturesQuery = Temperature::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $medicinesQuery = Medicine::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $medicineRemindersQuery = MedicineReminder::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $vaccinesQuery = Vaccine::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $doctorVisitsQuery = DoctorVisit::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $heightsQuery = Height::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $weightsQuery = Weight::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $headSizesQuery = HeadSize::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $teethingsQuery = Teething::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $moodsQuery = Mood::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $milestonesQuery = Milestone::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $documentsQuery = Document::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);

        $incidentsQuery = IncidentReport::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);

        $needsQuery = Need::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $behaviorsQuery = Behavior::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $lessonsQuery = Lesson::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $observationsQuery = Observation::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $nameToFacesQuery = NameToFace::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $nursingsQuery = Nursing::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $pumpingsQuery = Pumping::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);
        $bathsQuery = Bath::with(['children', 'user'])
            ->where('nursery_id', $nurseryId);

        if ($roomId) {
            $messagesQuery->where('room_id', $roomId);
            $bottlesQuery->where('room_id', $roomId);
            $diapersQuery->where('room_id', $roomId);
            $sleepsQuery->where('room_id', $roomId);
            $activitiesQuery->where('room_id', $roomId);
            $signsQuery->where('room_id', $roomId);
            $photosQuery->where('room_id', $roomId);
            $diariesQuery->where('room_id', $roomId);
            $solidsQuery->where('room_id', $roomId);
            $pottiesQuery->where('room_id', $roomId);
            $cupsQuery->where('room_id', $roomId);
            $healthsQuery->where('room_id', $roomId);
            $temperaturesQuery->where('room_id', $roomId);
            $medicinesQuery->where('room_id', $roomId);
            $medicineRemindersQuery->where('room_id', $roomId);
            $vaccinesQuery->where('room_id', $roomId);
            $doctorVisitsQuery->where('room_id', $roomId);
            $heightsQuery->where('room_id', $roomId);
            $weightsQuery->where('room_id', $roomId);
            $headSizesQuery->where('room_id', $roomId);
            $teethingsQuery->where('room_id', $roomId);
            $moodsQuery->where('room_id', $roomId);
            $milestonesQuery->where('room_id', $roomId);
            $documentsQuery->where('room_id', $roomId);
            $incidentsQuery->where('room_id', $roomId);
            $needsQuery->where('room_id', $roomId);
            $behaviorsQuery->where('room_id', $roomId);
            $lessonsQuery->where('room_id', $roomId);
            $observationsQuery->where('room_id', $roomId);
            $nameToFacesQuery->where('room_id', $roomId);
            $nursingsQuery->where('room_id', $roomId);
            $pumpingsQuery->where('room_id', $roomId);
            $bathsQuery->where('room_id', $roomId);
        }

        $messages = $messagesQuery->get()->map(function ($message) {
            return [
                'type' => 'message',
                'model' => $message,
                'time' => $message->scheduled_for ?? $message->created_at,
            ];
        });

        $bottles = $bottlesQuery->get()->map(function ($bottle) {
            return [
                'type' => 'bottle',
                'model' => $bottle,
                'time' => $bottle->served_at ?? $bottle->created_at,
            ];
        });

        $diapers = $diapersQuery->get()->map(function ($diaper) {
            return [
                'type' => 'diaper',
                'model' => $diaper,
                'time' => $diaper->changed_at ?? $diaper->created_at,
            ];
        });

        $sleeps = $sleepsQuery->get()->map(function ($sleep) {
            return [
                'type' => 'sleep',
                'model' => $sleep,
                'time' => $sleep->start_time ?? $sleep->created_at,
            ];
        });

        $activities = $activitiesQuery->get()->map(function ($activity) {
            return [
                'type' => 'activity',
                'model' => $activity,
                'time' => $activity->start_time ?? $activity->created_at,
            ];
        });

        $signs = $signsQuery->get()->map(function ($sign) {
            return [
                'type' => 'sign',
                'model' => $sign,
                'time' => $sign->signed_at ?? $sign->created_at,
            ];
        });

        $photos = $photosQuery->get()->map(function ($photo) {
            return [
                'type' => 'photo',
                'model' => $photo,
                'time' => $photo->taken_at ?? $photo->created_at,
            ];
        });

        $diaries = $diariesQuery->get()->map(function ($diary) {
            return [
                'type' => 'diary',
                'model' => $diary,
                'time' => $diary->entry_at ?? $diary->created_at,
            ];
        });

        $solids = $solidsQuery->get()->map(function ($solid) {
            return [
                'type' => 'solid',
                'model' => $solid,
                'time' => $solid->start_time ?? $solid->created_at,
            ];
        });

        $potties = $pottiesQuery->get()->map(function ($potty) {
            return [
                'type' => 'potty',
                'model' => $potty,
                'time' => $potty->start_time ?? $potty->created_at,
            ];
        });

        $cups = $cupsQuery->get()->map(function ($cup) {
            return [
                'type' => 'cup',
                'model' => $cup,
                'time' => $cup->start_time ?? $cup->created_at,
            ];
        });

        $healths = $healthsQuery->get()->map(function ($health) {
            return [
                'type' => 'health',
                'model' => $health,
                'time' => $health->recorded_at ?? $health->created_at,
            ];
        });

        $temperatures = $temperaturesQuery->get()->map(function ($temperature) {
            return [
                'type' => 'temperature',
                'model' => $temperature,
                'time' => $temperature->recorded_at ?? $temperature->created_at,
            ];
        });

        $medicines = $medicinesQuery->get()->map(function ($medicine) {
            return [
                'type' => 'medicine',
                'model' => $medicine,
                'time' => $medicine->recorded_at ?? $medicine->created_at,
            ];
        });
      $medicineReminders = $medicineRemindersQuery->get()->map(function ($medicineReminder) use ($date, $nurseryTimezone) {
    return [
        'type' => 'medicine_reminder',
        'model' => $medicineReminder,
        'time' => $this->resolveMedicineReminderFeedTime($medicineReminder, $date, $nurseryTimezone),
    ];
});

        $vaccines = $vaccinesQuery->get()->map(function ($vaccine) {
            return [
                'type' => 'vaccine',
                'model' => $vaccine,
                'time' => $vaccine->recorded_at ?? $vaccine->created_at,
            ];
        });
        $doctorVisits = $doctorVisitsQuery->get()->map(function ($visit) {
            return [
                'type' => 'doctor_visit',
                'model' => $visit,
                'time' => $visit->recorded_at ?? $visit->created_at,
            ];
        });
        $heights = $heightsQuery->get()->map(function ($height) {
            return [
                'type' => 'height',
                'model' => $height,
                'time' => $height->recorded_at ?? $height->created_at,
            ];
        });
        $weights = $weightsQuery->get()->map(function ($weight) {
            return [
                'type' => 'weight',
                'model' => $weight,
                'time' => $weight->recorded_at ?? $weight->created_at,
            ];
        });
        $headSizes = $headSizesQuery->get()->map(function ($headSize) {
            return [
                'type' => 'head_size',
                'model' => $headSize,
                'time' => $headSize->recorded_at ?? $headSize->created_at,
            ];
        });
        $teethings = $teethingsQuery->get()->map(function ($teething) {
            return [
                'type' => 'teething',
                'model' => $teething,
                'time' => $teething->recorded_at ?? $teething->created_at,
            ];
        });
        $moods = $moodsQuery->get()->map(function ($mood) {
            return [
                'type' => 'mood',
                'model' => $mood,
                'time' => $mood->recorded_at ?? $mood->created_at,
            ];
        });
        $milestones = $milestonesQuery->get()->map(function ($milestone) {
            return [
                'type' => 'milestone',
                'model' => $milestone,
                'time' => $milestone->recorded_at ?? $milestone->created_at,
            ];
        });
        $documents = $documentsQuery->get()->map(function ($document) {
            return [
                'type' => 'document',
                'model' => $document,
                'time' => $document->recorded_at ?? $document->created_at,
            ];
        });
        $incidents = $incidentsQuery->get()->map(function ($incident) {
            return [
                'type' => 'incident_report',
                'model' => $incident,
                'time' => $incident->recorded_at ?? $incident->created_at,
            ];
        });
        $needs = $needsQuery->get()->map(function ($need) {
            return [
                'type' => 'need',
                'model' => $need,
                'time' => $need->recorded_at ?? $need->created_at,
            ];
        });
        $behaviors = $behaviorsQuery->get()->map(function ($behavior) {
            return [
                'type' => 'behavior',
                'model' => $behavior,
                'time' => $behavior->recorded_at ?? $behavior->created_at,
            ];
        });
        $lessons = $lessonsQuery->get()->map(function ($lesson) {
            return [
                'type' => 'lesson',
                'model' => $lesson,
                'time' => $lesson->recorded_at ?? $lesson->created_at,
            ];
        });
        $observations = $observationsQuery->get()->map(function ($observation) {
            return [
                'type' => 'observation',
                'model' => $observation,
                'time' => $observation->recorded_at ?? $observation->created_at,
            ];
        });
        $nameToFaces = $nameToFacesQuery->get()->map(function ($entry) {
            return [
                'type' => 'name_to_face',
                'model' => $entry,
                'time' => $entry->recorded_at ?? $entry->created_at,
            ];
        });
        $nursings = $nursingsQuery->get()->map(function ($nursing) {
            return [
                'type' => 'nursing',
                'model' => $nursing,
                'time' => $nursing->recorded_at ?? $nursing->created_at,
            ];
        });
        $pumpings = $pumpingsQuery->get()->map(function ($pumping) {
            return [
                'type' => 'pumping',
                'model' => $pumping,
                'time' => $pumping->recorded_at ?? $pumping->created_at,
            ];
        });
        $baths = $bathsQuery->get()->map(function ($bath) {
            return [
                'type' => 'bath',
                'model' => $bath,
                'time' => $bath->recorded_at ?? $bath->created_at,
            ];
        });

        $items = $messages
            ->concat($bottles)
            ->concat($diapers)
            ->concat($sleeps)
            ->concat($activities)
            ->concat($signs)
            ->concat($photos)
            ->concat($diaries)
            ->concat($solids)
            ->concat($potties)
            ->concat($cups)
            ->concat($healths)
            ->concat($temperatures)
            ->concat($medicines)
            ->concat($medicineReminders)
            ->concat($vaccines)
            ->concat($doctorVisits)
            ->concat($heights)
            ->concat($weights)
            ->concat($headSizes)
            ->concat($teethings)
            ->concat($moods)
            ->concat($milestones)
            ->concat($documents)
            ->concat($incidents)
            ->concat($needs)
            ->concat($behaviors)
            ->concat($lessons)
            ->concat($observations)
            ->concat($nameToFaces)
            ->concat($nursings)
            ->concat($pumpings)
            ->concat($baths)
            ->sort(function ($a, $b) {
                $aTime = $this->resolveFeedSortTimestamp($a);
                $bTime = $this->resolveFeedSortTimestamp($b);
                if ($aTime !== $bTime) {
                    // Newest created entries first.
                    return $bTime <=> $aTime;
                }
                $aId = (int) ($a['model']?->id ?? 0);
                $bId = (int) ($b['model']?->id ?? 0);
                // Tie-breaker: higher id first.
                return $bId <=> $aId;
            });

        if (is_array($enabledActions)) {
            $items = $items->filter(function ($item) use ($enabledActions) {
                // Attendance is a core dashboard record: keep sign-in/out entries
                // in Recent Activity even when the optional quick-action tile is hidden.
                return ($item['type'] ?? null) === 'sign'
                    || in_array($item['type'], $enabledActions, true);
            });
        }

        if ($date) {
            $items = $items->filter(function ($item) use ($date, $nurseryTimezone) {
                if (($item['type'] ?? null) === 'medicine_reminder') {
                    return $this->dashboardLogDateMatches(
                        $item['time'] ?? null,
                        $date,
                        $nurseryTimezone
                    );
                }

                return $this->dashboardLogDateMatches(
                    $item['model']?->created_at,
                    $date,
                    $nurseryTimezone
                );
            });
        }

        return $items->values();
    }

    private function resolveFeedSortTimestamp(array $item): int
    {
        $createdAt = $item['model']?->created_at;
        if ($createdAt && method_exists($createdAt, 'getTimestamp')) {
            return $createdAt->getTimestamp();
        }

        $displayTime = $item['time'] ?? null;
        if ($displayTime && method_exists($displayTime, 'getTimestamp')) {
            return $displayTime->getTimestamp();
        }

        return 0;
    }

    private function availableHomeActions(): array
    {
        // This controls which item types can appear in the feed.
        return [
            'message' => true,
            'bottle' => true,
            'diaper' => true,
            'sleep' => true,
            'activity' => true,
            'sign' => true,
            'photo' => true,
            'diary' => true,
            'solid' => true,
            'potty' => true,
            'cup' => true,
            'health' => true,
            'temperature' => true,
            'medicine' => true,
            'medicine_reminder' => true,
            'vaccine' => true,
            'doctor_visit' => true,
            'height' => true,
            'weight' => true,
            'head_size' => true,
            'teething' => true,
            'mood' => true,
            'milestone' => true,
            'document' => true,
            'incident_report' => true,
            'need' => true,
            'behavior' => true,
            // Keep Lesson available on the Home page/feed (we only removed it from Customize UI).
            'lesson' => true,
            'observation' => true,
            'name_to_face' => true,
            // Future actions (no feed items yet) but must be persistable in customization UI.
            'nursing' => true,
            'pumping' => true,
            'bath' => true,
        ];
    }

    private function resolveMedicineReminderFeedTime(
        MedicineReminder $medicineReminder,
        ?string $selectedDate,
        ?string $nurseryTimezone = null
    ): ?Carbon {
        $timezone = $nurseryTimezone ?? config('app.timezone');
        $baseTime = $this->medicineReminderBaseTime($medicineReminder, $timezone);

        if (!$baseTime) {
            return null;
        }

        $isRepeating = $medicineReminder->is_daily
            || $this->medicineReminderRepeatIntervalMinutes($medicineReminder) > 0;

        if (!$isRepeating || !$selectedDate) {
            return $baseTime;
        }

        try {
            $selectedDay = Carbon::parse($selectedDate, $timezone)->startOfDay();
        } catch (\Throwable $exception) {
            return $baseTime;
        }

        if ($selectedDay->lt($baseTime->copy()->startOfDay())) {
            return $baseTime;
        }

        return $baseTime->copy()->setDate(
            $selectedDay->year,
            $selectedDay->month,
            $selectedDay->day
        );
    }

    private function resolveMedicineReminderActiveTime(
        MedicineReminder $medicineReminder,
        string $selectedDate,
        Carbon $currentTime,
        ?string $nurseryTimezone = null
    ): ?Carbon {
        $timezone = $nurseryTimezone ?? config('app.timezone');
        $baseTime = $this->medicineReminderBaseTime($medicineReminder, $timezone);

        if (!$baseTime) {
            return null;
        }

        try {
            $selectedDay = Carbon::parse($selectedDate, $timezone)->startOfDay();
        } catch (\Throwable $exception) {
            return null;
        }

        if ($selectedDay->lt($baseTime->copy()->startOfDay())) {
            return null;
        }

        $intervalMinutes = $this->medicineReminderRepeatIntervalMinutes($medicineReminder);
        if ($intervalMinutes > 0) {
            $currentNurseryTime = $currentTime->copy()->timezone($timezone);
            if ($currentNurseryTime->lt($baseTime)) {
                return $baseTime->toDateString() === $selectedDay->toDateString()
                    ? $baseTime
                    : null;
            }

            $elapsedMinutes = (int) floor($baseTime->diffInMinutes($currentNurseryTime, false));
            if ($elapsedMinutes < 0) {
                return null;
            }

            $occurrence = $baseTime->copy()->addMinutes(
                intdiv($elapsedMinutes, $intervalMinutes) * $intervalMinutes
            );

            return $occurrence->toDateString() === $selectedDay->toDateString()
                ? $occurrence
                : null;
        }

        if ($medicineReminder->is_daily) {
            return $baseTime->copy()->setDate(
                $selectedDay->year,
                $selectedDay->month,
                $selectedDay->day
            );
        }

        return $baseTime;
    }

    private function medicineReminderBaseTime(MedicineReminder $medicineReminder, string $timezone): ?Carbon
    {
        $baseValue = $medicineReminder->reminder_at ?? $medicineReminder->created_at;

        if (!$baseValue) {
            return null;
        }

        try {
            return $baseValue instanceof \Carbon\CarbonInterface
                ? Carbon::parse($baseValue->format('Y-m-d H:i:s'), $timezone)
                : Carbon::parse($baseValue, $timezone);
        } catch (\Throwable $exception) {
            return null;
        }
    }

    private function medicineReminderRepeatIntervalMinutes(MedicineReminder $medicineReminder): int
    {
        $interval = (int) ($medicineReminder->repeat_interval_minutes ?? 0);

        return in_array($interval, [60, 180], true) ? $interval : 0;
    }

    private function availableHomeActionsMeta(): array
    {
        // UI list shown on Customize Home page.
        return [
            ['key' => 'sign', 'label' => 'Sign In/Out', 'icon' => 'home_v2.svg', 'alt' => 'Sign in/out'],
            ['key' => 'message', 'label' => 'Message', 'icon' => 'msg_v2.svg', 'alt' => 'Message'],
            ['key' => 'bottle', 'label' => 'Bottle', 'icon' => 'bib_v2.svg', 'alt' => 'Bottle'],
            ['key' => 'diaper', 'label' => 'Nappy', 'icon' => 'diapers_v2.svg', 'alt' => 'Nappy'],
            ['key' => 'sleep', 'label' => 'Sleep', 'icon' => 'sleep_v2.svg', 'alt' => 'Sleep'],
            ['key' => 'activity', 'label' => 'Activity', 'icon' => 'toys_v2.svg', 'alt' => 'Activity'],
            ['key' => 'photo', 'label' => 'Upload Photo', 'icon' => 'camera_v2.svg', 'alt' => 'Photo'],
            ['key' => 'diary', 'label' => 'Diary', 'icon' => 'diary_v2.svg', 'alt' => 'Diary'],
            ['key' => 'solid', 'label' => 'Solid', 'icon' => 'eat_v2.svg', 'alt' => 'Solid'],
            ['key' => 'potty', 'label' => 'Potty', 'icon' => 'potty_v2.svg', 'alt' => 'Potty'],
            ['key' => 'cup', 'label' => 'Cup', 'icon' => 'cup_v2.svg', 'alt' => 'Cup'],
            ['key' => 'medical', 'label' => 'Medical', 'icon' => 'doctor_v2.svg', 'alt' => 'Medical'],
            ['key' => 'mood', 'label' => 'Mood', 'icon' => 'mood_v2.svg', 'alt' => 'Mood'],
            ['key' => 'milestone', 'label' => 'Milestone', 'icon' => 'milestone_v2.svg', 'alt' => 'Milestone'],
            ['key' => 'document', 'label' => 'Document', 'icon' => 'doc_v2.svg', 'alt' => 'Document'],
            ['key' => 'incident_report', 'label' => 'Incident Report', 'icon' => 'incident_v2.svg', 'alt' => 'Incident Report'],
            ['key' => 'need', 'label' => 'Need', 'icon' => 'need_v2.svg', 'alt' => 'Need'],
            ['key' => 'behavior', 'label' => 'Behaviour', 'icon' => 'behavior_v2.svg', 'alt' => 'Behaviour'],
            ['key' => 'observation', 'label' => 'Observation', 'icon' => 'observation_v2.svg', 'alt' => 'Observation'],
            ['key' => 'name_to_face', 'label' => 'Name to Face', 'icon' => 'nametoface.svg', 'alt' => 'Name to Face'],
            ['key' => 'nursing', 'label' => 'Nursing', 'icon' => 'nursing_v2.svg', 'alt' => 'Nursing'],
            ['key' => 'pumping', 'label' => 'Pumping', 'icon' => 'pump_v2.svg', 'alt' => 'Pumping'],
            ['key' => 'bath', 'label' => 'Bath', 'icon' => 'bath_v2.svg', 'alt' => 'Bath'],
            ['key' => 'vaccine', 'label' => 'Vaccine', 'icon' => 'vaccine_v2.svg', 'alt' => 'Vaccine'],
            ['key' => 'medicine', 'label' => 'Medicine', 'icon' => 'medicine_v2.svg', 'alt' => 'Medicine'],
            ['key' => 'medicine_reminder', 'label' => 'Reminder', 'icon' => 'need_v2.svg', 'alt' => 'Reminder'],
            ['key' => 'health', 'label' => 'Health', 'icon' => 'sickness_v2.svg', 'alt' => 'Health'],
            ['key' => 'temperature', 'label' => 'Temperature', 'icon' => 'temperature_v2.svg', 'alt' => 'Temperature'],
            ['key' => 'doctor_visit', 'label' => 'GP visit', 'icon' => 'rdv_v2.svg', 'alt' => 'GP visit'],
            ['key' => 'height', 'label' => 'Height', 'icon' => 'height_v2.svg', 'alt' => 'Height'],
            ['key' => 'weight', 'label' => 'Weight', 'icon' => 'scale_v2.svg', 'alt' => 'Weight'],
            ['key' => 'head_size', 'label' => 'Head Size', 'icon' => 'headsize_v2.svg', 'alt' => 'Head Size'],
            ['key' => 'teething', 'label' => 'Teething', 'icon' => 'teeth_v2.svg', 'alt' => 'Teething'],
        ];
    }

    private function resolveEnabledActions(int $nurseryId, int $userId, ?int $roomId, array $defaultKeys): array
    {
        $enabled = HomeCustomization::enabledActionsFor($nurseryId, $userId, $roomId);
        if ($enabled === null) {
            return $defaultKeys;
        }

        // An empty list is a real choice: every quick action switched off.
        return array_values(array_intersect($defaultKeys, $enabled));
    }

    private function paginateFeedItems($items): LengthAwarePaginator
    {
        $perPage = 10;
        $page = (int) request('page', 1);
        $page = $page > 0 ? $page : 1;

        $collection = $items instanceof \Illuminate\Support\Collection ? $items : collect($items);
        $sliced = $collection->forPage($page, $perPage)->values();

        return new LengthAwarePaginator(
            $sliced,
            $collection->count(),
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );
    }

    private function dashboardScheduleSlots(int $nurseryId, ?string $selectedDate)
    {
        $date = Carbon::parse($selectedDate ?: now()->toDateString());
        $weekStart = $date->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        $dayOfWeek = $date->isoWeekday();

        $plan = WeeklyPlan::where('nursery_id', $nurseryId)
            ->whereDate('week_start_date', $weekStart)
            ->first();

        if (!$plan) {
            return collect();
        }

        return WeeklyPlanCell::with(['category:id,title', 'responsible:id,name'])
            ->where('nursery_id', $nurseryId)
            ->where('weekly_plan_id', $plan->id)
            ->where('day_of_week', $dayOfWeek)
            ->get()
            ->filter(fn (WeeklyPlanCell $cell) => filled($cell->content)
                || filled($cell->activity)
                || filled($cell->custom_activity)
                || !empty($cell->learning_areas))
            ->take(5)
            ->values();
    }

    private function dashboardTopMetrics($nursery, $rooms, ?int $selectedRoomId, ?string $selectedDate, $children, $feedItems, $reminderItems, array $activeSleepsByChildId = []): array
    {
        $rooms = $rooms instanceof \Illuminate\Support\Collection ? $rooms : collect($rooms);
        $children = $children instanceof \Illuminate\Support\Collection ? $children : collect($children);
        $feedItems = $feedItems instanceof \Illuminate\Support\Collection ? $feedItems : collect($feedItems);
        $reminderItems = $reminderItems instanceof \Illuminate\Support\Collection ? $reminderItems : collect($reminderItems);
        $selectedRoom = $selectedRoomId ? $rooms->firstWhere('id', $selectedRoomId) : null;

        // Section 5: the ratio counts staff who are signed in now (Staff Sign In / Out), so it
        // updates by itself as staff arrive and leave.
        $signedInStaffIds = \App\Support\StaffRatio::signedInStaffIds($nursery, $selectedDate);
        $staffCount = ($selectedRoom
            ? $selectedRoom->staff()->where('role', 'staff')
            : User::where('nursery_id', $nursery->id)->where('role', 'staff'))
            ->whereIn('users.id', $signedInStaffIds->all() ?: [0])
            ->count();
        $childrenCount = $children->count();
        $signedInChildIds = $this->resolveSignedInChildIds(
            $nursery->id,
            $children->pluck('id')->all(),
            $selectedRoomId,
            $selectedDate
        );
        $presentChildrenCount = count($signedInChildIds);
        $roomsCount = $rooms->count();
        $sleepingCount = count($activeSleepsByChildId);
        $activityUpdateCount = $this->extractTimelineItems($feedItems)->count();
        // Same check as Rooms Overview (App\Support\StaffRatio).
        $ratio = \App\Support\StaffRatio::check(
            $presentChildrenCount,
            $staffCount,
            \App\Support\StaffRatio::allowedFor($selectedRoom),
            $selectedRoom?->name
        );
        $pickupCount = Sign::with('children')
            ->where('nursery_id', $nursery->id)
            ->where('sign_type', 'sign_out')
            ->when($selectedRoomId, fn ($query) => $query->where('room_id', $selectedRoomId))
            ->when($selectedDate, fn ($query) => $query->whereDate('signed_at', $selectedDate))
            ->get()
            ->sum(fn($sign) => max($sign->children->count(), 1));
        $openIncidentItems = $feedItems->filter(function ($item) {
            return ($item['type'] ?? null) === 'incident_report'
                && (($item['model']->status ?? 'open') !== 'closed');
        });
        $needItems = $feedItems->filter(fn($item) => ($item['type'] ?? null) === 'need');
        $alertReminderCount = $reminderItems->count()
            + $sleepingCount
            + $openIncidentItems->count()
            + $needItems->count();

        return [
            'children_count' => $childrenCount,
            'registered_children_count' => $childrenCount,
            'present_children_count' => $presentChildrenCount,
            'present_count' => $presentChildrenCount,
            'absent_children_count' => max($childrenCount - $presentChildrenCount, 0),
            'rooms_count' => $roomsCount,
            'staff_count' => $staffCount,
            'ratio_label' => $ratio['label'],
            'ratio_status' => $ratio['status'],
            'ratio_status_tone' => $ratio['tone'],
            // Section 5: the red banner on the dashboard ("No staff in Room 1").
            'ratio_problem' => $ratio['problem'],
            'alert_reminder_count' => $alertReminderCount,
            'sleeping_count' => $sleepingCount,
            'activity_update_count' => $activityUpdateCount,
            'medication_due_count' => $reminderItems->filter(fn($item) => ($item['type'] ?? null) === 'medicine_reminder')->count(),
            'incident_open_count' => $openIncidentItems->count(),
            'pickup_count' => $pickupCount,
        ];
    }

    private function extractTimelineItems($items)
    {
        $collection = $items instanceof \Illuminate\Support\Collection ? $items : collect($items);

        return $collection
            ->reject(fn($item) => ($item['type'] ?? null) === 'medicine_reminder')
            ->values();
    }

    private function extractReminderItems($items, ?string $selectedDate = null, ?string $nurseryTimezone = null)
    {
        $collection = $items instanceof \Illuminate\Support\Collection ? $items : collect($items);
        $timezone = $nurseryTimezone ?? config('app.timezone');
        $currentTime = Carbon::now($timezone);
        $selectedDate = $selectedDate ?: $currentTime->toDateString();

        return $collection
            ->filter(fn($item) => ($item['type'] ?? null) === 'medicine_reminder')
            ->map(function ($item) use ($selectedDate, $currentTime, $timezone) {
                $model = $item['model'] ?? null;
                if (!$model instanceof MedicineReminder) {
                    return null;
                }

                $activeTime = $this->resolveMedicineReminderActiveTime(
                    $model,
                    $selectedDate,
                    $currentTime,
                    $timezone
                );

                if (!$activeTime) {
                    return null;
                }

                $item['time'] = $activeTime;
                $item['is_due'] = $currentTime->copy()->timezone($timezone)->greaterThanOrEqualTo(
                    $activeTime->copy()->timezone($timezone)
                );

                return $item;
            })
            ->filter()
            ->filter(function ($item) use ($selectedDate, $currentTime, $timezone) {
                return $this->reminderItemMatchesActiveWindow(
                    $item,
                    $selectedDate,
                    $currentTime,
                    $timezone
                );
            })
            ->sort(function ($a, $b) {
                $aTime = $a['time'] ?? null;
                $bTime = $b['time'] ?? null;
                $aTimestamp = $aTime && method_exists($aTime, 'getTimestamp') ? $aTime->getTimestamp() : PHP_INT_MAX;
                $bTimestamp = $bTime && method_exists($bTime, 'getTimestamp') ? $bTime->getTimestamp() : PHP_INT_MAX;

                if ($aTimestamp !== $bTimestamp) {
                    return $aTimestamp <=> $bTimestamp;
                }

                $aId = (int) ($a['model']?->id ?? 0);
                $bId = (int) ($b['model']?->id ?? 0);

                return $bId <=> $aId;
            })
            ->values();
    }

    private function buildDashboardAlertItems($reminderItems, $feedItems, array $activeSleepsByChildId, $children, ?string $nurseryTimezone = null)
    {
        $timezone = $nurseryTimezone ?? config('app.timezone');
        $alerts = ($reminderItems instanceof \Illuminate\Support\Collection ? $reminderItems : collect($reminderItems))
            ->map(function ($item) {
                $item['alert_priority'] = match ($item['type'] ?? null) {
                    'medicine_reminder' => 10,
                    'alert_parent_message' => 25, // after medicine and overdue sleep checks
                    default => 50,
                };

                return $item;
            });
        $feedCollection = $feedItems instanceof \Illuminate\Support\Collection ? $feedItems : collect($feedItems);
        $childrenById = ($children instanceof \Illuminate\Support\Collection ? $children : collect($children))
            ->keyBy(fn($child) => (int) $child->id);
        foreach ($activeSleepsByChildId as $childId => $sleep) {
            $startedAt = $sleep['started_at'] ?? null;
            $startedAt = $startedAt ? Carbon::parse($startedAt) : null;
            $currentTime = $startedAt
                ? Carbon::now($startedAt->getTimezone()->getName())
                : Carbon::now($timezone);
            $child = $childrenById->get((int) $childId);
            $childName = $child?->name ?? 'Child';
            $durationLabel = $startedAt ? $this->dashboardSleepElapsedLabel($startedAt, $currentTime) : 'some time';
            $sleepMeta = $startedAt
                ? $childName . ' sleeping - Start: ' . $startedAt->format('g:i A') . ' - Duration: ' . $durationLabel
                : $childName . ' sleeping for some time';
            $isOverdue = !$startedAt || $startedAt->lessThanOrEqualTo($currentTime->copy()->subMinutes(30));

            $alerts->push([
                'type' => 'alert_sleep',
                'id' => 'sleep-' . ($sleep['id'] ?? $childId),
                'time' => $startedAt,
                'title' => $isOverdue ? 'Sleep check overdue' : 'Sleep check active',
                'meta' => $sleepMeta,
                'tone' => 'purple',
                'icon' => 'fa-solid fa-moon',
                'alert_priority' => $isOverdue ? 20 : 45,
            ]);
        }

        $feedCollection
            ->filter(function ($item) {
                if (!in_array($item['type'] ?? null, ['incident_report', 'need'], true)) {
                    return false;
                }

                return ($item['type'] ?? null) !== 'incident_report'
                    || (($item['model']->status ?? 'open') !== 'closed');
            })
            ->each(function ($item) use ($alerts, $timezone) {
                $model = $item['model'] ?? null;
                if (!$model) {
                    return;
                }

                $type = $item['type'] ?? '';
                $time = $item['time'] ?? $model->created_at ?? null;
                $time = $time ? Carbon::parse($time)->timezone($timezone) : null;
                $children = isset($model->children) ? $model->children->pluck('name')->filter()->implode(', ') : '';

                $alerts->push([
                    'type' => 'alert_' . $type,
                    'id' => $type . '-' . ($model->id ?? uniqid('', true)),
                    'time' => $time,
                    'title' => $type === 'incident_report' ? 'Incident requires follow up' : 'Need requires follow up',
                    'meta' => $children ?: ($time ? 'Happened at ' . $time->format('g:i A') : 'Needs attention'),
                    'tone' => $type === 'incident_report' ? 'orange' : 'blue',
                    'icon' => $type === 'incident_report' ? 'fa-solid fa-triangle-exclamation' : 'fa-solid fa-user',
                    'alert_priority' => $type === 'incident_report' ? 30 : 40,
                    'link' => $type === 'incident_report'
                        ? route('incident-reports.show', $model)
                        : null,
                ]);
            });

        return $alerts
            ->sort(function ($a, $b) {
                $priorityA = (int) ($a['alert_priority'] ?? 99);
                $priorityB = (int) ($b['alert_priority'] ?? 99);
                if ($priorityA !== $priorityB) {
                    return $priorityA <=> $priorityB;
                }

                $timeA = $a['time'] ?? null;
                $timeB = $b['time'] ?? null;
                $timestampA = $timeA && method_exists($timeA, 'getTimestamp') ? $timeA->getTimestamp() : PHP_INT_MAX;
                $timestampB = $timeB && method_exists($timeB, 'getTimestamp') ? $timeB->getTimestamp() : PHP_INT_MAX;

                return $timestampA <=> $timestampB;
            })
            ->values();
    }

    private function dashboardSleepElapsedLabel(Carbon $startedAt, Carbon $currentTime): string
    {
        $elapsedMinutes = max(0, (int) $startedAt->diffInMinutes($currentTime, false));
        $hours = intdiv($elapsedMinutes, 60);
        $minutes = $elapsedMinutes % 60;
        $hourLabel = $hours === 1 ? 'hour' : 'hours';

        return $hours . ' ' . $hourLabel . ' and ' . $minutes . ' min';
    }

    private function buildPhaseFourReminderItems($nursery, ?string $selectedDate, $selectedRoomId, $user)
    {
        $timezone = $nursery->timezone ?? config('app.timezone');
        $date = Carbon::parse($selectedDate ?: Carbon::now($timezone)->toDateString(), $timezone)->startOfDay();
        $selectedRoomId = is_numeric($selectedRoomId) ? (int) $selectedRoomId : null;
        $items = collect();

        $children = Child::query()
            ->where('nursery_id', $nursery->id)
            ->when($selectedRoomId, fn ($query) => $query->where('room_id', $selectedRoomId))
            ->orderBy('name')
            ->get();

        $termWindow = $this->phaseFourTermReminderWindow($date);
        if ($termWindow) {
            $fundedChildren = $children->filter(function (Child $child) {
                return trim((string) data_get($child->about_child_details ?? [], 'funding_code', '')) !== '';
            });

            if ($fundedChildren->isNotEmpty()) {
                $items->push($this->phaseFourReminderItem(
                    'funding-code-' . $termWindow['key'],
                    'Funding code termly reminder',
                    'Reconfirm funding codes for ' . $fundedChildren->count() . ' child' . ($fundedChildren->count() === 1 ? '' : 'ren') . ' before the ' . $termWindow['label'] . ' term.',
                    $date,
                    route('children.index')
                ));
            }

            if ($children->isNotEmpty()) {
                $items->push($this->phaseFourReminderItem(
                    'termly-tracking-' . $termWindow['key'],
                    'Termly tracking reminder',
                    'Review and update termly tracking for ' . $children->count() . ' child' . ($children->count() === 1 ? '' : 'ren') . ' for the ' . $termWindow['label'] . ' term.',
                    $date,
                    route('reports.child-logs.index')
                ));
            }
        }

        $expiryCutoff = $date->copy()->addDays(30);
        $staff = User::query()
            ->where('nursery_id', $nursery->id)
            ->where('role', 'staff')
            ->orderBy('name')
            ->get();
        $staffLink = ($user->role ?? null) === 'nursery' ? route('staff.index') : null;

        foreach ($staff as $member) {
            foreach ([
                'dbs_expiry_date' => 'DBS expiry reminder',
                'training_certificate_expiry_date' => 'Training certificate expiry reminder',
            ] as $field => $title) {
                $expiry = $member->{$field};
                if (!$expiry) {
                    continue;
                }

                $expiryDate = $expiry instanceof \Carbon\CarbonInterface
                    ? $expiry->copy()->startOfDay()
                    : Carbon::parse($expiry, $timezone)->startOfDay();

                if ($expiryDate->lte($expiryCutoff)) {
                    $items->push($this->phaseFourReminderItem(
                        $field . '-' . $member->id,
                        $title,
                        $member->name . ' expires on ' . $expiryDate->format('d/m/Y') . '.',
                        $date,
                        $staffLink,
                        $expiryDate->lt($date) ? 'danger' : 'warning'
                    ));
                }
            }
        }

        $lowStockLists = LowStockList::query()
            ->with(['items', 'user:id,name,email'])
            ->where('nursery_id', $nursery->id)
            ->where('status', 'draft')
            ->when(($user->role ?? null) === 'staff', fn ($query) => $query->where('user_id', $user->id))
            ->whereHas('items')
            ->orderByDesc('updated_at')
            ->get();

        foreach ($lowStockLists as $list) {
            $count = $list->items->count();
            $items->push($this->phaseFourReminderItem(
                'low-stock-' . $list->id,
                'Low stock alert',
                $count . ' item' . ($count === 1 ? '' : 's') . ' on the low stock list' . ($list->user ? ' from ' . $list->user->name : '') . '.',
                $date,
                route('low-stock.index'),
                'warning'
            ));
        }

        if ($parentMessages = FamilyArea::unreadAlert($nursery)) {
            $items->push($parentMessages);
        }

        return $items->values();
    }

    private function phaseFourReminderItem(string $id, string $title, string $meta, Carbon $date, ?string $link = null, string $severity = 'warning'): array
    {
        return [
            'type' => 'system_reminder',
            'id' => $id,
            'time' => $date->copy()->setTime(9, 0),
            'title' => $title,
            'meta' => $meta,
            'link' => $link,
            'severity' => $severity,
        ];
    }

    private function phaseFourTermReminderWindow(Carbon $date): ?array
    {
        $terms = [
            ['key' => $date->year . '-spring', 'label' => 'Spring', 'start' => Carbon::create($date->year, 1, 1, 0, 0, 0, $date->timezone)],
            ['key' => $date->year . '-summer', 'label' => 'Summer', 'start' => Carbon::create($date->year, 4, 1, 0, 0, 0, $date->timezone)],
            ['key' => $date->year . '-autumn', 'label' => 'Autumn', 'start' => Carbon::create($date->year, 9, 1, 0, 0, 0, $date->timezone)],
        ];

        foreach ($terms as $term) {
            $windowStart = $term['start']->copy()->subDays(30);
            $windowEnd = $term['start']->copy()->addDays(14);
            if ($date->greaterThanOrEqualTo($windowStart) && $date->lessThanOrEqualTo($windowEnd)) {
                return $term;
            }
        }

        return null;
    }

    private function reminderItemMatchesActiveWindow(
        array $item,
        string $selectedDate,
        Carbon $currentTime,
        ?string $nurseryTimezone = null
    ): bool {
        $timezone = $nurseryTimezone ?? config('app.timezone');
        $currentNurseryTime = $currentTime->copy()->timezone($timezone);

        if ($selectedDate !== $currentNurseryTime->toDateString()) {
            return false;
        }

        $reminderTime = $item['time'] ?? null;
        if (!$reminderTime) {
            return false;
        }

        $activeAt = $reminderTime instanceof Carbon
            ? $reminderTime->copy()->timezone($timezone)
            : Carbon::parse($reminderTime, $timezone);

        if ($activeAt->toDateString() !== $selectedDate) {
            return false;
        }

        return $currentNurseryTime->greaterThanOrEqualTo($activeAt->copy()->subMinutes(30))
            && $currentNurseryTime->lessThan($activeAt->copy()->addMinutes(5));
    }


    private function resolveSelectedRoomId($rooms, $roomId): ?int
    {
        if (!is_numeric($roomId)) {
            return null;
        }

        $roomId = (int) $roomId;
        $rooms = $rooms instanceof \Illuminate\Support\Collection ? $rooms : collect($rooms);

        return $rooms->contains('id', $roomId) ? $roomId : null;
    }

    private function resolveSignedInChildIds(int $nurseryId, array $childIds, $roomId, ?string $selectedDate = null): array
    {
        if (empty($childIds)) {
            return [];
        }

        $nursery = \App\Models\Nursery::find($nurseryId);
        $targetDate = $selectedDate ?: Carbon::now($nursery->timezone ?? config('app.timezone'))->toDateString();

        // Get ALL signs for the selected day, ordered by time (earliest to latest)
        $signsQuery = Sign::with(['children'])
            ->where('nursery_id', $nurseryId)
            ->whereDate('signed_at', $targetDate)
            ->orderBy('signed_at', 'asc')
            ->orderBy('id', 'asc');

        if ($roomId) {
            $signsQuery->where('room_id', $roomId);
        }

        $signs = $signsQuery->get();

        // Track status for each child
        $status = [];

        foreach ($signs as $sign) {
            foreach ($sign->children as $child) {
                $childId = (int) $child->id;

                if ($sign->sign_type === 'sign_in') {
                    $status[$childId] = true;  // Signed in
                } elseif ($sign->sign_type === 'sign_out') {
                    $status[$childId] = false; // Signed out
                }
            }
        }

        // Return only children who are currently signed in (true)
        return array_keys(array_filter($status));
    }


    private function resolveActiveSleepsByChildIds(int $nurseryId, array $childIds, ?string $selectedDate = null, ?string $todayDate = null): array
    {
        if (empty($childIds)) {
            return [];
        }

        $todayDate = $todayDate ?: now()->toDateString();
        $selectedDate = $selectedDate ?: $todayDate;

        if ($selectedDate !== $todayDate) {
            return [];
        }

        $rowsQuery = DB::table('sleep_child')
            ->join('sleeps', 'sleeps.id', '=', 'sleep_child.sleep_id')
            ->where('sleeps.nursery_id', $nurseryId)
            ->whereNull('sleeps.end_time')
            ->whereRaw(
                'DATE(COALESCE(sleeps.start_time, sleeps.sleep_date, sleeps.created_at)) = ?',
                [$selectedDate]
            )
            ->whereIn('sleep_child.child_id', $childIds)
            ->orderByDesc('sleeps.start_time')
            ->orderByDesc('sleeps.created_at')
            ->orderByDesc('sleeps.id');

        $rows = $rowsQuery->get([
            'sleep_child.child_id',
            'sleeps.id as sleep_id',
            'sleeps.start_time',
            'sleeps.sleep_date',
            'sleeps.note',
            'sleeps.created_at',
        ]);

        $activeSleepsByChildId = [];

        foreach ($rows as $row) {
            $childId = (int) $row->child_id;

            if (isset($activeSleepsByChildId[$childId])) {
                continue;
            }

            $startedAt = $row->start_time ?? $row->sleep_date ?? $row->created_at;

            $activeSleepsByChildId[$childId] = [
                'id' => (int) $row->sleep_id,
                'started_at' => $startedAt ? Carbon::parse($startedAt) : null,
                'note' => $row->note,
            ];
        }

        return $activeSleepsByChildId;
    }

    private function resolveNurseryTodayDate($nursery): string
    {
        return Carbon::now($nursery->timezone ?? config('app.timezone'))->toDateString();
    }

    private function clearDashboardLogRecords(
        int $nurseryId,
        ?array $childIds,
        array &$filesToDelete,
        ?string $targetDate = null,
        ?string $nurseryTimezone = null
    ): array
    {
        $summary = [
            'deleted_records' => 0,
            'updated_records' => 0,
            'deleted_staff_logs' => 0,
            'updated_staff_logs' => 0,
            'entities' => [],
        ];

        foreach ($this->dashboardLogEntityMap() as $entityType => $config) {
            $query = $config['model']::query()
                ->where('nursery_id', $nurseryId);

            if (is_array($childIds)) {
                $query->whereHas('children', function ($childrenQuery) use ($childIds) {
                    $childrenQuery->whereIn('children.id', $childIds);
                });
            }

            $records = $query->with('children')->get();

            if ($targetDate) {
                $records = $records
                    ->filter(function ($record) use ($entityType, $targetDate, $nurseryTimezone) {
                        return $this->dashboardLogRecordMatchesDate(
                            $entityType,
                            $record,
                            $targetDate,
                            $nurseryTimezone
                        );
                    })
                    ->values();
            }

            $entitySummary = [
                'deleted' => 0,
                'updated' => 0,
            ];

            foreach ($records as $record) {
                $attachedChildIds = $record->children
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                if (is_array($childIds)) {
                    $childIdsToDetach = array_values(array_intersect($attachedChildIds, $childIds));
                    $remainingChildIds = array_values(array_diff($attachedChildIds, $childIds));

                    if (!empty($remainingChildIds)) {
                        if (!empty($childIdsToDetach)) {
                            $record->children()->detach($childIdsToDetach);
                        }

                        $entitySummary['updated']++;
                        $summary['updated_records']++;

                        continue;
                    }
                }

                $filesToDelete = array_merge(
                    $filesToDelete,
                    $this->collectDashboardLogAttachmentPaths($record, $config['attachments'] ?? [])
                );

                $record->children()->detach();
                $record->delete();

                $entitySummary['deleted']++;
                $summary['deleted_records']++;
            }

            if ($entitySummary['deleted'] > 0 || $entitySummary['updated'] > 0) {
                $summary['entities'][$entityType] = $entitySummary;
            }
        }

        $staffLogSummary = $this->clearDashboardStaffActionLogs(
            $nurseryId,
            array_keys($this->dashboardLogEntityMap()),
            $childIds,
            $targetDate,
            $nurseryTimezone
        );

        $summary['deleted_staff_logs'] = $staffLogSummary['deleted'];
        $summary['updated_staff_logs'] = $staffLogSummary['updated'];

        return $summary;
    }

    private function clearDashboardStaffActionLogs(
        int $nurseryId,
        array $entityTypes,
        ?array $childIds,
        ?string $targetDate = null,
        ?string $nurseryTimezone = null
    ): array
    {
        $query = StaffActionLog::query()
            ->where('nursery_id', $nurseryId)
            ->whereIn('entity_type', $entityTypes);

        if (!is_array($childIds) && !$targetDate) {
            $deleted = (clone $query)->count();
            $query->delete();

            return [
                'deleted' => $deleted,
                'updated' => 0,
            ];
        }

        $deleted = 0;
        $updated = 0;

        $logs = $query->get();

        if ($targetDate) {
            $logs = $logs
                ->filter(function (StaffActionLog $log) use ($targetDate, $nurseryTimezone) {
                    return $this->dashboardLogDateMatches(
                        $log->created_at,
                        $targetDate,
                        $nurseryTimezone
                    );
                })
                ->values();
        }

        foreach ($logs as $log) {
            if (!is_array($childIds)) {
                $log->delete();
                $deleted++;

                continue;
            }

            $logChildIds = collect($log->child_ids ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->values()
                ->all();

            $matchingChildIds = array_values(array_intersect($logChildIds, $childIds));
            if (empty($matchingChildIds)) {
                continue;
            }

            $remainingChildIds = array_values(array_diff($logChildIds, $childIds));

            if (!empty($remainingChildIds)) {
                $log->update([
                    'child_ids' => $remainingChildIds,
                ]);

                $updated++;

                continue;
            }

            $log->delete();
            $deleted++;
        }

        return [
            'deleted' => $deleted,
            'updated' => $updated,
        ];
    }

    private function dashboardLogRecordMatchesDate(
        string $entityType,
        $record,
        string $targetDate,
        ?string $nurseryTimezone = null
    ): bool {
        return $this->dashboardLogDateMatches($record->created_at, $targetDate, $nurseryTimezone);
    }

    private function dashboardLogDateMatches($time, string $targetDate, ?string $nurseryTimezone = null): bool
    {
        if (!$time) {
            return false;
        }

        try {
            $resolvedTime = $time instanceof \Carbon\CarbonInterface
                ? Carbon::parse($time->toDateTimeString(), $time->getTimezone())
                : Carbon::parse($time);
        } catch (\Throwable $exception) {
            return false;
        }

        if ($nurseryTimezone) {
            $resolvedTime = $resolvedTime->copy()->setTimezone($nurseryTimezone);
        }

        return $resolvedTime->toDateString() === $targetDate;
    }

    private function dashboardLogEntityMap(): array
    {
        return [
            'message' => ['model' => Message::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'bottle' => ['model' => Bottle::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'diaper' => ['model' => Diaper::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'sleep' => ['model' => Sleep::class, 'attachments' => []],
            'activity' => ['model' => Activity::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'sign' => ['model' => Sign::class, 'attachments' => []],
            'photo' => ['model' => Photo::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'diary' => ['model' => Diary::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'solid' => ['model' => Solid::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'potty' => ['model' => Potty::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'cup' => ['model' => Cup::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'health' => ['model' => Health::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'temperature' => ['model' => Temperature::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'medicine' => ['model' => Medicine::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'medicine_reminder' => ['model' => MedicineReminder::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'vaccine' => ['model' => Vaccine::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'doctor_visit' => ['model' => DoctorVisit::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'height' => ['model' => Height::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'weight' => ['model' => Weight::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'head_size' => ['model' => HeadSize::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'teething' => ['model' => Teething::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'mood' => ['model' => Mood::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'milestone' => ['model' => Milestone::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'document' => ['model' => Document::class, 'attachments' => [['field' => 'file_path', 'type' => 'string']]],
            'incident_report' => ['model' => IncidentReport::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'need' => ['model' => Need::class, 'attachments' => []],
            'behavior' => ['model' => Behavior::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'lesson' => ['model' => Lesson::class, 'attachments' => [['field' => 'file_path', 'type' => 'string']]],
            'observation' => ['model' => Observation::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'name_to_face' => ['model' => NameToFace::class, 'attachments' => []],
            'nursing' => ['model' => Nursing::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'pumping' => ['model' => Pumping::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
            'bath' => ['model' => Bath::class, 'attachments' => [['field' => 'image_paths', 'type' => 'array']]],
        ];
    }

    private function collectDashboardLogAttachmentPaths($record, array $attachments): array
    {
        $paths = [];

        foreach ($attachments as $attachment) {
            $field = $attachment['field'] ?? null;
            $type = $attachment['type'] ?? 'string';

            if (!$field) {
                continue;
            }

            $value = $record->{$field} ?? null;

            if ($type === 'array') {
                foreach ((array) $value as $path) {
                    if (is_string($path) && $path !== '') {
                        $paths[] = $path;
                    }
                }

                continue;
            }

            if (is_string($value) && $value !== '') {
                $paths[] = $value;
            }
        }

        return $paths;
    }

    private function deletePublicUpload(string $path): void
    {
        $this->deleteUpload($path);
    }

    private function resolveNursery($user)
    {
        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if ($nursery && !$user->nursery_id) {
            $user->nursery_id = $nursery->id;
            $user->save();
        }

        return $nursery;
    }
}
