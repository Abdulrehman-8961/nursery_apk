<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ParentMessage;
use App\Models\User;
use App\Services\FamilyArea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * Nursery side of parent login: invite a parent to a child, remove their access, and the
 * Parent messages page (conversations with parents). Owners and staff of the nursery.
 */
class ParentAccessController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    private function nursery()
    {
        $user = Auth::user();
        abort_unless($user && in_array($user->role, ['nursery', 'staff'], true), 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_unless($nursery, 404);

        return $nursery;
    }

    private function own(Child $child)
    {
        $nursery = $this->nursery();
        abort_unless((int) $child->nursery_id === (int) $nursery->id, 404);

        return $nursery;
    }

    public function invite(Request $request, Child $child)
    {
        $this->own($child);
        $data = $request->validate(['email' => ['required', 'email', 'max:191']]);
        try {
            FamilyArea::invite($child, $data['email'], Auth::user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['parent_email' => $e->getMessage()])->withFragment('parent-access');
        }

        return back()->with('status', __('Invitation sent to :email.', ['email' => $data['email']]))->withFragment('parent-access');
    }

    public function remove(Child $child, User $parent)
    {
        $this->own($child);
        abort_unless($parent->isParent(), 404);
        FamilyArea::removeAccess($child, $parent);

        return back()->with('status', __(':name can no longer see :child.', ['name' => $parent->name, 'child' => $child->name]))->withFragment('parent-access');
    }

    public function index()
    {
        $nursery = $this->nursery();

        return view('parent_messages.index', [
            'threads' => FamilyArea::threads($nursery),
            'children' => Child::where('nursery_id', $nursery->id)->whereHas('parents')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, Child $child)
    {
        $this->own($child);
        FamilyArea::markRead($child, false);

        // live: only the conversation, for the open page to update itself.
        return view($request->boolean('live') ? 'parent_messages._messages' : 'parent_messages.show', [
            'child' => $child->load('parents:id,name,email'),
            'messages' => FamilyArea::messages($child),
        ]);
    }

    public function reply(Request $request, Child $child)
    {
        $this->own($child);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        FamilyArea::sendMessage($child, Auth::user(), $data['body'], false);

        return redirect()->route('parent-messages.show', $child)->with('status', __('Reply sent.'));
    }

    /** Unread messages from parents, for the badge on the Children page. */
    public static function unreadCount(): int
    {
        $user = Auth::user();
        $nursery = $user?->nursery ?? $user?->ownedNursery;

        return $nursery ? ParentMessage::where('nursery_id', $nursery->id)->where('from_parent', true)->whereNull('read_at')->count() : 0;
    }
}
