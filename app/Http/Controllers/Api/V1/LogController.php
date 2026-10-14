<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\IncidentReportController;
use App\Http\Controllers\SleepController;
use App\Http\Requests\Api\V1\ListRequest;
use App\Http\Requests\Api\V1\LogRequest;
use App\Http\Requests\Api\V1\SleepStopRequest;
use App\Http\Resources\V1\LogRecordResource;
use App\Models\Child;
use App\Models\IncidentReport;
use App\Models\Sleep;
use App\Support\Api\ApiResponse;
use App\Support\Api\CurrentNursery;
use App\Support\Api\LogModuleRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

/**
 * /api/v1/logs/{module}: one controller for all daily-log modules.
 * Writes run through each module's web controller (validation, uploads, parent
 * notifications, staff action log); reads are served directly.
 */
class LogController extends ApiController
{
    private const RELATIONS = ['children:id,name,room_id,photo_path', 'room:id,name', 'user:id,name'];

    public function modules()
    {
        return ApiResponse::list(
            collect(LogModuleRegistry::all())->map(fn ($module) => LogModuleRegistry::meta($module))->values()
        );
    }

    /**
     * Query: room_id, child_id, date | from & to (Y-m-d), page, per_page.
     */
    public function index(ListRequest $request, string $module)
    {
        $definition = LogModuleRegistry::get($module);
        $filters = $request->validated();
        $timeField = $definition['time_field'];

        $records = $definition['model']::query()
            ->with(self::RELATIONS)
            ->where('nursery_id', $this->nursery()->id)
            ->when($filters['room_id'] ?? null, fn ($query, $roomId) => $query->where('room_id', $roomId))
            ->when($filters['child_id'] ?? null, fn ($query, $childId) => $query->whereHas('children', fn ($children) => $children->where('children.id', $childId)))
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->whereDate($timeField, $date))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate($timeField, '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate($timeField, '<=', $to))
            ->orderByDesc($timeField)
            ->orderByDesc('id')
            ->paginate($request->perPage());

        return ApiResponse::success([
            'module' => LogModuleRegistry::meta($definition),
            'items' => LogRecordResource::forModule($definition, $records->items()),
            'pagination' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
            ],
        ]);
    }

    /**
     * GET /children/{child}/logs?date=Y-m-d (default today): one child's records of every
     * log type for that day, newest first.
     */
    public function childDay(Request $request, Child $child)
    {
        CurrentNursery::ensureOwns($child);
        $validated = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $validated['date'] ?? now()->toDateString();

        $items = [];
        foreach (LogModuleRegistry::all() as $definition) {
            $timeField = $definition['time_field'];
            try {
                $records = $definition['model']::query()
                    ->with(self::RELATIONS)
                    ->where('nursery_id', $this->nursery()->id)
                    ->whereHas('children', fn ($children) => $children->where('children.id', $child->id))
                    ->whereDate($timeField, $date)
                    ->get();
            } catch (QueryException $e) {
                // A module whose table is not migrated yet must not break the whole day view.
                report($e);
                continue;
            }
            array_push($items, ...LogRecordResource::forModule($definition, $records));
        }

        usort($items, fn ($a, $b) => strcmp((string) $b['time'], (string) $a['time']));

        return ApiResponse::success(['date' => $date, 'items' => $items]);
    }

    public function show(string $module, int $id)
    {
        $definition = LogModuleRegistry::get($module);

        return ApiResponse::success(new LogRecordResource($this->findRecord($definition, $id), $definition));
    }

    public function store(LogRequest $request, string $module)
    {
        $definition = $request->module();
        [$input, $files] = $request->toWebInput();

        $result = $this->forwarder()->call($definition['controller'], 'store', $input, $files, [], $request->errorKeyMap());
        if (!$result->ok() || !$result->id()) {
            return $result->errorResponse();
        }

        $record = $this->findRecord($definition, $result->id());

        return ApiResponse::created(new LogRecordResource($record, $definition), $result->message ?: $definition['label'] . ' saved.');
    }

    /**
     * Full replacement, like the web edit form: send child_ids and every field you want to keep.
     * Existing images are kept unless listed in remove_images[]. Multipart: POST with _method=PUT.
     */
    public function update(LogRequest $request, string $module, int $id)
    {
        $definition = $request->module();
        $record = $this->findRecord($definition, $id);
        [$input, $files] = $request->toWebInput();

        $result = $this->forwarder()->call($definition['controller'], 'update', $input, $files, [$record], $request->errorKeyMap());
        if (!$result->ok()) {
            return $result->errorResponse();
        }

        return ApiResponse::success(
            new LogRecordResource($this->findRecord($definition, $id), $definition),
            $result->message ?: $definition['label'] . ' updated.'
        );
    }

    public function destroy(string $module, int $id)
    {
        $definition = LogModuleRegistry::get($module);
        $record = $this->findRecord($definition, $id);

        $result = $this->forwarder()->call($definition['controller'], 'destroy', [], [], [$record], [], 'DELETE');
        if (!$result->ok()) {
            return $result->errorResponse();
        }

        return ApiResponse::success(null, $definition['label'] . ' deleted.');
    }

    /**
     * Ends the active (today's) sleep for the given children, using the web "Stop sleeping" rules.
     */
    public function stopSleep(SleepStopRequest $request)
    {
        $validated = $request->validated();
        $definition = LogModuleRegistry::get('sleeps');

        $result = $this->forwarder()->call(SleepController::class, 'stopActive', array_filter([
            'sleep_children' => $validated['child_ids'],
            'room_id' => $validated['room_id'] ?? null,
            'sleep_date' => $validated['date'] ?? null,
            'sleep_context_date' => $validated['date'] ?? null,
            'sleep_end_time' => $validated['end_time'] ?? null,
            'sleep_note' => $validated['note'] ?? null,
        ], fn ($value) => $value !== null), [], [], [
            'sleep_children' => 'child_ids',
            'sleep_date' => 'date',
            'sleep_context_date' => 'date',
            'sleep_end_time' => 'end_time',
            'sleep_note' => 'note',
        ]);

        if (!$result->ok()) {
            return $result->errorResponse();
        }

        $ids = collect($result->data['ids'] ?? [$result->data['id'] ?? null])->filter()->all();
        $records = Sleep::with(self::RELATIONS)->where('nursery_id', $this->nursery()->id)->whereIn('id', $ids)->get();

        return ApiResponse::success([
            'items' => LogRecordResource::forModule($definition, $records),
        ], $result->message ?: 'Sleep stopped.');
    }

    public function closeIncident(int $id)
    {
        $definition = LogModuleRegistry::get('incident-reports');
        /** @var IncidentReport $record */
        $record = $this->findRecord($definition, $id);

        $this->forwarder()->call(IncidentReportController::class, 'close', [], [], [$record]);

        return ApiResponse::success(new LogRecordResource($this->findRecord($definition, $id), $definition), 'Incident report closed.');
    }

    private function findRecord(array $definition, int $id): Model
    {
        return $definition['model']::query()
            ->with(self::RELATIONS)
            ->where('nursery_id', $this->nursery()->id)
            ->findOrFail($id);
    }
}
