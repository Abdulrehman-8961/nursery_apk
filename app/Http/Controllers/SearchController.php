<?php

namespace App\Http\Controllers;

use App\Support\GlobalSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The search box in the top bar: finds children, staff and records (incidents, policies
 * and outings) in the signed-in user's nursery. JSON for the live results under the box.
 */
class SearchController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && in_array($user->role, ['nursery', 'staff'], true), 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $query = trim((string) $request->query('q', ''));
        $groups = GlobalSearch::run($nursery->id, $query, $user->role === 'nursery');

        if ($request->wantsJson()) {
            return response()->json(['query' => $query, 'groups' => $groups]);
        }

        return view('search.index', ['query' => $query, 'groups' => $groups]);
    }
}
