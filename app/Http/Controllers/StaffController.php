<?php

namespace App\Http\Controllers;

use App\Support\HandlesUploads;
use App\Mail\StaffInvitationMail;
use App\Models\Room;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

class StaffController extends Controller
{
    use HandlesUploads;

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

    public function create()
    {
        $user = Auth::user();
        abort_unless(($user->role ?? null) === 'nursery', 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_if(!$nursery, 404);
        $rooms = Room::where('nursery_id', $nursery->id)->visible()->orderBy('name')->get();

        return view('staff.create', compact('nursery', 'rooms'));
    }

    /** A blank new-staff form to fill in by hand in the office. */
    public function blankForm()
    {
        $user = Auth::user();
        abort_unless(($user->role ?? null) === 'nursery', 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_if(!$nursery, 404);
        $rooms = Room::where('nursery_id', $nursery->id)->visible()->orderBy('name')->get();

        return Pdf::loadView('pdf.staff_blank_form', compact('nursery', 'rooms'))
            ->setPaper('a4', 'portrait')
            ->download('new-staff-form.pdf');
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        abort_unless(($user->role ?? null) === 'nursery', 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_if(!$nursery, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'staff_profile_details' => ['nullable', 'array'],
            'staff_profile_details.phone' => ['nullable', 'string', 'max:50'],
            'staff_profile_details.job_title' => ['nullable', 'string', 'max:255'],
            'staff_profile_details.start_date' => ['nullable', 'date'],
            'rooms' => ['nullable', 'array'],
            'rooms.*' => ['integer'],
        ]);

        $roomIds = Room::query()
            ->where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['rooms'] ?? [])
            ->pluck('id')
            ->all();
        if (count($roomIds) !== count($validated['rooms'] ?? [])) {
            return back()->withErrors(['rooms' => 'Please select valid rooms.'])->withInput();
        }

        $staff = DB::transaction(function () use ($validated, $nursery, $roomIds) {
            $member = User::create([
                'nursery_id' => $nursery->id,
                'name' => $validated['name'],
                'email' => strtolower($validated['email']),
                'password' => Hash::make($validated['password']),
                'role' => 'staff',
                'staff_profile_details' => collect($validated['staff_profile_details'] ?? [])->map(fn ($value) => $value === '' ? null : $value)->all(),
            ]);
            $member->email_verified_at = now();
            $member->save();
            $member->rooms()->sync($roomIds);

            return $member;
        });

        return redirect()->route('staff.edit', $staff)->with('status', 'Staff member added directly.');
    }

    public function downloadProfile(User $staff)
    {
        $user = Auth::user();
        $nursery = $user?->nursery ?? $user?->ownedNursery;
        abort_unless($nursery && (int) $staff->nursery_id === (int) $nursery->id && $staff->role === 'staff', 403);
        // Staff may print only their own profile (it holds personal details).
        abort_unless($user->role === 'nursery' || (int) $user->id === (int) $staff->id, 403);
        $staff->load(['rooms', 'staffDocuments']);

        return Pdf::loadView('pdf.staff_profile', compact('nursery', 'staff'))
            ->setPaper('a4', 'portrait')
            ->download((Str::slug($staff->name) ?: 'staff') . '-profile.pdf');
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

        $validated = $request->validate($this->profileRules() + [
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
        $staff->dbs_expiry_date = $validated['dbs_expiry_date'] ?? null;
        $staff->training_certificate_expiry_date = $validated['training_certificate_expiry_date'] ?? null;
        $staff->staff_profile_details = collect($validated['staff_profile_details'] ?? [])
            ->map(fn ($value) => $value === '' ? null : $value)
            ->all();
        $staff->save();
        $staff->rooms()->sync($rooms);

        return redirect()->route('staff.index')->with('status', 'Staff member updated.');
    }

    /** Profile fields only the nursery owner sets; staff see them on "My Profile" but cannot change them. */
    public const OWNER_ONLY_PROFILE_FIELDS = ['job_title', 'employment_type', 'start_date', 'notes'];

    /**
     * "My Profile": a staff member fills in their own staff file details (personal,
     * qualification, checks, emergency contact). Rooms and employment stay with the owner.
     */
    public function myProfile()
    {
        $user = Auth::user();
        abort_unless(($user->role ?? null) === 'staff' && $user->nursery_id, 403);

        $staff = $user->load('rooms');
        $nursery = $user->nursery;
        $rooms = $staff->rooms;
        $selfService = true;

        return view('staff.edit', compact('nursery', 'staff', 'rooms', 'selfService'));
    }

    public function updateMyProfile(Request $request)
    {
        $user = Auth::user();
        abort_unless(($user->role ?? null) === 'staff' && $user->nursery_id, 403);

        $rules = collect($this->profileRules())
            ->reject(fn ($rule, $field) => in_array(\Illuminate\Support\Str::after($field, 'staff_profile_details.'), self::OWNER_ONLY_PROFILE_FIELDS, true))
            ->all();
        $validated = $request->validate($rules);

        $current = $user->staff_profile_details ?? [];
        $submitted = collect($validated['staff_profile_details'] ?? [])
            ->except(self::OWNER_ONLY_PROFILE_FIELDS)
            ->map(fn ($value) => $value === '' ? null : $value)
            ->all();

        $user->name = $validated['name'];
        $user->dbs_expiry_date = $validated['dbs_expiry_date'] ?? null;
        $user->training_certificate_expiry_date = $validated['training_certificate_expiry_date'] ?? null;
        $user->staff_profile_details = array_merge($current, $submitted);
        $user->save();

        return redirect()->route('staff.my-profile')->with('status', 'Your profile has been saved.');
    }

    /** Validation for the staff file fields shared by the owner's edit page and "My Profile". */
    private function profileRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'dbs_expiry_date' => ['nullable', 'date'],
            'training_certificate_expiry_date' => ['nullable', 'date'],
            'staff_profile_details' => ['nullable', 'array'],
            'staff_profile_details.preferred_name' => ['nullable', 'string', 'max:255'],
            'staff_profile_details.date_of_birth' => ['nullable', 'date'],
            'staff_profile_details.phone' => ['nullable', 'string', 'max:50'],
            'staff_profile_details.address' => ['nullable', 'string', 'max:1000'],
            'staff_profile_details.national_insurance_number' => ['nullable', 'string', 'max:50'],
            'staff_profile_details.job_title' => ['nullable', 'string', 'max:255'],
            'staff_profile_details.start_date' => ['nullable', 'date'],
            'staff_profile_details.employment_type' => ['nullable', 'string', 'max:100'],
            'staff_profile_details.qualification' => ['nullable', 'string', 'max:255'],
            'staff_profile_details.dbs_number' => ['nullable', 'string', 'max:100'],
            'staff_profile_details.paediatric_first_aid_expiry' => ['nullable', 'date'],
            'staff_profile_details.emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'staff_profile_details.emergency_contact_relationship' => ['nullable', 'string', 'max:100'],
            'staff_profile_details.emergency_contact_phone' => ['nullable', 'string', 'max:50'],
            'staff_profile_details.notes' => ['nullable', 'string', 'max:2000'],
        ];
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
}
