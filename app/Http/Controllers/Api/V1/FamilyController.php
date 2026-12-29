<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\Invoice;
use App\Models\ParentMessage;
use App\Services\FamilyArea;
use App\Support\Api\ApiResponse;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * The app's parent screens: the same family area as the website (FamilyController), for parent
 * accounts only (route middleware api.role:parent). Every child id is checked against the parent.
 */
class FamilyController extends Controller
{
    private function child(Request $request): Child
    {
        return FamilyArea::child($request->user(), $request->input('child_id'));
    }

    public static function childPayload(Child $child): array
    {
        return [
            'id' => $child->id,
            'name' => $child->name,
            'initials' => $child->initials ?? mb_substr($child->name, 0, 1),
            'room' => $child->room?->name,
            'nursery' => $child->nursery?->name,
            'photo_url' => $child->photo_path ? Uploads::url($child->photo_path) : null,
        ];
    }

    public function children(Request $request)
    {
        $parent = $request->user();

        return ApiResponse::success([
            'parent' => ['name' => $parent->name, 'email' => $parent->email],
            'children' => FamilyArea::children($parent)->map(fn (Child $child) => self::childPayload($child))->values(),
            'unread_messages' => FamilyArea::unreadForParent($parent),
        ]);
    }

    public function feed(Request $request)
    {
        $child = $this->child($request);
        $today = FamilyArea::today($child);
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date')) ? $request->query('date') : $today;
        $date = min($date, $today);

        return ApiResponse::success([
            'child' => self::childPayload($child),
            'date' => $date,
            'today' => $today,
            'items' => collect(FamilyArea::feed($child, $date))->map(fn ($item) => collect($item)->except('sort_at')->all())->values(),
        ]);
    }

    public function photos(Request $request)
    {
        $child = $this->child($request);

        return ApiResponse::success([
            'child' => self::childPayload($child),
            'photos' => collect(FamilyArea::photos($child))->map(fn ($photo) => collect($photo)->except('sort_at')->all())->values(),
        ]);
    }

    public function messages(Request $request)
    {
        $child = $this->child($request);
        FamilyArea::markRead($child, true);

        return ApiResponse::success([
            'child' => self::childPayload($child),
            'messages' => FamilyArea::messages($child)->map(fn (ParentMessage $m) => self::messagePayload($m))->values(),
        ]);
    }

    public static function messagePayload(ParentMessage $message): array
    {
        return [
            'id' => $message->id,
            'body' => $message->body,
            'from_parent' => $message->from_parent,
            'author' => $message->user?->name ?? ($message->from_parent ? 'Parent' : 'Nursery'),
            'created_at' => $message->created_at?->toIso8601String(),
            'read' => (bool) $message->read_at,
        ];
    }

    public function sendMessage(Request $request)
    {
        $data = $request->validate(['child_id' => ['required', 'integer'], 'body' => ['required', 'string', 'max:2000']]);
        $child = $this->child($request);
        $message = FamilyArea::sendMessage($child, $request->user(), $data['body'], true);

        return ApiResponse::success(self::messagePayload($message->load('user')), 'Message sent to the nursery.');
    }

    public function permissions(Request $request)
    {
        $child = $this->child($request);

        return ApiResponse::success(['child' => self::childPayload($child)] + FamilyArea::permissions($child));
    }

    public function savePermissions(Request $request)
    {
        $data = $request->validate([
            'child_id' => ['required', 'integer'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['nullable', 'boolean'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => 'Confirm you are this child\'s parent or carer.']);
        $child = $this->child($request);
        FamilyArea::savePermissions($child, $request->user(), $data['permissions'] ?? []);

        return ApiResponse::success(['child' => self::childPayload($child)] + FamilyArea::permissions($child->fresh()), 'Permissions saved. Thank you.');
    }

    public function invoices(Request $request)
    {
        $child = $this->child($request);
        $gocardless = \App\Services\NurseryGoCardless::for($child->nursery_id);
        // A set-up started in the app finishes on GoCardless's page: check pending ones whenever invoices load.
        if ($gocardless->ready() && ($request->boolean('dd') || $child->directDebitMandates()->where('status', 'pending')->exists())) {
            try {
                $gocardless->syncMandates($child);
            } catch (\RuntimeException $e) {
                // Shown as not set up yet; the webhook will catch up.
            }
        }
        $mandate = $child->directDebitMandates()->whereNotNull('mandate_id')->latest()->first();

        return ApiResponse::success([
            'child' => self::childPayload($child),
            'direct_debit' => [
                'ready' => $gocardless->ready(),
                'status' => $mandate?->statusLabel(),
                'active' => (bool) $mandate?->isUsable(),
            ],
            'invoices' => FamilyArea::invoices($child)->map(fn (Invoice $invoice) => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'period_start' => $invoice->period_start?->toDateString(),
                'period_end' => $invoice->period_end?->toDateString(),
                'due_date' => $invoice->due_date?->toDateString(),
                'status' => $invoice->displayStatus(),
                'total' => $invoice->total,
                'balance' => $invoice->balance(),
                'url' => $invoice->publicUrl(),
            ])->values(),
        ]);
    }

    /** Start a Direct Debit set-up; the app opens the returned GoCardless page in the browser. */
    public function directDebit(Request $request)
    {
        $request->validate(['child_id' => ['required', 'integer']]);
        $child = $this->child($request);
        try {
            $url = \App\Services\NurseryGoCardless::for($child->nursery_id)->setupUrl(
                $child,
                route('family.direct-debit.done'),
                $request->user()->email,
                $request->user()->name
            );
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return ApiResponse::success(['url' => $url]);
    }

    public function updateAccount(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'current_password' => ['nullable', 'required_with:password', 'string'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);
        if (!empty($data['password']) && !Hash::check((string) $data['current_password'], $user->password)) {
            return ApiResponse::error('The current password is not right.', 422, ['current_password' => ['The current password is not right.']]);
        }
        $user->name = $data['name'];
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        return ApiResponse::success(['name' => $user->name, 'email' => $user->email], 'Your details are saved.');
    }
}
