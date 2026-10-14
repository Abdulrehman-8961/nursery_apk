<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\CustomizeLabelsController;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

/**
 * The nursery's customised option lists (bottle types, activities, moods ...) used by the
 * log forms, from the web CustomizeLabelsController.
 */
class LabelController extends ApiController
{
    private const TYPES = [
        'bottle' => 'bottleData',
        'activity' => 'activityData',
        'solid' => 'solidData',
        'mood' => 'moodData',
        'milestone' => 'milestoneData',
        'health' => 'healthData',
        'cup' => 'cupData',
        'bath' => 'bathData',
        'need' => 'needData',
        'behavior' => 'behaviorData',
    ];

    public function index()
    {
        return ApiResponse::list(array_keys(self::TYPES));
    }

    /**
     * Query: room_id (optional).
     */
    public function show(Request $request, string $type)
    {
        abort_unless(isset(self::TYPES[$type]), 404, 'Unknown label type.');

        $result = $this->forwarder()->call(CustomizeLabelsController::class, self::TYPES[$type], $request->query(), [], [], [], 'GET');

        return $result->ok() ? ApiResponse::success($result->data) : $result->errorResponse();
    }
}
