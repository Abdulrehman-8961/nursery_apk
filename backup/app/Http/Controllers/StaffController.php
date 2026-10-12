<?php

namespace App\Http\Controllers;

use App\Mail\StaffInvitationMail;
use App\Models\Room;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class StaffController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();

        // Staff members should not access the staff management page.
        if ($user->role !== 'nursery') {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if (!$user->nursery_id) {
            $user->nursery_id = $nursery->id;
            $user->save();
        }

        $staff = User::where('nursery_id', $nursery->id)
            ->where('role', 'staff')
            ->with('rooms')
            ->orderBy('name')
            ->get();

        $rooms = Room::where('nursery_id', $nursery->id)->orderBy('name')->get();

        $pendingInvites = collect();
        $canManageStaff = $user->role === 'nursery';

        if ($canManageStaff) {
            $pendingInvites = StaffInvitation::where('nursery_id', $nursery->id)
                ->whereNull('accepted_at')
                ->orderByDesc('created_at')
                ->get();
        }

        return view('staff.index', compact('nursery', 'staff', 'rooms', 'pendingInvites', 'canManageStaff'));
    }

    public function edit(User $staff)
    {
        $user = Auth::user();

        if ($user->role !== 'nursery') {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if ($staff->role !== 'staff' || $staff->nursery_id !== $nursery->id) {
            abort(403);
        }

        $rooms = Room::where('nursery_id', $nursery->id)->orderBy('name')->get();

        return view('staff.edit', compact('nursery', 'staff', 'rooms'));
    }

    public function update(Request $request, User $staff)
    {
        $user = Auth::user();

        if ($user->role !== 'nursery') {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if ($staff->role !== 'staff' || $staff->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'rooms' => ['nullable', 'array'],
            'rooms.*' => ['integer'],
        ]);

        $roomIds = $validated['rooms'] ?? [];
        $rooms = [];
        if (!empty($roomIds)) {
            $rooms = Room::whereIn('id', $roomIds)
                ->where('nursery_id', $nursery->id)
                ->pluck('id')
                ->all();

            if (count($rooms) !== count($roomIds)) {
                return redirect()->back()->withErrors(['rooms' => 'Please select valid rooms.']);
            }
        }

        $staff->name = $validated['name'];
        $staff->save();
        $staff->rooms()->sync($rooms);

        return redirect()->route('staff.index')->with('status', 'Staff member updated.');
    }

    public function destroy(User $staff)
    {
        $user = Auth::user();

        if ($user->role !== 'nursery') {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if ($staff->role !== 'staff' || $staff->nursery_id !== $nursery->id) {
            abort(403);
        }

        $profileImagePath = $staff->profile_image_path;

        DB::transaction(function () use ($staff) {
            $staff->rooms()->detach();
            $staff->delete();
        });

        $this->deleteUpload($profileImagePath);

        return redirect()->route('staff.index')->with('status', 'Staff member removed.');
    }

    public function destroyInvitation(StaffInvitation $invitation)
    {
        $user = Auth::user();

        if ($user->role !== 'nursery') {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if ((int) $invitation->nursery_id !== (int) $nursery->id || $invitation->accepted_at) {
            abort(403);
        }

        $invitation->delete();

        return redirect()->route('staff.index')->with('status', 'Invitation removed.');
    }

    public function invite(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'nursery') {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'rooms' => ['required', 'array'],
            'rooms.*' => ['integer'],
        ]);

        $email = strtolower($validated['email']);
        $roomIds = $validated['rooms'];

        $existingUser = User::where('email', $email)->first();
        if ($existingUser) {
            return redirect()->route('staff.index')
                ->withErrors(['email' => 'A user with this email already exists.']);
        }

        $alreadyStaff = User::where('email', $email)
            ->where('nursery_id', $nursery->id)
            ->where('role', 'staff')
            ->exists();

        if ($alreadyStaff) {
            return redirect()->route('staff.index')
                ->withErrors(['email' => 'This staff member already exists.']);
        }

        $rooms = Room::whereIn('id', $roomIds)->where('nursery_id', $nursery->id)->pluck('id')->all();
        if (count($rooms) !== count($roomIds)) {
            return redirect()->route('staff.index')
                ->withErrors(['rooms' => 'Please select valid rooms.']);
        }

        StaffInvitation::where('email', $email)
            ->where('nursery_id', $nursery->id)
            ->whereNull('accepted_at')
            ->delete();

        $rawToken = Str::random(64);
        $invitation = StaffInvitation::create([
            'nursery_id' => $nursery->id,
            'invited_by' => $user->id,
            'email' => $email,
            'token' => hash('sha256', $rawToken),
            'rooms' => $rooms,
            'expires_at' => now()->addDays(7),
        ]);

        $inviteUrl = route('staff.invite.show', ['token' => $rawToken]);

        try {
            Mail::to($email)->send(new StaffInvitationMail($invitation, $inviteUrl));
        } catch (\Throwable $e) {
            return redirect()->route('staff.index')
                ->withErrors(['email' => 'Invitation email could not be sent. Check mail settings.']);
        }

        return redirect()->route('staff.index')->with('status', 'Invitation sent.');
    }

    private function deleteUpload(?string $path): void
    {
        if (!$path) {
            return;
        }

        $fullPath = public_path($path);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
