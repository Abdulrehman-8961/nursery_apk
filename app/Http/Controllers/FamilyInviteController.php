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
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        try {
            $user = FamilyArea::accept($invitation, $signedIn, $data['name'] ?? null, $data['password'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors(['invite' => $e->getMessage()]);
        }

        if (!$signedIn) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        return redirect()->route('family.home', ['child' => $invitation->child_id])
            ->with('status', __('Welcome! You can now follow :name\'s day.', ['name' => $invitation->child?->name]));
    }
}
