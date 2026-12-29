<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\QueryException;

class StaffInvitationController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    public function show(string $token)
    {
        try {
            $invitation = $this->findInvitation($token);
        } catch (\Throwable $e) {
            report($e);
            return view('staff.accept-error', [
                'message' => 'We could not load this invitation due to a server/database error. Please try again in a moment.',
            ]);
        }

        if (!$invitation) {
            return view('staff.invite-expired');
        }

        return view('staff.accept', compact('invitation', 'token'));
    }

    public function store(Request $request, string $token)
    {
        try {
            $invitation = $this->findInvitation($token);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()->withInput()->withErrors([
                'db' => 'We could not process your invitation due to a server/database error. Please try again.',
            ]);
        }

        if (!$invitation) {
            return view('staff.invite-expired');
        }

        $existingUser = User::where('email', $invitation->email)->first();
        if ($existingUser) {
            return redirect()->back()->withErrors(['email' => 'An account with this email already exists.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', \App\Support\SpamName::rule()],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            DB::transaction(function () use ($validated, $invitation) {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $invitation->email,
                    'password' => Hash::make($validated['password']),
                    'role' => 'staff',
                    'nursery_id' => $invitation->nursery_id,
                    'email_verified_at' => now(),
                ]);

                $roomIds = $invitation->rooms ?? [];
                if (!empty($roomIds)) {
                    $rooms = Room::whereIn('id', $roomIds)
                        ->where('nursery_id', $invitation->nursery_id)
                        ->pluck('id')
                        ->all();
                    $user->rooms()->sync($rooms);
                }

                $invitation->accepted_at = now();
                $invitation->save();
            });
        } catch (QueryException $e) {
            report($e);
            return redirect()->back()->withInput()->withErrors([
                'db' => 'Database error: ' . ($e->getMessage() ?: 'Unknown error'),
            ]);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()->withInput()->withErrors([
                'db' => 'Server error: ' . ($e->getMessage() ?: 'Unknown error'),
            ]);
        }

        return redirect()->route('login')->with('status', 'Your account is ready. Please log in.');
    }

    private function findInvitation(string $token)
    {
        $hash = hash('sha256', $token);

        return StaffInvitation::where('token', $hash)
            ->whereNull('accepted_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();
    }
}
