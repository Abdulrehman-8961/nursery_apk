<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Carbon\Carbon;

class ReportsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $nursery = $user->nursery ?? $user->ownedNursery;
        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $roomsQuery = Room::where('nursery_id', $nursery->id)->orderBy('name');
        if (($user->role ?? null) === 'staff') {
            $allowedRoomIds = $user->rooms()->where('nursery_id', $nursery->id)->pluck('rooms.id')->all();
            $roomsQuery->whereIn('id', $allowedRoomIds ?: [0]);
        }
        $rooms = $roomsQuery->get();

        $selectedRoomId = $request->get('room_id');
        if ($selectedRoomId && !$rooms->contains('id', (int) $selectedRoomId)) {
            $selectedRoomId = null;
        }

        $dateFrom = $request->get('date_from') ?: now()->toDateString();
        $dateTo = $request->get('date_to') ?: now()->toDateString();

        // Recent rows (simple: latest messages + bottles + diapers); more can be added later.
        $recent = collect()
            ->concat(DB::table('messages')->where('nursery_id', $nursery->id)->when($selectedRoomId, fn ($q) => $q->where('room_id', $selectedRoomId))->orderByDesc('created_at')->limit(5)->get()->map(fn ($m) => ['type' => 'Message', 'time' => $m->created_at, 'id' => $m->id]))
            ->concat(DB::table('bottles')->where('nursery_id', $nursery->id)->when($selectedRoomId, fn ($q) => $q->where('room_id', $selectedRoomId))->orderByDesc('created_at')->limit(5)->get()->map(fn ($m) => ['type' => 'Bottle', 'time' => $m->created_at, 'id' => $m->id]))
            ->concat(DB::table('diapers')->where('nursery_id', $nursery->id)->when($selectedRoomId, fn ($q) => $q->where('room_id', $selectedRoomId))->orderByDesc('created_at')->limit(5)->get()->map(fn ($m) => ['type' => 'Diaper', 'time' => $m->created_at, 'id' => $m->id]))
            ->sortByDesc(fn ($row) => $row['time'])
            ->take(10)
            ->values();

        return view('reports.index', compact('nursery', 'rooms', 'selectedRoomId', 'dateFrom', 'dateTo', 'recent'));
    }

    public function attendance(Request $request)
    {
        $user = Auth::user();
        $nursery = $user->nursery ?? $user->ownedNursery;
        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $roomsQuery = Room::where('nursery_id', $nursery->id)->orderBy('name');
        if (($user->role ?? null) === 'staff') {
            $allowedRoomIds = $user->rooms()->where('nursery_id', $nursery->id)->pluck('rooms.id')->all();
            $roomsQuery->whereIn('id', $allowedRoomIds ?: [0]);
        }
        $rooms = $roomsQuery->get(['id', 'name']);

        $childrenQuery = Child::where('nursery_id', $nursery->id)->orderBy('name');
        if ($rooms->count() > 0 && ($user->role ?? null) === 'staff') {
            $childrenQuery->whereIn('room_id', $rooms->pluck('id')->all());
        }
        $children = $childrenQuery->get(['id', 'name']);

        $staffUsersQuery = DB::table('users')
            ->where('nursery_id', $nursery->id)
            ->where('role', 'staff')
            ->orderBy('name');
        $staffUsers = $staffUsersQuery->get(['id', 'name', 'email']);

        $filters = [
            'room_id' => $request->get('room_id'),
            'child_id' => $request->get('child_id'),
            'staff_id' => $request->get('staff_id'),
            'sign_type' => $request->get('sign_type'),
            'date_from' => $request->get('date_from') ?: now()->toDateString(),
            'date_to' => $request->get('date_to') ?: now()->toDateString(),
            'q' => $request->get('q'),
        ];

        return view('reports.attendance', compact('nursery', 'rooms', 'children', 'staffUsers', 'filters'));
    }

    public function attendanceData(Request $request)
    {
        $user = Auth::user();
        $nursery = $user->nursery ?? $user->ownedNursery;
        if (!$nursery) {
            return response()->json(['message' => 'Nursery not found.'], 404);
        }

        $draw = (int) $request->get('draw', 1);
        $start = max(0, (int) $request->get('start', 0));
        $length = (int) $request->get('length', 25);
        $length = $length > 0 ? min($length, 100) : 25;

        $searchValue = (string) data_get($request->all(), 'search.value', '');
        $searchValue = trim($searchValue);

        $roomId = $request->get('room_id');
        $childId = $request->get('child_id');
        $staffId = $request->get('staff_id');
        $signType = $request->get('sign_type');
        $dateFrom = $request->get('date_from') ?: now()->toDateString();
        $dateTo = $request->get('date_to') ?: now()->toDateString();
        $q = trim((string) $request->get('q', ''));

        $rangeStart = $dateFrom . ' 00:00:00';
        $rangeEnd = $dateTo . ' 23:59:59';

        $allowedRoomIds = null;
        if (($user->role ?? null) === 'staff') {
            $allowedRoomIds = $user->rooms()->where('nursery_id', $nursery->id)->pluck('rooms.id')->all();
            $allowedRoomIds = $allowedRoomIds ?: [0];
        }

        $base = DB::table('sign_child')
            ->join('signs', 'signs.id', '=', 'sign_child.sign_id')
            ->join('children', 'children.id', '=', 'sign_child.child_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'signs.room_id')
            ->join('users as staff', 'staff.id', '=', 'signs.user_id')
            ->where('signs.nursery_id', $nursery->id)
            ->whereBetween('signs.signed_at', [$rangeStart, $rangeEnd])
            ->when($allowedRoomIds !== null, fn ($qry) => $qry->whereIn('signs.room_id', $allowedRoomIds))
            ->when($roomId, fn ($qry) => $qry->where('signs.room_id', $roomId))
            ->when($childId, fn ($qry) => $qry->where('children.id', $childId))
            ->when($staffId, fn ($qry) => $qry->where('signs.user_id', $staffId))
            ->when($signType, fn ($qry) => $qry->where('signs.sign_type', $signType))
            ->select([
                'sign_child.id as pivot_id',
                'signs.id as sign_id',
                'signs.signed_at',
                'signs.sign_type',
                'signs.note',
                'signs.extra_note',
                'children.id as child_id',
                'children.name as child_name',
                'rooms.name as room_name',
                'staff.name as staff_name',
                'staff.email as staff_email',
            ]);

        if ($searchValue !== '') {
            $base->where(function ($qry) use ($searchValue) {
                $qry->where('children.name', 'like', '%' . $searchValue . '%')
                    ->orWhere('rooms.name', 'like', '%' . $searchValue . '%')
                    ->orWhere('staff.name', 'like', '%' . $searchValue . '%')
                    ->orWhere('staff.email', 'like', '%' . $searchValue . '%')
                    ->orWhere('signs.note', 'like', '%' . $searchValue . '%')
                    ->orWhere('signs.extra_note', 'like', '%' . $searchValue . '%')
                    ->orWhere('signs.sign_type', 'like', '%' . $searchValue . '%');
            });
        }

        if ($q !== '') {
            $base->where(function ($qry) use ($q) {
                $qry->where('signs.note', 'like', '%' . $q . '%')
                    ->orWhere('signs.extra_note', 'like', '%' . $q . '%');
            });
        }

        $recordsTotal = (int) DB::table('sign_child')
            ->join('signs', 'signs.id', '=', 'sign_child.sign_id')
            ->where('signs.nursery_id', $nursery->id)
            ->whereBetween('signs.signed_at', [$rangeStart, $rangeEnd])
            ->when($allowedRoomIds !== null, fn ($qry) => $qry->whereIn('signs.room_id', $allowedRoomIds))
            ->count();

        $filteredQuery = clone $base;
        $recordsFiltered = (int) $filteredQuery->count();

        $columns = [
            0 => 'signs.signed_at',
            1 => 'children.name',
            2 => 'rooms.name',
            3 => 'signs.sign_type',
            4 => 'staff.name',
        ];

        $orderColumnIndex = (int) data_get($request->all(), 'order.0.column', 0);
        $orderDir = strtolower((string) data_get($request->all(), 'order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $orderBy = $columns[$orderColumnIndex] ?? 'signs.signed_at';

        $base->orderBy($orderBy, $orderDir)->orderByDesc('signs.id');

        $rows = $base->offset($start)->limit($length)->get();

        $data = $rows->map(function ($row) {
            $time = $row->signed_at ? \Illuminate\Support\Carbon::parse($row->signed_at)->format('M d, Y g:i A') : '-';
            $typeLabel = $row->sign_type === 'sign_in' ? 'Sign in' : ($row->sign_type === 'sign_out' ? 'Sign out' : ($row->sign_type ?? '-'));
            $typeBadgeClass = match ($row->sign_type) {
                'sign_in' => 'bg-success',
                'sign_out' => 'bg-danger',
                default => 'bg-secondary',
            };

            $note = trim((string) ($row->note ?? ''));
            $extra = trim((string) ($row->extra_note ?? ''));
            $noteText = trim($note . ' ' . $extra);
            if (Str::length($noteText) > 140) {
                $noteText = Str::substr($noteText, 0, 140) . '…';
            }

            return [
                'time' => e($time),
                'child' => '<div class="fw-semibold">' . e($row->child_name ?? '-') . '</div><div class="text-muted small">#' . e($row->child_id ?? '') . '</div>',
                'room' => e($row->room_name ?? '-'),
                'type' => '<span class="badge ' . $typeBadgeClass . '">' . e($typeLabel) . '</span>',
                'staff' => '<div class="fw-semibold">' . e($row->staff_name ?? '-') . '</div><div class="text-muted small">' . e($row->staff_email ?? '') . '</div>',
                'notes' => e($noteText !== '' ? $noteText : '-'),
            ];
        })->values();

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function attendanceSheet(Request $request)
    {
        $user = Auth::user();
        $nursery = $user->nursery ?? $user->ownedNursery;
        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $roomsQuery = Room::where('nursery_id', $nursery->id)->orderBy('name');
        if (($user->role ?? null) === 'staff') {
            $allowedRoomIds = $user->rooms()->where('nursery_id', $nursery->id)->pluck('rooms.id')->all();
            $roomsQuery->whereIn('id', $allowedRoomIds ?: [0]);
        }
        $rooms = $roomsQuery->get(['id', 'name']);

        $selectedRoomId = $request->get('room_id');
        if ($selectedRoomId && !$rooms->contains('id', (int) $selectedRoomId)) {
            $selectedRoomId = null;
        }

        $date = $request->get('date') ?: now()->toDateString();
        $weekStart = Carbon::parse($date)->startOfWeek(Carbon::MONDAY)->toDateString();
        $weekDays = collect(range(0, 4))->map(fn ($i) => Carbon::parse($weekStart)->addDays($i));

        $childrenQuery = Child::where('nursery_id', $nursery->id)->orderBy('name');
        if (($user->role ?? null) === 'staff' && $rooms->count() > 0) {
            $childrenQuery->whereIn('room_id', $rooms->pluck('id')->all());
        }
        if ($selectedRoomId) {
            $childrenQuery->where('room_id', (int) $selectedRoomId);
        }
        $children = $childrenQuery->get([
            'id',
            'name',
            'room_id',
            'anaphylaxis_risk',
            'has_allergies',
            'allergies',
            'has_medical_conditions',
            'medical_conditions',
            'has_dietary_restrictions',
            'dietary_requirements',
            'medications',
            'medical_alerts',
            'medical_notes',
        ]);

        $childIds = $children->pluck('id')->all();
        $rangeStart = Carbon::parse($weekStart)->startOfDay();
        $rangeEnd = Carbon::parse($weekStart)->addDays(4)->endOfDay();

        $raw = collect();
        if (!empty($childIds)) {
            $raw = DB::table('sign_child')
                ->join('signs', 'signs.id', '=', 'sign_child.sign_id')
                ->where('signs.nursery_id', $nursery->id)
                ->whereIn('sign_child.child_id', $childIds)
                ->whereBetween('signs.signed_at', [$rangeStart, $rangeEnd])
                ->select([
                    'sign_child.child_id',
                    'signs.sign_type',
                    'signs.signed_at',
                ])
                ->get();
        }

        // Build per child per day: first sign_in + last sign_out.
        $byChildDay = [];
        foreach ($raw as $row) {
            $childId = (int) $row->child_id;
            $ts = Carbon::parse($row->signed_at);
            $dayKey = $ts->toDateString();
            $key = $childId . '|' . $dayKey;
            if (!isset($byChildDay[$key])) {
                $byChildDay[$key] = [
                    'arrive' => null,
                    'depart' => null,
                ];
            }
            if ($row->sign_type === 'sign_in') {
                if (!$byChildDay[$key]['arrive'] || $ts->lt($byChildDay[$key]['arrive'])) {
                    $byChildDay[$key]['arrive'] = $ts;
                }
            } elseif ($row->sign_type === 'sign_out') {
                if (!$byChildDay[$key]['depart'] || $ts->gt($byChildDay[$key]['depart'])) {
                    $byChildDay[$key]['depart'] = $ts;
                }
            }
        }

        $sheetRows = $children->map(function ($child) use ($weekDays, $byChildDay) {
            $days = [];
            foreach ($weekDays as $day) {
                $key = ((int) $child->id) . '|' . $day->toDateString();
                $pair = $byChildDay[$key] ?? ['arrive' => null, 'depart' => null];
                $days[$day->toDateString()] = [
                    'arrive' => $pair['arrive'] ? $pair['arrive']->format('H:i') : '',
                    'depart' => $pair['depart'] ? $pair['depart']->format('H:i') : '',
                ];
            }
            return [
                'id' => (int) $child->id,
                'name' => $child->name,
                'medical_alerts' => $child->medicalAlertSummary(),
                'days' => $days,
            ];
        });

        return view('reports.attendance_sheet', [
            'nursery' => $nursery,
            'rooms' => $rooms,
            'selectedRoomId' => $selectedRoomId,
            'selectedDate' => $date,
            'weekStart' => $weekStart,
            'weekDays' => $weekDays,
            'rows' => $sheetRows,
        ]);
    }

    public function printCustomisation(Request $request)
    {
        $user = Auth::user();
        $nursery = $user->nursery ?? $user->ownedNursery;
        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $roomsQuery = Room::where('nursery_id', $nursery->id)->orderBy('name');
        if (($user->role ?? null) === 'staff') {
            $allowedRoomIds = $user->rooms()->where('nursery_id', $nursery->id)->pluck('rooms.id')->all();
            $roomsQuery->whereIn('id', $allowedRoomIds ?: [0]);
        }
        $rooms = $roomsQuery->get(['id', 'name']);

        $selectedRoomId = $request->get('room_id');
        if ($selectedRoomId && !$rooms->contains('id', (int) $selectedRoomId)) {
            $selectedRoomId = null;
        }

        $date = $request->get('date') ?: now()->toDateString();
        $availableSections = [
            'staff_details',
            'child_details',
            'consent_permissions',
            'attendance',
            'medical_alerts',
            'emergency_contacts',
        ];
        $requestedSections = $request->has('include')
            ? (array) $request->input('include', [])
            : $availableSections;
        $includedSections = collect($requestedSections)
            ->intersect($availableSections)
            ->values()
            ->all();

        $childrenQuery = Child::with('room')
            ->where('nursery_id', $nursery->id)
            ->orderBy('name');
        if (($user->role ?? null) === 'staff' && $rooms->count() > 0) {
            $childrenQuery->whereIn('room_id', $rooms->pluck('id')->all());
        }
        if ($selectedRoomId) {
            $childrenQuery->where('room_id', (int) $selectedRoomId);
        }
        $children = $childrenQuery->get();

        $staff = User::with('rooms')
            ->where('nursery_id', $nursery->id)
            ->where('role', 'staff')
            ->orderBy('name')
            ->get();

        $rangeStart = Carbon::parse($date)->startOfDay();
        $rangeEnd = Carbon::parse($date)->endOfDay();
        $attendanceRows = DB::table('sign_child')
            ->join('signs', 'signs.id', '=', 'sign_child.sign_id')
            ->join('children', 'children.id', '=', 'sign_child.child_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'signs.room_id')
            ->join('users as staff', 'staff.id', '=', 'signs.user_id')
            ->where('signs.nursery_id', $nursery->id)
            ->whereBetween('signs.signed_at', [$rangeStart, $rangeEnd])
            ->when($selectedRoomId, fn ($query) => $query->where('signs.room_id', (int) $selectedRoomId))
            ->when(($user->role ?? null) === 'staff' && $rooms->count() > 0, fn ($query) => $query->whereIn('signs.room_id', $rooms->pluck('id')->all()))
            ->orderBy('signs.signed_at')
            ->get([
                'signs.signed_at',
                'signs.sign_type',
                'children.name as child_name',
                'rooms.name as room_name',
                'staff.name as staff_name',
                'signs.note',
                'signs.extra_note',
            ]);

        return view('reports.print_customisation', [
            'nursery' => $nursery,
            'rooms' => $rooms,
            'selectedRoomId' => $selectedRoomId,
            'selectedDate' => $date,
            'includedSections' => $includedSections,
            'children' => $children,
            'staff' => $staff,
            'attendanceRows' => $attendanceRows,
        ]);
    }

    public function attendanceExportCsv(Request $request): StreamedResponse
    {
        // Reuse the same filtering as the DataTable, but export all matching rows (cap at 50k).
        $user = Auth::user();
        $nursery = $user->nursery ?? $user->ownedNursery;
        if (!$nursery) {
            abort(404);
        }

        $roomId = $request->get('room_id');
        $childId = $request->get('child_id');
        $staffId = $request->get('staff_id');
        $signType = $request->get('sign_type');
        $dateFrom = $request->get('date_from') ?: now()->toDateString();
        $dateTo = $request->get('date_to') ?: now()->toDateString();
        $q = trim((string) $request->get('q', ''));
        $searchValue = trim((string) data_get($request->all(), 'search', ''));

        $rangeStart = $dateFrom . ' 00:00:00';
        $rangeEnd = $dateTo . ' 23:59:59';

        $allowedRoomIds = null;
        if (($user->role ?? null) === 'staff') {
            $allowedRoomIds = $user->rooms()->where('nursery_id', $nursery->id)->pluck('rooms.id')->all();
            $allowedRoomIds = $allowedRoomIds ?: [0];
        }

        $query = DB::table('sign_child')
            ->join('signs', 'signs.id', '=', 'sign_child.sign_id')
            ->join('children', 'children.id', '=', 'sign_child.child_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'signs.room_id')
            ->join('users as staff', 'staff.id', '=', 'signs.user_id')
            ->where('signs.nursery_id', $nursery->id)
            ->whereBetween('signs.signed_at', [$rangeStart, $rangeEnd])
            ->when($allowedRoomIds !== null, fn ($qry) => $qry->whereIn('signs.room_id', $allowedRoomIds))
            ->when($roomId, fn ($qry) => $qry->where('signs.room_id', $roomId))
            ->when($childId, fn ($qry) => $qry->where('children.id', $childId))
            ->when($staffId, fn ($qry) => $qry->where('signs.user_id', $staffId))
            ->when($signType, fn ($qry) => $qry->where('signs.sign_type', $signType))
            ->when($q !== '', function ($qry) use ($q) {
                $qry->where(function ($inner) use ($q) {
                    $inner->where('signs.note', 'like', '%' . $q . '%')
                        ->orWhere('signs.extra_note', 'like', '%' . $q . '%');
                });
            })
            ->select([
                'signs.signed_at',
                'signs.sign_type',
                'children.name as child_name',
                'rooms.name as room_name',
                'staff.name as staff_name',
                'staff.email as staff_email',
                'signs.note',
                'signs.extra_note',
            ])
            ->orderByDesc('signs.signed_at')
            ->limit(50000);

        $filename = 'report-attendance-' . $dateFrom . '-to-' . $dateTo . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Signed at', 'Type', 'Child', 'Room', 'Staff', 'Staff email', 'Note', 'Extra note']);
            foreach ($query->cursor() as $row) {
                $typeLabel = $row->sign_type === 'sign_in' ? 'sign_in' : ($row->sign_type === 'sign_out' ? 'sign_out' : ($row->sign_type ?? ''));
                fputcsv($out, [
                    $row->signed_at,
                    $typeLabel,
                    $row->child_name,
                    $row->room_name,
                    $row->staff_name,
                    $row->staff_email,
                    $row->note,
                    $row->extra_note,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function summary(Request $request)
    {
        $user = Auth::user();
        $nursery = $user->nursery ?? $user->ownedNursery;
        if (!$nursery) {
            return response()->json(['message' => 'Nursery not found.'], 404);
        }

        $roomId = $request->get('room_id');
        $dateFrom = $request->get('date_from') ?: now()->toDateString();
        $dateTo = $request->get('date_to') ?: now()->toDateString();

        $rangeStart = $dateFrom . ' 00:00:00';
        $rangeEnd = $dateTo . ' 23:59:59';

        $defs = $this->summaryDefinitions();

        $data = [];
        foreach ($defs as $key => $def) {
            $count = DB::table($def['table'])
                ->where('nursery_id', $nursery->id)
                ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
                ->whereBetween($def['time_column'], [$rangeStart, $rangeEnd])
                ->count();

            $data[] = [
                'key' => $key,
                'label' => $def['label'],
                'count' => $count,
            ];
        }

        return response()->json([
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'room_id' => $roomId,
            'items' => $data,
        ]);
    }

    public function summaryExportCsv(Request $request): StreamedResponse
    {
        $payload = $this->summary($request)->getData(true);
        $items = $payload['items'] ?? [];

        $filename = 'report-summary-' . ($payload['date_from'] ?? 'from') . '-to-' . ($payload['date_to'] ?? 'to') . '.csv';

        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Report', 'Count']);
            foreach ($items as $row) {
                fputcsv($out, [$row['label'] ?? '', $row['count'] ?? 0]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function summaryDefinitions(): array
    {
        // Keep this list short initially; we can expand model-by-model.
        return [
            'messages' => ['label' => 'Messages', 'table' => 'messages', 'time_column' => 'created_at'],
            'bottles' => ['label' => 'Bottles', 'table' => 'bottles', 'time_column' => 'created_at'],
            'diapers' => ['label' => 'Diapers', 'table' => 'diapers', 'time_column' => 'created_at'],
            'sleeps' => ['label' => 'Sleep', 'table' => 'sleeps', 'time_column' => 'created_at'],
            'activities' => ['label' => 'Activity', 'table' => 'activities', 'time_column' => 'created_at'],
            'incident_reports' => ['label' => 'Incident Reports', 'table' => 'incident_reports', 'time_column' => 'created_at'],
            'observations' => ['label' => 'Observations', 'table' => 'observations', 'time_column' => 'created_at'],
        ];
    }
}
