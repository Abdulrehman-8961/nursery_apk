<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Nursery;
use App\Models\Room;
use App\Services\Enquiries;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Children > Enquiries (section 8): enquiries, waiting list and occupancy forecast.
 * Staff add and update enquiries; owners also enrol and delete. The app uses Api\V1\EnquiryController.
 */
class EnquiryController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    private function nursery(): Nursery
    {
        $user = Auth::user();
        abort_unless($user && in_array($user->role, ['nursery', 'staff'], true), 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_unless($nursery, 404);

        return $nursery;
    }

    private function own(Enquiry $enquiry): Nursery
    {
        $nursery = $this->nursery();
        abort_unless((int) $enquiry->nursery_id === (int) $nursery->id, 404);

        return $nursery;
    }

    public function index(Request $request)
    {
        $nursery = $this->nursery();
        $status = array_key_exists((string) $request->query('status'), Enquiry::STATUSES) ? $request->query('status') : null;
        $search = trim((string) $request->query('q'));

        $query = Enquiry::with('room:id,name')->where('nursery_id', $nursery->id);
        if ($status) {
            $query->where('status', $status);
        } else {
            $query->whereNotIn('status', ['enrolled', 'lost']);
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('child_name', 'like', "%{$search}%")->orWhere('parent_name', 'like', "%{$search}%")->orWhere('parent_email', 'like', "%{$search}%"));
        }

        return view('enquiries.index', [
            'enquiries' => $status === 'waiting' ? Enquiries::waitingList($nursery) : $query->latest()->paginate(30)->withQueryString(),
            'counts' => Enquiries::counts($nursery),
            'status' => $status,
            'search' => $search,
            'rooms' => Room::where('nursery_id', $nursery->id)->visible()->orderBy('name')->get(['id', 'name']),
            'formUrl' => Enquiries::formUrl($nursery),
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
        $enquiry = Enquiries::create($nursery, $data, $data['source'] ?? 'staff', Auth::user());

        return redirect()->route('enquiries.show', $enquiry)->with('status', __('Enquiry added.'));
    }

    public function show(Enquiry $enquiry)
    {
        $nursery = $this->own($enquiry);
        $position = null;
        if ($enquiry->status === 'waiting') {
            $position = Enquiries::waitingList($nursery)->search(fn ($e) => $e->id === $enquiry->id) + 1;
        }

        return view('enquiries.show', [
            'enquiry' => $enquiry->load('room', 'child'),
            'rooms' => Room::where('nursery_id', $nursery->id)->visible()->orderBy('name')->get(['id', 'name']),
            'position' => $position,
            'canEnrol' => Auth::user()->role === 'nursery',
        ]);
    }

    public function update(Request $request, Enquiry $enquiry)
    {
        $nursery = $this->own($enquiry);
        $data = $request->validate(Enquiries::rules($nursery->id) + [
            'status' => ['required', Rule::in(array_keys(Enquiry::STATUSES))],
            'visit_at' => ['nullable', 'date'],
            'lost_reason' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($data['status'] === 'enrolled' && !$enquiry->child_id) {
            return back()->withErrors(['status' => __('Use "Enrol as a child" to enrol this enquiry.')]);
        }
        $data['days'] = $data['days'] ?? [];
        $enquiry->update($data);

        return back()->with('status', __('Enquiry saved.'));
    }

    public function enrol(Request $request, Enquiry $enquiry)
    {
        $nursery = $this->own($enquiry);
        abort_unless(Auth::user()->role === 'nursery', 403);
        $data = $request->validate([
            'room_id' => ['required', Rule::exists('rooms', 'id')->where('nursery_id', $nursery->id)],
            'start_date' => ['nullable', 'date'],
        ]);
        try {
            $child = Enquiries::enrol($enquiry, Room::findOrFail($data['room_id']), $data['start_date'] ?? null, Auth::user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['enrol' => $e->getMessage()]);
        }

        return redirect()->route('children.edit', $child)->with('status', __(':name is enrolled. Add the rest of their details here.', ['name' => $child->name]));
    }

    public function destroy(Enquiry $enquiry)
    {
        $this->own($enquiry);
        abort_unless(Auth::user()->role === 'nursery', 403);
        $enquiry->delete();

        return redirect()->route('enquiries.index')->with('status', __('Enquiry deleted.'));
    }

    public function occupancy()
    {
        $nursery = $this->nursery();

        return view('enquiries.occupancy', ['forecast' => Enquiries::occupancy($nursery), 'counts' => Enquiries::counts($nursery)]);
    }
}
