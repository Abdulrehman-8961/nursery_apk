<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Services\FamilyArea;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * The family area (parent accounts): their child's day, photos, messages with the nursery,
 * permissions and invoices. The app shows the same through Api\V1\FamilyController.
 */
class FamilyController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'family.parent']);
    }

    private function common(Request $request): array
    {
        $parent = Auth::user();
        $children = FamilyArea::children($parent);
        $child = $children->isEmpty() ? null : FamilyArea::child($parent, $request->query('child', $request->input('child_id')));

        return [$parent, $children, $child];
    }

    private function page(string $view, Request $request, array|\Closure $data = [])
    {
        [$parent, $children, $child] = $this->common($request);
        if (!$child) {
            return view('family.no_children', ['parent' => $parent]);
        }

        // Page data first: opening Messages marks them read, so the badge count comes after.
        $pageData = is_callable($data) ? $data($child) : $data;

        return view($view, array_merge([
            'parent' => $parent,
            'children' => $children,
            'child' => $child,
            'unread' => FamilyArea::unreadForParent($parent),
        ], $pageData));
    }

    public function home(Request $request)
    {
        return $this->page('family.home', $request, function (Child $child) use ($request) {
            $today = FamilyArea::today($child);
            $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date')) ? $request->query('date') : $today;
            if ($date > $today) {
                $date = $today;
            }

            return [
                'date' => $date,
                'today' => $today,
                'feed' => FamilyArea::feed($child, $date),
                'prevDate' => Carbon::parse($date)->subDay()->toDateString(),
                'nextDate' => $date < $today ? Carbon::parse($date)->addDay()->toDateString() : null,
            ];
        });
    }

    public function photos(Request $request)
    {
        return $this->page('family.photos', $request, fn (Child $child) => ['photos' => FamilyArea::photos($child)]);
    }

    public function messages(Request $request)
    {
        // live: only the conversation, for the open page to update itself.
        return $this->page($request->boolean('live') ? 'family._messages' : 'family.messages', $request, function (Child $child) {
            FamilyArea::markRead($child, true);

            return ['messages' => FamilyArea::messages($child)];
        });
    }

    public function sendMessage(Request $request)
    {
        $data = $request->validate(['child_id' => ['required', 'integer'], 'body' => ['required', 'string', 'max:2000']]);
        $child = FamilyArea::child(Auth::user(), $data['child_id']);
        FamilyArea::sendMessage($child, Auth::user(), $data['body'], true);

        return redirect()->route('family.messages', ['child' => $child->id])->with('status', __('Message sent to the nursery.'));
    }

    public function permissions(Request $request)
    {
        return $this->page('family.permissions', $request, fn (Child $child) => ['permissions' => FamilyArea::permissions($child)]);
    }

    public function savePermissions(Request $request)
    {
        $data = $request->validate([
            'child_id' => ['required', 'integer'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['nullable', 'boolean'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => __('Tick the box to confirm you are this child\'s parent or carer.')]);
        $child = FamilyArea::child(Auth::user(), $data['child_id']);
        FamilyArea::savePermissions($child, Auth::user(), $data['permissions'] ?? []);

        return redirect()->route('family.permissions', ['child' => $child->id])->with('status', __('Permissions saved. Thank you.'));
    }

    public function invoices(Request $request)
    {
        return $this->page('family.invoices', $request, function (Child $child) use ($request) {
            $gocardless = \App\Services\NurseryGoCardless::for($child->nursery_id);
            // Back from GoCardless: pick up the new Direct Debit.
            if ($request->boolean('dd') && $gocardless->ready()) {
                try {
                    $gocardless->syncMandates($child);
                } catch (\RuntimeException $e) {
                    \Illuminate\Support\Facades\Log::warning('Family Direct Debit check failed', ['child' => $child->id, 'error' => $e->getMessage()]);
                }
            }

            return [
                'invoices' => FamilyArea::invoices($child),
                'directDebitReady' => $gocardless->ready(),
                'mandate' => $child->directDebitMandates()->whereNotNull('mandate_id')->latest()->first(),
            ];
        });
    }

    /** Set up a Direct Debit for the child's fees on GoCardless's page (bank details stay with GoCardless). */
    public function directDebit(Request $request)
    {
        $parent = Auth::user();
        $child = FamilyArea::child($parent, $request->query('child'));
        try {
            $url = \App\Services\NurseryGoCardless::for($child->nursery_id)->setupUrl(
                $child,
                route('family.invoices', ['child' => $child->id, 'dd' => 1]),
                $parent->email,
                $parent->name
            );
        } catch (\RuntimeException $e) {
            return redirect()->route('family.invoices', ['child' => $child->id])->withErrors(['dd' => $e->getMessage()]);
        }

        return redirect()->away($url);
    }

    public function account(Request $request)
    {
        return $this->page('family.account', $request);
    }

    public function saveAccount(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);
        $user->name = $data['name'];
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        return redirect()->route('family.account')->with('status', __('Your details are saved.'));
    }
}
