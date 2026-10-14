<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\MobileController;
use App\Http\Controllers\Controller;
use App\Models\Nursery;
use App\Services\Api\ForwardResult;
use App\Services\Api\WebActionForwarder;
use App\Support\Api\CurrentNursery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

abstract class ApiController extends Controller
{
    protected function nursery(): Nursery
    {
        return CurrentNursery::require(request()->user());
    }

    protected function forwarder(): WebActionForwarder
    {
        return app(WebActionForwarder::class);
    }

    /**
     * Existing mobile API controller; its read payloads (dashboard, sections, plans ...) are reused as-is.
     */
    protected function mobile(): MobileController
    {
        return app(MobileController::class);
    }

    protected function mobileData(JsonResponse $response): array
    {
        return (array) $response->getData(true);
    }

    /**
     * Id of the record a Blade form action redirected to, e.g. /children/15/edit -> 15.
     */
    protected function redirectedId(ForwardResult $result, string $segment): ?int
    {
        if (!$result->response instanceof RedirectResponse) {
            return null;
        }

        return preg_match('#/' . preg_quote($segment, '#') . '/(\d+)#', $result->response->getTargetUrl(), $match)
            ? (int) $match[1]
            : null;
    }
}
