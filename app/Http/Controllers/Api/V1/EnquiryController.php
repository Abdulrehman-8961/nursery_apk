<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Enquiry;
use App\Models\Room;
use App\Services\Enquiries;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/** The app's Children > Enquiries: the same as the website's EnquiryController (pipeline, waiting list, occupancy). */
class EnquiryController extends ApiController
{
    private function own(Enquiry $enquiry): void
    {
        abort_unless((int) $enquiry->nursery_id === (int) $this->nursery()->id, 404);
    }

    public static function payload(Enquiry $e): array
    {
        return [
            'id' => $e->id,
            'child_name' => $e->child_name,
            'child_date_of_birth' => $e->child_date_of_birth?->toDateString(),
            'parent_name' => $e->parent_name,
            'parent_email' => $e->parent_email,
            'parent_phone' => $e->parent_phone,
            'preferred_start_date' => $e->preferred_start_date?->toDateString(),
            'room_id' => $e->room_id,
            'room' => $e->room?->name,
            'session_type' => $e->session_type,
            'days' => array_values((array) $e->days),
            'sessions_text' => $e->sessionsText(),
            'funding' => $e->funding,
            'source' => $e->source,
            'source_label' => Enquiry::SOURCES[$e->source] ?? $e->source,
            'message' => $e->message,
            'notes' => $e->notes,
            'status' => $e->status,
            'status_label' => $e->statusLabel(),
            'visit_at' => $e->visit_at?->format('Y-m-d H:i'),
            'lost_reason' => $e->lost_reason,
            'child_id' => $e->child_id,
            'created_at' => $e->created_at?->toDateString(),
        ];
    }

    public function index(Request $request)
    {
        $nursery = $this->nursery();
        $status = array_key_exists((string) $request->query('status'), Enquiry::STATUSES) ? $request->query('status') : null;
        $search = trim((string) $request->query('q'));

        if ($status === 'waiting') {
            $items = Enquiries::waitingList($nursery);
        } else {
            $query = Enquiry::with('room:id,name')->where('nursery_id', $nursery->id);
            $status ? $query->where('status', $status) : $query->whereNotIn('status', ['enrolled', 'lost']);
            if ($search !== '') {
                $query->where(fn ($q) => $q->where('child_name', 'like', "%{$search}%")->orWhere('parent_name', 'like', "%{$search}%")->orWhere('parent_email', 'like', "%{$search}%"));
            }
            $items = $query->latest()->limit(200)->get();
        }

        return ApiResponse::success([
            'items' => $items->map(fn (Enquiry $e) => self::payload($e))->values(),
            'counts' => Enquiries::counts($nursery),
            'form_url' => Enquiries::formUrl($nursery),
            'rooms' => Room::where('nursery_id', $nursery->id)->visible()->orderBy('name')->get(['id', 'name']),
            'statuses' => Enquiry::STATUSES,
            'sessions' => Enquiry::SESSIONS,
            'sources' => Enquiry::SOURCES,
            'can_enrol' => $request->user()->role === 'nursery',
        ]);
    }

    public function store(Request $request)
    {
        $nursery = $this->nursery();
        $data = $request->validate(Enquiries::rules($nursery->id) + [
            'status' => ['nullable', Rule::in(['new', 'contacted', 'visit_booked', 'waiting', 'offered'])],
            'source' => ['nullable', Rule::in(array_keys(Enquiry::SOURCES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $enquiry = Enquiries::create($nursery, $data, $data['source'] ?? 'staff', $request->user());

        return ApiResponse::success(self::payload($enquiry->load('room')), 'Enquiry added.');
    }

    public function show(Enquiry $enquiry)
    {
        $this->own($enquiry);
        $position = $enquiry->status === 'waiting'
            ? Enquiries::waitingList($this->nursery())->search(fn ($e) => $e->id === $enquiry->id) + 1
            : null;

        return ApiResponse::success(self::payload($enquiry->load('room')) + ['waiting_position' => $position]);
    }

    public function update(Request $request, Enquiry $enquiry)
    {
        $this->own($enquiry);
        $data = $request->validate(Enquiries::rules($this->nursery()->id) + [
            'status' => ['required', Rule::in(array_keys(Enquiry::STATUSES))],
            'visit_at' => ['nullable', 'date'],
            'lost_reason' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($data['status'] === 'enrolled' && !$enquiry->child_id) {
            return ApiResponse::error('Use Enrol to enrol this enquiry.', 422, ['status' => ['Use Enrol to enrol this enquiry.']]);
        }
        $data['days'] = $data['days'] ?? [];
        $enquiry->update($data);

        return ApiResponse::success(self::payload($enquiry->fresh()->load('room')), 'Enquiry saved.');
    }

    public function enrol(Request $request, Enquiry $enquiry)
    {
        $this->own($enquiry);
        abort_unless($request->user()->role === 'nursery', 403, 'Only the nursery owner can enrol.');
        $data = $request->validate([
            'room_id' => ['required', Rule::exists('rooms', 'id')->where('nursery_id', $this->nursery()->id)],
            'start_date' => ['nullable', 'date'],
        ]);
        try {
            $child = Enquiries::enrol($enquiry, Room::findOrFail($data['room_id']), $data['start_date'] ?? null, $request->user());
        } catch (RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return ApiResponse::success(self::payload($enquiry->fresh()->load('room')) + ['child_id' => $child->id], $child->name . ' is enrolled.');
    }

    public function destroy(Request $request, Enquiry $enquiry)
    {
        $this->own($enquiry);
        abort_unless($request->user()->role === 'nursery', 403);
        $enquiry->delete();

        return ApiResponse::success(null, 'Enquiry deleted.');
    }

    public function occupancy()
    {
        $forecast = Enquiries::occupancy($this->nursery());

        return ApiResponse::success([
            'months' => $forecast['months']->map(fn ($m) => ['key' => $m->format('Y-m'), 'label' => $m->format('M Y')])->values(),
            'rooms' => collect($forecast['rooms'])->map(fn ($row) => [
                'room' => $row['room']->name,
                'capacity' => (int) $row['room']->capacity,
                'months' => $row['months'],
            ])->values(),
        ]);
    }
}
