<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\FeeSetting;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\InvoicePayment;
use App\Models\Nursery;
use App\Services\NurseryGoCardless;
use App\Services\NurserySquare;
use App\Services\ParentInvoicing;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Parent Fees > Invoices and Fee settings (nursery owners). Section 8 of the fix list.
 * The app uses the same service through Api\V1\ParentInvoiceController.
 */
class ParentInvoiceController extends Controller
{
    private function nursery(): Nursery
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? null) !== 'nursery') {
            abort(403);
        }
        $nursery = $user->nursery ?? $user->ownedNursery;
        if (!$nursery) {
            abort(404);
        }

        return $nursery;
    }

    private function own(Invoice $invoice): Nursery
    {
        $nursery = $this->nursery();
        abort_unless((int) $invoice->nursery_id === (int) $nursery->id, 404);

        return $nursery;
    }

    public function index(Request $request)
    {
        $nursery = $this->nursery();
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')) ? $request->query('month') : null;
        $status = in_array($request->query('status'), ['draft', 'sent', 'overdue', 'paid', 'void'], true) ? $request->query('status') : null;

        $query = Invoice::with('child')->where('nursery_id', $nursery->id);
        if ($month) {
            $query->whereDate('period_start', '<=', Carbon::parse($month . '-01')->endOfMonth())
                ->whereDate('period_end', '>=', Carbon::parse($month . '-01'));
        }
        if ($status === 'overdue') {
            $query->overdue();
        } elseif ($status === 'sent') {
            $query->where('status', 'sent')->where(fn ($q) => $q->whereDate('due_date', '>=', today())->orWhereColumn('amount_paid', '>=', 'total'));
        } elseif ($status) {
            $query->where('status', $status);
        }

        $fees = FeeSetting::forNursery($nursery);

        return view('parent_fees.index', [
            'nursery' => $nursery,
            'invoices' => $query->orderByDesc('period_start')->orderBy('number')->paginate(30)->withQueryString(),
            'stats' => ParentInvoicing::stats($nursery),
            'fees' => $fees,
            'month' => $month,
            'status' => $status,
            'generateMonth' => $month ?: today()->format('Y-m'),
            'children' => Child::where('nursery_id', $nursery->id)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function generate(Request $request)
    {
        $nursery = $this->nursery();
        $data = $request->validate(['month' => ['required', 'date_format:Y-m']]);
        if (!FeeSetting::forNursery($nursery)->hasPrices()) {
            return redirect()->route('parent-fees.settings')->withErrors(['full_day_price' => __('Set your session prices before making invoices.')]);
        }
        [$created, $skipped] = ParentInvoicing::generateMonth($nursery, $data['month'], Auth::user());

        $message = trans_choice(':count draft invoice made.|:count draft invoices made.', $created, ['count' => $created]);
        if ($skipped) {
            $message .= ' ' . trans_choice(':count child already had an invoice for this month.|:count children already had an invoice for this month.', $skipped, ['count' => $skipped]);
        }
        if (!$created && !$skipped) {
            $message = __('No invoices made: no child has booked sessions in this month. Add bookings in Edit child > Bookings.');
        }

        return redirect()->route('parent-fees.index', ['month' => $data['month']])->with('status', $message);
    }

    /** One invoice for a chosen child and dates (e.g. a part month or extras only). */
    public function store(Request $request)
    {
        $nursery = $this->nursery();
        $data = $request->validate([
            'child_id' => ['required', Rule::exists('children', 'id')->where('nursery_id', $nursery->id)],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);
        $invoice = ParentInvoicing::createInvoice(
            $nursery,
            Child::findOrFail($data['child_id']),
            Carbon::parse($data['period_start']),
            Carbon::parse($data['period_end']),
            Auth::user(),
            true
        );

        return redirect()->route('parent-fees.show', $invoice)->with('status', __('Draft invoice made. Add or change lines, then send it.'));
    }

    public function show(Invoice $invoice)
    {
        $nursery = $this->own($invoice);

        return view('parent_fees.show', [
            'nursery' => $nursery,
            'invoice' => $invoice->load('child', 'lines', 'payments'),
            'fees' => FeeSetting::forNursery($nursery),
        ]);
    }

    public function print(Invoice $invoice)
    {
        $nursery = $this->own($invoice);

        return view('parent_fees.print', [
            'nursery' => $nursery,
            'invoice' => $invoice->load('child', 'lines', 'payments'),
            'fees' => FeeSetting::forNursery($nursery),
        ]);
    }

    public function addLine(Request $request, Invoice $invoice)
    {
        $this->own($invoice);
        abort_unless($invoice->isEditable(), 422, __('Only draft invoices can be changed.'));
        $data = $this->validateLine($request);
        $invoice->lines()->create($data + ['sort' => (int) $invoice->lines()->max('sort') + 1]);
        $invoice->recalculate();

        return back()->with('status', __('Line added.'));
    }

    public function deleteLine(Invoice $invoice, InvoiceLine $line)
    {
        $this->own($invoice);
        abort_unless((int) $line->invoice_id === (int) $invoice->id, 404);
        abort_unless($invoice->isEditable(), 422, __('Only draft invoices can be changed.'));
        $line->delete();
        $invoice->recalculate();

        return back()->with('status', __('Line removed.'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $this->own($invoice);
        abort_unless($invoice->isEditable(), 422, __('Only draft invoices can be changed.'));
        $data = $request->validate([
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $invoice->update($data);

        return back()->with('status', __('Invoice saved.'));
    }

    public function send(Invoice $invoice)
    {
        $this->own($invoice);
        try {
            $emailed = ParentInvoicing::send($invoice);
        } catch (RuntimeException $e) {
            return back()->withErrors(['invoice' => $e->getMessage()]);
        }

        return back()->with('status', $emailed
            ? __('Invoice sent to :email.', ['email' => $invoice->parentEmail()])
            : __('Invoice marked as sent. There is no parent email on the child, so copy the parent link below and send it yourself.'));
    }

    public function remind(Invoice $invoice)
    {
        $this->own($invoice);
        if ($invoice->status !== 'sent') {
            return back()->withErrors(['invoice' => __('Only sent, unpaid invoices can have a reminder.')]);
        }

        return ParentInvoicing::email($invoice, true)
            ? back()->with('status', __('Reminder sent to :email.', ['email' => $invoice->parentEmail()]))
            : back()->withErrors(['invoice' => __('There is no parent email on the child.')]);
    }

    public function void(Invoice $invoice)
    {
        $this->own($invoice);
        if ($invoice->amount_paid > 0) {
            return back()->withErrors(['invoice' => __('Remove the payments before cancelling this invoice.')]);
        }
        $invoice->update(['status' => 'void']);

        return back()->with('status', __('Invoice cancelled.'));
    }

    public function destroy(Invoice $invoice)
    {
        $this->own($invoice);
        abort_unless($invoice->isEditable(), 422, __('Only draft invoices can be deleted. Cancel a sent invoice instead.'));
        $invoice->delete();

        return redirect()->route('parent-fees.index')->with('status', __('Draft invoice deleted.'));
    }

    public function recordPayment(Request $request, Invoice $invoice)
    {
        $this->own($invoice);
        $data = $this->validatePayment($request, $invoice);
        try {
            ParentInvoicing::recordPayment($invoice, $data['amount_pence'], $data['method'], $data['paid_at'], $data['reference'] ?? null, Auth::user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('status', __('Payment recorded.'));
    }

    public function deletePayment(Invoice $invoice, InvoicePayment $payment)
    {
        $this->own($invoice);
        abort_unless((int) $payment->invoice_id === (int) $invoice->id, 404);
        $payment->delete();
        $invoice->refresh()->recalculate();

        return back()->with('status', __('Payment removed.'));
    }

    /** Check Square for card payments on this invoice (in case the webhook has not arrived). */
    public function sync(Invoice $invoice)
    {
        $this->own($invoice);
        try {
            $added = NurserySquare::for($invoice->nursery_id)->sync($invoice);
        } catch (RuntimeException $e) {
            return back()->withErrors(['invoice' => $e->getMessage()]);
        }

        return back()->with('status', $added ? __('Card payment found and recorded.') : __('No new card payment on Square yet.'));
    }

    /** Collect this invoice from the child's Direct Debit (GoCardless). */
    public function collectDirectDebit(Invoice $invoice)
    {
        $this->own($invoice);
        try {
            $chargeDate = NurseryGoCardless::for($invoice->nursery_id)->collect($invoice);
        } catch (RuntimeException $e) {
            return back()->withErrors(['invoice' => $e->getMessage()]);
        }

        return back()->with('status', $chargeDate
            ? __('Direct Debit collection requested. Money leaves the parent\'s account on :date.', ['date' => Carbon::parse($chargeDate)->format('d/m/Y')])
            : __('Direct Debit collection requested.'));
    }

    /** Check GoCardless for this child's Direct Debit and this invoice's collection. */
    public function syncDirectDebit(Invoice $invoice)
    {
        $this->own($invoice);
        $gocardless = NurseryGoCardless::for($invoice->nursery_id);
        try {
            if ($invoice->child) {
                $gocardless->syncMandates($invoice->child);
            }
            $gocardless->syncPayment($invoice);
        } catch (RuntimeException $e) {
            return back()->withErrors(['invoice' => $e->getMessage()]);
        }

        return back()->with('status', __('Direct Debit status updated.'));
    }

    public function settings()
    {
        $nursery = $this->nursery();

        return view('parent_fees.settings', [
            'nursery' => $nursery,
            'fees' => FeeSetting::forNursery($nursery),
            'webhookUrl' => route('parent-invoices.square-webhook', $nursery->id),
            'gocardlessWebhookUrl' => route('parent-invoices.gocardless-webhook', $nursery->id),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $nursery = $this->nursery();
        $fees = FeeSetting::forNursery($nursery);
        $fees->fill(self::settingsData($request, $fees));
        $fees->nursery_id = $nursery->id;
        $fees->save();

        return redirect()->route('parent-fees.settings')->with('status', __('Fee settings saved.'));
    }

    /** Validated fee settings; prices arrive in pounds. Blank Square secrets keep the saved ones. */
    public static function settingsData(Request $request, FeeSetting $fees): array
    {
        $money = ['nullable', 'numeric', 'min:0', 'max:10000'];
        $hours = ['required', 'numeric', 'min:0.5', 'max:24'];
        $data = $request->validate([
            'full_day_price' => $money, 'full_day_hours' => $hours,
            'morning_price' => $money, 'morning_hours' => $hours,
            'afternoon_price' => $money, 'afternoon_hours' => $hours,
            'funded_hour_value' => $money,
            'due_days' => ['required', 'integer', 'min:0', 'max:90'],
            'reminder_every_days' => ['required', 'integer', 'min:1', 'max:60'],
            'invoice_prefix' => ['required', 'string', 'max:12', 'regex:/^[A-Za-z0-9-]+$/'],
            'payment_instructions' => ['nullable', 'string', 'max:2000'],
            'square_access_token' => ['nullable', 'string', 'max:500'],
            'square_location_id' => ['nullable', 'string', 'max:100'],
            'square_environment' => ['required', Rule::in(['production', 'sandbox'])],
            'square_webhook_signature_key' => ['nullable', 'string', 'max:200'],
            'remove_square' => ['nullable', 'boolean'],
            'gocardless_access_token' => ['nullable', 'string', 'max:500'],
            'gocardless_environment' => ['nullable', Rule::in(['live', 'sandbox'])],
            'gocardless_webhook_secret' => ['nullable', 'string', 'max:200'],
            'dd_auto_collect' => ['nullable', 'boolean'],
            'remove_gocardless' => ['nullable', 'boolean'],
        ]);
        $data['gocardless_environment'] = $data['gocardless_environment'] ?? ($fees->gocardless_environment ?: 'live');
        // Not sent at all (e.g. from the app): keep the saved choice.
        $data['dd_auto_collect'] = $request->has('dd_auto_collect') ? (bool) $data['dd_auto_collect'] : (bool) ($fees->dd_auto_collect ?? true);
        if (!empty($data['remove_gocardless'])) {
            $data['gocardless_access_token'] = null;
            $data['gocardless_webhook_secret'] = null;
        } else {
            foreach (['gocardless_access_token', 'gocardless_webhook_secret'] as $secret) {
                if (blank($data[$secret] ?? null)) {
                    unset($data[$secret]);
                }
            }
        }
        unset($data['remove_gocardless']);
        $pence = fn ($v) => $v === null || $v === '' ? null : (int) round(((float) $v) * 100);
        foreach (['full_day_price', 'morning_price', 'afternoon_price'] as $key) {
            $data[$key] = (int) ($pence($data[$key] ?? null) ?? 0);
        }
        $data['funded_hour_value'] = $pence($data['funded_hour_value'] ?? null);
        $data['invoice_prefix'] = strtoupper($data['invoice_prefix']);

        if (!empty($data['remove_square'])) {
            $data['square_access_token'] = null;
            $data['square_webhook_signature_key'] = null;
            $data['square_location_id'] = null;
        } else {
            foreach (['square_access_token', 'square_webhook_signature_key'] as $secret) {
                if (blank($data[$secret] ?? null)) {
                    unset($data[$secret]);
                }
            }
        }
        unset($data['remove_square']);

        return $data;
    }

    public static function validateLine(Request $request): array
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['extra', 'session', 'discount', 'funding'])],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'min:0.25', 'max:1000'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);
        $unit = (int) round(((float) $data['unit_price']) * 100);
        if (in_array($data['kind'], ['discount', 'funding'], true)) {
            $unit = -$unit;
        }

        return [
            'kind' => $data['kind'],
            'description' => $data['description'],
            'quantity' => (float) $data['quantity'],
            'unit_amount' => $unit,
            'amount' => (int) round($unit * (float) $data['quantity']),
        ];
    }

    public static function validatePayment(Request $request, Invoice $invoice): array
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'method' => ['required', Rule::in(array_keys(Invoice::METHODS))],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);
        $data['amount_pence'] = (int) round(((float) $data['amount']) * 100);

        return $data;
    }
}
