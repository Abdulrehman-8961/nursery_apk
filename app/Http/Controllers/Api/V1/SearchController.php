<?php

namespace App\Http\Controllers\Api\V1;

use App\Support\Api\ApiResponse;
use App\Support\GlobalSearch;
use Illuminate\Http\Request;

/** The app's search: the same children, staff and records as the website's top bar search. */
class SearchController extends ApiController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = trim((string) $request->query('q', ''));

        return ApiResponse::success([
            'query' => $query,
            'groups' => GlobalSearch::run($this->nursery()->id, $query, ($user->role ?? null) === 'nursery'),
        ]);
    }
}
