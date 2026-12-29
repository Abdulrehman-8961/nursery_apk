<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Room;
use App\Models\StaffAttendanceSession;
use App\Models\User;
use App\Services\AttendanceLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffRecordsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $selectedDate = $this->parseDate($request->get('date'))->toDateString();
        $canManageStaff = ($user->role ?? null) === 'nursery';

        $staffQuery = User::query()
            ->with('rooms:id,name')
            ->where('nursery_id', $nursery->id)
            ->where('role', 'staff')
            ->orderBy('name');

        if (!$canManageStaff) {
            $staffQuery->where('id', $user->id);
        }

        $staff = $staffQuery->get();
        $staffIds = $staff->pluck('id')->all();

        $rooms = Room::query()
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        $sessionRows = StaffAttendanceSession::query()
            ->with('room:id,name')
            ->where('nursery_id', $nursery->id)
            ->where('session_date', $selectedDate)
            ->whereIn('staff_user_id', $staffIds ?: [0])
            ->orderBy('sequence')
            ->orderBy('id')
            ->get();

        $sessionGroups = $sessionRows->groupBy(fn (StaffAttendanceSession $session) => $session->staff_user_id . ':' . $session->period);
        $sessions = $sessionGroups->map(fn ($items) => $items->last());
        $sessionCounts = $sessionGroups->map(fn ($items) => $items->count());

        $expiryLimit = now()->addDays(45)->endOfDay();
        $stats = [
            'total' => $staff->count(),
            'dbs_expiring' => $staff->filter(fn (User $member) => $member->dbs_expiry_date && $member->dbs_expiry_date->lte($expiryLimit))->count(),
            'training_expiring' => $staff->filter(fn (User $member) => $member->training_certificate_expiry_date && $member->training_certificate_expiry_date->lte($expiryLimit))->count(),
            'signed_in_today' => $sessionRows->filter(fn (StaffAttendanceSession $session) => $session->checked_in_at && !$session->checked_out_at)->count(),
        ];

        return view('staff.records', compact(
            'nursery',
            'staff',
            'rooms',
            'sessions',
            'sessionCounts',
            'selectedDate',
            'canManageStaff',
            'stats'
        ));
    }

    public function signInOut(Request $request)
    {
        return $this->index($request);
    }

    public function dbsRecords()
    {
        return $this->showSection('dbs-records');
    }

    public function trainingCertificates()
    {
        return $this->showSection('training-certificates');
    }

    public function references()
    {
        return $this->showSection('references');
    }

    public function contracts()
    {
        return $this->showSection('contracts');
    }

    public function keyChildren(Request $request)
    {
        return $this->showSection('key-children', $request);
    }

    public function keyChildrenPrint(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        abort_if(!$nursery, 404);

        $rooms = Room::query()->where('nursery_id', $nursery->id)->visible()->orderBy('name')->get();
        // No room_id prints every room; a room_id prints just that room (e.g. Green Room).
        $selectedRoomId = (int) ($request->integer('room_id') ?: 0);
        $room = $selectedRoomId ? $rooms->firstWhere('id', $selectedRoomId) : null;
        abort_if($selectedRoomId && !$room, 422, 'Choose a visible room to print the chart.');

        $staff = User::query()
            ->where('nursery_id', $nursery->id)
            ->where('role', 'staff')
            ->with('rooms:id,name')
            ->orderBy('name')
            ->get();
        $groups = $this->keyChildrenRows($staff, $rooms, $selectedRoomId, $nursery->id)->groupBy('status');

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.staff_key_children', compact('nursery', 'room', 'groups'))
            ->download('key-children-' . \Illuminate\Support\Str::slug($room->name ?? 'all rooms') . '.pdf');
    }

    public function attendanceHistory(Request $request, User $staff)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if ($staff->nursery_id !== $nursery->id || ($staff->role ?? null) !== 'staff') {
            abort(404);
        }

        if (($user->role ?? null) === 'staff' && (int) $staff->id !== (int) $user->id) {
            abort(403);
        }

        $selectedDate = $this->parseDate($request->get('date'))->toDateString();
        $sessions = StaffAttendanceSession::query()
            ->with('room:id,name')
            ->where('nursery_id', $nursery->id)
            ->where('staff_user_id', $staff->id)
            ->whereDate('session_date', $selectedDate)
            ->orderByRaw("case when period = 'am' then 0 else 1 end")
            ->orderBy('sequence')
            ->orderBy('id')
            ->get();

        $stats = [
            'cycles' => $sessions->count(),
            'completed' => $sessions->filter(fn (StaffAttendanceSession $session) => $session->checked_in_at && $session->checked_out_at)->count(),
            'open' => $sessions->filter(fn (StaffAttendanceSession $session) => $session->checked_in_at && !$session->checked_out_at)->count(),
        ];

        return view('staff.attendance_history', compact('nursery', 'staff', 'sessions', 'selectedDate', 'stats'));
    }

    public function storeAttendance(Request $request, AttendanceLogService $attendanceLog)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $validated = $request->validate([
            'staff_user_id' => ['required', 'integer', 'exists:users,id'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'period' => ['required', 'in:am,pm'],
            'action' => ['required', 'in:check_in,check_out'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $staffMember = User::query()
            ->where('id', (int) $validated['staff_user_id'])
            ->where('nursery_id', $nursery->id)
            ->where('role', 'staff')
            ->firstOrFail();

        if (($user->role ?? null) === 'staff' && (int) $staffMember->id !== (int) $user->id) {
            abort(403);
        }

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $roomExists = Room::query()
                ->where('id', (int) $roomId)
                ->where('nursery_id', $nursery->id)
                ->exists();

            if (!$roomExists) {
                return back()->withErrors(['room_id' => 'Please select a valid room.'])->withInput();
            }
        }

        $at = now();
        $openSession = StaffAttendanceSession::query()
            ->where('staff_user_id', $staffMember->id)
            ->whereDate('session_date', $at->toDateString())
            ->where('period', $validated['period'])
            ->whereNotNull('checked_in_at')
            ->whereNull('checked_out_at')
            ->orderByDesc('sequence')
            ->orderByDesc('id')
            ->first();

        if ($validated['action'] === 'check_in') {
            if ($openSession) {
                return back()->withErrors([
                    'action' => $staffMember->name . ' is already signed in for ' . strtoupper($validated['period']) . '.',
                ])->withInput();
            }

            $attendanceLog->checkInStaff($nursery->id, $staffMember->id, $roomId, $user->id, $at, $validated['period'], $validated['note'] ?? null);
            $message = $staffMember->name . ' signed in for ' . strtoupper($validated['period']) . '.';
        } else {
            if (!$openSession) {
                return back()->withErrors([
                    'action' => $staffMember->name . ' must sign in before signing out for ' . strtoupper($validated['period']) . '.',
                ])->withInput();
            }

            $roomId = $roomId ?: $openSession->room_id;
            $attendanceLog->checkOutStaff($nursery->id, $staffMember->id, $roomId, $user->id, $at, $validated['period'], $validated['note'] ?? null);
            $message = $staffMember->name . ' signed out for ' . strtoupper($validated['period']) . '.';
        }

        return back()->with('status', $message);
    }

    private function showSection(string $section, ?Request $request = null)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $canManageStaff = ($user->role ?? null) === 'nursery';
        $rooms = Room::query()->where('nursery_id', $nursery->id)->visible()->orderBy('name')->get();
        $selectedRoomId = $section === 'key-children' ? (int) ($request?->integer('room_id') ?: 0) : 0;
        if ($selectedRoomId && !$rooms->contains('id', $selectedRoomId)) {
            abort(422, 'Please choose a visible room.');
        }

        $staff = $this->staffQuery($nursery->id, $user, $canManageStaff)
            ->when($selectedRoomId, fn ($query) => $query->whereHas('rooms', fn ($roomQuery) => $roomQuery->where('rooms.id', $selectedRoomId)))
            ->with(['rooms:id,name', 'staffDocuments'])
            ->get();

        $childrenByRoom = Child::query()
            ->where('nursery_id', $nursery->id)
            ->when($selectedRoomId, fn ($query) => $query->where('room_id', $selectedRoomId))
            ->select('id', 'name', 'room_id')
            ->orderBy('name')
            ->get()
            ->groupBy('room_id');

        $meta = $this->sectionMeta($section, $canManageStaff);
        $rows = $section === 'key-children'
            ? $this->keyChildrenRows($staff, $rooms, $selectedRoomId, $nursery->id)
            : $staff->map(fn (User $member) => $this->sectionRow($member, $section, $childrenByRoom, $canManageStaff));

        // Key children has one row per room a staff member works in, so each member counts once.
        $members = $rows->groupBy(fn (array $row) => $row['member']->id);
        $ready = $members->filter(fn ($memberRows) => $memberRows->contains('needs_review', false))->count();
        $stats = [
            'total' => $members->count(),
            'ready' => $ready,
            'review' => $members->count() - $ready,
        ];

        return view('staff.record_section', compact('nursery', 'staff', 'section', 'meta', 'rows', 'stats', 'canManageStaff', 'rooms', 'selectedRoomId'));
    }

    private function staffQuery(int $nurseryId, User $user, bool $canManageStaff)
    {
        $query = User::query()
            ->where('nursery_id', $nurseryId)
            ->where('role', 'staff')
            ->orderBy('name');

        if (!$canManageStaff) {
            $query->where('id', $user->id);
        }

        return $query;
    }

    private function sectionMeta(string $section, bool $canManageStaff): array
    {
        $staffFileAction = $canManageStaff
            ? ['label' => 'Staff Profiles', 'route' => route('staff.index')]
            : ['label' => 'Sign In / Out', 'route' => route('staff.records.sign-in-out')];

        return match ($section) {
            'dbs-records' => [
                'title' => 'DBS Records',
                'subtitle' => 'DBS expiry dates and review status for each staff file.',
                'primary_action' => $staffFileAction,
            ],
            'training-certificates' => [
                'title' => 'Training Certificates',
                'subtitle' => 'Training certificate expiry dates and renewal checks.',
                'primary_action' => ['label' => 'Staff Report', 'route' => route('reports.staff-activity.index')],
            ],
            'references' => [
                'title' => 'References',
                'subtitle' => 'Reference checklist for staff files.',
                'primary_action' => $staffFileAction,
            ],
            'contracts' => [
                'title' => 'Contracts',
                'subtitle' => 'Staff contract checklist and profile file access.',
                'primary_action' => ['label' => 'Print Options', 'route' => route('reports.print-customisation')],
            ],
            'key-children' => [
                'title' => 'Key Children',
                'subtitle' => 'Staff in order of rooms with the children in each room. View and print only.',
                'primary_action' => ['label' => 'List of children', 'route' => route('children.index')],
            ],
            default => abort(404),
        };
    }

    private function sectionRow(User $member, string $section, $childrenByRoom, bool $canManageStaff): array
    {
        return match ($section) {
            'dbs-records' => $this->dbsRow($member, $canManageStaff),
            'training-certificates' => $this->trainingRow($member, $canManageStaff),
            'references' => $this->referencesRow($member, $canManageStaff),
            'contracts' => $this->contractsRow($member, $canManageStaff),
            default => abort(404),
        };
    }

    private function dbsRow(User $member, bool $canManageStaff): array
    {
        $expiry = $member->dbs_expiry_date;
        $documentCount = $member->staffDocuments->where('category', 'dbs')->count();
        $needsReview = !$expiry || $expiry->lte(now()->addDays(45)->endOfDay()) || $documentCount === 0;

        return [
            'member' => $member,
            'status' => !$expiry ? 'Missing' : ($needsReview ? 'Due soon' : 'Current'),
            'badge_class' => !$expiry ? 'bg-secondary' : ($needsReview ? 'bg-warning text-dark' : 'bg-success'),
            'needs_review' => $needsReview,
            'details' => [
                'DBS expiry: ' . (optional($expiry)->format('d/m/Y') ?: 'Missing'),
                'Uploaded DBS files: ' . $documentCount,
                'Rooms: ' . ($member->rooms->pluck('name')->join(', ') ?: 'No rooms'),
                'Email: ' . $member->email,
            ],
            'actions' => $this->staffActions($member, $canManageStaff),
        ];
    }

    private function trainingRow(User $member, bool $canManageStaff): array
    {
        $expiry = $member->training_certificate_expiry_date;
        $documentCount = $member->staffDocuments->where('category', 'training_certificate')->count();
        $needsReview = !$expiry || $expiry->lte(now()->addDays(45)->endOfDay()) || $documentCount === 0;

        return [
            'member' => $member,
            'status' => !$expiry ? 'Missing' : ($needsReview ? 'Due soon' : 'Current'),
            'badge_class' => !$expiry ? 'bg-secondary' : ($needsReview ? 'bg-warning text-dark' : 'bg-success'),
            'needs_review' => $needsReview,
            'details' => [
                'Training expiry: ' . (optional($expiry)->format('d/m/Y') ?: 'Missing'),
                'Uploaded certificates: ' . $documentCount,
                'Rooms: ' . ($member->rooms->pluck('name')->join(', ') ?: 'No rooms'),
                'Email: ' . $member->email,
            ],
            'actions' => $this->staffActions($member, $canManageStaff),
        ];
    }

    private function referencesRow(User $member, bool $canManageStaff): array
    {
        $referenceOne = $member->staffDocuments->where('category', 'reference_1')->count();
        $referenceTwo = $member->staffDocuments->where('category', 'reference_2')->count();
        $complete = $referenceOne > 0 && $referenceTwo > 0;
        return [
            'member' => $member,
            'status' => $complete ? 'Both uploaded' : 'Needs review',
            'badge_class' => $complete ? 'bg-success' : 'bg-warning text-dark',
            'needs_review' => !$complete,
            'details' => [
                'Reference 1: ' . ($referenceOne ? 'Uploaded' : 'Missing'),
                'Reference 2: ' . ($referenceTwo ? 'Uploaded' : 'Missing'),
                'Rooms: ' . ($member->rooms->pluck('name')->join(', ') ?: 'No rooms'),
                'Email: ' . $member->email,
            ],
            'actions' => $this->staffActions($member, $canManageStaff),
        ];
    }

    private function contractsRow(User $member, bool $canManageStaff): array
    {
        $contractCount = $member->staffDocuments->where('category', 'contract')->count();
        return [
            'member' => $member,
            'status' => $contractCount ? 'Uploaded' : 'Missing',
            'badge_class' => $contractCount ? 'bg-success' : 'bg-warning text-dark',
            'needs_review' => $contractCount === 0,
            'details' => [
                'Uploaded contracts: ' . $contractCount,
                'DBS expiry: ' . (optional($member->dbs_expiry_date)->format('d/m/Y') ?: 'Missing'),
                'Training expiry: ' . (optional($member->training_certificate_expiry_date)->format('d/m/Y') ?: 'Missing'),
            ],
            'actions' => $this->staffActions($member, $canManageStaff),
        ];
    }

    /**
     * The key children chart: staff in order of rooms, one row per room a member works in.
     * Status is the room and details are that room's children, one per row. The chart is for
     * viewing and printing only, so rows carry no links.
     */
    private function keyChildrenRows($staff, $rooms, int $selectedRoomId, int $nurseryId)
    {
        $chartRooms = $selectedRoomId ? $rooms->where('id', $selectedRoomId) : $rooms;
        $childrenByRoom = Child::query()
            ->where('nursery_id', $nurseryId)
            ->whereIn('room_id', $chartRooms->pluck('id'))
            ->orderBy('name')
            ->get(['id', 'name', 'room_id'])
            ->groupBy('room_id');

        $rows = collect();
        foreach ($chartRooms as $room) {
            $children = $childrenByRoom->get($room->id, collect())->pluck('name')->all();
            foreach ($staff->filter(fn (User $member) => $member->rooms->contains('id', $room->id)) as $member) {
                $rows->push($this->keyChildrenRow($member, $room->name, $children));
            }
        }

        // Staff without a visible room come last on the all-rooms chart.
        if (!$selectedRoomId) {
            $visibleIds = $rooms->pluck('id');
            foreach ($staff->filter(fn (User $member) => $member->rooms->pluck('id')->intersect($visibleIds)->isEmpty()) as $member) {
                $rows->push($this->keyChildrenRow($member, null, []));
            }
        }

        return $rows;
    }

    private function keyChildrenRow(User $member, ?string $roomName, array $children): array
    {
        return [
            'member' => $member,
            'status' => $roomName ?? 'No room',
            'badge_class' => $roomName ? 'bg-primary' : 'bg-secondary',
            'needs_review' => $children === [],
            'details' => $children,
            'actions' => [],
        ];
    }

    private function staffActions(User $member, bool $canManageStaff): array
    {
        $actions = [
            ['label' => 'Staff Report', 'url' => route('reports.staff-activity.index', ['user_id' => $member->id])],
        ];

        if ($canManageStaff) {
            array_unshift($actions, ['label' => 'Edit Staff File', 'url' => route('staff.edit', $member)]);
        }

        $actions[] = ['label' => 'Documents', 'url' => route('staff.documents.index', $member)];
        $actions[] = ['label' => 'Print Profile', 'url' => route('staff.profile.download', $member)];

        return $actions;
    }

    private function parseDate(?string $date): Carbon
    {
        try {
            return $date ? Carbon::parse($date) : now();
        } catch (\Throwable $exception) {
            return now();
        }
    }

    private function resolveNursery($user)
    {
        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if ($nursery && !$user->nursery_id) {
            $user->nursery_id = $nursery->id;
            $user->save();
        }

        return $nursery;
    }
}
