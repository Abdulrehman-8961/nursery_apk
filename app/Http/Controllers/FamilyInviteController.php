<?php

namespace App\Http\Controllers;

use App\Models\ParentInvitation;
use App\Services\FamilyArea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/** The link in the parent invitation email: set a password (or, if signed in as a parent, add the child). */
class FamilyInviteController extends Controller
{
    public function show(string $token)
    {
        $invitation = ParentInvitation::with('child', 'nursery')->where('token', $token)->firstOrFail();

        // "Sign in" on this page brings the parent back here to add the child.
        if (Auth::guest() && $invitation->isUsable()) {
            session()->put('url.intended', $invitation->url());
        }

        return view('family.invite', [
            'invitation' => $invitation,
            'signedInParent' => Auth::user()?->isParent() ? Auth::user() : null,
            'signedInOther' => Auth::check() && !Auth::user()->isParent(),
        ]);
    }

    public function accept(Request $request, string $token)
    {
        $invitation = ParentInvitation::where('token', $token)->firstOrFail();
        $signedIn = Auth::user();
        $data = $signedIn ? [] : $request->validate([
            'name' => ['required', 'string', 'max:120', \App\Support\SpamName::rule()],
            'password' => ['required', Password::min(8)],
            'password_confirmation' => ['required', 'same:password'],
        ], [
            'password_confirmation.same' => __('The passwords don\'t match.'),
        ]);

        try {
            $user = FamilyArea::accept($invitation, $signedIn, $data['name'] ?? null, $data['password'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors(['invite' => $e->getMessage()]);
        }

        if (!$signedIn) {
            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->forget('url.intended');
        }

        return redirect()->route('family.home', ['child' => $invitation->child_id])
            ->with('status', __('Welcome! You can now follow :name\'s day.', ['name' => $invitation->child?->name]));
    }

    /** Sign out of the wrong account (staff, or another parent) and come back to the invitation. */
    public function signOut(Request $request, string $token)
    {
        $invitation = ParentInvitation::where('token', $token)->firstOrFail();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to($invitation->url());
    }
}
