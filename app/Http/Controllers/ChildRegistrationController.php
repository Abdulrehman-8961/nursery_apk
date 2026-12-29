<?php

namespace App\Http\Controllers;

use App\Models\Nursery;
use App\Models\Room;
use App\Services\ChildRegistrations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * New child registrations (staff): the nursery's registration link to send to new families, and the
 * children parents registered, waiting for approval. Approve puts the child in a room; Reject deletes it.
 */
class ChildRegistrationController extends Controller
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

    public function index()
    {
        $nursery = $this->nursery();

        return view('child_registrations.index', [
            'nursery' => $nursery,
            'formUrl' => ChildRegistrations::formUrl($nursery),
            'pending' => ChildRegistrations::pending($nursery),
        ]);
    }

    public function show(int $registration)
    {
        $nursery = $this->nursery();
        $child = ChildRegistrations::find($nursery, $registration);

        return view('child_registrations.show', [
            'nursery' => $nursery,
            'child' => $child->load('doctors', 'requiredItems.files'),
            'rooms' => Room::where('nursery_id', $nursery->id)->orderBy('name')->get(),
        ]);
    }

    public function approve(Request $request, int $registration)
    {
        $nursery = $this->nursery();
        $child = ChildRegistrations::find($nursery, $registration);
        $data = $request->validate([
            'room_id' => ['required', 'integer'],
            'start_date' => ['nullable', 'date'],
            'invite_parent' => ['nullable', 'boolean'],
        ]);
        $room = Room::where('nursery_id', $nursery->id)->whereKey($data['room_id'])->first();
        if (!$room) {
            return back()->withErrors(['room_id' => __('Choose one of your rooms.')]);
        }

        try {
            $note = ChildRegistrations::approve($child, $room, $data['start_date'] ?? null, $request->boolean('invite_parent'), Auth::user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['registration' => $e->getMessage()]);
        }

        return redirect()->route('children.edit', $child)
            ->with('status', trim(__(':name is approved and added to :room.', ['name' => $child->name, 'room' => $room->name]) . ' ' . $note));
    }

    public function destroy(int $registration)
    {
        $nursery = $this->nursery();
        $child = ChildRegistrations::find($nursery, $registration);
        $name = $child->name;
        // Same clean-up as deleting a child: photos, documents, medical files and doctors.
        app(ChildController::class)->removeChildWithFiles($child);

        return redirect()->route('child-registrations.index')->with('status', __('The registration for :name was rejected and deleted.', ['name' => $name]));
    }
}
