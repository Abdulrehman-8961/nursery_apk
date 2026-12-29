<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\NurseryResource;
use App\Support\Api\ApiResponse;
use App\Support\Api\LogModuleRegistry;
use App\Support\Api\WebDashboard;
use Illuminate\Http\Request;

/**
 * Dashboard and navigation payloads. These reuse the existing Api\MobileController read
 * models unchanged and only wrap them in the v1 envelope.
 */
class DashboardController extends ApiController
{
    /** Quick actions in MobileController predate the messages / medicine-reminders modules. */
    private const QUICK_ACTION_MODULES = [
        'message' => 'messages',
        'medicine_reminder' => 'medicine-reminders',
    ];

    /** Log modules missing from the MobileController feed. */
    private const EXTRA_FEED_MODULES = ['messages', 'medicine-reminders'];

    public function showNursery()
    {
        return ApiResponse::success(new NurseryResource($this->nursery()));
    }

    public function nurseryForm()
    {
        abort_unless(request()->user()->role === 'nursery', 403);
        $nursery = $this->nursery();
        $days = array_combine(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'], ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']);
        // Labels and the Operation choice as on the website's Nursery Setup form.
        $labels = ['name' => 'Name of nursery', 'address' => 'Address', 'country' => 'Country', 'state' => 'State', 'city' => 'City/Town', 'postal_code' => 'Postal code', 'phone' => 'Phone number'];
        $fields = collect($labels)->map(fn ($label, $key) => [
            'key' => $key, 'label' => $label, 'type' => 'text', 'required' => $key === 'name',
        ])->values()->all();
        array_splice($fields, 1, 0, [['key' => 'operation', 'label' => 'Operation', 'type' => 'choice', 'options' => ['private' => 'Private', 'public' => 'Public', 'nonprofit' => 'Non-profit']]]);
        $fields[] = ['key' => 'timezone', 'label' => 'Timezone', 'type' => 'choice', 'options' => array_combine(\DateTimeZone::listIdentifiers(), \DateTimeZone::listIdentifiers())];
        $fields[] = ['key' => 'opening_days', 'label' => 'Opening days', 'type' => 'multiple', 'options' => $days];
        $fields[] = ['key' => 'opening_times', 'label' => 'Opening times', 'type' => 'group', 'fields' => collect($days)->map(fn ($label, $key) => [
            'key' => $key, 'label' => $label, 'type' => 'group', 'fields' => [
                ['key' => 'open', 'label' => 'Opening time', 'type' => 'time'], ['key' => 'close', 'label' => 'Closing time', 'type' => 'time'],
            ],
        ])->values()->all()];
        $fields[] = ['key' => 'logo', 'label' => 'Logo', 'type' => 'file'];
        return ApiResponse::success(['title' => 'Nursery setup', 'singleton' => true, 'fields' => $fields, 'values' => $nursery->only(array_column($fields, 'key'))]);
    }

    public function saveNursery(Request $request)
    {
        abort_unless($request->user()->role === 'nursery', 403);
        $this->forwarder()->call(\App\Http\Controllers\NurseryController::class, 'store', $request->except('_method'), $request->allFiles());
        return ApiResponse::success(new NurseryResource($this->nursery()->fresh()), 'Nursery updated.');
    }

    public function clearLogs(Request $request)
    {
        abort_unless($request->user()->role === 'nursery', 403);
        $result = $this->forwarder()->call(\App\Http\Controllers\HomeController::class, 'clearLogs', $request->all());
        return $result->ok() ? ApiResponse::success($result->data, $result->data['message'] ?? 'Logs cleared.') : $result->errorResponse();
    }

    /**
     * Query: date (Y-m-d), room_id.
     */
    public function home(Request $request)
    {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'room_id' => ['nullable', 'integer'],
        ]);

        return ApiResponse::success($this->homePayload($request));
    }

    /**
     * Everything the app needs on launch in one call.
     */
    public function bootstrap(Request $request)
    {
        return ApiResponse::success([
            'nursery' => new NurseryResource($this->nursery()),
            'home' => $this->homePayload($request),
            'sections' => $this->mobileData($this->mobile()->sections($request))['sections'] ?? [],
            'log_modules' => collect(LogModuleRegistry::all())->map(fn ($module) => LogModuleRegistry::meta($module))->values(),
        ]);
    }

    public function sections(Request $request)
    {
        return ApiResponse::list($this->mobileData($this->mobile()->sections($request))['sections'] ?? []);
    }

    public function section(Request $request, string $section)
    {
        return ApiResponse::success($this->mobileData($this->mobile()->section($request, $section)));
    }

    public function page(Request $request, string $page)
    {
        return ApiResponse::success($this->mobileData($this->mobile()->page($request, $page)));
    }

    public function childRecords(Request $request, string $section)
    {
        $data = $this->mobileData($this->mobile()->childRecordSection($request, $section));

        // The website's row buttons (ChildRecordsController) as app links: "Open …" / "About
        // Child" go to Edit child on that tab; the report / Ofsted buttons open those pages.
        $links = [
            'Open All About Me' => 'Getting to know your child', 'About Child' => null,
            'Required Documents' => 'Required Items / Upload Documents', 'Open Documents' => 'Required Items / Upload Documents',
            'Open Required ID' => 'Required Items / Upload Documents', 'Open Medical' => 'Medical & health',
        ];
        $data['rows'] = collect($data['rows'] ?? [])->map(function ($row) use ($links) {
            $childId = (int) data_get($row, 'child.id');
            $row['action_links'] = collect($row['actions'] ?? [])->map(fn ($label) => ['label' => $label, 'link' => match (true) {
                array_key_exists($label, $links) => ['type' => 'child', 'target' => 'child', 'id' => $childId, 'section' => $links[$label]],
                $label === 'Medical Report' => ['type' => 'report', 'target' => 'medical-events', 'id' => null],
                $label === 'Ofsted Ready' => ['type' => 'page', 'target' => 'ofsted-ready-overview', 'id' => null],
                default => null,
            }])->filter(fn ($action) => $action['link'] !== null)->values()->all();

            return $row;
        })->all();

        return ApiResponse::success($data);
    }

    public function operations(Request $request)
    {
        return ApiResponse::success($this->mobileData($this->mobile()->operationsOverview($request)));
    }

    private function homePayload(Request $request): array
    {
        $data = $this->mobileData($this->mobile()->home($request));
        unset($data['latest_logs']); // duplicate of feed_items

        $data['quick_actions'] = collect($data['quick_actions'] ?? [])
            ->map(function (array $action) {
                $action['module'] = self::QUICK_ACTION_MODULES[$action['key']] ?? $action['module'];

                return $action;
            })
            ->values()
            ->all();

        // The MobileController feed predates these modules; without them a saved
        // Message / Reminder quick action would never show in the activity feed.
        $extra = $this->extraFeed((int) $this->nursery()->id, (string) $data['selected_date'], $data['selected_room_id'] ?? null);
        $data['feed_items'] = collect($data['feed_items'] ?? [])
            ->concat($extra['items'])
            ->sortByDesc('sort_at')
            ->values()
            ->take(20)
            ->all();
        $data['counts']['logs_today'] = ($data['counts']['logs_today'] ?? 0) + $extra['count'];

        // The website dashboard's own figures: staff / ratio, Needs Attention, child
        // status + last action, rooms overview and today's compliance.
        $web = (new WebDashboard())->build(
            $request->user(),
            $this->nursery(),
            (string) $data['selected_date'],
            $data['selected_room_id'] ?? null
        );
        $data['top_metrics'] = $web['top_metrics'];
        $data['alerts'] = $web['alerts'];
        $data['room_overview'] = $web['room_overview'];
        $data['compliance_rows'] = $web['compliance_rows'];
        $data['quick_action_groups'] = $web['quick_action_groups'];
        $data['coming_up'] = $web['coming_up'];
        $data['absence_reasons'] = $web['absence_reasons'];
        $data['children'] = collect($data['children'] ?? [])
            ->map(fn (array $child) => $child + ($web['child_status'][(string) $child['id']] ?? []) + ['absence_reason' => $web['absences'][(string) $child['id']] ?? null])
            ->values()
            ->all();

        return $data;
    }

    /**
     * Feed rows + count for EXTRA_FEED_MODULES on the given day, in the MobileController feed format.
     */
    private function extraFeed(int $nurseryId, string $date, ?int $roomId): array
    {
        $items = [];
        $count = 0;

        foreach (self::EXTRA_FEED_MODULES as $key) {
            $module = LogModuleRegistry::get($key);
            $timeField = $module['time_field'];
            $query = $module['model']::where('nursery_id', $nurseryId)
                ->whereDate($timeField, $date)
                ->when($roomId, fn ($q) => $q->where(fn ($inner) => $inner
                    ->where('room_id', $roomId)
                    ->orWhereHas('children', fn ($children) => $children->where('children.room_id', $roomId))));

            $count += (clone $query)->count();

            $records = $query->with(['children:id,name,room_id', 'room:id,name', 'user:id,name'])
                ->orderByDesc($timeField)
                ->orderByDesc('id')
                ->limit(5)
                ->get();

            foreach ($records as $record) {
                $time = $record->{$timeField} ?: $record->created_at;
                $names = $record->children->pluck('name')->implode(', ');
                $items[] = [
                    'id' => $record->id,
                    'module' => $key,
                    'module_label' => $module['label'],
                    'title' => $names !== '' ? "{$names} · {$module['label']}" : $module['label'],
                    'time' => optional($time)->toIso8601String(),
                    'sort_at' => optional($time)->timestamp ?? 0,
                    'room' => $record->room ? ['id' => $record->room->id, 'name' => $record->room->name] : null,
                    'user' => $record->user ? ['id' => $record->user->id, 'name' => $record->user->name] : null,
                    'children' => $record->children->map(fn ($child) => ['id' => $child->id, 'name' => $child->name])->values()->all(),
                ];
            }
        }

        return ['items' => $items, 'count' => $count];
    }
}
