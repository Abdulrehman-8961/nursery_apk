<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\StaffActionLogController as WebStaffActionLogController;
use App\Models\StaffActionLog;
use App\Support\Api\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The website's Staff Logs (owner only): who created, updated or deleted which record, with the
 * same six filters. Query: staff_user_id, entity_type, action, date_from, date_to, child_id, page.
 */
class StaffActionLogController extends ApiController
{
    public function index(Request $request)
    {
        $data = $this->forwarder()->viewData(WebStaffActionLogController::class, 'index', $request->only([
            'staff_user_id', 'entity_type', 'action', 'date_from', 'date_to', 'child_id', 'page',
        ]));
        abort_if($data === null, 404, 'Staff logs are not available for this account.');

        $children = $data['childrenById'];
        $logs = $data['logs'];
        $logs->setCollection($logs->getCollection()->map(fn (StaffActionLog $log) => [
            'id' => $log->id,
            'occurred_at' => optional($log->occurred_at ?? $log->created_at)->toIso8601String(),
            'staff' => ['id' => $log->user_id, 'name' => $log->user->name ?? ('User #' . $log->user_id), 'email' => $log->user->email ?? null],
            'action' => $log->action,
            'entity_type' => $log->entity_type,
            'room' => $log->room ? ['id' => $log->room->id, 'name' => $log->room->name] : null,
            'children' => collect((array) ($log->child_ids ?? []))->map(fn ($id) => $children->get((int) $id)?->name ?? ('#' . (int) $id))->values(),
            'details' => $this->details((array) ($log->meta ?? [])),
        ]));

        return ApiResponse::list($logs, null, 'OK', [
            'filters' => [
                'staff' => collect($data['staffUsers'])->map(fn ($staff) => ['id' => $staff->id, 'name' => $staff->name, 'email' => $staff->email])->values(),
                'entity_types' => collect($data['entityTypes'])->filter()->values(),
                'actions' => ['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted'],
            ],
        ]);
    }

    /** The same "Details" column the website builds from the log's meta. */
    private function details(array $meta): array
    {
        $time = fn ($value) => Carbon::parse($value)->format('Y-m-d H:i');

        return array_values(array_filter([
            !empty($meta['title']) ? 'Title: ' . $meta['title'] : null,
            !empty($meta['type']) ? 'Type: ' . $meta['type'] : null,
            !empty($meta['quantity']) ? 'Qty: ' . $meta['quantity'] . (!empty($meta['unit']) ? ' ' . $meta['unit'] : '') : null,
            !empty($meta['sign_type']) ? 'Sign: ' . $meta['sign_type'] : null,
            !empty($meta['start_time']) ? 'Start: ' . $time($meta['start_time']) : null,
            !empty($meta['end_time']) ? 'End: ' . $time($meta['end_time']) : null,
            !empty($meta['note']) ? 'Note: ' . Str::limit($meta['note'], 120) : null,
            !empty($meta['body']) ? 'Body: ' . Str::limit($meta['body'], 120) : null,
        ]));
    }
}
