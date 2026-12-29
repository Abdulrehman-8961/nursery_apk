<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ParentInvoiceController as WebParentInvoiceController;
use App\Models\Child;
use App\Models\FeeSetting;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\InvoicePayment;
use App\Services\NurserySquare;
use App\Services\ParentInvoicing;
use App\Support\Api\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * The app's Parent Fees: the same invoices, payments and fee settings as the website's
 * Parent Fees pages (ParentInvoiceController), with the same rules. Nursery owners only (route middleware).
 */
class ParentInvoiceController extends ApiController
{
    private function own(Invoice $invoice): void
    {
        abort_unless((int) $invoice->nursery_id === (int) $this->nursery()->id, 404);
    }

    public static function present(Invoice $invoice, bool $full = false): array
    {
        $data = [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'child' => ['id' => $invoice->child_id, 'name' => $invoice->child?->name],
            'period_start' => $invoice->period_start?->toDateString(),
            'period_end' => $invoice->period_end?->toDateString(),
            'issue_date' => $invoice->issue_date?->toDateString(),
            'due_date' => $invoice->due_date?->toDateString(),
            'status' => $invoice->displayStatus(),
            'subtotal' => $invoice->subtotal,
            'funding' => $invoice->funding,
            'total' => $invoice->total,
            'amount_paid' => $invoice->amount_paid,
            'balance' => $invoice->balance(),
        ];
        if ($full) {
            $data += [
                'parent_name' => $invoice->child?->parent_name,
                'parent_email' => $invoice->parentEmail(),
                'notes' => $invoice->notes,
                'sent_at' => $invoice->sent_at?->toIso8601String(),
                'reminder_count' => $invoice->reminder_count,
                'editable' => $invoice->isEditable(),
                'parent_link' => in_array($invoice->status, ['draft', 'void'], true) ? null : $invoice->publicUrl(),
                'print_url' => route('parent-fees.print', $invoice),
                'has_square_order' => (bool) $invoice->square_order_id,
                'direct_debit' => self::directDebitPayload($invoice),
                'lines' => $invoice->lines->map(fn (InvoiceLine $l) => [
                    'id' => $l->id, 'kind' => $l->kind, 'description' => $l->description,
                    'quantity' => $l->quantity, 'unit_amount' => $l->unit_amount, 'amount' => $l->amount,
                ])->values(),
                'payments' => $invoice->payments->map(fn (InvoicePayment $p) => [
                    'id' => $p->id, 'amount' => $p->amount, 'method' => $p->method, 'method_label' => $p->methodLabel(),
                    'paid_at' => $p->paid_at?->toDateString(), 'reference' => $p->reference,
                ])->values(),
            ];
        }

        return $data;
    }

    /** Direct Debit (GoCardless) state for the invoice page: the child's mandate and this invoice's collection. */
    public static function directDebitPayload(Invoice $invoice): array
    {
        $ready = FeeSetting::forNursery($invoice->nursery_id)->directDebitReady();
        $mandate = $ready ? $invoice->child?->activeMandate() : null;
        $failed = in_array($invoice->dd_status, ['failed', 'cancelled', 'charged_back'], true);

        return [
            'ready' => $ready,
            'mandate_status' => $mandate?->statusLabel(),
            'collection_status' => $invoice->dd_status,
            'can_collect' => (bool) $mandate && $invoice->status === 'sent' && $invoice->balance() > 0 && (!$invoice->dd_status || $failed),
        ];
    }

    public function collectDirectDebit(Invoice $invoice)
    {
        $this->own($invoice);
        try {
            \App\Services\NurseryGoCardless::for($invoice->nursery_id)->collect($invoice);
        } catch (RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return $this->full($invoice, 'Direct Debit collection requested.');
    }

    public function syncDirectDebit(Invoice $invoice)
    {
        $this->own($invoice);
        $gocardless = \App\Services\NurseryGoCardless::for($invoice->nursery_id);
        try {
            if ($invoice->child) {
                $gocardless->syncMandates($invoice->child);
            }
            $gocardless->syncPayment($invoice);
        } catch (RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return $this->full($invoice, 'Direct Debit status updated.');
    }

    private function full(Invoice $invoice, string $message = 'OK')
    {
        return ApiResponse::success(self::present($invoice->fresh()->load('child', 'lines', 'payments'), true), $message);
    }

    public function index(Request $request)
    {
        $nursery = $this->nursery();
        $query = Invoice::with('child')->where('nursery_id', $nursery->id);
        $month = (string) $request->query('month', '');
        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            $query->whereDate('period_start', '<=', Carbon::parse($month . '-01')->endOfMonth())
                ->whereDate('period_end', '>=', Carbon::parse($month . '-01'));
        }
        $status = (string) $request->query('status', '');
        if ($status === 'overdue') {
            $query->overdue();
        } elseif ($status === 'sent') {
            $query->where('status', 'sent')->where(fn ($q) => $q->whereDate('due_date', '>=', today())->orWhereColumn('amount_paid', '>=', 'total'));
        } elseif (in_array($status, ['draft', 'paid', 'void'], true)) {
            $query->where('status', $status);
        }
        $page = $query->orderByDesc('period_start')->orderBy('number')->paginate(min(100, max(1, (int) $request->query('per_page', 30))));
        $fees = FeeSetting::forNursery($nursery);

        return ApiResponse::success([
            'items' => collect($page->items())->map(fn (Invoice $i) => self::present($i))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            'stats' => ParentInvoicing::stats($nursery),
            'prices_set' => $fees->exists && $fees->hasPrices(),
            'children' => Child::where('nursery_id', $nursery->id)->orderBy('name')->get(['id', 'name']),
            'methods' => Invoice::METHODS,
        ]);
    }

    public function generate(Request $request)
    {
        $nursery = $this->nursery();
        $data = $request->validate(['month' => ['required', 'date_format:Y-m']]);
        if (!FeeSetting::forNursery($nursery)->hasPrices()) {
            return ApiResponse::error('Set your session prices before making invoices.', 422);
        }
        [$created, $skipped] = ParentInvoicing::generateMonth($nursery, $data['month'], $request->user());

        return ApiResponse::success(['created' => $created, 'skipped' => $skipped], $created
            ? $created . ' draft invoice' . ($created === 1 ? '' : 's') . ' made.'
            : ($skipped ? 'Every child with bookings already has an invoice for this month.' : 'No child has booked sessions in this month.'));
    }

    public function store(Request $request)
    {
        $nursery = $this->nursery();
        $data = $request->validate([
            'child_id' => ['required', Rule::exists('children', 'id')->where('nursery_id', $nursery->id)],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);
        $invoice = ParentInvoicing::createInvoice($nursery, Child::findOrFail($data['child_id']), Carbon::parse($data['period_start']), Carbon::parse($data['period_end']), $request->user(), true);

        return $this->full($invoice, 'Draft invoice made.');
    }

    public function show(Invoice $invoice)
    {
        $this->own($invoice);

        return $this->full($invoice);
    }

    public function update(Request $request, Invoice $invoice)
    {
        $this->own($invoice);
        abort_unless($invoice->isEditable(), 422, 'Only draft invoices can be changed.');
        $invoice->update($request->validate(['due_date' => ['required', 'date'], 'notes' => ['nullable', 'string', 'max:2000']]));

        return $this->full($invoice, 'Invoice saved.');
    }

    public function destroy(Invoice $invoice)
    {
        $this->own($invoice);
        abort_unless($invoice->isEditable(), 422, 'Only draft invoices can be deleted. Cancel a sent invoice instead.');
        $invoice->delete();

        return ApiResponse::success(null, 'Draft invoice deleted.');
    }

    public function addLine(Request $request, Invoice $invoice)
    {
        $this->own($invoice);
        abort_unless($invoice->isEditable(), 422, 'Only draft invoices can be changed.');
        $invoice->lines()->create(WebParentInvoiceController::validateLine($request) + ['sort' => (int) $invoice->lines()->max('sort') + 1]);
        $invoice->recalculate();

        return $this->full($invoice, 'Line added.');
    }

    public function deleteLine(Invoice $invoice, InvoiceLine $line)
    {
        $this->own($invoice);
        abort_unless((int) $line->invoice_id === (int) $invoice->id, 404);
        abort_unless($invoice->isEditable(), 422, 'Only draft invoices can be changed.');
        $line->delete();
        $invoice->recalculate();

        return $this->full($invoice, 'Line removed.');
    }

    public function send(Invoice $invoice)
    {
        $this->own($invoice);
        try {
            $emailed = ParentInvoicing::send($invoice);
        } catch (RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return $this->full($invoice, $emailed
            ? 'Invoice sent to ' . $invoice->parentEmail() . '.'
            : 'Invoice marked as sent. There is no parent email on the child, so share the parent link yourself.');
    }

    public function remind(Invoice $invoice)
    {
        $this->own($invoice);
        if ($invoice->status !== 'sent') {
            return ApiResponse::error('Only sent, unpaid invoices can have a reminder.', 422);
        }
        if (!ParentInvoicing::email($invoice, true)) {
            return ApiResponse::error('There is no parent email on the child.', 422);
        }

        return $this->full($invoice, 'Reminder sent to ' . $invoice->parentEmail() . '.');
    }

    public function void(Invoice $invoice)
    {
        $this->own($invoice);
        if ($invoice->amount_paid > 0) {
            return ApiResponse::error('Remove the payments before cancelling this invoice.', 422);
        }
        $invoice->update(['status' => 'void']);

        return $this->full($invoice, 'Invoice cancelled.');
    }

    public function recordPayment(Request $request, Invoice $invoice)
    {
        $this->own($invoice);
        $data = WebParentInvoiceController::validatePayment($request, $invoice);
        try {
            ParentInvoicing::recordPayment($invoice, $data['amount_pence'], $data['method'], $data['paid_at'], $data['reference'] ?? null, $request->user());
        } catch (RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return $this->full($invoice, 'Payment recorded.');
    }

    public function deletePayment(Invoice $invoice, InvoicePayment $payment)
    {
        $this->own($invoice);
        abort_unless((int) $payment->invoice_id === (int) $invoice->id, 404);
        $payment->delete();
        $invoice->refresh()->recalculate();

        return $this->full($invoice, 'Payment removed.');
    }

    public function sync(Invoice $invoice)
    {
        $this->own($invoice);
        try {
            $added = NurserySquare::for($invoice->nursery_id)->sync($invoice);
        } catch (RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return $this->full($invoice, $added ? 'Card payment found and recorded.' : 'No new card payment on Square yet.');
    }

    public function settings()
    {
        $nursery = $this->nursery();
        $fees = FeeSetting::forNursery($nursery);

        return ApiResponse::success([
            'full_day_price' => $fees->full_day_price ?? 0, 'full_day_hours' => $fees->full_day_hours ?? 10,
            'morning_price' => $fees->morning_price ?? 0, 'morning_hours' => $fees->morning_hours ?? 5,
            'afternoon_price' => $fees->afternoon_price ?? 0, 'afternoon_hours' => $fees->afternoon_hours ?? 5,
            'funded_hour_value' => $fees->funded_hour_value,
            'due_days' => $fees->due_days ?? 14,
            'reminder_every_days' => $fees->reminder_every_days ?? 7,
            'invoice_prefix' => $fees->invoice_prefix ?? 'INV',
            'payment_instructions' => $fees->payment_instructions,
            'square_location_id' => $fees->square_location_id,
            'square_environment' => $fees->square_environment ?? 'production',
            'square_ready' => $fees->squareReady(),
            'square_token_saved' => filled($fees->square_access_token),
            'square_webhook_key_saved' => filled($fees->square_webhook_signature_key),
            'webhook_url' => route('parent-invoices.square-webhook', $nursery->id),
            'gocardless_environment' => $fees->gocardless_environment ?? 'live',
            'gocardless_ready' => $fees->directDebitReady(),
            'gocardless_token_saved' => filled($fees->gocardless_access_token),
            'gocardless_webhook_secret_saved' => filled($fees->gocardless_webhook_secret),
            'dd_auto_collect' => (bool) ($fees->dd_auto_collect ?? true),
            'gocardless_webhook_url' => route('parent-invoices.gocardless-webhook', $nursery->id),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $nursery = $this->nursery();
        $fees = FeeSetting::forNursery($nursery);
        $fees->fill(WebParentInvoiceController::settingsData($request, $fees));
        $fees->nursery_id = $nursery->id;
        $fees->save();

        return $this->settings()->setStatusCode(200);
    }
}
