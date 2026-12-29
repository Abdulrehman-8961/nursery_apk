<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ChildAbsenceController as WebChildAbsenceController;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

/** The app's "Mark remaining children absent" (section 5), through the website's own action. */
class ChildAbsenceController extends ApiController
{
    public function store(Request $request)
    {
        $result = $this->forwarder()->call(WebChildAbsenceController::class, 'store', $request->only(['date', 'reason', 'note', 'child_ids']));

        return ApiResponse::success($result->data, $result->data['message'] ?? 'Saved.');
    }
}
