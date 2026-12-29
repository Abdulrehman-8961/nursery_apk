<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Child;
use App\Models\ParentInvitation;
use App\Models\ParentMessage;
use App\Models\User;
use App\Services\FamilyArea;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * The app's nursery side of parent login, the same as the website's ParentAccessController:
 * a child's parent access (invite / remove) and the Parent messages conversations.
 */
class ParentAccessController extends ApiController
{
    private function own(Child $child): void
    {
        abort_unless((int) $child->nursery_id === (int) $this->nursery()->id, 404);
    }

    public function show(Child $child)
    {
        $this->own($child);

        return ApiResponse::success($this->accessPayload($child));
    }

    private function accessPayload(Child $child): array
    {
        return [
            'parents' => $child->parents()->orderBy('name')->get(['users.id', 'users.name', 'users.email'])
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])->values(),
            'pending_invitations' => $child->parentInvitations()->whereNull('accepted_at')->where('expires_at', '>', now())->latest()->get()
                ->map(fn (ParentInvitation $i) => ['email' => $i->email, 'sent_at' => $i->created_at?->toIso8601String()])->values(),
            'suggested_email' => $child->parent_email,
        ];
    }

    public function invite(Request $request, Child $child)
    {
        $this->own($child);
        $data = $request->validate(['email' => ['required', 'email', 'max:191']]);
        try {
            FamilyArea::invite($child, $data['email'], $request->user());
        } catch (RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 422, ['email' => [$e->getMessage()]]);
        }

        return ApiResponse::success($this->accessPayload($child), 'Invitation sent to ' . $data['email'] . '.');
    }

    public function remove(Child $child, User $parent)
    {
        $this->own($child);
        abort_unless($parent->isParent(), 404);
        FamilyArea::removeAccess($child, $parent);

        return ApiResponse::success($this->accessPayload($child), $parent->name . ' can no longer see ' . $child->name . '.');
    }

    public function threads()
    {
        $nursery = $this->nursery();

        return ApiResponse::success([
            'threads' => FamilyArea::threads($nursery)->map(fn ($row) => [
                'child' => ['id' => $row['child']->id, 'name' => $row['child']->name],
                'last_message' => $row['last'] ? FamilyController::messagePayload($row['last']->load('user')) : null,
                'unread' => $row['unread'],
            ])->values(),
            'unread' => FamilyArea::unreadForNursery($nursery),
            'children_with_parents' => Child::where('nursery_id', $nursery->id)->whereHas('parents')->orderBy('name')->get(['id', 'name'])
                ->map(fn (Child $c) => ['id' => $c->id, 'name' => $c->name])->values(),
        ]);
    }

    public function conversation(Child $child)
    {
        $this->own($child);
        FamilyArea::markRead($child, false);

        return ApiResponse::success([
            'child' => ['id' => $child->id, 'name' => $child->name],
            'parents' => $child->parents()->pluck('name')->values(),
            'messages' => FamilyArea::messages($child)->map(fn (ParentMessage $m) => FamilyController::messagePayload($m))->values(),
        ]);
    }

    public function reply(Request $request, Child $child)
    {
        $this->own($child);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $message = FamilyArea::sendMessage($child, $request->user(), $data['body'], false);

        return ApiResponse::success(FamilyController::messagePayload($message->load('user')), 'Reply sent.');
    }
}
