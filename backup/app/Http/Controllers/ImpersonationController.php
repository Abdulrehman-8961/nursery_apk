<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function start(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        if (!Impersonation::isEnabled()) {
            abort(404);
        }

        if (!$currentUser || ($currentUser->role ?? null) !== 'super_admin') {
            abort(403);
        }

        if (Impersonation::isImpersonating()) {
            return back()->withErrors([
                'impersonation' => 'Return to your own account before switching again.',
            ]);
        }

        if ((int) $currentUser->id === (int) $user->id) {
            return back()->withErrors([
                'impersonation' => 'You are already using this account.',
            ]);
        }

        Impersonation::start($currentUser);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->to($this->dashboardPathFor($user));
    }

    public function stop(Request $request): RedirectResponse
    {
        $originalUserId = Impersonation::originalUserId();

        if (!$originalUserId) {
            return redirect()->route('home');
        }

        $originalUser = User::find($originalUserId);

        Impersonation::stop();

        if (!$originalUser) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'impersonation' => 'The original account is no longer available.',
            ]);
        }

        Auth::login($originalUser);
        $request->session()->regenerate();

        return redirect()
            ->route('super_admin.users.index')
            ->with('status', 'You are back in your Super Admin account.');
    }

    private function dashboardPathFor(User $user): string
    {
        if (($user->role ?? null) === 'super_admin') {
            return route('super_admin.index');
        }

        return route('home');
    }
}
