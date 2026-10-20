<?php

namespace App\Http\Controllers\Api\V1;

use App\Support\Api\ApiResponse;
use App\Support\Api\WebPages;

/**
 * Read-only website pages (Ofsted Ready, outing register / cards / checklist / risk
 * assessments) with their rows, statuses and links translated for the app.
 */
class WebPageController extends ApiController
{
    public function show(string $page)
    {
        abort_unless(WebPages::exists($page), 404, 'Unknown page.');
        $payload = app(WebPages::class)->build($page);
        abort_if($payload === null, 404, 'This page is not available for this account.');

        return ApiResponse::success(['page' => $page] + $payload);
    }
}
