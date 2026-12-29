<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Support\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Support\Impersonation;
use App\Models\Nursery;
use App\Models\Payment;
use App\Models\PaymentLink;
use App\Models\Room;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SuperAdminController extends Controller
{
    use HandlesUploads;

    public function index()
    {
        $stats = [
            'nurseries' => Nursery::count(),
            'users' => User::count(),
            'staff' => User::where('role', 'staff')->count(),
            'children' => \App\Models\Child::count(),
        ];

        return view('super_admin.index', compact('stats'));
    }

    public function link()
    {
        $paymentLinks = PaymentLink::query()
            ->with('creator:id,name,email')
            ->orderByDesc('id')
            ->get();

        $today = now()->toDateString();
        $linkStats = [
            'total' => PaymentLink::count(),
            'active' => PaymentLink::whereDate('valid_until', '>=', $today)->count(),
            'expired' => PaymentLink::whereDate('valid_until', '<', $today)->count(),
        ];

        return view('super_admin.link.index', compact('paymentLinks', 'linkStats'));
    }

    public function linkStore(Request $request)
    {
        $validator = $this->paymentLinkValidator($request);
        if ($validator->fails()) {
            return redirect()
                ->route('super_admin.link.index')
                ->withErrors($validator, 'createPaymentLink')
                ->withInput()
                ->with('payment_link_modal', 'create');
        }

        $validated = $validator->validated();

        PaymentLink::create([
            'token' => $this->generatePaymentLinkToken(),
            'payment_amount' => (int) round(((float) $validated['payment_amount']) * 100),
            'currency' => strtolower((string) config('services.square.currency', 'gbp')),
            'valid_until' => $validated['valid_until'],
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('super_admin.link.index')
            ->with('status', 'Payment link created successfully.');
    }

    public function linkUpdate(Request $request, PaymentLink $paymentLink)
    {
        $validator = $this->paymentLinkValidator($request);
        if ($validator->fails()) {
            return redirect()
                ->route('super_admin.link.index')
                ->withErrors($validator, 'updatePaymentLink')
                ->withInput()
                ->with('payment_link_modal', 'edit-' . $paymentLink->id);
        }

        $validated = $validator->validated();

        $paymentLink->valid_until = $validated['valid_until'];
        $paymentLink->payment_amount = (int) round(((float) $validated['payment_amount']) * 100);
        $paymentLink->currency = strtolower((string) config('services.square.currency', $paymentLink->currency ?: 'gbp'));
        $paymentLink->save();

        return redirect()
            ->route('super_admin.link.index')
            ->with('status', 'Payment link updated successfully.');
    }

    public function linkDestroy(PaymentLink $paymentLink)
    {
        $paymentLink->delete();

        return redirect()
            ->route('super_admin.link.index')
            ->with('status', 'Payment link deleted successfully.');
    }

    public function users(Request $request)
    {
        return view('super_admin.users.index');
    }

    public function usersData(Request $request)
    {
        $draw = (int) $request->get('draw', 1);
        $start = max(0, (int) $request->get('start', 0));
        $length = (int) $request->get('length', 25);
        $length = $length > 0 ? min($length, 100) : 25;

        $searchValue = (string) data_get($request->all(), 'search.value', '');
        $searchValue = trim($searchValue);

        // Base query with nursery name resolved for both nursery-owner users and staff users.
        $base = DB::table('users')
            ->leftJoin('nurseries as staff_nursery', 'staff_nursery.id', '=', 'users.nursery_id')
            ->leftJoin('nurseries as owned_nursery', 'owned_nursery.user_id', '=', 'users.id')
            ->select([
                'users.id',
                'users.name',
                'users.email',
                'users.role',
                'users.email_verified_at',
                'users.created_at',
                DB::raw('COALESCE(staff_nursery.name, owned_nursery.name) as nursery_name'),
            ]);

        $recordsTotal = (int) DB::table('users')->count();

        // Spam sign-ups (client fix list 6): "Unverified" / "Verified" filter.
        $verifiedFilter = (string) $request->get('verified', '');
        if ($verifiedFilter === 'unverified') {
            $base->whereNull('users.email_verified_at');
        } elseif ($verifiedFilter === 'verified') {
            $base->whereNotNull('users.email_verified_at');
        }

        if ($searchValue !== '') {
            $base->where(function ($q) use ($searchValue) {
                $q->where('users.name', 'like', '%' . $searchValue . '%')
                    ->orWhere('users.email', 'like', '%' . $searchValue . '%')
                    ->orWhere('users.role', 'like', '%' . $searchValue . '%')
                    ->orWhere('staff_nursery.name', 'like', '%' . $searchValue . '%')
                    ->orWhere('owned_nursery.name', 'like', '%' . $searchValue . '%');
            });
        }

        $filteredQuery = clone $base;
        $recordsFiltered = (int) $filteredQuery->count();

        $columns = [
            0 => 'users.id',
            1 => 'users.name',
            2 => 'users.role',
            3 => 'nursery_name',
            4 => 'users.email_verified_at',
            5 => 'users.created_at',
        ];

        $orderColumnIndex = (int) data_get($request->all(), 'order.0.column', 0);
        $orderDir = strtolower((string) data_get($request->all(), 'order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $orderBy = $columns[$orderColumnIndex] ?? 'users.id';

        if ($orderBy === 'nursery_name') {
            $base->orderByRaw('COALESCE(staff_nursery.name, owned_nursery.name) ' . $orderDir);
        } else {
            $base->orderBy($orderBy, $orderDir);
        }

        $rows = $base
            ->offset($start)
            ->limit($length)
            ->get();

        $canImpersonate = Impersonation::canStart($request->user());
        $currentUserId = (int) $request->user()->id;

        $data = $rows->map(function ($row) use ($canImpersonate, $currentUserId) {
            $viewUrl = route('super_admin.users.show', ['user' => $row->id]);
            $actions = '<div class="d-flex flex-wrap justify-content-end gap-2">'
                . '<a class="btn btn-sm btn-primary" href="' . e($viewUrl) . '">View</a>';

            if ($canImpersonate && (int) $row->id !== $currentUserId) {
                $impersonateUrl = route('super_admin.users.impersonate', ['user' => $row->id]);
                $actions .= '<form method="POST" action="' . e($impersonateUrl) . '" class="d-inline">'
                    . csrf_field()
                    . '<button type="submit" class="btn btn-sm btn-outline-secondary">Login as</button>'
                    . '</form>';
            }

            if ((int) $row->id !== $currentUserId) {
                $deleteUrl = route('super_admin.users.destroy', ['user' => $row->id]);
                $deleteConfirm = (string) $row->role === 'nursery'
                    ? 'Delete this nursery user? Related nursery data may also be removed.'
                    : 'Delete this user?';

                $actions .= '<form method="POST" action="' . e($deleteUrl) . '" class="d-inline m-0" onsubmit="return confirm(\'' . e($deleteConfirm) . '\');">'
                    . csrf_field()
                    . method_field('DELETE')
                    . '<button type="submit" class="btn btn-sm btn-danger">Delete</button>'
                    . '</form>';
            }

            $actions .= '</div>';

            return [
                'id' => '#' . $row->id,
                'user' => '<div class="fw-semibold">' . e($row->name) . '</div><div class="text-muted small">' . e($row->email) . '</div>',
                'role' => '<span class="badge bg-secondary">' . e($row->role) . '</span>',
                'nursery' => e($row->nursery_name ?? '-'),
                'verified' => $row->email_verified_at
                    ? '<span class="badge bg-success">Yes</span><div class="text-muted small">' . e(\Illuminate\Support\Carbon::parse($row->email_verified_at)->format('d/m/Y')) . '</div>'
                    : '<span class="badge bg-warning text-dark">No</span>',
                'signed_up' => $row->created_at ? e(\Illuminate\Support\Carbon::parse($row->created_at)->format('d/m/Y H:i')) : '-',
                'actions' => $actions,
            ];
        })->values();

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function nurseriesData(Request $request)
    {
        $draw = (int) $request->get('draw', 1);
        $start = max(0, (int) $request->get('start', 0));
        $length = (int) $request->get('length', 15);
        $length = $length > 0 ? min($length, 100) : 15;

        $searchValue = (string) data_get($request->all(), 'search.value', '');
        $searchValue = trim($searchValue);

        $base = DB::table('nurseries')
            ->leftJoin('users as owners', 'owners.id', '=', 'nurseries.user_id')
            ->select([
                'nurseries.id',
                'nurseries.name',
                'owners.name as owner_name',
                'owners.email as owner_email',
                DB::raw('(SELECT COUNT(*) FROM rooms WHERE rooms.nursery_id = nurseries.id) as rooms_count'),
                DB::raw("(SELECT COUNT(*) FROM users WHERE users.nursery_id = nurseries.id AND users.role = 'staff') as staff_count"),
                DB::raw('(SELECT COUNT(*) FROM children WHERE children.nursery_id = nurseries.id) as children_count'),
            ]);

        $recordsTotal = (int) DB::table('nurseries')->count();

        if ($searchValue !== '') {
            $base->where(function ($q) use ($searchValue) {
                $q->where('nurseries.name', 'like', '%' . $searchValue . '%')
                    ->orWhere('owners.name', 'like', '%' . $searchValue . '%')
                    ->orWhere('owners.email', 'like', '%' . $searchValue . '%');
            });
        }

        $filteredQuery = clone $base;
        $recordsFiltered = (int) $filteredQuery->count();

        $columns = [
            0 => 'nurseries.id',
            1 => 'nurseries.name',
            2 => 'owners.name',
            3 => 'rooms_count',
            4 => 'staff_count',
            5 => 'children_count',
        ];

        $orderColumnIndex = (int) data_get($request->all(), 'order.0.column', 0);
        $orderDir = strtolower((string) data_get($request->all(), 'order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $orderBy = $columns[$orderColumnIndex] ?? 'nurseries.id';

        if (in_array($orderBy, ['rooms_count', 'staff_count', 'children_count'], true)) {
            $base->orderByRaw($orderBy . ' ' . $orderDir);
        } else {
            $base->orderBy($orderBy, $orderDir);
        }

        $rows = $base
            ->offset($start)
            ->limit($length)
            ->get();

        $data = $rows->map(function ($row) {
            $detailsUrl = route('super_admin.nurseries.show', ['nursery' => $row->id]);

            $ownerHtml = '-';
            if ($row->owner_name || $row->owner_email) {
                $ownerHtml = '<div class=\"fw-semibold\">' . e($row->owner_name ?? '-') . '</div>'
                    . '<div class=\"text-muted small\">' . e($row->owner_email ?? '') . '</div>';
            }

            return [
                'id' => '#' . $row->id,
                'nursery' => e($row->name ?? ''),
                'owner' => $ownerHtml,
                'rooms' => (int) ($row->rooms_count ?? 0),
                'staff' => (int) ($row->staff_count ?? 0),
                'children' => (int) ($row->children_count ?? 0),
                // Send a plain URL and let the DataTable render HTML to avoid quote-encoding issues.
                'actions' => $detailsUrl,
            ];
        })->values();

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function userShow(User $user)
    {
        $user->load([
            'nursery:id,name,user_id',
            'ownedNursery:id,name,user_id',
            'rooms:id,name,nursery_id',
        ]);

        $nursery = $user->nursery ?? $user->ownedNursery;

        $staff = collect();
        $children = collect();
        $rooms = collect();
        $staffRooms = collect();
        $invitation = null;

        if (($user->role ?? null) === 'staff') {
            // Staff context: which nursery + which rooms they have access to + invite/accept timeline.
            if ($nursery) {
                $staffRooms = $user->rooms()
                    ->where('nursery_id', $nursery->id)
                    ->orderBy('name')
                    ->get(['rooms.id', 'rooms.name', 'rooms.nursery_id']);
            }

            $invitation = StaffInvitation::query()
                ->with(['inviter:id,name,email', 'nursery:id,name'])
                ->where('email', $user->email)
                ->when($nursery, fn ($q) => $q->where('nursery_id', $nursery->id))
                ->orderByDesc('id')
                ->first();
        } else {
            // Nursery owner/admin context (current behavior).
            if ($nursery) {
                $rooms = $nursery->rooms()->orderBy('name')->get(['id', 'name', 'nursery_id']);
                $staff = $nursery->staffMembers()->where('role', 'staff')->orderBy('name')->get(['id', 'name', 'email', 'nursery_id', 'role']);
                $children = $nursery->children()->orderBy('name')->get(['id', 'name', 'room_id', 'nursery_id', 'gender', 'date_of_birth']);
            }
        }

        return view('super_admin.users.show', compact('user', 'nursery', 'rooms', 'staff', 'children', 'staffRooms', 'invitation'));
    }

    public function userDestroy(Request $request, User $user)
    {
        if ((int) $request->user()->id === (int) $user->id) {
            return redirect()
                ->route('super_admin.users.index')
                ->withErrors(['user' => 'You cannot delete your own super admin account.']);
        }

        if (($user->role ?? null) === 'super_admin') {
            $otherSuperAdminExists = User::where('role', 'super_admin')
                ->where('id', '!=', $user->id)
                ->exists();

            if (!$otherSuperAdminExists) {
                return redirect()
                    ->route('super_admin.users.index')
                    ->withErrors(['user' => 'You cannot delete the last super admin account.']);
            }
        }

        $profileImagePath = $user->profile_image_path;

        try {
            DB::transaction(function () use ($user) {
                $user->rooms()->detach();
                $user->delete();
            });
        } catch (\Throwable $e) {
            return redirect()
                ->route('super_admin.users.index')
                ->withErrors(['user' => 'User could not be deleted. Please check related records and try again.']);
        }

        $this->deleteUpload($profileImagePath);

        return redirect()
            ->route('super_admin.users.index')
            ->with('status', 'User deleted successfully.');
    }

    public function nurseryShow(Nursery $nursery)
    {
        $nursery->load([
            'owner:id,name,email',
        ]);

        $rooms = $nursery->rooms()->orderBy('name')->get();
        $staff = $nursery->staffMembers()->where('role', 'staff')->orderBy('name')->get();
        $children = $nursery->children()->with('room:id,name')->orderBy('name')->get();
        $dailyTextEnabled = app(\App\Services\DailyParentTextService::class)->isEnabledFor((int) $nursery->id);

        return view('super_admin.nurseries.show', compact('nursery', 'rooms', 'staff', 'children', 'dailyTextEnabled'));
    }

    /** Switch the daily text to parents on or off for one nursery. */
    public function nurseryDailyTextUpdate(Request $request, Nursery $nursery)
    {
        $enabled = $request->boolean('daily_text_enabled');
        app(\App\Services\DailyParentTextService::class)->setEnabledFor((int) $nursery->id, $enabled);

        return back()->with('status', 'Daily text to parents ' . ($enabled ? 'switched on' : 'switched off') . ' for this nursery.');
    }

    /** Preview one child's daily text, and optionally send it as a test to a given number. */
    public function nurseryDailyTextTest(Request $request, Nursery $nursery)
    {
        $validated = $request->validate([
            'child_id' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'phone' => ['nullable', 'string', 'max:30', 'required_if:send,1'],
            'send' => ['nullable', 'in:0,1'],
        ]);

        $child = $nursery->children()->whereKey($validated['child_id'])->firstOrFail();
        $text = app(\App\Services\DailyParentTextService::class)->build($child, \Carbon\Carbon::parse($validated['date']));

        $request->flashOnly(['child_id', 'date', 'phone']);

        if ($text === null) {
            return back()->withErrors(['daily_text' => 'Nothing would be sent: the child was absent or not signed in on that day.']);
        }

        if (($validated['send'] ?? '0') !== '1') {
            return back()->with('daily_text_preview', $text);
        }

        $sms = app(\App\Services\SmsService::class);
        $availability = $sms->smsAvailability($validated['phone']);
        if (!$availability['available']) {
            return back()->with('daily_text_preview', $text)->withErrors(['daily_text' => (string) $availability['reason']]);
        }

        try {
            $sms->send($availability['number'], $text);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('daily_text_preview', $text)->withErrors(['daily_text' => 'Test text could not be sent: ' . $e->getMessage()]);
        }

        return back()
            ->with('daily_text_preview', $text)
            ->with('status', 'Test text sent to ' . $availability['number'] . '.');
    }

    public function nurseryBillingUpdate(Request $request, Nursery $nursery)
    {
        $validated = $request->validate([
            'billing_enabled' => ['nullable', 'in:0,1'],
            // Amount entered in GBP; store pence.
            'billing_monthly_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $enabled = ($validated['billing_enabled'] ?? '0') === '1';
        $currency = strtolower((string) config('services.square.currency', 'GBP'));

        $amountDollars = $validated['billing_monthly_amount'] ?? null;
        $amountCents = $amountDollars === null ? null : (int) round(((float) $amountDollars) * 100);

        if ($enabled) {
            if (!$amountCents || $amountCents <= 0) {
                return back()->withErrors(['billing_monthly_amount' => 'Monthly amount is required when billing is enabled.']);
            }
        }

        $nursery->billing_enabled = $enabled;
        $nursery->billing_currency = $currency;
        $nursery->billing_monthly_amount = $enabled ? $amountCents : null;
        $nursery->save();

        return back()->with('status', 'Billing settings updated.');
    }

    /** Give free time: add months to the next charge date, or set the next charge date. */
    public function nurseryFreeUntil(Request $request, Nursery $nursery)
    {
        $validated = $request->validate([
            'free_months' => ['nullable', 'integer', 'min:1', 'max:24', 'required_without:next_charge_date'],
            'next_charge_date' => ['nullable', 'date', 'after:today', 'required_without:free_months'],
        ]);

        if (!empty($validated['next_charge_date'])) {
            $until = \Carbon\Carbon::parse($validated['next_charge_date'])->startOfDay();
        } else {
            $from = $nursery->current_period_end && $nursery->current_period_end->isFuture()
                ? $nursery->current_period_end->copy()
                : now();
            $until = $from->addMonthsNoOverflow((int) $validated['free_months']);
        }

        app(\App\Services\NurseryBillingService::class)->setFreeUntil($nursery, $until);

        return back()->with('status', 'Free until ' . $until->format('d/m/Y') . '. The next payment is taken on that date.');
    }

    public function nurseryBillingPause(Nursery $nursery)
    {
        $billing = app(\App\Services\NurseryBillingService::class);

        if ($nursery->isBillingPaused()) {
            $billing->resumeBilling($nursery);

            return back()->with('status', 'Charging resumed.');
        }

        $billing->pauseBilling($nursery);

        return back()->with('status', 'Charging paused. The nursery keeps working and is not charged.');
    }

    public function nurseryDisableUpdate(Request $request, Nursery $nursery)
    {
        $validated = $request->validate([
            'disabled' => ['nullable', 'in:0,1'],
            'disabled_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $disabled = ($validated['disabled'] ?? '0') === '1';

        $nursery->disabled_at = $disabled ? now() : null;
        $nursery->disabled_reason = $disabled ? trim((string) ($validated['disabled_reason'] ?? '')) : null;
        $nursery->save();

        return back()->with('status', $disabled ? 'Nursery disabled.' : 'Nursery enabled.');
    }

    public function transactions()
    {
        return view('super_admin.transactions.index');
    }

    public function transactionsData(Request $request)
    {
        $draw = (int) $request->get('draw', 1);
        $start = max(0, (int) $request->get('start', 0));
        $length = (int) $request->get('length', 25);
        $length = $length > 0 ? min($length, 100) : 25;

        $searchValue = (string) data_get($request->all(), 'search.value', '');
        $searchValue = trim($searchValue);

        $base = DB::table('payments')
            ->join('nurseries', 'nurseries.id', '=', 'payments.nursery_id')
            ->leftJoin('users as owners', 'owners.id', '=', 'nurseries.user_id')
            ->select([
                'payments.id',
                'payments.nursery_id',
                'payments.gateway',
                'payments.gateway_payment_id',
                'payments.gateway_transaction_id',
                'payments.payment_intent_id',
                'payments.charge_id',
                'payments.amount',
                'payments.currency',
                'payments.card_brand',
                'payments.card_last4',
                'payments.status',
                'payments.description',
                'payments.paid_at',
                'payments.created_at',
                'nurseries.name as nursery_name',
                'owners.name as owner_name',
                'owners.email as owner_email',
            ]);

        $recordsTotal = (int) DB::table('payments')->count();

        if ($searchValue !== '') {
            $base->where(function ($q) use ($searchValue) {
                $q->where('nurseries.name', 'like', '%' . $searchValue . '%')
                    ->orWhere('owners.name', 'like', '%' . $searchValue . '%')
                    ->orWhere('owners.email', 'like', '%' . $searchValue . '%')
                    ->orWhere('payments.status', 'like', '%' . $searchValue . '%')
                    ->orWhere('payments.gateway_payment_id', 'like', '%' . $searchValue . '%')
                    ->orWhere('payments.gateway_transaction_id', 'like', '%' . $searchValue . '%')
                    ->orWhere('payments.payment_intent_id', 'like', '%' . $searchValue . '%')
                    ->orWhere('payments.charge_id', 'like', '%' . $searchValue . '%')
                    ->orWhere('payments.description', 'like', '%' . $searchValue . '%');
            });
        }

        $filteredQuery = clone $base;
        $recordsFiltered = (int) $filteredQuery->count();

        $columns = [
            0 => 'payments.id',
            1 => 'payments.paid_at',
            2 => 'nurseries.name',
            3 => 'payments.amount',
            4 => 'payments.status',
        ];

        $orderColumnIndex = (int) data_get($request->all(), 'order.0.column', 0);
        $orderDir = strtolower((string) data_get($request->all(), 'order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $orderBy = $columns[$orderColumnIndex] ?? 'payments.id';

        // paid_at can be null; prefer newest meaningful timestamp.
        if ($orderBy === 'payments.paid_at') {
            $base->orderByRaw('COALESCE(payments.paid_at, payments.created_at) ' . $orderDir);
        } else {
            $base->orderBy($orderBy, $orderDir);
        }

        $rows = $base
            ->offset($start)
            ->limit($length)
            ->get();

        $data = $rows->map(function ($row) {
            $detailsUrl = route('super_admin.transactions.show', ['payment' => $row->id]);
            $paidAt = $row->paid_at ? \Illuminate\Support\Carbon::parse($row->paid_at) : null;
            $paidLabel = $paidAt ? $paidAt->format('d/m/Y g:i A') : '-';

            $amount = $row->amount !== null ? ((int) $row->amount) : null;
            $currency = strtoupper((string) ($row->currency ?? ''));
            $amountLabel = $amount === null ? '-' : number_format($amount / 100, 2) . ($currency ? ' ' . $currency : '');

            $method = trim((string) ($row->card_brand ?? ''));
            if ($method !== '' && $row->card_last4) {
                $method .= ' •••• ' . $row->card_last4;
            } elseif ($method === '' && $row->card_last4) {
                $method = '•••• ' . $row->card_last4;
            }

            $ids = e($row->gateway_payment_id ?: $row->payment_intent_id ?: '');
            $transactionId = $row->gateway_transaction_id ?: $row->charge_id;
            if ($transactionId) {
                $ids .= '<div class="text-muted small">' . e($transactionId) . '</div>';
            }

            return [
                'id' => '#' . $row->id,
                'paid_at' => e($paidLabel),
                'nursery' => '<div class="fw-semibold">' . e($row->nursery_name ?? '-') . '</div>'
                    . '<div class="text-muted small">' . e($row->owner_email ?? '') . '</div>',
                'amount' => e($amountLabel),
                'status' => '<span class="badge bg-secondary">' . e($row->status ?? '-') . '</span>',
                'method' => e($method !== '' ? $method : '-'),
                'intent' => $ids,
                'description' => e($row->description ?? '-'),
                'actions' => $detailsUrl,
            ];
        })->values();

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function transactionShow(Payment $payment)
    {
        $payment->load(['nursery.owner:id,name,email']);

        $nursery = $payment->nursery;
        $owner = $nursery?->owner;

        $invoiceNumber = 'INV-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
        $transactionId = $payment->gateway_transaction_id
            ?: $payment->gateway_payment_id
            ?: $payment->charge_id
            ?: $payment->payment_intent_id;

        return view('super_admin.transactions.show', compact('payment', 'nursery', 'owner', 'invoiceNumber', 'transactionId'));
    }

    private function paymentLinkValidator(Request $request)
    {
        return Validator::make(
            $request->all(),
            [
                'valid_until' => ['required', 'date', 'after_or_equal:today'],
                'payment_amount' => ['required', 'numeric', 'min:0.01'],
            ],
            [
                'valid_until.required' => 'Valid till date is required.',
                'valid_until.after_or_equal' => 'Valid till date must be today or a future date.',
                'payment_amount.required' => 'Payment amount is required.',
                'payment_amount.min' => 'Payment amount must be greater than 0.',
            ]
        );
    }

    private function generatePaymentLinkToken()
    {
        do {
            $token = Str::random(40);
        } while (PaymentLink::where('token', $token)->exists());

        return $token;
    }
}
