<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffSwitchController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function switch(Request $request, User $target)
    {
        $user = Auth::user();

        if (!$user || ($user->role ?? null) !== 'staff') {
            abort(403);
        }

        if (($target->role ?? null) !== 'staff') {
            abort(403);
        }

        if (!$user->nursery_id || (int) $target->nursery_id !== (int) $user->nursery_id) {
            abort(403);
        }

        // No-op when selecting current user.
        if ((int) $target->id === (int) $user->id) {
            return back();
        }

        Auth::loginUsingId($target->id);
        $request->session()->regenerate();

        return redirect()->route('home');
    }
}

