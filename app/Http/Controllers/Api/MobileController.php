<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Registered;
use App\Models\Activity;
use App\Models\Bath;
use App\Models\Behavior;
use App\Models\Bottle;
use App\Models\Child;
use App\Models\Cup;
use App\Models\DailySchedule;
use App\Models\DailyScheduleSlot;
use App\Models\Diaper;
use App\Models\Diary;
use App\Models\DoctorVisit;
use App\Models\Document;
use App\Models\HeadSize;
use App\Models\Health;
use App\Models\Height;
use App\Models\HomeCustomization;
use App\Models\IncidentReport;
use App\Models\Lesson;
use App\Models\LessonPlan;
use App\Models\Medicine;
use App\Models\Milestone;
use App\Models\Mood;
use App\Models\NameToFace;
use App\Models\Need;
use App\Models\Nursery;
use App\Models\Nursing;
use App\Models\Observation;
use App\Models\Payment;
use App\Models\Photo;
use App\Models\Potty;
use App\Models\Pumping;
use App\Models\RiskAssessmentCheck;
use App\Models\RiskAssessmentDailyEntry;
use App\Models\RiskAssessmentDailyLog;
use App\Models\RiskAssessmentItem;
use App\Models\Room;
use App\Models\Sign;
use App\Models\Sleep;
use App\Models\Solid;
use App\Models\StaffAttendanceSession;
use App\Models\StaffActionLog;
use App\Models\Teething;
use App\Models\Temperature;
use App\Models\User;
use App\Models\Vaccine;
use App\Models\LowStockCatalogItem;
use App\Models\LowStockItem;
use App\Models\LowStockList;
use App\Models\Weight;
use App\Models\WeeklyPlan;
use App\Models\WeeklyPlanCategory;
use App\Models\WeeklyPlanCell;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class MobileController extends Controller
{
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $validated['email'])->first();
        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (!in_array($user->role, ['nursery', 'staff'], true)) {
            throw ValidationException::withMessages([
                'email' => ['This mobile app is available for nursery and staff users only.'],
            ]);
        }

        $token = $user->createToken($validated['device_name'] ?? 'NurseryFlow Mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userPayload($user),
            'nursery' => $this->nurseryPayload($this->resolveNursery($user)),
        ]);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'nursery_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'city' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'timezone' => ['nullable', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $timezone = $validated['timezone'] ?? config('app.timezone');
        if ($timezone && !in_array($timezone, \DateTimeZone::listIdentifiers(), true)) {
            throw ValidationException::withMessages([
                'timezone' => ['Please select a valid timezone.'],
            ]);
        }

        return DB::transaction(function () use ($validated, $timezone) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'nursery',
            ]);

            $nursery = Nursery::create([
                'user_id' => $user->id,
                'name' => $validated['nursery_name'],
                'phone' => $validated['phone'] ?? null,
                'city' => $validated['city'] ?? null,
                'country' => $validated['country'] ?? null,
                'timezone' => $timezone,
                'opening_days' => [],
                'opening_times' => [],
            ]);

            $user->nursery_id = $nursery->id;
            $user->save();

            event(new Registered($user));

            $token = $user->createToken($validated['device_name'] ?? 'NurseryFlow Mobile')->plainTextToken;

            return response()->json([
                'token' => $token,
                'user' => $this->userPayload($user->fresh()),
                'nursery' => $this->nurseryPayload($nursery),
            ], 201);
        });
    }

    public function forgotPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink(['email' => $validated['email']]);

        if ($status === Password::RESET_LINK_SENT || $status === Password::INVALID_USER) {
            return response()->json([
                'message' => 'If that email exists, a password reset link has been sent.',
            ]);
        }

        throw ValidationException::withMessages([
            'email' => [__($status)],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => $this->userPayload($user),
            'nursery' => $this->nurseryPayload($this->resolveNursery($user)),
        ]);
    }

    public function bootstrap(Request $request)
    {
        return response()->json([
            'me' => [
                'user' => $this->userPayload($request->user()),
                'nursery' => $this->nurseryPayload($this->resolveNursery($request->user())),
            ],
            'dashboard' => $this->dashboardPayload($request->user()),
            'sections' => $this->sectionIndexPayload($request->user()),
            'modules' => $this->moduleMeta(),
        ]);
    }

    public function dashboard(Request $request)
    {
        return response()->json($this->dashboardPayload($request->user()));
    }

    public function home(Request $request)
    {
        $roomId = $request->filled('room_id') ? $request->integer('room_id') : null;

        return response()->json($this->homeDashboardPayload(
            $request->user(),
            $request->query('date'),
            $roomId
        ));
    }

    public function modules()
    {
        return response()->json(['modules' => $this->moduleMeta()]);
    }

    public function sections(Request $request)
    {
        return response()->json([
            'sections' => $this->sectionIndexPayload($request->user()),
        ]);
    }

    public function section(Request $request, string $section)
    {
        $nursery = $this->requireNursery($request->user());

        return response()->json($this->sectionOverviewPayload(
            $section,
            $nursery->id,
            ($request->user()->role ?? null) === 'nursery'
        ));
    }

    public function page(Request $request, string $page)
    {
        $nursery = $this->requireNursery($request->user());
        $key = $this->normalizeMobilePageKey($page);
        $definition = $this->mobilePageDefinitions()[$key] ?? null;

        if (!$definition) {
            $label = trim((string) $request->query('label', ''));
            $description = trim((string) $request->query('description', ''));
            $definition = $this->fallbackMobilePageDefinition($key, $label, $description);
        }

        return response()->json([
            'key' => $key,
            'title' => $definition['title'],
            'subtitle' => $definition['subtitle'],
            'icon' => $definition['icon'] ?? $key,
            'stats' => $this->mobilePageStats($key, $nursery->id),
            'items_title' => $definition['items_title'] ?? 'Details',
            'items' => $definition['items'] ?? [],
            'actions_title' => $definition['actions_title'] ?? 'Related pages',
            'actions' => $definition['actions'] ?? [],
        ]);
    }

    public function childRecordSection(Request $request, string $section)
    {
        $nursery = $this->requireNursery($request->user());
        $children = Child::query()
            ->with(['room:id,name', 'requiredItems.files'])
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get();

        $meta = $this->childRecordSectionMeta($section);
        $rows = $children->map(fn (Child $child) => $this->childRecordRow($child, $section))->values();

        return response()->json([
            'section' => $section,
            'meta' => $meta,
            'stats' => [
                'total' => $rows->count(),
                'ready' => $rows->where('needs_review', false)->count(),
                'review' => $rows->where('needs_review', true)->count(),
            ],
            'rows' => $rows,
        ]);
    }

    public function rooms(Request $request)
    {
        $nursery = $this->requireNursery($request->user());

        $rooms = Room::where('nursery_id', $nursery->id)
            ->withCount(['children', 'staff'])
            ->orderBy('name')
            ->get()
            ->map(fn (Room $room) => $this->roomPayload($room));

        return response()->json(['rooms' => $rooms]);
    }

    public function storeRoom(Request $request)
    {
        $nursery = $this->requireNursery($request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'age_group' => ['nullable', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $room = Room::create($validated + ['nursery_id' => $nursery->id]);

        return response()->json(['room' => $this->roomPayload($room)], 201);
    }

    public function updateRoom(Request $request, Room $room)
    {
        $nursery = $this->requireNursery($request->user());
        $this->abortUnlessSameNursery($room, $nursery->id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'age_group' => ['nullable', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $room->update($validated);

        return response()->json(['room' => $this->roomPayload($room->fresh())]);
    }

    public function destroyRoom(Request $request, Room $room)
    {
        $nursery = $this->requireNursery($request->user());
        $this->abortUnlessSameNursery($room, $nursery->id);
        $room->delete();

        return response()->json(['message' => 'Room deleted.']);
    }

    public function children(Request $request)
    {
        $nursery = $this->requireNursery($request->user());

        $query = Child::where('nursery_id', $nursery->id)->with('room:id,name');
        if ($request->filled('room_id')) {
            $query->where('room_id', $request->integer('room_id'));
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where('name', 'like', '%' . $search . '%');
        }

        $children = $query->orderBy('name')
            ->paginate(min($request->integer('per_page', 50), 100));

        return response()->json([
            'children' => collect($children->items())->map(fn (Child $child) => $this->childPayload($child))->values(),
            'pagination' => $this->paginationPayload($children),
        ]);
    }

    public function storeChild(Request $request)
    {
        $nursery = $this->requireNursery($request->user());
        $validated = $this->validateChild($request);
        $room = Room::where('nursery_id', $nursery->id)->whereKey($validated['room_id'])->firstOrFail();

        $child = Child::create($validated + [
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
        ]);

        return response()->json(['child' => $this->childPayload($child->load('room:id,name'))], 201);
    }

    public function child(Request $request, Child $child)
    {
        $nursery = $this->requireNursery($request->user());
        $this->abortUnlessSameNursery($child, $nursery->id);

        return response()->json(['child' => $this->childPayload($child->load('room:id,name'))]);
    }

    public function updateChild(Request $request, Child $child)
    {
        $nursery = $this->requireNursery($request->user());
        $this->abortUnlessSameNursery($child, $nursery->id);
        $validated = $this->validateChild($request, true);

        if (array_key_exists('room_id', $validated)) {
            Room::where('nursery_id', $nursery->id)->whereKey($validated['room_id'])->firstOrFail();
        }

        $child->update($validated);

        return response()->json(['child' => $this->childPayload($child->fresh()->load('room:id,name'))]);
    }

    public function destroyChild(Request $request, Child $child)
    {
        $nursery = $this->requireNursery($request->user());
        $this->abortUnlessSameNursery($child, $nursery->id);
        $child->delete();

        return response()->json(['message' => 'Child deleted.']);
    }

    public function staff(Request $request)
    {
        $nursery = $this->requireNursery($request->user());

        $staff = User::where('nursery_id', $nursery->id)
            ->orWhere('id', $nursery->user_id)
            ->with('rooms:id,name')
            ->orderByRaw("FIELD(role, 'nursery', 'staff') ASC")
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => $this->staffPayload($user));

        return response()->json(['staff' => $staff]);
    }

    public function operationsOverview(Request $request)
    {
        $nursery = $this->requireNursery($request->user());
        $today = Carbon::now($nursery->timezone ?: config('app.timezone'))->toDateString();
        $weekStart = Carbon::parse($today)->startOfWeek(Carbon::MONDAY)->toDateString();

        return response()->json([
            'finance' => $this->financeSummary($nursery->id),
            'weekly_plan' => $this->weeklyPlanPayload($nursery->id, $weekStart),
            'low_stock' => $this->lowStockSummary($nursery->id, $request->user()->id),
            'lesson_plans' => LessonPlan::where('nursery_id', $nursery->id)->count(),
            'risk' => $this->riskSummary($nursery->id, $today, $weekStart),
        ]);
    }

    public function finance(Request $request)
    {
        $nursery = $this->requireNursery($request->user());

        $payments = Payment::where('nursery_id', $nursery->id)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (Payment $payment) => $this->paymentPayload($payment))
            ->values();

        return response()->json([
            'summary' => $this->financeSummary($nursery->id),
            'payments' => $payments,
        ]);
    }

    public function dailySchedule(Request $request)
    {
        $nursery = $this->requireNursery($request->user());
        $date = Carbon::parse($request->query('date') ?: now()->toDateString())->toDateString();

        return response()->json($this->dailySchedulePayload($nursery->id, $date));
    }

    public function storeDailyScheduleSlot(Request $request)
    {
        $nursery = $this->requireNursery($request->user());

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'title' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer'],
        ]);

        $date = Carbon::parse($validated['date'])->toDateString();
        $schedule = DailySchedule::firstOrCreate([
            'nursery_id' => $nursery->id,
            'schedule_date' => $date,
        ]);

        $slot = DailyScheduleSlot::create([
            'nursery_id' => $nursery->id,
            'daily_schedule_id' => $schedule->id,
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'title' => $validated['title'],
            'notes' => $validated['notes'] ?? null,
            'sort_order' => DailyScheduleSlot::where('daily_schedule_id', $schedule->id)->max('sort_order') + 1,
        ]);

        $slot->staff()->sync($this->filterStaffIds($nursery->id, $validated['staff_ids'] ?? []));
        $slot->load('staff:id,name,email,role');

        return response()->json([
            'message' => 'Schedule slot added.',
            'slot' => $this->dailyScheduleSlotPayload($slot),
            'schedule' => $this->dailySchedulePayload($nursery->id, $date),
        ], 201);
    }

    public function destroyDailyScheduleSlot(Request $request, DailyScheduleSlot $slot)
    {
        $nursery = $this->requireNursery($request->user());

        if ((int) $slot->nursery_id !== (int) $nursery->id) {
            abort(403);
        }

        $slot->delete();

        return response()->json([
            'message' => 'Schedule slot deleted.',
        ]);
    }

    public function weeklyPlan(Request $request)
    {
        $nursery = $this->requireNursery($request->user());
        $weekStart = Carbon::parse($request->query('week_start') ?: now()->toDateString())
            ->startOfWeek(Carbon::MONDAY)
            ->toDateString();

        return response()->json($this->weeklyPlanPayload($nursery->id, $weekStart));
    }

    public function lowStock(Request $request)
    {
        $nursery = $this->requireNursery($request->user());
        $draft = $this->draftLowStockList($nursery->id, $request->user()->id)->load('items');

        $history = LowStockList::with(['items', 'user:id,name,email'])
            ->where('nursery_id', $nursery->id)
            ->where('status', 'sent')
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn (LowStockList $list) => $this->lowStockListPayload($list))
            ->values();

        $catalog = LowStockCatalogItem::where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'summary' => $this->lowStockSummary($nursery->id, $request->user()->id),
            'draft' => $this->lowStockListPayload($draft),
            'history' => $history,
            'catalog' => $catalog,
        ]);
    }

    public function storeLowStockItem(Request $request)
    {
        $nursery = $this->requireNursery($request->user());
        $validated = $request->validate([
            'item' => ['required', 'string', 'max:255'],
            'quantity' => ['nullable', 'string', 'max:255'],
        ]);
        $list = $this->draftLowStockList($nursery->id, $request->user()->id);
        $item = LowStockItem::create([
            'low_stock_list_id' => $list->id,
            'item' => $validated['item'],
            'quantity' => $validated['quantity'] ?? null,
            'sort_order' => ((int) LowStockItem::where('low_stock_list_id', $list->id)->max('sort_order')) + 1,
        ]);
        LowStockCatalogItem::firstOrCreate([
            'nursery_id' => $nursery->id,
            'name' => $validated['item'],
        ]);

        return response()->json(['item' => $this->lowStockItemPayload($item)], 201);
    }

    public function destroyLowStockItem(Request $request, LowStockItem $item)
    {
        $nursery = $this->requireNursery($request->user());
        $item->load('list');
        abort_unless($item->list && (int) $item->list->nursery_id === (int) $nursery->id, 404);
        $item->delete();

        return response()->json(['message' => 'Low stock item deleted.']);
    }

    public function lessonPlans(Request $request)
    {
        $nursery = $this->requireNursery($request->user());
        $plans = LessonPlan::with(['rooms:id,name', 'courses'])
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get()
            ->map(fn (LessonPlan $plan) => $this->lessonPlanPayload($plan))
            ->values();

        return response()->json(['lesson_plans' => $plans]);
    }

    public function riskAssessment(Request $request)
    {
        $nursery = $this->requireNursery($request->user());
        $today = Carbon::parse($request->query('date') ?: now()->toDateString())->toDateString();
        $weekStart = Carbon::parse($today)->startOfWeek(Carbon::MONDAY)->toDateString();

        $items = RiskAssessmentItem::where('nursery_id', $nursery->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        $weeklyChecks = RiskAssessmentCheck::where('nursery_id', $nursery->id)
            ->where('week_start_date', $weekStart)
            ->get()
            ->keyBy('risk_assessment_item_id');

        $dailyLogs = RiskAssessmentDailyLog::with(['room:id,name', 'entries.item:id,title,area'])
            ->where('nursery_id', $nursery->id)
            ->where('assessed_on', $today)
            ->get()
            ->map(fn (RiskAssessmentDailyLog $log) => $this->riskDailyLogPayload($log))
            ->values();

        return response()->json([
            'summary' => $this->riskSummary($nursery->id, $today, $weekStart),
            'date' => $today,
            'week_start' => $weekStart,
            'items' => $items->map(function (RiskAssessmentItem $item) use ($weeklyChecks) {
                return $this->riskItemPayload($item, $weeklyChecks->get($item->id));
            })->values(),
            'daily_logs' => $dailyLogs,
        ]);
    }

    public function logs(Request $request, string $module)
    {
        $config = $this->moduleConfig($module);
        $nursery = $this->requireNursery($request->user());
        $modelClass = $config['model'];
        $timeField = $config['time_field'] ?? 'created_at';

        $query = $modelClass::query()
            ->where('nursery_id', $nursery->id)
            ->with(['children:id,name,room_id', 'room:id,name', 'user:id,name']);

        if ($request->filled('room_id')) {
            $query->where('room_id', $request->integer('room_id'));
        }
        if ($request->filled('child_id')) {
            $query->whereHas('children', fn ($children) => $children->where('children.id', $request->integer('child_id')));
        }
        if ($request->filled('date')) {
            $query->whereDate($timeField, $request->query('date'));
        }

        $records = $query->orderByDesc($timeField)
            ->orderByDesc('id')
            ->paginate(min($request->integer('per_page', 50), 100));

        return response()->json([
            'module' => $this->moduleMetaItem($module, $config),
            'records' => collect($records->items())->map(fn (Model $record) => $this->logPayload($module, $config, $record))->values(),
            'pagination' => $this->paginationPayload($records),
        ]);
    }

    public function storeLog(Request $request, string $module)
    {
        $config = $this->moduleConfig($module);
        $nursery = $this->requireNursery($request->user());
        $validated = $this->validateLogRequest($request, $config, $nursery->id);
        $modelClass = $config['model'];

        $attributes = $this->logAttributes($validated['data'] ?? [], $config);
        $attributes['nursery_id'] = $nursery->id;
        $attributes['user_id'] = $request->user()->id;
        $attributes['room_id'] = $validated['room_id'] ?? null;

        $timeField = $config['time_field'] ?? null;
        if ($timeField && empty($attributes[$timeField])) {
            $attributes[$timeField] = now();
        }

        $record = $modelClass::create($attributes);
        $record->children()->sync($validated['child_ids']);

        StaffActionLog::create([
            'nursery_id' => $nursery->id,
            'user_id' => $request->user()->id,
            'room_id' => $attributes['room_id'] ?? null,
            'action' => 'created',
            'entity_type' => $module,
            'entity_id' => $record->id,
            'child_ids' => $validated['child_ids'],
            'occurred_at' => $record->{$timeField ?: 'created_at'} ?? $record->created_at,
            'meta' => ['source' => 'mobile'],
        ]);

        return response()->json([
            'record' => $this->logPayload($module, $config, $record->load(['children:id,name,room_id', 'room:id,name', 'user:id,name'])),
        ], 201);
    }

    public function updateLog(Request $request, string $module, int $id)
    {
        $config = $this->moduleConfig($module);
        $nursery = $this->requireNursery($request->user());
        $modelClass = $config['model'];
        $record = $modelClass::where('nursery_id', $nursery->id)->whereKey($id)->firstOrFail();
        $validated = $this->validateLogRequest($request, $config, $nursery->id, true);

        if (array_key_exists('data', $validated)) {
            $record->update($this->logAttributes($validated['data'] ?? [], $config));
        }
        if (array_key_exists('room_id', $validated)) {
            $record->update(['room_id' => $validated['room_id']]);
        }
        if (array_key_exists('child_ids', $validated)) {
            $record->children()->sync($validated['child_ids']);
        }

        return response()->json([
            'record' => $this->logPayload($module, $config, $record->fresh()->load(['children:id,name,room_id', 'room:id,name', 'user:id,name'])),
        ]);
    }

    public function destroyLog(Request $request, string $module, int $id)
    {
        $config = $this->moduleConfig($module);
        $nursery = $this->requireNursery($request->user());
        $modelClass = $config['model'];
        $record = $modelClass::where('nursery_id', $nursery->id)->whereKey($id)->firstOrFail();
        $record->children()->detach();
        $record->delete();

        return response()->json(['message' => 'Record deleted.']);
    }

    private function dashboardPayload(User $user): array
    {
        return $this->homeDashboardPayload($user);
    }

    private function homeDashboardPayload(User $user, ?string $selectedDate = null, ?int $selectedRoomId = null): array
    {
        $nursery = $this->requireNursery($user);
        $timezone = $nursery->timezone ?: config('app.timezone');
        $today = Carbon::now($timezone)->toDateString();
        $date = Carbon::parse($selectedDate ?: $today, $timezone)->toDateString();
        $rooms = Room::where('nursery_id', $nursery->id)
            ->withCount(['children', 'staff'])
            ->orderBy('name')
            ->get();

        if ($selectedRoomId && !$rooms->contains('id', $selectedRoomId)) {
            $selectedRoomId = null;
        }

        $children = Child::query()
            ->with('room:id,name')
            ->where('nursery_id', $nursery->id)
            ->when($selectedRoomId, fn ($query) => $query->where('room_id', $selectedRoomId))
            ->orderBy('name')
            ->get();
        $childIds = $children->pluck('id')->map(fn ($id) => (int) $id)->all();
        $signedInChildIds = $this->signedInChildIds($nursery->id, $childIds, $selectedRoomId, $today);
        $activeSleepsByChildId = $this->activeSleepsByChildIds($nursery->id, $childIds, $date, $today);
        $feedItems = $this->logsForDate($nursery->id, $date, $selectedRoomId, 20);
        $weeklyPlanEntries = $this->homeWeeklyPlanEntries($nursery->id, $date);
        $roomStats = $this->roomStatsPayload($nursery->id, $rooms, $today, $date);
        $childCount = $children->count();
        $presentCount = count($signedInChildIds);
        $sleepingCount = count($activeSleepsByChildId);
        $staffCount = User::where('nursery_id', $nursery->id)->orWhere('id', $nursery->user_id)->count();

        return [
            'nursery' => $this->nurseryPayload($nursery),
            'today' => $today,
            'selected_date' => $date,
            'selected_room_id' => $selectedRoomId,
            'counts' => [
                'rooms' => $rooms->count(),
                'children' => $childCount,
                'present' => $presentCount,
                'absent' => max($childCount - $presentCount, 0),
                'sleeping' => $sleepingCount,
                'staff' => $staffCount,
                'logs_today' => $this->logCountForDate($nursery->id, $date, $selectedRoomId),
            ],
            'rooms' => $rooms->map(fn (Room $room) => $this->roomPayload($room))->values(),
            'room_stats' => $roomStats,
            'children' => $children
                ->map(fn (Child $child) => $this->homeChildPayload($child, $signedInChildIds, $activeSleepsByChildId))
                ->values(),
            'signed_in_child_ids' => array_values($signedInChildIds),
            'active_sleeps_by_child_id' => $activeSleepsByChildId,
            'feed_items' => $feedItems,
            'reminder_items' => $this->mobileReminderItems($nursery->id, $date, $weeklyPlanEntries, $activeSleepsByChildId, $children),
            'weekly_plan_entries' => $weeklyPlanEntries,
            'schedule_slots' => [],
            'quick_actions' => $this->quickActionPayload($nursery->id, $user->id, $selectedRoomId),
            'latest_logs' => $feedItems,
        ];
    }

    private function sectionIndexPayload(User $user): array
    {
        $nursery = $this->requireNursery($user);
        $canManageNursery = ($user->role ?? null) === 'nursery';

        return collect(array_keys($this->sectionDefinitions()))
            ->map(function (string $section) use ($nursery, $canManageNursery) {
                $payload = $this->sectionOverviewPayload($section, $nursery->id, $canManageNursery);

                return [
                    'key' => $section,
                    'title' => $payload['title'],
                    'subtitle' => $payload['subtitle'],
                    'icon' => $payload['icon'],
                    'stats' => $payload['stats'],
                    'links_count' => count($payload['links']),
                ];
            })
            ->values()
            ->all();
    }

    private function sectionOverviewPayload(string $section, int $nurseryId, bool $canManageNursery): array
    {
        $definition = $this->sectionDefinitions()[$section] ?? null;
        abort_unless($definition, 404, 'Unknown section.');

        return [
            'key' => $section,
            'title' => $definition['title'],
            'subtitle' => $definition['subtitle'],
            'icon' => $definition['icon'],
            'stats' => $this->sectionStats($section, $nurseryId, $canManageNursery),
            'links' => $this->sectionLinks($section, $canManageNursery),
        ];
    }

    private function sectionDefinitions(): array
    {
        return [
            'children' => [
                'title' => 'Children overview',
                'subtitle' => 'Child profiles, attendance, children logs, and menu meals/intake in one simple place.',
                'icon' => 'children',
            ],
            'staff' => [
                'title' => 'Staff overview',
                'subtitle' => 'Sign in/out, staff profiles, and key children in one simple place.',
                'icon' => 'staff',
            ],
            'curriculum' => [
                'title' => 'Curriculum overview',
                'subtitle' => 'Daily schedules, weekly planning, curriculum folders, child photos, and the 7 areas of learning.',
                'icon' => 'curriculum',
            ],
            'tracking' => [
                'title' => 'Tracking overview',
                'subtitle' => 'Termly tracking, 27 month checks, learning evidence, observations, and child reports.',
                'icon' => 'tracking',
            ],
            'compliance' => [
                'title' => 'Compliance overview',
                'subtitle' => 'Policies, risk assessments, fire drills, safeguarding, incidents, and health and safety.',
                'icon' => 'compliance',
            ],
            'ofsted-ready' => [
                'title' => 'Ofsted Ready',
                'subtitle' => 'Inspection readiness, policies, documents, evidence, parent feedback, and action lists.',
                'icon' => 'ofsted',
            ],
            'outings' => [
                'title' => 'Outings',
                'subtitle' => 'Outing register, child cards, risk assessments, and preparation checklist.',
                'icon' => 'outings',
            ],
            'stock' => [
                'title' => 'Stock overview',
                'subtitle' => 'Stock list, inventory, low stock alerts, export stock reports, and orders.',
                'icon' => 'stock',
            ],
            'finance' => [
                'title' => 'Finance overview',
                'subtitle' => 'Billing, invoicing, parent payments, and funding codes.',
                'icon' => 'finance',
            ],
            'reports' => [
                'title' => 'Reports',
                'subtitle' => 'Attendance, child logs, incidents, meals, sleep, staff activity, medical, risk, and parent communication.',
                'icon' => 'reports',
            ],
            'settings' => [
                'title' => 'Settings overview',
                'subtitle' => 'Rooms, nursery setup, custom labels, home customisation, and print templates.',
                'icon' => 'settings',
            ],
        ];
    }

    private function sectionStats(string $section, int $nurseryId, bool $canManageNursery): array
    {
        return match ($section) {
            'children' => $this->childrenOverviewStats($nurseryId),
            'staff' => $this->staffOverviewStats($nurseryId),
            'curriculum' => [
                $this->stat('Curriculum folders', LessonPlan::where('nursery_id', $nurseryId)->count(), 'Lesson plan folders'),
                $this->stat('Rooms', Room::where('nursery_id', $nurseryId)->count(), 'Planning rooms'),
                $this->stat('Prime areas', 3, 'EYFS prime areas'),
                $this->stat('Specific areas', 4, 'EYFS specific areas'),
            ],
            'tracking' => [
                $this->stat('Children', Child::where('nursery_id', $nurseryId)->count(), 'Profiles to track'),
                $this->stat('Observations', Observation::where('nursery_id', $nurseryId)->count(), 'Recorded observations'),
                $this->stat('Curriculum folders', LessonPlan::where('nursery_id', $nurseryId)->count(), 'Evidence folders'),
                $this->stat('Reports', 3, 'Tracking links'),
            ],
            'compliance' => [
                $this->stat('Risk items', RiskAssessmentItem::where('nursery_id', $nurseryId)->where('is_active', true)->count(), 'Active checks'),
                $this->stat('Incidents', IncidentReport::where('nursery_id', $nurseryId)->count(), 'Incident records'),
                $this->stat('Reports', 2, 'Compliance reports'),
                $this->stat('Ofsted links', 3, 'Ready pages'),
            ],
            'ofsted-ready' => $this->ofstedReadyOverviewStats($nurseryId),
            'outings' => $this->outingsOverviewStats($nurseryId),
            'stock' => [
                $this->stat('Saved items', LowStockCatalogItem::where('nursery_id', $nurseryId)->count(), 'Inventory catalog'),
                $this->stat('Draft lists', LowStockList::where('nursery_id', $nurseryId)->where('status', 'draft')->count(), 'Open low stock lists'),
                $this->stat('Sent lists', LowStockList::where('nursery_id', $nurseryId)->where('status', 'sent')->count(), 'Order history'),
                $this->stat('Exports', 2, 'CSV and PDF'),
            ],
            'finance' => [
                $this->stat('Payments', $canManageNursery ? Payment::where('nursery_id', $nurseryId)->count() : 'Nursery only', 'Recorded payments'),
                $this->stat('Funding codes', Child::where('nursery_id', $nurseryId)->get()->filter(fn (Child $child) => filled(data_get($child->about_child_details ?? [], 'funding_code')))->count(), 'Codes recorded'),
                $this->stat('Billing', $canManageNursery ? 'Open' : 'Restricted', 'Subscription access'),
                $this->stat('Invoices', $canManageNursery ? Payment::where('nursery_id', $nurseryId)->count() : 'Restricted', 'Payment invoices'),
            ],
            'reports' => $this->reportsOverviewStats($nurseryId),
            'settings' => [
                $this->stat('Rooms', Room::where('nursery_id', $nurseryId)->count(), 'Configured rooms'),
                $this->stat('Staff', User::where('nursery_id', $nurseryId)->where('role', 'staff')->count(), 'Linked staff'),
                $this->stat('Children', Child::where('nursery_id', $nurseryId)->count(), 'Children on file'),
                $this->stat('Print options', 'Ready', 'Custom printable fields'),
            ],
            default => abort(404),
        };
    }

    private function sectionLinks(string $section, bool $canManageNursery): array
    {
        return match ($section) {
            'children' => [
                $this->mobileLink('List of children', 'Open the main children list.', 'tab', 'children'),
                $this->mobileLink('Attendance', 'Open attendance records.', 'logs', 'attendance'),
                $this->mobileLink('Children Logs', 'Open child activity logs.', 'info', 'child-logs'),
            ],
            'staff' => array_values(array_filter([
                $canManageNursery ? $this->mobileLink('Staff Profiles', 'Invite and edit staff profiles.', 'native', 'staff') : null,
                $this->mobileLink('Sign In / Out', 'Daily staff attendance register.', 'info', 'staff-sign-in-out'),
                $this->mobileLink('Key Children', 'Room-linked child access.', 'info', 'staff-key-children'),
            ])),
            'curriculum' => [
                $this->mobileLink('Weekly Plan', 'Weekly plan board.', 'native', 'weekly_plan'),
                $this->mobileLink('Weekly Child Photo', 'Generate weekly child photo PDFs.', 'info', 'weekly-child-photo'),
                $this->mobileLink('7 Areas of Learning', 'EYFS area overview.', 'info', 'curriculum-areas'),
                $this->mobileLink('Curriculum Folders', 'Lesson plan folders and subfolders.', 'native', 'lesson_plans'),
            ],
            'tracking' => [
                $this->mobileLink('Termly Tracking', 'Term review checklist and evidence status.', 'info', 'termly-tracking'),
                $this->mobileLink('27 Month Check', 'Parent-inclusive review for the 27 to 35 month window.', 'info', '27-month-check'),
                $this->mobileLink('Learning Evidence', 'Observations, portfolio evidence, and curriculum links.', 'info', 'learning-evidence'),
            ],
            'compliance' => [
                $this->mobileLink('Policies', 'Policy review evidence area.', 'info', 'policies'),
                $this->mobileLink('Risk Assessments', 'Daily and weekly risk checks.', 'native', 'risk_assessment'),
                $this->mobileLink('Risk Compliance Report', 'Risk assessment compliance report and exports.', 'info', 'risk-compliance'),
                $this->mobileLink('Fire Drills', 'Fire drill evidence checklist.', 'info', 'fire-drills'),
                $this->mobileLink('Fire Plan', 'Emergency evacuation plan and register process.', 'info', 'fire-plan'),
                $this->mobileLink('Safeguarding', 'Safeguarding hub and evidence links.', 'info', 'safeguarding'),
                $this->mobileLink('Health & Safety', 'Health and safety hub.', 'info', 'health-safety'),
            ],
            'ofsted-ready' => [
                $this->mobileLink('Inspection Readiness Dashboard', 'Main inspection readiness dashboard.', 'info', 'inspection-readiness-dashboard'),
                $this->mobileLink('Missing Documents', 'Child document gaps and required uploads.', 'info', 'missing-documents'),
                $this->mobileLink('Expiring Certificates', 'Staff DBS and training expiry checks.', 'info', 'expiring-certificates'),
                $this->mobileLink('Policy Review Dates', 'Policy review cadence and evidence.', 'info', 'policy-review-dates'),
                $this->mobileLink('Evidence Folder', 'Linked inspection evidence areas.', 'info', 'evidence-folder'),
                $this->mobileLink('Ofsted Parent Feedback', 'Parent feedback and communication evidence.', 'info', 'ofsted-parent-feedback'),
                $this->mobileLink('Action List', 'Inspection readiness action list.', 'info', 'action-list'),
                $this->mobileLink('Checklist', 'Inspection preparation checklist.', 'info', 'checklist'),
            ],
            'outings' => [
                $this->mobileLink('Outing Register', 'Room-by-room outing register preparation.', 'info', 'outing-register'),
                $this->mobileLink('Outing Cards', 'Child contacts, medical alerts, and outing readiness.', 'info', 'outing-cards'),
                $this->mobileLink('Outing Risk Assessments', 'Outing-specific risk assessment evidence.', 'info', 'outing-risk-assessments'),
                $this->mobileLink('Outing Checklist', 'Step-by-step preparation checklist.', 'info', 'outing-checklist'),
            ],
            'stock' => [
                $this->mobileLink('Stock List', 'Current stock list and quantities.', 'native', 'low_stock'),
                $this->mobileLink('Inventory', 'Manage saved stock items.', 'native', 'low_stock'),
                $this->mobileLink('Low Stock Alerts', 'Build and send low stock email.', 'native', 'low_stock'),
                $this->mobileLink('Export Stock Report', 'Export current list as CSV or PDF.', 'info', 'export-stock-report'),
                $this->mobileLink('Orders', 'Sent low stock lists.', 'native', 'low_stock'),
            ],
            'finance' => array_values(array_filter([
                $canManageNursery ? $this->mobileLink('Billing', 'Nursery billing subscription.', 'native', 'finance') : null,
                $canManageNursery ? $this->mobileLink('Parent Payments', 'Payment history and invoices.', 'native', 'finance') : null,
                $canManageNursery ? $this->mobileLink('Invoices', 'Invoice list and payment receipts.', 'native', 'finance') : null,
                $this->mobileLink('Finance Funding Codes', 'Finance view of child funding code checks.', 'info', 'finance-funding-codes'),
            ])),
            'reports' => [
                $this->mobileLink('Attendance Reports', 'Attendance filters and sign in/out data.', 'logs', 'attendance'),
                $this->mobileLink('Child Reports', 'Export child activity evidence.', 'info', 'child-reports'),
                $this->mobileLink('Staff Reports', 'Staff activity and action logs.', 'info', 'staff-reports'),
                $this->mobileLink('Incident Reports', 'Incident evidence, filters, and exports.', 'logs', 'incident-reports'),
                $this->mobileLink('Medical Events', 'Medication, vaccines, health and medical events.', 'info', 'medical-events'),
            ],
            'settings' => [
                $this->mobileLink('Rooms', 'Create and manage rooms.', 'native', 'rooms'),
                $canManageNursery ? $this->mobileLink('Nursery Setup', 'Nursery setup and configuration.', 'native', 'rooms') : $this->mobileLink('Nursery Setup', 'Nursery setup and configuration.', 'info', 'nursery-setup'),
                $this->mobileLink('Customize Home', 'Dashboard quick action visibility.', 'info', 'customize-home'),
                $this->mobileLink('Customize Labels', 'Change labels used in the app.', 'info', 'customize-labels'),
                $this->mobileLink('Print Templates', 'Choose printable staff and child fields.', 'info', 'print-templates'),
            ],
            default => abort(404),
        };
    }

    private function childrenOverviewStats(int $nurseryId): array
    {
        $children = Child::with('requiredItems.files')->where('nursery_id', $nurseryId)->get();
        $medicalAlerts = $children->filter(fn (Child $child) => count($child->medicalAlertSummary()) > 0)->count();
        $requiredUploads = $children->filter(fn (Child $child) => $child->requiredItems->contains(fn ($item) => filled($item->file_path) || $item->files->isNotEmpty()))->count();

        return [
            $this->stat('Children', $children->count(), 'Active child records'),
            $this->stat('Medical alerts', $medicalAlerts, 'Profiles with alerts'),
            $this->stat('Required uploads', $requiredUploads, 'Files on record'),
        ];
    }

    private function staffOverviewStats(int $nurseryId): array
    {
        $staff = User::where('nursery_id', $nurseryId)->where('role', 'staff')->get();
        $expiryLimit = now()->addDays(45)->endOfDay();
        $openSessions = StaffAttendanceSession::where('nursery_id', $nurseryId)
            ->whereDate('session_date', now()->toDateString())
            ->whereNotNull('checked_in_at')
            ->whereNull('checked_out_at')
            ->count();

        return [
            $this->stat('Staff', $staff->count(), 'Staff records'),
            $this->stat('DBS due soon', $staff->filter(fn (User $member) => $member->dbs_expiry_date && $member->dbs_expiry_date->lte($expiryLimit))->count(), 'Next 45 days'),
            $this->stat('Training due soon', $staff->filter(fn (User $member) => $member->training_certificate_expiry_date && $member->training_certificate_expiry_date->lte($expiryLimit))->count(), 'Next 45 days'),
            $this->stat('Signed in now', $openSessions, 'Open sessions today'),
        ];
    }

    private function safeguardingOverviewStats(int $nurseryId): array
    {
        $children = Child::where('nursery_id', $nurseryId)->get();

        return [
            $this->stat('Incidents', IncidentReport::where('nursery_id', $nurseryId)->count(), 'All recorded incident reports'),
            $this->stat('Last 30 days', IncidentReport::where('nursery_id', $nurseryId)->where('created_at', '>=', now()->subDays(30)->startOfDay())->count(), 'Recent incident records'),
            $this->stat('Medical alerts', $children->filter(fn (Child $child) => count($child->medicalAlertSummary()) > 0)->count(), 'Child welfare alerts'),
            $this->stat('Staff', User::where('nursery_id', $nurseryId)->where('role', 'staff')->count(), 'Suitability records'),
        ];
    }

    private function healthSafetyOverviewStats(int $nurseryId): array
    {
        $children = Child::where('nursery_id', $nurseryId)->get();

        return [
            $this->stat('Risk items', RiskAssessmentItem::where('nursery_id', $nurseryId)->where('is_active', true)->count(), 'Active assessment items'),
            $this->stat('This week', RiskAssessmentCheck::where('nursery_id', $nurseryId)->whereDate('week_start_date', now()->startOfWeek()->toDateString())->count(), 'Risk check records'),
            $this->stat('Medical alerts', $children->filter(fn (Child $child) => count($child->medicalAlertSummary()) > 0)->count(), 'Child health alerts'),
            $this->stat('Last 30 days', IncidentReport::where('nursery_id', $nurseryId)->where('created_at', '>=', now()->subDays(30)->startOfDay())->count(), 'Recent incidents'),
        ];
    }

    private function stat(string $label, mixed $value, string $hint): array
    {
        return [
            'label' => $label,
            'value' => $value,
            'hint' => $hint,
        ];
    }

    private function mobileLink(string $label, string $description, string $targetType, string $target): array
    {
        return [
            'label' => $label,
            'description' => $description,
            'target_type' => $targetType,
            'target' => $target,
        ];
    }

    private function normalizeMobilePageKey(string $page): string
    {
        $key = str($page)->trim()->lower()->replace(['_', ' '], '-')->replaceMatches('/-+/', '-')->toString();

        return [
            'print-templates' => 'print-customisation',
            'inspection-dashboard' => 'inspection-readiness-dashboard',
            'ofsted-checklist' => 'checklist',
            'safer-sleep' => 'safer-sleep-checklist',
            'sleep-checklist' => 'safer-sleep-checklist',
            'ofsted-policies' => 'policies',
            'parent-feedback' => 'ofsted-parent-feedback',
            'staff-activity' => 'staff-reports',
            'staff-activity-report' => 'staff-reports',
            'child-logs-report' => 'child-reports',
            'risk-compliance-report' => 'risk-compliance',
            'outing-risk-assessment' => 'outing-risk-assessments',
        ][$key] ?? $key;
    }

    private function mobilePageDefinitions(): array
    {
        return [
            'child-logs' => $this->mobilePage('Children Logs', 'Daily child records, observations, care notes, and activity history from the website reports area.', 'children', [
                $this->mobilePageItem('Attendance records', 'Sign in and sign out records grouped by child.', 'attendance', 'logs', 'attendance'),
                $this->mobilePageItem('Care logs', 'Meals, nappies, sleeps, bottles, and daily care updates.', 'meals-intake', 'info', 'meals-intake'),
                $this->mobilePageItem('Learning evidence', 'Observations and portfolio evidence for each child.', 'observations', 'logs', 'observations'),
            ]),
            'meals-intake' => $this->mobilePage('Menu (Meals & Intake)', 'Meals, bottles, cups, nursing, pumping, and food intake records from the website menu.', 'meals', [
                $this->mobilePageItem('Bottles', 'Bottle and milk intake records.', 'bottle', 'logs', 'bottles'),
                $this->mobilePageItem('Solids', 'Solid food intake records.', 'solid', 'logs', 'solids'),
                $this->mobilePageItem('Cups', 'Cup and drink records.', 'cup', 'logs', 'cups'),
                $this->mobilePageItem('Nursing and pumping', 'Nursing and pumping records for infants.', 'nursing', 'logs', 'nursings'),
            ]),
            'staff-sign-in-out' => $this->mobilePage('Staff Sign In / Out', 'Daily staff attendance register and sign in/out history.', 'staff', [
                $this->mobilePageItem('Current sessions', 'Review staff currently signed in today.', 'staff'),
                $this->mobilePageItem('Attendance history', 'Website staff attendance records by member.', 'attendance'),
                $this->mobilePageItem('Staff profiles', 'Open staff and room assignments.', 'staff', 'native', 'staff'),
            ]),
            'staff-key-children' => $this->mobilePage('Key Children', 'Room-linked child access and staff key-child responsibilities.', 'children', [
                $this->mobilePageItem('Room assignments', 'Use the children list to check room placement.', 'children', 'native', 'children'),
                $this->mobilePageItem('Staff profiles', 'Review staff records and room links.', 'staff', 'native', 'staff'),
            ]),
            'weekly-child-photo' => $this->mobilePage('Weekly Child Photo', 'Website tool for weekly child photo PDFs and parent-friendly exports.', 'photo', [
                $this->mobilePageItem('List of children', 'Select children and room information.', 'children', 'native', 'children'),
                $this->mobilePageItem('Photos', 'Review uploaded child photos.', 'photo', 'logs', 'photos'),
            ]),
            'curriculum-areas' => $this->mobilePage('7 Areas of Learning', 'EYFS prime and specific learning areas used by the curriculum section.', 'curriculum', [
                $this->mobilePageItem('Prime areas', 'Communication, physical development, and personal social development.', 'curriculum'),
                $this->mobilePageItem('Specific areas', 'Literacy, maths, understanding the world, and expressive arts.', 'curriculum'),
                $this->mobilePageItem('Observations', 'Link observations to learning evidence.', 'observations', 'logs', 'observations'),
            ]),
            'termly-tracking' => $this->mobilePage('Termly Tracking', 'Term review checklist and evidence progress for child development tracking.', 'tracking', [
                $this->mobilePageItem('Learning evidence', 'Review evidence linked to children.', 'tracking', 'info', 'learning-evidence'),
                $this->mobilePageItem('Observations', 'Open observation records.', 'observations', 'logs', 'observations'),
            ]),
            'termly-reminders' => $this->mobilePage('Termly Reminders', 'Funding code, booking period, and 27 month reminder checks.', 'tracking', [
                $this->mobilePageItem('Funding codes', 'Review child funding code records.', 'finance', 'info', 'finance-funding-codes'),
                $this->mobilePageItem('27 Month Check', 'Open the 27 month check page.', 'tracking', 'info', '27-month-check'),
            ]),
            '27-month-check' => $this->mobilePage('27 Month Check', 'Parent-inclusive review for the 27 to 35 month window.', 'tracking', [
                $this->mobilePageItem('Child profiles', 'Check dates of birth and room assignments.', 'children', 'native', 'children'),
                $this->mobilePageItem('Learning evidence', 'Review observations and evidence.', 'observations', 'logs', 'observations'),
            ]),
            'learning-evidence' => $this->mobilePage('Learning Evidence', 'Observations, portfolio evidence, and curriculum links.', 'tracking', [
                $this->mobilePageItem('Observations', 'Open observation records.', 'observations', 'logs', 'observations'),
                $this->mobilePageItem('Curriculum folders', 'Open curriculum folders.', 'lesson-plans', 'native', 'lesson_plans'),
            ]),
            'policies' => $this->mobilePage('Policies', 'Policy and procedure evidence from the compliance and Ofsted Ready website pages.', 'documents', [
                $this->mobilePageItem('Policy review dates', 'Track policy review cadence.', 'documents', 'info', 'policy-review-dates'),
                $this->mobilePageItem('Evidence folder', 'Open linked inspection evidence.', 'documents', 'info', 'evidence-folder'),
            ]),
            'fire-drills' => $this->mobilePage('Fire Drills', 'Fire drill evidence and follow-up actions.', 'compliance', [
                $this->mobilePageItem('Fire plan', 'Emergency evacuation plan and register process.', 'compliance', 'info', 'fire-plan'),
                $this->mobilePageItem('Risk assessments', 'Daily and weekly risk checks.', 'risk-assessment', 'native', 'risk_assessment'),
            ]),
            'fire-plan' => $this->mobilePage('Fire Plan', 'Emergency evacuation plan and register process.', 'compliance', [
                $this->mobilePageItem('Fire drills', 'Fire drill evidence and follow-up actions.', 'compliance', 'info', 'fire-drills'),
                $this->mobilePageItem('Attendance', 'Use registers during emergency checks.', 'attendance', 'logs', 'attendance'),
            ]),
            'safeguarding' => $this->mobilePage('Safeguarding', 'Safeguarding overview, incident evidence, medical alerts, required documents, and parent communication.', 'safeguarding', [
                $this->mobilePageItem('Incident Reports', 'Incident report review and export.', 'incident-report', 'logs', 'incident-reports'),
                $this->mobilePageItem('Child Medical & Health', 'Medical alerts and health notes.', 'health', 'child_records', 'medical'),
                $this->mobilePageItem('Required ID & Documents', 'Child ID and document checks.', 'documents', 'child_records', 'required-id'),
            ]),
            'health-safety' => $this->mobilePage('Health & Safety', 'Risk checks, fire safety, medical alerts, incidents, and reports.', 'health-safety', [
                $this->mobilePageItem('Risk Assessments', 'Daily and weekly risk checks.', 'risk-assessment', 'native', 'risk_assessment'),
                $this->mobilePageItem('Medical Events', 'Health events, medicines, vaccines, and visits.', 'medical-events', 'info', 'medical-events'),
                $this->mobilePageItem('Incident Reports', 'Incident evidence and filters.', 'incident-report', 'logs', 'incident-reports'),
            ]),
            'inspection-readiness-dashboard' => $this->mobilePage('Inspection Readiness Dashboard', 'Main inspection readiness dashboard for Ofsted evidence areas.', 'ofsted-ready', [
                $this->mobilePageItem('Missing Documents', 'Child document gaps and required uploads.', 'documents', 'info', 'missing-documents'),
                $this->mobilePageItem('Expiring Certificates', 'Staff DBS and training expiry checks.', 'staff', 'info', 'expiring-certificates'),
                $this->mobilePageItem('Action List', 'Inspection readiness action list.', 'ofsted-ready', 'info', 'action-list'),
            ]),
            'missing-documents' => $this->mobilePage('Missing Documents', 'Child document gaps and required uploads.', 'documents', [
                $this->mobilePageItem('Documents', 'Open child document status.', 'documents', 'child_records', 'documents'),
                $this->mobilePageItem('Required ID', 'Open required ID status.', 'documents', 'child_records', 'required-id'),
            ]),
            'expiring-certificates' => $this->mobilePage('Expiring Certificates', 'Staff DBS and training expiry checks.', 'staff', [
                $this->mobilePageItem('Staff profiles', 'Review staff records.', 'staff', 'native', 'staff'),
                $this->mobilePageItem('Staff reports', 'Open staff report summary.', 'staff', 'info', 'staff-reports'),
            ]),
            'policy-review-dates' => $this->mobilePage('Policy Review Dates', 'Policy review cadence and evidence.', 'documents', [
                $this->mobilePageItem('Policies', 'Open policy evidence area.', 'documents', 'info', 'policies'),
                $this->mobilePageItem('Evidence folder', 'Linked inspection evidence.', 'documents', 'info', 'evidence-folder'),
            ]),
            'evidence-folder' => $this->mobilePage('Evidence Folder', 'Linked inspection evidence areas.', 'documents', [
                $this->mobilePageItem('Inspection dashboard', 'Review Ofsted readiness.', 'ofsted-ready', 'info', 'inspection-readiness-dashboard'),
                $this->mobilePageItem('Checklist', 'Inspection preparation checklist.', 'ofsted-ready', 'info', 'checklist'),
            ]),
            'ofsted-parent-feedback' => $this->mobilePage('Ofsted Parent Feedback', 'Parent feedback and communication evidence.', 'message', [
                $this->mobilePageItem('Parent communication', 'Communication summary report.', 'message', 'info', 'parent-communication'),
                $this->mobilePageItem('Messages', 'Daily communication records.', 'message', 'logs', 'diaries'),
            ]),
            'action-list' => $this->mobilePage('Action List', 'Inspection readiness action list.', 'ofsted-ready', [
                $this->mobilePageItem('Inspection dashboard', 'Main readiness dashboard.', 'ofsted-ready', 'info', 'inspection-readiness-dashboard'),
                $this->mobilePageItem('Checklist', 'Inspection preparation checklist.', 'ofsted-ready', 'info', 'checklist'),
            ]),
            'checklist' => $this->mobilePage('Checklist', 'Inspection preparation checklist.', 'ofsted-ready', [
                $this->mobilePageItem('Evidence folder', 'Open linked evidence areas.', 'documents', 'info', 'evidence-folder'),
                $this->mobilePageItem('Action List', 'Open action list.', 'ofsted-ready', 'info', 'action-list'),
                $this->mobilePageItem('Safer Sleep Checklist', 'EYFS 2026 safer sleep preparation checks.', 'sleep', 'info', 'safer-sleep-checklist'),
            ]),
            'safer-sleep-checklist' => $this->mobilePage('Safer Sleep Checklist', 'EYFS 2026 safer sleep preparation checks for sleep spaces, bedding, temperature, supervision, and baby sleep practice.', 'sleep', [
                $this->mobilePageItem('Sleep records', 'Review sleep logs and sleep reports.', 'sleep', 'logs', 'sleeps'),
                $this->mobilePageItem('Risk assessments', 'Open daily and weekly health and safety checks.', 'risk-assessment', 'native', 'risk_assessment'),
                $this->mobilePageItem('Ofsted checklist', 'Return to inspection preparation checklist.', 'ofsted-ready', 'info', 'checklist'),
            ]),
            'outing-register' => $this->mobilePage('Outing Register', 'Room-by-room outing register preparation.', 'outings', [
                $this->mobilePageItem('Child profiles', 'Review children before outings.', 'children', 'native', 'children'),
                $this->mobilePageItem('Outing cards', 'Child contacts and medical alerts.', 'outings', 'info', 'outing-cards'),
            ]),
            'outing-cards' => $this->mobilePage('Outing Cards', 'Child contacts, medical alerts, and outing readiness.', 'outings', [
                $this->mobilePageItem('Medical', 'Open child medical records.', 'health', 'child_records', 'medical'),
                $this->mobilePageItem('Required ID', 'Open child required ID records.', 'documents', 'child_records', 'required-id'),
            ]),
            'outing-risk-assessments' => $this->mobilePage('Outing Risk Assessments', 'Outing-specific risk assessment evidence.', 'risk-assessment', [
                $this->mobilePageItem('Risk Assessments', 'Open risk assessment checks.', 'risk-assessment', 'native', 'risk_assessment'),
                $this->mobilePageItem('Outing checklist', 'Step-by-step preparation checklist.', 'outings', 'info', 'outing-checklist'),
            ]),
            'outing-checklist' => $this->mobilePage('Outing Checklist', 'Step-by-step outing preparation checklist.', 'outings', [
                $this->mobilePageItem('Outing register', 'Prepare the outing register.', 'outings', 'info', 'outing-register'),
                $this->mobilePageItem('Outing risk assessments', 'Review outing risk checks.', 'risk-assessment', 'info', 'outing-risk-assessments'),
            ]),
            'export-stock-report' => $this->mobilePage('Export Stock Report', 'Export the current stock list as CSV or PDF from the website.', 'stock', [
                $this->mobilePageItem('Stock list', 'Open current stock list.', 'stock', 'native', 'low_stock'),
                $this->mobilePageItem('Orders', 'Review sent low stock lists.', 'stock', 'native', 'low_stock'),
            ]),
            'finance-funding-codes' => $this->mobilePage('Finance Funding Codes', 'Finance view of child funding code checks.', 'finance', [
                $this->mobilePageItem('Funding Codes', 'Open child funding code records.', 'finance', 'child_records', 'funding-codes'),
                $this->mobilePageItem('Child profiles', 'Review child profile details.', 'children', 'native', 'children'),
            ]),
            'child-reports' => $this->mobilePage('Child Reports', 'Export child activity evidence and child log summaries.', 'reports', [
                $this->mobilePageItem('Children Logs', 'Open child log report area.', 'children', 'info', 'child-logs'),
                $this->mobilePageItem('Observations', 'Open observation records.', 'observations', 'logs', 'observations'),
            ]),
            'staff-reports' => $this->mobilePage('Staff Reports', 'Staff activity and action log reports.', 'reports', [
                $this->mobilePageItem('Staff profiles', 'Open staff profiles.', 'staff', 'native', 'staff'),
                $this->mobilePageItem('Sign In / Out', 'Open staff attendance page.', 'staff', 'info', 'staff-sign-in-out'),
            ]),
            'medical-events' => $this->mobilePage('Medical Events', 'Medication, vaccines, health events, temperatures, and doctor visits.', 'health', [
                $this->mobilePageItem('Medicines', 'Open medicine records.', 'medicine', 'logs', 'medicines'),
                $this->mobilePageItem('Vaccines', 'Open vaccine records.', 'vaccine', 'logs', 'vaccines'),
                $this->mobilePageItem('Health', 'Open health records.', 'health', 'logs', 'healths'),
            ]),
            'risk-compliance' => $this->mobilePage('Risk Compliance Report', 'Risk assessment compliance report and exports.', 'risk-assessment', [
                $this->mobilePageItem('Risk Assessments', 'Open risk assessment checks.', 'risk-assessment', 'native', 'risk_assessment'),
                $this->mobilePageItem('Health & Safety', 'Open health and safety overview.', 'health-safety', 'info', 'health-safety'),
            ]),
            'parent-communication' => $this->mobilePage('Parent Communication', 'Parent communication summary and feedback evidence.', 'message', [
                $this->mobilePageItem('Messages', 'Open daily communication records.', 'message', 'logs', 'diaries'),
                $this->mobilePageItem('Ofsted Parent Feedback', 'Open parent feedback evidence.', 'message', 'info', 'ofsted-parent-feedback'),
            ]),
            'billing' => $this->mobilePage('Billing', 'Nursery billing subscription and checkout details.', 'finance', [
                $this->mobilePageItem('Finance Overview', 'Open finance summary.', 'finance', 'native', 'finance'),
                $this->mobilePageItem('Invoices', 'Review payment invoices.', 'finance', 'info', 'invoices'),
            ]),
            'parent-payments' => $this->mobilePage('Parent Payments', 'Payment history and parent payment records.', 'finance', [
                $this->mobilePageItem('Finance Overview', 'Open finance summary.', 'finance', 'native', 'finance'),
                $this->mobilePageItem('Invoices', 'Review invoice records.', 'finance', 'info', 'invoices'),
            ]),
            'invoices' => $this->mobilePage('Invoices', 'Invoice list and payment receipts.', 'finance', [
                $this->mobilePageItem('Finance Overview', 'Open finance summary.', 'finance', 'native', 'finance'),
                $this->mobilePageItem('Parent Payments', 'Review parent payments.', 'finance', 'info', 'parent-payments'),
            ]),
            'nursery-setup' => $this->mobilePage('Nursery Setup', 'Nursery setup and configuration from the website settings menu.', 'settings', [
                $this->mobilePageItem('Rooms', 'Create and manage rooms.', 'rooms', 'native', 'rooms'),
                $this->mobilePageItem('Customize Labels', 'Change labels used in the app.', 'settings', 'info', 'customize-labels'),
            ]),
            'customize-home' => $this->mobilePage('Customize Home', 'Dashboard quick action visibility and ordering.', 'settings', [
                $this->mobilePageItem('Quick actions', 'Configure the website dashboard action list.', 'settings'),
                $this->mobilePageItem('Rooms', 'Copy customization across rooms.', 'rooms', 'native', 'rooms'),
            ]),
            'customize-labels' => $this->mobilePage('Customize Labels', 'Change labels used across care, meals, health, and learning forms.', 'settings', [
                $this->mobilePageItem('Bottle labels', 'Customize bottle and meal choices.', 'bottle'),
                $this->mobilePageItem('Activity labels', 'Customize activities, mood, health, and behavior labels.', 'activity'),
            ]),
            'print-customisation' => $this->mobilePage('Print Templates', 'Choose printable staff and child fields from the website reports area.', 'documents', [
                $this->mobilePageItem('Child fields', 'Choose child details for printed reports.', 'children'),
                $this->mobilePageItem('Staff fields', 'Choose staff details for printed reports.', 'staff'),
                $this->mobilePageItem('Reports', 'Open reports dashboard.', 'reports', 'section', 'reports'),
            ]),
        ];
    }

    private function mobilePage(string $title, string $subtitle, string $icon, array $items = [], array $actions = []): array
    {
        return [
            'title' => $title,
            'subtitle' => $subtitle,
            'icon' => $icon,
            'items' => $items,
            'actions' => $actions,
        ];
    }

    private function mobilePageItem(string $title, string $subtitle, string $icon, ?string $targetType = null, ?string $target = null): array
    {
        return array_filter([
            'title' => $title,
            'subtitle' => $subtitle,
            'icon' => $icon,
            'target_type' => $targetType,
            'target' => $target,
        ], fn ($value) => $value !== null && $value !== '');
    }

    private function fallbackMobilePageDefinition(string $key, string $label, string $description): array
    {
        return $this->mobilePage(
            $label !== '' ? $label : str($key)->replace('-', ' ')->title()->toString(),
            $description !== '' ? $description : 'Website page summary from NurseryFlow.',
            $key,
            [
                $this->mobilePageItem('Website page', 'This page is available from the NurseryFlow website menu.', $key),
                $this->mobilePageItem('Mobile access', 'A mobile summary is shown here while full website tools remain available on the web dashboard.', 'info'),
            ]
        );
    }

    private function mobilePageStats(string $key, int $nurseryId): array
    {
        return match ($key) {
            'staff-sign-in-out', 'staff-reports', 'expiring-certificates' => [
                $this->stat('Staff', User::where('nursery_id', $nurseryId)->where('role', 'staff')->count(), 'Staff records'),
                $this->stat('Signed in', StaffAttendanceSession::where('nursery_id', $nurseryId)->whereDate('session_date', now()->toDateString())->whereNotNull('checked_in_at')->whereNull('checked_out_at')->count(), 'Open sessions today'),
            ],
            'missing-documents', 'finance-funding-codes', '27-month-check', 'child-reports', 'child-logs' => [
                $this->stat('Children', Child::where('nursery_id', $nurseryId)->count(), 'Child profiles'),
                $this->stat('Rooms', Room::where('nursery_id', $nurseryId)->count(), 'Rooms'),
            ],
            'medical-events', 'safeguarding', 'health-safety' => [
                $this->stat('Medical alerts', Child::where('nursery_id', $nurseryId)->get()->filter(fn (Child $child) => count($child->medicalAlertSummary()) > 0)->count(), 'Child health alerts'),
                $this->stat('Incidents', IncidentReport::where('nursery_id', $nurseryId)->count(), 'Incident records'),
            ],
            'risk-compliance', 'outing-risk-assessments', 'fire-drills', 'fire-plan' => [
                $this->stat('Risk items', RiskAssessmentItem::where('nursery_id', $nurseryId)->where('is_active', true)->count(), 'Active checks'),
                $this->stat('This week', RiskAssessmentCheck::where('nursery_id', $nurseryId)->whereDate('week_start_date', now()->startOfWeek()->toDateString())->count(), 'Risk checks'),
            ],
            'billing', 'parent-payments', 'invoices' => [
                $this->stat('Payments', Payment::where('nursery_id', $nurseryId)->count(), 'Payment records'),
                $this->stat('Completed', Payment::where('nursery_id', $nurseryId)->where('status', 'completed')->count(), 'Completed payments'),
            ],
            'export-stock-report' => [
                $this->stat('Saved items', LowStockCatalogItem::where('nursery_id', $nurseryId)->count(), 'Inventory catalog'),
                $this->stat('Orders', LowStockList::where('nursery_id', $nurseryId)->where('status', 'sent')->count(), 'Sent lists'),
            ],
            default => [],
        };
    }

    private function quickActionPayload(?int $nurseryId = null, ?int $userId = null, ?int $roomId = null): array
    {
        $actions = [
            ['source_key' => 'sign', 'key' => 'sign-in', 'label' => 'Sign In', 'module' => 'attendance', 'preset' => ['sign_type' => 'sign_in'], 'icon' => 'sign-in'],
            ['source_key' => 'sign', 'key' => 'sign-out', 'label' => 'Sign Out', 'module' => 'attendance', 'preset' => ['sign_type' => 'sign_out'], 'icon' => 'sign-out'],
            ['source_key' => 'message', 'key' => 'message', 'label' => 'Message', 'module' => 'diaries', 'preset' => [], 'icon' => 'message'],
            ['source_key' => 'medicine_reminder', 'key' => 'medicine_reminder', 'label' => 'Reminder', 'module' => 'medicines', 'preset' => [], 'icon' => 'reminder'],
            ['source_key' => 'bottle', 'key' => 'bottle', 'label' => 'Bottle', 'module' => 'bottles', 'preset' => [], 'icon' => 'bottle'],
            ['source_key' => 'diaper', 'key' => 'diaper', 'label' => 'Diaper', 'module' => 'diapers', 'preset' => [], 'icon' => 'diaper'],
            ['source_key' => 'sleep', 'key' => 'sleep', 'label' => 'Sleep', 'module' => 'sleeps', 'preset' => [], 'icon' => 'sleep'],
            ['source_key' => 'activity', 'key' => 'activity', 'label' => 'Activity', 'module' => 'activities', 'preset' => [], 'icon' => 'activity'],
            ['source_key' => 'photo', 'key' => 'photo', 'label' => 'Upload photo', 'module' => 'photos', 'preset' => [], 'icon' => 'photo'],
            ['source_key' => 'diary', 'key' => 'diary', 'label' => 'Diary', 'module' => 'diaries', 'preset' => [], 'icon' => 'diary'],
            ['source_key' => 'solid', 'key' => 'solid', 'label' => 'Solid', 'module' => 'solids', 'preset' => [], 'icon' => 'solid'],
            ['source_key' => 'potty', 'key' => 'potty', 'label' => 'Potty', 'module' => 'potties', 'preset' => [], 'icon' => 'potty'],
            ['source_key' => 'cup', 'key' => 'cup', 'label' => 'Cup', 'module' => 'cups', 'preset' => [], 'icon' => 'cup'],
            ['source_key' => 'health', 'key' => 'health', 'label' => 'Health', 'module' => 'healths', 'preset' => [], 'icon' => 'health'],
            ['source_key' => 'temperature', 'key' => 'temperature', 'label' => 'Temperature', 'module' => 'temperatures', 'preset' => [], 'icon' => 'temperature'],
            ['source_key' => 'medicine', 'key' => 'medicine', 'label' => 'Medicine', 'module' => 'medicines', 'preset' => [], 'icon' => 'medicine'],
            ['source_key' => 'vaccine', 'key' => 'vaccine', 'label' => 'Vaccine', 'module' => 'vaccines', 'preset' => [], 'icon' => 'vaccine'],
            ['source_key' => 'doctor_visit', 'key' => 'doctor_visit', 'label' => 'Doctor Visit', 'module' => 'doctor-visits', 'preset' => [], 'icon' => 'doctor-visit'],
            ['source_key' => 'height', 'key' => 'height', 'label' => 'Height', 'module' => 'heights', 'preset' => [], 'icon' => 'height'],
            ['source_key' => 'weight', 'key' => 'weight', 'label' => 'Weight', 'module' => 'weights', 'preset' => [], 'icon' => 'weight'],
            ['source_key' => 'head_size', 'key' => 'head_size', 'label' => 'Head Size', 'module' => 'head-sizes', 'preset' => [], 'icon' => 'head-size'],
            ['source_key' => 'teething', 'key' => 'teething', 'label' => 'Teething', 'module' => 'teethings', 'preset' => [], 'icon' => 'teething'],
            ['source_key' => 'mood', 'key' => 'mood', 'label' => 'Mood', 'module' => 'moods', 'preset' => [], 'icon' => 'mood'],
            ['source_key' => 'milestone', 'key' => 'milestone', 'label' => 'Milestone', 'module' => 'milestones', 'preset' => [], 'icon' => 'milestone'],
            ['source_key' => 'document', 'key' => 'document', 'label' => 'Document', 'module' => 'documents', 'preset' => [], 'icon' => 'document'],
            ['source_key' => 'incident_report', 'key' => 'incident_report', 'label' => 'Incident Report', 'module' => 'incident-reports', 'preset' => [], 'icon' => 'incident-report'],
            ['source_key' => 'need', 'key' => 'need', 'label' => 'Need', 'module' => 'needs', 'preset' => [], 'icon' => 'need'],
            ['source_key' => 'behavior', 'key' => 'behavior', 'label' => 'Behavior', 'module' => 'behaviors', 'preset' => [], 'icon' => 'behavior'],
            ['source_key' => 'lesson', 'key' => 'lesson', 'label' => 'Lesson', 'module' => 'lessons', 'preset' => [], 'icon' => 'lesson'],
            ['source_key' => 'observation', 'key' => 'observation', 'label' => 'Observation', 'module' => 'observations', 'preset' => [], 'icon' => 'observation'],
            ['source_key' => 'name_to_face', 'key' => 'name_to_face', 'label' => 'Name to face', 'module' => 'name-to-faces', 'preset' => [], 'icon' => 'name-to-face'],
            ['source_key' => 'nursing', 'key' => 'nursing', 'label' => 'Nursing', 'module' => 'nursings', 'preset' => [], 'icon' => 'nursing'],
            ['source_key' => 'pumping', 'key' => 'pumping', 'label' => 'Pumping', 'module' => 'pumpings', 'preset' => [], 'icon' => 'pumping'],
            ['source_key' => 'bath', 'key' => 'bath', 'label' => 'Bath', 'module' => 'baths', 'preset' => [], 'icon' => 'bath'],
        ];
        foreach ($actions as $index => &$action) {
            $action['_position'] = $index;
        }
        unset($action);

        $customization = null;
        if ($nurseryId && $userId) {
            $customization = HomeCustomization::where('nursery_id', $nurseryId)
                ->where('user_id', $userId)
                ->when($roomId, fn ($query) => $query->where('room_id', $roomId), fn ($query) => $query->whereNull('room_id'))
                ->first();
        }

        $enabled = $customization?->enabled_actions;
        if (is_array($enabled) && !empty($enabled)) {
            $actions = array_values(array_filter($actions, fn (array $action) => in_array($action['source_key'], $enabled, true)));
        }

        $order = $customization?->action_order;
        if (is_array($order) && !empty($order)) {
            $positions = array_flip($order);
            usort($actions, function (array $left, array $right) use ($positions) {
                $leftPosition = $positions[$left['source_key']] ?? PHP_INT_MAX;
                $rightPosition = $positions[$right['source_key']] ?? PHP_INT_MAX;

                return ($leftPosition <=> $rightPosition) ?: ($left['_position'] <=> $right['_position']);
            });
        }

        return array_map(function (array $action) {
            unset($action['source_key']);
            unset($action['_position']);

            return $action;
        }, $actions);
    }

    private function ofstedReadyOverviewStats(int $nurseryId): array
    {
        $children = Child::with('requiredItems.files')->where('nursery_id', $nurseryId)->get();
        $staff = User::where('nursery_id', $nurseryId)->where('role', 'staff')->get();
        $expiryLimit = now()->addDays(45)->endOfDay();
        $childrenWithUploads = $children->filter(fn (Child $child) => $child->requiredItems->contains(fn ($item) => filled($item->file_path) || $item->files->isNotEmpty()))->count();
        $staffExpiring = $staff->filter(fn (User $member) => ($member->dbs_expiry_date && $member->dbs_expiry_date->lte($expiryLimit)) || ($member->training_certificate_expiry_date && $member->training_certificate_expiry_date->lte($expiryLimit)))->count();

        return [
            $this->stat('Child files', $childrenWithUploads . ' / ' . $children->count(), 'Document coverage'),
            $this->stat('Staff reminders', $staffExpiring, 'DBS/training due soon'),
            $this->stat('Risk items', RiskAssessmentItem::where('nursery_id', $nurseryId)->where('is_active', true)->count(), 'Active checks'),
            $this->stat('Incidents', IncidentReport::where('nursery_id', $nurseryId)->count(), 'Recorded incidents'),
        ];
    }

    private function outingsOverviewStats(int $nurseryId): array
    {
        return [
            $this->stat('Children', Child::where('nursery_id', $nurseryId)->count(), 'Possible attendees'),
            $this->stat('Rooms', Room::where('nursery_id', $nurseryId)->count(), 'Register groups'),
            $this->stat('Risk items', $this->outingRiskItemsCount($nurseryId), 'Outing-related checks'),
            $this->stat('Checklist', 6, 'Preparation steps'),
        ];
    }

    private function reportsOverviewStats(int $nurseryId): array
    {
        $today = now()->toDateString();

        return [
            $this->stat('Attendance today', Sign::where('nursery_id', $nurseryId)->whereDate('signed_at', $today)->count(), 'Sign records'),
            $this->stat('Incidents', IncidentReport::where('nursery_id', $nurseryId)->count(), 'Incident reports'),
            $this->stat('Child logs', Observation::where('nursery_id', $nurseryId)->count() + Diary::where('nursery_id', $nurseryId)->count(), 'Evidence records'),
            $this->stat('Staff activity', StaffActionLog::where('nursery_id', $nurseryId)->count(), 'Action log rows'),
        ];
    }

    private function outingRiskItemsCount(int $nurseryId): int
    {
        return RiskAssessmentItem::query()
            ->where('nursery_id', $nurseryId)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->where('title', 'like', '%outing%')
                    ->orWhere('title', 'like', '%trip%')
                    ->orWhere('title', 'like', '%walk%')
                    ->orWhere('area', 'like', '%outing%')
                    ->orWhere('area', 'like', '%trip%')
                    ->orWhere('area', 'like', '%walk%');
            })
            ->count();
    }

    private function childRecordSectionMeta(string $section): array
    {
        return match ($section) {
            'all-about-me' => [
                'title' => 'All About Me',
                'subtitle' => 'Getting to know your child records, parent insight, routines, likes, dislikes, and support notes.',
            ],
            'contracts' => [
                'title' => 'Contracts',
                'subtitle' => 'Contract-related profile checks: parent permissions, booking pattern, collection permission, and documents.',
            ],
            'consent-permissions' => [
                'title' => 'Consent And Permissions',
                'subtitle' => 'Parent permissions for outings, photos, observation sharing, first aid, medication, sunscreen, creams, and food tasting.',
            ],
            'medical' => [
                'title' => 'Medical',
                'subtitle' => 'Medical and health records, immunisation uploads, allergies, conditions, medication, and profile alerts.',
            ],
            'documents' => [
                'title' => 'Documents',
                'subtitle' => 'Uploaded child files and required supporting documents.',
            ],
            'required-id' => [
                'title' => 'Required ID',
                'subtitle' => 'Identity checks and primary required upload status.',
            ],
            'funding-codes' => [
                'title' => 'Funding Codes',
                'subtitle' => 'Child funding code records and booking-period checks for termly reminders.',
            ],
            'learning-journey' => [
                'title' => 'Learning Journey',
                'subtitle' => 'Observation and evidence coverage for each child profile.',
            ],
            default => abort(404),
        };
    }

    private function childRecordRow(Child $child, string $section): array
    {
        return match ($section) {
            'all-about-me' => $this->allAboutMeRow($child),
            'contracts' => $this->contractsRow($child),
            'consent-permissions' => $this->consentPermissionsRow($child),
            'medical' => $this->medicalRow($child),
            'documents' => $this->documentsRow($child),
            'required-id' => $this->requiredIdRow($child),
            'funding-codes' => $this->fundingCodesRow($child),
            'learning-journey' => $this->learningJourneyRow($child),
            default => abort(404),
        };
    }

    private function childRecordPayload(Child $child, string $status, bool $needsReview, array $details, array $actions): array
    {
        return [
            'child' => $this->childPayload($child),
            'status' => $status,
            'needs_review' => $needsReview,
            'details' => $details,
            'actions' => $actions,
        ];
    }

    private function allAboutMeRow(Child $child): array
    {
        $completedFields = $this->filledProfileValues($child->getting_to_know ?? [])->count();
        $hasParentDetails = $this->filledProfileValues($child->parent_guardian_details ?? [])->isNotEmpty()
            || filled($child->parent_name)
            || filled($child->parent_email)
            || filled($child->parent_phone);

        return $this->childRecordPayload($child, $completedFields > 0 ? 'Started' : 'Missing', $completedFields === 0, [
            'Completed fields: ' . $completedFields,
            'Parent details: ' . ($hasParentDetails ? 'Available' : 'Missing'),
            'Toilet trained: ' . ($child->child_toilet_trained === null ? 'Not set' : ($child->child_toilet_trained ? 'Yes' : 'No')),
        ], ['Open All About Me', 'About Child']);
    }

    private function contractsRow(Child $child): array
    {
        $bookingTypes = collect([
            $child->booking_full_day ? 'Full day' : null,
            $child->booking_morning ? 'Morning' : null,
            $child->booking_afternoon ? 'Afternoon' : null,
        ])->filter()->values();
        $hasPermission = filled($child->collection_name) || filled($child->parent_name) || (bool) $child->parent_is_emergency_contact;
        $hasBooking = $bookingTypes->isNotEmpty() || $child->booking_period_from || $child->booking_period_to;

        return $this->childRecordPayload($child, $hasBooking || $hasPermission ? 'In profile' : 'Review', !($hasBooking || $hasPermission), [
            'Booking: ' . ($bookingTypes->isNotEmpty() ? $bookingTypes->join(', ') : 'Not set'),
            'Collection permission: ' . ($hasPermission ? 'Recorded' : 'Missing'),
            'Parent app edit: ' . ($child->allow_parent_edit ? 'Allowed' : 'Off'),
            'Parent form: ' . ($child->parent_form_submitted_at ? 'Submitted ' . $child->parent_form_submitted_at->format('d M Y') : ($child->allow_parent_edit ? 'Submission pending' : 'Off')),
        ], ['About Child', 'Required Documents']);
    }

    private function consentPermissionsRow(Child $child): array
    {
        $permissions = $child->consent_permissions ?? [];
        $recorded = $this->consentPermissionCount($child);
        $total = count($this->consentPermissionKeys());
        $signedBy = trim((string) data_get($permissions, 'signed_by', ''));
        $signedAt = trim((string) data_get($permissions, 'signed_at', ''));
        $isReady = $recorded > 0 && $signedBy !== '';

        return $this->childRecordPayload($child, $isReady ? 'Ready' : ($recorded > 0 ? 'Unsigned' : 'Missing'), !$isReady, [
            'Permissions ticked: ' . $recorded . ' / ' . $total,
            'Signed by: ' . ($signedBy !== '' ? $signedBy : 'Missing'),
            'Signed date: ' . ($signedAt !== '' ? $signedAt : 'Not set'),
            'Parent form: ' . ($child->parent_form_submitted_at ? 'Submitted ' . $child->parent_form_submitted_at->format('d M Y') : ($child->allow_parent_edit ? 'Submission pending' : 'Off')),
        ], ['About Child', 'Required Documents']);
    }

    private function medicalRow(Child $child): array
    {
        $alerts = $child->medicalAlertSummary();
        $allergies = collect($child->allergies ?? [])->filter(fn ($row) => filled($row['name'] ?? null))->count();
        $conditions = collect($child->medical_conditions ?? [])->filter(fn ($row) => filled($row['name'] ?? null))->count();
        $medications = collect($child->medications ?? [])->filter(fn ($row) => filled($row['name'] ?? null))->count();
        $hasMedicalRecord = count($alerts) > 0 || $allergies > 0 || $conditions > 0 || $medications > 0 || $child->is_immunised !== null;

        return $this->childRecordPayload($child, $hasMedicalRecord ? (count($alerts) > 0 ? 'Alert on file' : 'Recorded') : 'Missing', !$hasMedicalRecord, [
            'Alerts: ' . count($alerts),
            'Allergies: ' . $allergies,
            'Conditions: ' . $conditions,
            'Medication: ' . $medications,
        ], ['Open Medical', 'Medical Report']);
    }

    private function documentsRow(Child $child): array
    {
        $fileCount = $this->requiredFileCount($child);

        return $this->childRecordPayload($child, $fileCount > 0 ? 'Files uploaded' : 'No uploads', $fileCount === 0, [
            'Document sections: ' . $child->requiredItems->count(),
            'Uploaded files: ' . $fileCount,
            'Primary ID: ' . ($this->primaryRequiredItemHasFile($child) ? 'Uploaded' : 'Missing'),
        ], ['Open Documents', 'Ofsted Ready']);
    }

    private function requiredIdRow(Child $child): array
    {
        $primary = $child->requiredItems->firstWhere('is_primary', true);
        $hasPrimaryFile = $this->primaryRequiredItemHasFile($child);

        return $this->childRecordPayload($child, $hasPrimaryFile ? 'Recorded' : 'Missing', !$hasPrimaryFile, [
            'Primary upload: ' . ($primary ? ($hasPrimaryFile ? 'Uploaded' : 'Missing file') : 'No section'),
            'Uploaded files: ' . $this->requiredFileCount($child),
            'Document sections: ' . $child->requiredItems->count(),
        ], ['Open Required ID', 'About Child']);
    }

    private function fundingCodesRow(Child $child): array
    {
        $fundingCode = trim((string) data_get($child->about_child_details ?? [], 'funding_code', ''));
        $bookingRange = collect([
            optional($child->booking_period_from)->format('d M Y'),
            optional($child->booking_period_to)->format('d M Y'),
        ])->filter()->join(' - ');

        return $this->childRecordPayload($child, $fundingCode !== '' ? 'Code saved' : 'Missing', $fundingCode === '', [
            'Funding code: ' . ($fundingCode !== '' ? $fundingCode : 'Missing'),
            'Booking period: ' . ($bookingRange ?: 'Not set'),
        ], ['About Child']);
    }

    private function learningJourneyRow(Child $child): array
    {
        $observations = Observation::where('nursery_id', $child->nursery_id)
            ->whereHas('children', fn ($query) => $query->where('children.id', $child->id))
            ->count();

        return $this->childRecordPayload($child, $observations > 0 ? 'Evidence added' : 'No evidence', $observations === 0, [
            'Observations: ' . $observations,
            'Portfolio evidence: ' . ($observations > 0 ? 'Available' : 'Missing'),
            'Room: ' . ($child->room?->name ?? 'No room'),
        ], ['Learning Evidence', 'Observations']);
    }

    private function requiredFileCount(Child $child): int
    {
        return (int) $child->requiredItems->sum(fn ($item) => ($item->file_path ? 1 : 0) + $item->files->count());
    }

    private function primaryRequiredItemHasFile(Child $child): bool
    {
        $primary = $child->requiredItems->firstWhere('is_primary', true);

        return $primary && (filled($primary->file_path) || $primary->files->isNotEmpty());
    }

    private function consentPermissionCount(Child $child): int
    {
        $permissions = $child->consent_permissions ?? [];

        return collect($this->consentPermissionKeys())
            ->filter(fn (string $key) => !empty($permissions[$key]))
            ->count();
    }

    private function consentPermissionKeys(): array
    {
        return [
            'local_outings',
            'wider_outings_transport',
            'photos_internal',
            'photos_external',
            'observation_sharing',
            'emergency_medical_treatment',
            'first_aid',
            'medication',
            'sunscreen',
            'nappy_cream',
            'food_tasting',
            'face_paint',
        ];
    }

    private function filledProfileValues(array $values)
    {
        return collect($values)
            ->flatten()
            ->map(fn ($value) => is_bool($value) ? $value : trim((string) $value))
            ->filter(fn ($value) => $value !== '' && $value !== null);
    }

    private function homeChildPayload(Child $child, array $signedInChildIds, array $activeSleepsByChildId): array
    {
        $activeSleep = $activeSleepsByChildId[$child->id] ?? null;
        $startedAt = $activeSleep['started_at'] ?? null;
        $isSignedIn = in_array((int) $child->id, $signedInChildIds, true);

        return array_merge($this->childPayload($child), [
            'photo_url' => $this->childPhotoUrl($child),
            'is_in' => $isSignedIn,
            'is_signed_in' => $isSignedIn,
            'is_sleeping' => $activeSleep !== null,
            'active_sleep_id' => $activeSleep['id'] ?? null,
            'active_sleep_start_date' => optional($startedAt)->toDateString(),
            'active_sleep_start_time' => optional($startedAt)->format('H:i'),
            'active_sleep_note' => $activeSleep['note'] ?? null,
        ]);
    }

    private function signedInChildIds(int $nurseryId, array $childIds, ?int $roomId, string $today): array
    {
        if (empty($childIds)) {
            return [];
        }

        $signsQuery = Sign::with('children:id')
            ->where('nursery_id', $nurseryId)
            ->whereDate('signed_at', $today)
            ->orderBy('signed_at')
            ->orderBy('id');

        if ($roomId) {
            $signsQuery->where('room_id', $roomId);
        }

        $status = [];
        foreach ($signsQuery->get() as $sign) {
            foreach ($sign->children as $child) {
                $childId = (int) $child->id;
                if (!in_array($childId, $childIds, true)) {
                    continue;
                }
                $status[$childId] = $sign->sign_type === 'sign_in';
            }
        }

        return array_values(array_map('intval', array_keys(array_filter($status))));
    }

    private function activeSleepsByChildIds(int $nurseryId, array $childIds, string $selectedDate, string $today): array
    {
        if (empty($childIds) || $selectedDate !== $today) {
            return [];
        }

        $rows = DB::table('sleep_child')
            ->join('sleeps', 'sleeps.id', '=', 'sleep_child.sleep_id')
            ->where('sleeps.nursery_id', $nurseryId)
            ->whereNull('sleeps.end_time')
            ->whereRaw('DATE(COALESCE(sleeps.start_time, sleeps.sleep_date, sleeps.created_at)) = ?', [$selectedDate])
            ->whereIn('sleep_child.child_id', $childIds)
            ->orderByDesc('sleeps.start_time')
            ->orderByDesc('sleeps.created_at')
            ->orderByDesc('sleeps.id')
            ->get([
                'sleep_child.child_id',
                'sleeps.id as sleep_id',
                'sleeps.start_time',
                'sleeps.sleep_date',
                'sleeps.note',
                'sleeps.created_at',
            ]);

        $activeSleeps = [];
        foreach ($rows as $row) {
            $childId = (int) $row->child_id;
            if (isset($activeSleeps[$childId])) {
                continue;
            }

            $startedAt = $row->start_time ?: $row->sleep_date ?: $row->created_at;
            $activeSleeps[$childId] = [
                'id' => (int) $row->sleep_id,
                'started_at' => $startedAt ? Carbon::parse($startedAt) : null,
                'note' => $row->note,
            ];
        }

        return $activeSleeps;
    }

    private function roomStatsPayload(int $nurseryId, $rooms, string $today, string $selectedDate): array
    {
        $children = Child::where('nursery_id', $nurseryId)->get(['id', 'room_id']);
        $childIds = $children->pluck('id')->map(fn ($id) => (int) $id)->all();
        $signedInChildIds = $this->signedInChildIds($nurseryId, $childIds, null, $today);
        $activeSleepsByChildId = $this->activeSleepsByChildIds($nurseryId, $childIds, $selectedDate, $today);

        return $rooms->map(function (Room $room) use ($children, $signedInChildIds, $activeSleepsByChildId) {
            $roomChildIds = $children->where('room_id', $room->id)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $registered = count($roomChildIds);
            $present = count(array_intersect($roomChildIds, $signedInChildIds));
            $sleeping = count(array_intersect($roomChildIds, array_keys($activeSleepsByChildId)));
            $capacity = (int) ($room->capacity ?? 0);

            return [
                'room' => $this->roomPayload($room),
                'registered' => $registered,
                'present' => $present,
                'absent' => max($registered - $present, 0),
                'sleeping' => $sleeping,
                'capacity' => $capacity,
                'occupancy_percent' => $capacity > 0 ? round(($present / $capacity) * 100) : null,
            ];
        })->values()->all();
    }

    private function homeWeeklyPlanEntries(int $nurseryId, string $date): array
    {
        $selectedDate = Carbon::parse($date);
        $weekStart = $selectedDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString();

        $plan = WeeklyPlan::where('nursery_id', $nurseryId)
            ->whereDate('week_start_date', $weekStart)
            ->first();

        if (!$plan) {
            return [];
        }

        return WeeklyPlanCell::with(['category:id,title', 'responsible:id,name,email,role'])
            ->where('nursery_id', $nurseryId)
            ->where('weekly_plan_id', $plan->id)
            ->where('day_of_week', $selectedDate->isoWeekday())
            ->get()
            ->filter(fn (WeeklyPlanCell $cell) => filled($cell->content)
                || filled($cell->activity)
                || filled($cell->custom_activity)
                || !empty($cell->learning_areas))
            ->take(5)
            ->map(fn (WeeklyPlanCell $cell) => $this->weeklyPlanEntryPayload($cell))
            ->values()
            ->all();
    }

    private function mobileReminderItems(int $nurseryId, string $date, array $weeklyPlanEntries, array $activeSleepsByChildId, $children): array
    {
        $items = [];
        if (!empty($activeSleepsByChildId)) {
            $items[] = [
                'title' => 'Children sleeping',
                'description' => count($activeSleepsByChildId) . ' child' . (count($activeSleepsByChildId) === 1 ? '' : 'ren') . ' currently sleeping.',
                'time' => $date,
            ];
        }

        $medicalAlerts = $children->filter(fn (Child $child) => count($child->medicalAlertSummary()) > 0)->count();
        if ($medicalAlerts > 0) {
            $items[] = [
                'title' => 'Medical alerts',
                'description' => $medicalAlerts . ' child profile' . ($medicalAlerts === 1 ? '' : 's') . ' has health alerts.',
                'time' => $date,
            ];
        }

        $draftLists = LowStockList::where('nursery_id', $nurseryId)->where('status', 'draft')->count();
        if ($draftLists > 0) {
            $items[] = [
                'title' => 'Low stock draft',
                'description' => $draftLists . ' draft stock list' . ($draftLists === 1 ? '' : 's') . ' waiting for review.',
                'time' => $date,
            ];
        }

        if (!empty($weeklyPlanEntries)) {
            $items[] = [
                'title' => 'Weekly plan',
                'description' => count($weeklyPlanEntries) . ' plan entr' . (count($weeklyPlanEntries) === 1 ? 'y' : 'ies') . ' for today.',
                'time' => $date,
            ];
        }

        return $items;
    }

    private function logCountForDate(int $nurseryId, string $date, ?int $roomId = null): int
    {
        return collect($this->moduleConfigs())->sum(function (array $config) use ($nurseryId, $date, $roomId) {
            $modelClass = $config['model'];
            $timeField = $config['time_field'] ?? 'created_at';
            $query = $modelClass::where('nursery_id', $nurseryId)->whereDate($timeField, $date);
            if ($roomId) {
                $query->where(function ($inner) use ($roomId) {
                    $inner->where('room_id', $roomId)
                        ->orWhereHas('children', fn ($children) => $children->where('children.room_id', $roomId));
                });
            }

            return $query->count();
        });
    }

    private function logsForDate(int $nurseryId, string $date, ?int $roomId = null, int $limit = 20): array
    {
        return collect($this->moduleConfigs())->flatMap(function (array $config, string $module) use ($nurseryId, $date, $roomId) {
            $modelClass = $config['model'];
            $timeField = $config['time_field'] ?? 'created_at';
            $query = $modelClass::where('nursery_id', $nurseryId)
                ->whereDate($timeField, $date)
                ->with(['children:id,name,room_id', 'room:id,name', 'user:id,name'])
                ->orderByDesc($timeField)
                ->orderByDesc('id')
                ->limit(5);

            if ($roomId) {
                $query->where(function ($inner) use ($roomId) {
                    $inner->where('room_id', $roomId)
                        ->orWhereHas('children', fn ($children) => $children->where('children.room_id', $roomId));
                });
            }

            return $query->get()->map(fn (Model $record) => $this->logPayload($module, $config, $record));
        })
            ->sortByDesc('sort_at')
            ->values()
            ->take($limit)
            ->all();
    }

    private function todayLogCount(int $nurseryId, string $today): int
    {
        return $this->logCountForDate($nurseryId, $today);
    }

    private function latestLogs(int $nurseryId): array
    {
        return collect($this->moduleConfigs())->flatMap(function (array $config, string $module) use ($nurseryId) {
            $modelClass = $config['model'];
            $timeField = $config['time_field'] ?? 'created_at';

            return $modelClass::where('nursery_id', $nurseryId)
                ->with(['children:id,name,room_id', 'room:id,name', 'user:id,name'])
                ->orderByDesc($timeField)
                ->orderByDesc('id')
                ->limit(3)
                ->get()
                ->map(fn (Model $record) => $this->logPayload($module, $config, $record));
        })
            ->sortByDesc('sort_at')
            ->values()
            ->take(20)
            ->all();
    }

    private function financeSummary(int $nurseryId): array
    {
        $payments = Payment::where('nursery_id', $nurseryId);

        return [
            'total_paid' => (float) (clone $payments)->where('status', 'completed')->sum('amount'),
            'successful_payments' => (clone $payments)->where('status', 'completed')->count(),
            'latest_payment' => optional((clone $payments)->orderByDesc('paid_at')->orderByDesc('id')->first(), fn (Payment $payment) => $this->paymentPayload($payment)),
        ];
    }

    private function paymentPayload(Payment $payment): array
    {
        return [
            'id' => $payment->id,
            'gateway' => $payment->gateway,
            'amount' => $payment->amount,
            'currency' => strtoupper((string) $payment->currency),
            'status' => $payment->status,
            'description' => $payment->description,
            'card_brand' => $payment->card_brand,
            'card_last4' => $payment->card_last4,
            'paid_at' => optional($payment->paid_at)->toIso8601String(),
            'receipt_url' => $payment->receipt_url,
        ];
    }

    private function dailySchedulePayload(int $nurseryId, string $date): array
    {
        $schedule = DailySchedule::firstOrCreate([
            'nursery_id' => $nurseryId,
            'schedule_date' => $date,
        ]);

        $slots = $schedule->slots()
            ->with('staff:id,name,email,role')
            ->get()
            ->map(fn (DailyScheduleSlot $slot) => $this->dailyScheduleSlotPayload($slot))
            ->values();

        return [
            'id' => $schedule->id,
            'date' => $schedule->schedule_date->toDateString(),
            'slots' => $slots,
        ];
    }

    private function dailyScheduleSlotPayload(DailyScheduleSlot $slot): array
    {
        return [
            'id' => $slot->id,
            'start_time' => $slot->start_time,
            'end_time' => $slot->end_time,
            'title' => $slot->title,
            'notes' => $slot->notes,
            'staff' => $slot->relationLoaded('staff') ? $slot->staff->map(fn (User $user) => $this->staffPayload($user))->values() : [],
        ];
    }

    private function weeklyPlanEntryPayload(WeeklyPlanCell $cell): array
    {
        return [
            'id' => $cell->id,
            'day_of_week' => $cell->day_of_week,
            'category' => $cell->category ? ['id' => $cell->category->id, 'title' => $cell->category->title] : null,
            'content' => $cell->content,
            'learning_areas' => $cell->learning_areas ?? [],
            'activity' => $cell->activity,
            'custom_activity' => $cell->custom_activity,
            'responsible' => $cell->responsible ? $this->staffPayload($cell->responsible) : null,
            'updated_at_time' => optional($cell->updated_at_time)->toIso8601String(),
        ];
    }

    private function weeklyPlanPayload(int $nurseryId, string $weekStart): array
    {
        $plan = WeeklyPlan::firstOrCreate([
            'nursery_id' => $nurseryId,
            'week_start_date' => $weekStart,
        ]);

        $categories = WeeklyPlanCategory::where('nursery_id', $nurseryId)
            ->where(function ($query) use ($plan) {
                $query->whereNull('weekly_plan_id')->orWhere('weekly_plan_id', $plan->id);
            })
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        $cells = WeeklyPlanCell::with(['category:id,title', 'responsible:id,name,email'])
            ->where('nursery_id', $nurseryId)
            ->where('weekly_plan_id', $plan->id)
            ->get()
            ->map(fn (WeeklyPlanCell $cell) => $this->weeklyPlanEntryPayload($cell))
            ->values();

        return [
            'id' => $plan->id,
            'week_start' => $plan->week_start_date->toDateString(),
            'categories' => $categories->map(fn (WeeklyPlanCategory $category) => [
                'id' => $category->id,
                'title' => $category->title,
                'sort_order' => $category->sort_order,
            ])->values(),
            'cells' => $cells,
        ];
    }

    private function lowStockSummary(int $nurseryId, int $userId): array
    {
        $draft = $this->draftLowStockList($nurseryId, $userId)->loadCount('items');

        return [
            'draft_items' => $draft->items_count,
            'sent_lists' => LowStockList::where('nursery_id', $nurseryId)->where('status', 'sent')->count(),
            'catalog_items' => LowStockCatalogItem::where('nursery_id', $nurseryId)->count(),
        ];
    }

    private function draftLowStockList(int $nurseryId, int $userId): LowStockList
    {
        return LowStockList::firstOrCreate([
            'nursery_id' => $nurseryId,
            'user_id' => $userId,
            'status' => 'draft',
        ]);
    }

    private function lowStockListPayload(LowStockList $list): array
    {
        return [
            'id' => $list->id,
            'status' => $list->status,
            'message' => $list->message,
            'sent_at' => optional($list->sent_at)->toIso8601String(),
            'user' => $list->relationLoaded('user') && $list->user ? $this->staffPayload($list->user) : null,
            'items' => $list->relationLoaded('items') ? $list->items->map(fn (LowStockItem $item) => $this->lowStockItemPayload($item))->values() : [],
        ];
    }

    private function lowStockItemPayload(LowStockItem $item): array
    {
        return [
            'id' => $item->id,
            'item' => $item->item,
            'quantity' => $item->quantity,
            'sort_order' => $item->sort_order,
        ];
    }

    private function lessonPlanPayload(LessonPlan $plan): array
    {
        return [
            'id' => $plan->id,
            'name' => $plan->name,
            'description' => $plan->description,
            'learning_framework' => $plan->learning_framework,
            'learning_areas' => $plan->learning_areas ?? [],
            'uploaded_files' => $plan->uploaded_files ?? [],
            'rooms' => $plan->relationLoaded('rooms') ? $plan->rooms->map(fn (Room $room) => $this->roomPayload($room))->values() : [],
            'courses' => $plan->relationLoaded('courses') ? $plan->courses->map(fn ($course) => [
                'id' => $course->id,
                'title' => $course->title,
                'description' => $course->description,
                'sort_order' => $course->sort_order,
            ])->values() : [],
        ];
    }

    private function riskSummary(int $nurseryId, string $today, string $weekStart): array
    {
        $activeItems = RiskAssessmentItem::where('nursery_id', $nurseryId)->where('is_active', true)->count();
        $weeklyComplete = RiskAssessmentCheck::where('nursery_id', $nurseryId)
            ->where('week_start_date', $weekStart)
            ->where('mon', true)
            ->where('tue', true)
            ->where('wed', true)
            ->where('thu', true)
            ->where('fri', true)
            ->count();
        $dailyEntries = RiskAssessmentDailyEntry::where('nursery_id', $nurseryId)
            ->whereHas('log', fn ($query) => $query->where('assessed_on', $today))
            ->count();

        return [
            'active_items' => $activeItems,
            'weekly_completed_items' => $weeklyComplete,
            'daily_entries_today' => $dailyEntries,
        ];
    }

    private function riskItemPayload(RiskAssessmentItem $item, ?RiskAssessmentCheck $check): array
    {
        return [
            'id' => $item->id,
            'title' => $item->title,
            'area' => $item->area,
            'sort_order' => $item->sort_order,
            'weekly' => [
                'mon' => (bool) ($check?->mon),
                'tue' => (bool) ($check?->tue),
                'wed' => (bool) ($check?->wed),
                'thu' => (bool) ($check?->thu),
                'fri' => (bool) ($check?->fri),
                'action_taken' => $check?->action_taken,
            ],
        ];
    }

    private function riskDailyLogPayload(RiskAssessmentDailyLog $log): array
    {
        return [
            'id' => $log->id,
            'assessed_on' => optional($log->assessed_on)->toDateString(),
            'room' => $log->relationLoaded('room') && $log->room ? $this->roomPayload($log->room) : null,
            'entries' => $log->relationLoaded('entries') ? $log->entries->map(fn (RiskAssessmentDailyEntry $entry) => [
                'id' => $entry->id,
                'item' => $entry->item ? ['id' => $entry->item->id, 'title' => $entry->item->title, 'area' => $entry->item->area] : null,
                'ticked' => (bool) $entry->ticked,
                'note' => $entry->note,
                'completed_at' => optional($entry->completed_at)->toIso8601String(),
            ])->values() : [],
        ];
    }

    private function filterStaffIds(int $nurseryId, array $staffIds): array
    {
        if (empty($staffIds)) {
            return [];
        }

        return User::whereIn('id', $staffIds)
            ->where(function ($query) use ($nurseryId) {
                $query->where('nursery_id', $nurseryId)
                    ->orWhereHas('rooms', fn ($rooms) => $rooms->where('rooms.nursery_id', $nurseryId));
            })
            ->pluck('id')
            ->all();
    }

    private function validateChild(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'room_id' => [$required, 'integer'],
            'name' => [$required, 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:30'],
            'parent_name' => ['nullable', 'string', 'max:255'],
            'parent_email' => ['nullable', 'email', 'max:255'],
            'parent_phone' => ['nullable', 'string', 'max:50'],
            'parent_receives_text_messages' => ['sometimes', 'boolean'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:50'],
            'emergency_contact_receives_text_messages' => ['sometimes', 'boolean'],
            'medical_notes' => ['nullable', 'string', 'max:2000'],
            'allergies' => ['nullable', 'array'],
            'medical_conditions' => ['nullable', 'array'],
            'dietary_requirements' => ['nullable', 'array'],
        ]);
    }

    private function validateLogRequest(Request $request, array $config, int $nurseryId, bool $partial = false): array
    {
        $rules = [
            'room_id' => ['nullable', 'integer'],
            'child_ids' => [$partial ? 'sometimes' : 'required', 'array', 'min:1'],
            'child_ids.*' => ['integer'],
            'data' => ['nullable', 'array'],
        ];
        $validated = $request->validate($rules);

        if (array_key_exists('room_id', $validated) && $validated['room_id']) {
            Room::where('nursery_id', $nurseryId)->whereKey($validated['room_id'])->firstOrFail();
        }

        if (array_key_exists('child_ids', $validated)) {
            $childIds = Child::where('nursery_id', $nurseryId)
                ->whereIn('id', $validated['child_ids'])
                ->pluck('id')
                ->all();

            if (count($childIds) !== count(array_unique($validated['child_ids']))) {
                throw ValidationException::withMessages(['child_ids' => ['One or more children are invalid.']]);
            }
            $validated['child_ids'] = $childIds;
        }

        return $validated;
    }

    private function logAttributes(array $data, array $config): array
    {
        $attributes = [];
        foreach ($config['fields'] as $field) {
            $key = $field['key'];
            if (!array_key_exists($key, $data)) {
                continue;
            }
            $value = $data[$key];
            if ($value === '') {
                $value = null;
            }
            if (($field['type'] ?? null) === 'boolean') {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }
            $attributes[$key] = $value;
        }

        return $attributes;
    }

    private function moduleMeta(): array
    {
        return collect($this->moduleConfigs())
            ->map(fn (array $config, string $module) => $this->moduleMetaItem($module, $config))
            ->values()
            ->all();
    }

    private function moduleMetaItem(string $module, array $config): array
    {
        return [
            'key' => $module,
            'label' => $config['label'],
            'group' => $config['group'] ?? 'Logs',
            'icon' => $config['icon'] ?? 'notes',
            'time_field' => $config['time_field'] ?? 'created_at',
            'fields' => $config['fields'],
        ];
    }

    private function moduleConfig(string $module): array
    {
        $configs = $this->moduleConfigs();
        abort_unless(isset($configs[$module]), 404, 'Unknown module.');

        return $configs[$module];
    }

    private function moduleConfigs(): array
    {
        return [
            'attendance' => [
                'label' => 'Attendance',
                'group' => 'Daily Care',
                'model' => Sign::class,
                'time_field' => 'signed_at',
                'fields' => [
                    $this->field('signed_at', 'Time', 'datetime'),
                    $this->field('sign_type', 'Type', 'select', ['sign_in', 'sign_out']),
                    $this->field('note', 'Note', 'textarea'),
                    $this->field('extra_note', 'Extra note', 'textarea'),
                ],
            ],
            'bottles' => [
                'label' => 'Bottles',
                'group' => 'Meals',
                'model' => Bottle::class,
                'time_field' => 'served_at',
                'fields' => [
                    $this->field('served_at', 'Served at', 'datetime'),
                    $this->field('type', 'Type', 'select', ['formula', 'breast milk', 'water', 'other']),
                    $this->field('quantity', 'Quantity', 'number'),
                    $this->field('unit', 'Unit', 'select', ['ml', 'oz']),
                    $this->field('duration_minutes', 'Duration minutes', 'number'),
                    $this->field('reaction', 'Reaction', 'select', ['good', 'ok', 'poor', 'refused']),
                    $this->field('note', 'Note', 'textarea'),
                    $this->field('extra_note', 'Extra note', 'textarea'),
                ],
            ],
            'diapers' => [
                'label' => 'Diapers',
                'group' => 'Daily Care',
                'model' => Diaper::class,
                'time_field' => 'changed_at',
                'fields' => [
                    $this->field('changed_at', 'Changed at', 'datetime'),
                    $this->field('type', 'Type', 'select', ['wet', 'dirty', 'dry', 'mixed']),
                    $this->field('stool_consistency', 'Stool consistency', 'text'),
                    $this->field('stool_color', 'Stool color', 'text'),
                    $this->field('diaper_cream', 'Diaper cream', 'boolean'),
                    $this->field('diaper_leak', 'Diaper leak', 'boolean'),
                    $this->field('open_air_accident', 'Open air accident', 'boolean'),
                    $this->field('note', 'Note', 'textarea'),
                    $this->field('extra_note', 'Extra note', 'textarea'),
                ],
            ],
            'sleeps' => [
                'label' => 'Sleep',
                'group' => 'Daily Care',
                'model' => Sleep::class,
                'time_field' => 'start_time',
                'fields' => [
                    $this->field('sleep_date', 'Sleep date', 'date'),
                    $this->field('start_time', 'Start time', 'datetime'),
                    $this->field('end_time', 'End time', 'datetime'),
                    $this->field('duration_minutes', 'Duration minutes', 'number'),
                    $this->field('note', 'Note', 'textarea'),
                ],
            ],
            'activities' => [
                'label' => 'Activities',
                'group' => 'Learning',
                'model' => Activity::class,
                'time_field' => 'activity_date',
                'fields' => [
                    $this->field('activity_date', 'Date', 'datetime'),
                    $this->field('activity_type', 'Activity type', 'text'),
                    $this->field('start_time', 'Start time', 'datetime'),
                    $this->field('end_time', 'End time', 'datetime'),
                    $this->field('duration_minutes', 'Duration minutes', 'number'),
                    $this->field('reaction', 'Reaction', 'select', ['good', 'ok', 'poor']),
                    $this->field('add_to_portfolio', 'Add to portfolio', 'boolean'),
                    $this->field('note', 'Note', 'textarea'),
                    $this->field('extra_note', 'Extra note', 'textarea'),
                ],
            ],
            'solids' => $this->mealModule('Solids', Solid::class, 'start_time', [
                $this->field('solid_type', 'Food', 'text'),
                $this->field('quantity_amount', 'Quantity', 'number'),
                $this->field('quantity_unit', 'Unit', 'text'),
                $this->field('menu_type', 'Menu type', 'text'),
            ]),
            'cups' => $this->mealModule('Cups', Cup::class, 'start_time', [
                $this->field('cup_type', 'Drink', 'text'),
                $this->field('quantity', 'Quantity', 'number'),
                $this->field('unit', 'Unit', 'text'),
            ]),
            'potties' => $this->simpleModule('Potty', Potty::class, 'start_time', 'Daily Care', [
                $this->field('poo', 'Poo', 'boolean'),
                $this->field('pee', 'Pee', 'boolean'),
                $this->field('empty', 'Empty', 'boolean'),
                $this->field('accident', 'Accident', 'boolean'),
            ]),
            'healths' => $this->simpleModule('Health', Health::class, 'recorded_at', 'Health', [
                $this->field('health_type', 'Health type', 'text'),
                $this->field('staff_only', 'Staff only', 'boolean'),
                $this->field('private_notes', 'Private notes', 'textarea'),
            ]),
            'temperatures' => $this->simpleModule('Temperature', Temperature::class, 'recorded_at', 'Health', [
                $this->field('value', 'Temperature', 'number'),
                $this->field('unit', 'Unit', 'select', ['C', 'F']),
            ]),
            'medicines' => $this->simpleModule('Medicine', Medicine::class, 'recorded_at', 'Health', [
                $this->field('medicine', 'Medicine', 'text'),
                $this->field('quantity', 'Quantity', 'number'),
                $this->field('unit', 'Unit', 'text'),
            ]),
            'vaccines' => $this->simpleModule('Vaccine', Vaccine::class, 'recorded_at', 'Health', [
                $this->field('vaccine', 'Vaccine', 'text'),
            ]),
            'doctor-visits' => $this->simpleModule('Doctor Visit', DoctorVisit::class, 'recorded_at', 'Health', [
                $this->field('doctor', 'Doctor', 'text'),
                $this->field('reaction', 'Reaction', 'select', ['good', 'ok', 'poor']),
                $this->field('notes', 'Notes', 'textarea'),
            ]),
            'heights' => $this->measurementModule('Height', Height::class, 'recorded_at', 'value', 'cm'),
            'weights' => $this->measurementModule('Weight', Weight::class, 'recorded_at', 'value', 'kg'),
            'head-sizes' => $this->measurementModule('Head Size', HeadSize::class, 'recorded_at', 'value', 'cm'),
            'moods' => $this->simpleModule('Mood', Mood::class, 'recorded_at', 'Learning', [
                $this->field('mood_type', 'Mood', 'text'),
                $this->field('reaction', 'Reaction', 'select', ['good', 'ok', 'poor']),
            ]),
            'milestones' => $this->simpleModule('Milestone', Milestone::class, 'recorded_at', 'Learning', [
                $this->field('milestone_type', 'Milestone', 'text'),
                $this->field('add_to_portfolio', 'Add to portfolio', 'boolean'),
            ]),
            'observations' => $this->simpleModule('Observation', Observation::class, 'recorded_at', 'Learning', [
                $this->field('description', 'Observation', 'textarea'),
                $this->field('notes', 'Notes', 'textarea'),
                $this->field('add_to_portfolio', 'Add to portfolio', 'boolean'),
                $this->field('staff_only', 'Staff only', 'boolean'),
            ]),
            'lessons' => $this->simpleModule('Lesson', Lesson::class, 'recorded_at', 'Learning', [
                $this->field('title', 'Title', 'text'),
                $this->field('notes', 'Notes', 'textarea'),
                $this->field('staff_only', 'Staff only', 'boolean'),
            ]),
            'diaries' => $this->simpleModule('Diary', Diary::class, 'entry_at', 'Communication', [
                $this->field('title', 'Title', 'text'),
                $this->field('notes', 'Notes', 'textarea'),
                $this->field('add_to_portfolio', 'Add to portfolio', 'boolean'),
            ]),
            'photos' => $this->simpleModule('Photo', Photo::class, 'taken_at', 'Communication', [
                $this->field('title', 'Title', 'text'),
                $this->field('add_to_portfolio', 'Add to portfolio', 'boolean'),
            ]),
            'documents' => $this->simpleModule('Document', Document::class, 'recorded_at', 'Records', [
                $this->field('title', 'Title', 'text'),
                $this->field('notes', 'Notes', 'textarea'),
            ]),
            'incident-reports' => $this->simpleModule('Incident Report', IncidentReport::class, 'recorded_at', 'Compliance', [
                $this->field('title', 'Title', 'text'),
                $this->field('notes', 'Notes', 'textarea'),
                $this->field('staff_only', 'Staff only', 'boolean'),
                $this->field('private_notes', 'Private notes', 'textarea'),
            ]),
            'needs' => $this->simpleModule('Needs', Need::class, 'recorded_at', 'Daily Care', [
                $this->field('note', 'Need note', 'textarea'),
            ]),
            'behaviors' => $this->simpleModule('Behavior', Behavior::class, 'recorded_at', 'Learning', [
                $this->field('behavior_type', 'Behavior', 'text'),
                $this->field('all_day', 'All day', 'boolean'),
                $this->field('staff_only', 'Staff only', 'boolean'),
            ]),
            'name-to-faces' => $this->simpleModule('Name to Face', NameToFace::class, 'recorded_at', 'Compliance', [
                $this->field('target_room', 'Room', 'boolean'),
                $this->field('target_playground', 'Playground', 'boolean'),
                $this->field('selected_scope', 'Scope', 'text'),
                $this->field('selected_count', 'Selected count', 'number'),
            ]),
            'nursings' => $this->simpleModule('Nursing', Nursing::class, 'recorded_at', 'Meals', [
                $this->field('last_side', 'Side', 'select', ['left', 'right', 'both']),
                $this->field('left_minutes', 'Left minutes', 'number'),
                $this->field('right_minutes', 'Right minutes', 'number'),
                $this->field('duration_minutes', 'Duration minutes', 'number'),
                $this->field('reaction', 'Reaction', 'select', ['good', 'ok', 'poor']),
            ]),
            'pumpings' => $this->simpleModule('Pumping', Pumping::class, 'recorded_at', 'Meals', [
                $this->field('bottle_label', 'Bottle label', 'text'),
                $this->field('volume', 'Volume', 'number'),
                $this->field('unit', 'Unit', 'text'),
                $this->field('side', 'Side', 'text'),
            ]),
            'baths' => $this->simpleModule('Bath', Bath::class, 'recorded_at', 'Daily Care', [
                $this->field('duration_minutes', 'Duration minutes', 'number'),
                $this->field('reaction', 'Reaction', 'select', ['good', 'ok', 'poor']),
            ]),
            'teethings' => $this->simpleModule('Teething', Teething::class, 'recorded_at', 'Health', [
                $this->field('tooth_key', 'Tooth key', 'text'),
                $this->field('tooth_label', 'Tooth label', 'text'),
                $this->field('erupted', 'Erupted', 'boolean'),
                $this->field('lost', 'Lost', 'boolean'),
            ]),
        ];
    }

    private function field(string $key, string $label, string $type = 'text', array $options = []): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'type' => $type,
            'options' => $options,
        ];
    }

    private function simpleModule(string $label, string $model, string $timeField, string $group, array $fields = []): array
    {
        return [
            'label' => $label,
            'group' => $group,
            'model' => $model,
            'time_field' => $timeField,
            'fields' => $this->uniqueFields(array_merge([
                $this->field($timeField, 'Time', 'datetime'),
            ], $fields, [
                $this->field('note', 'Note', 'textarea'),
                $this->field('extra_note', 'Extra note', 'textarea'),
            ])),
        ];
    }

    private function uniqueFields(array $fields): array
    {
        $seen = [];
        $unique = [];
        foreach ($fields as $field) {
            $key = $field['key'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $field;
        }

        return $unique;
    }

    private function mealModule(string $label, string $model, string $timeField, array $fields): array
    {
        return $this->simpleModule($label, $model, $timeField, 'Meals', array_merge($fields, [
            $this->field('reaction', 'Reaction', 'select', ['good', 'ok', 'poor', 'refused']),
            $this->field('duration_minutes', 'Duration minutes', 'number'),
        ]));
    }

    private function measurementModule(string $label, string $model, string $timeField, string $valueKey, string $unit): array
    {
        return $this->simpleModule($label, $model, $timeField, 'Health', [
            $this->field($valueKey, $label, 'number'),
            $this->field('unit', 'Unit', 'select', [$unit]),
        ]);
    }

    private function logPayload(string $module, array $config, Model $record): array
    {
        $timeField = $config['time_field'] ?? 'created_at';
        $timeValue = $record->{$timeField} ?: $record->created_at;

        return [
            'id' => $record->id,
            'module' => $module,
            'module_label' => $config['label'],
            'title' => $this->recordTitle($config, $record),
            'time' => optional($timeValue)->toIso8601String(),
            'sort_at' => optional($timeValue)->timestamp ?? 0,
            'room' => $record->relationLoaded('room') && $record->room ? $this->roomPayload($record->room) : null,
            'user' => $record->relationLoaded('user') && $record->user ? $this->staffPayload($record->user) : null,
            'children' => $record->relationLoaded('children') ? $record->children->map(fn (Child $child) => $this->childPayload($child))->values() : [],
            'data' => collect($config['fields'])->mapWithKeys(fn ($field) => [$field['key'] => $record->{$field['key']}])->all(),
            'created_at' => optional($record->created_at)->toIso8601String(),
            'updated_at' => optional($record->updated_at)->toIso8601String(),
        ];
    }

    private function recordTitle(array $config, Model $record): string
    {
        if ($record instanceof Sign) {
            $childNames = $this->recordChildNames($record);
            $signLabel = $record->sign_type === 'sign_out' ? 'Sign Out' : 'Sign In';
            $note = trim((string) ($record->note ?? ''));

            if ($note !== '') {
                $resolvedNote = trim(str_replace('<name>', $childNames, $note));
                if ($resolvedNote !== '') {
                    return $resolvedNote;
                }
            }

            return $childNames !== '' ? "{$childNames}: {$signLabel}" : $signLabel;
        }

        if ($record instanceof Sleep) {
            $childNames = $this->recordChildNames($record);

            return $childNames !== '' ? "{$childNames} sleep update" : 'Sleep update';
        }

        foreach ($config['fields'] as $field) {
            $key = $field['key'];
            if (in_array($field['type'], ['datetime', 'date', 'boolean'], true)) {
                continue;
            }
            $value = trim((string) $record->{$key});
            if ($value !== '') {
                return $value;
            }
        }

        return $config['label'];
    }

    private function recordChildNames(Model $record): string
    {
        if (!$record->relationLoaded('children')) {
            return '';
        }

        return $record->children
            ->pluck('name')
            ->filter()
            ->implode(', ');
    }

    private function userPayload(?User $user): ?array
    {
        if (!$user) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'nursery_id' => $user->nursery_id,
        ];
    }

    private function staffPayload(?User $user): ?array
    {
        if (!$user) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'dbs_expiry_date' => optional($user->dbs_expiry_date)->toDateString(),
            'training_certificate_expiry_date' => optional($user->training_certificate_expiry_date)->toDateString(),
            'staff_profile_details' => $user->staff_profile_details ?? [],
            'rooms' => $user->relationLoaded('rooms')
                ? $user->rooms->map(fn (Room $room) => ['id' => $room->id, 'name' => $room->name])->values()
                : [],
        ];
    }

    private function nurseryPayload(?Nursery $nursery): ?array
    {
        if (!$nursery) {
            return null;
        }

        return [
            'id' => $nursery->id,
            'name' => $nursery->name,
            'phone' => $nursery->phone,
            'address' => $nursery->address,
            'timezone' => $nursery->timezone,
            'city' => $nursery->city,
            'country' => $nursery->country,
        ];
    }

    private function roomPayload(?Room $room): ?array
    {
        if (!$room) {
            return null;
        }

        return [
            'id' => $room->id,
            'name' => $room->name,
            'capacity' => $room->capacity,
            'age_group' => $room->age_group,
            'short_description' => $room->short_description,
            'children_count' => $room->children_count ?? null,
            'staff_count' => $room->staff_count ?? null,
        ];
    }

    private function childPayload(?Child $child): ?array
    {
        if (!$child) {
            return null;
        }

        return [
            'id' => $child->id,
            'name' => $child->name,
            'room_id' => $child->room_id,
            'room' => $child->relationLoaded('room') && $child->room ? $this->roomPayload($child->room) : null,
            'photo_url' => $this->childPhotoUrl($child),
            'date_of_birth' => optional($child->date_of_birth)->toDateString(),
            'gender' => $child->gender,
            'parent_name' => $child->parent_name,
            'parent_email' => $child->parent_email,
            'parent_phone' => $child->parent_phone,
            'parent_receives_text_messages' => (bool) $child->parent_receives_text_messages,
            'emergency_contact_name' => $child->emergency_contact_name,
            'emergency_contact_phone' => $child->emergency_contact_phone,
            'emergency_contact_receives_text_messages' => (bool) $child->emergency_contact_receives_text_messages,
            'medical_notes' => $child->medical_notes,
            'medical_alerts' => method_exists($child, 'medicalAlertSummary') ? $child->medicalAlertSummary() : [],
        ];
    }

    private function childPhotoUrl(Child $child): ?string
    {
        return $child->photo_path ? asset('public/' . ltrim($child->photo_path, '/')) : null;
    }

    private function paginationPayload($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }

    private function resolveNursery(?User $user): ?Nursery
    {
        if (!$user) {
            return null;
        }

        if ($user->role === 'nursery') {
            return $user->ownedNursery ?: ($user->nursery_id ? Nursery::find($user->nursery_id) : null);
        }

        return $user->nursery_id ? Nursery::find($user->nursery_id) : null;
    }

    private function requireNursery(?User $user): Nursery
    {
        $nursery = $this->resolveNursery($user);
        abort_unless($nursery, 422, 'No nursery is attached to this user.');

        return $nursery;
    }

    private function abortUnlessSameNursery(Model $model, int $nurseryId): void
    {
        abort_unless((int) $model->nursery_id === $nurseryId, 404);
    }
}
