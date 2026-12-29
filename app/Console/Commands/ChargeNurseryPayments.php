<?php

namespace App\Console\Commands;

use App\Models\Nursery;
use App\Services\NurseryBillingService;
use App\Services\SquarePaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ChargeNurseryPayments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'nursery:charge';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Charge monthly nursery payments and lock overdue accounts.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(SquarePaymentService $squarePayments)
    {
        if (!$squarePayments->isConfigured()) {
            $this->error('Square is not configured.');
            return Command::FAILURE;
        }

        $billingService = app(NurseryBillingService::class);

        $dueNurseries = Nursery::where('payment_gateway', 'square')
            ->whereNotNull('gateway_customer_id')
            ->whereNotNull('gateway_payment_method_id')
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', now())
            // 'trialing': the free month ended, so the card saved at sign up is charged now.
            ->whereIn('gateway_status', ['active', 'past_due', 'trialing'])
            // Never charge a nursery whose billing is off or paused by the Super Admin.
            ->where('billing_enabled', true)
            ->whereNull('billing_paused_at')
            ->get();

        foreach ($dueNurseries as $nursery) {
            try {
                $result = $squarePayments->chargeSavedCard($nursery);
                $payment = $result['payment'] ?? [];

                if (strtoupper((string) data_get($payment, 'status')) === 'COMPLETED') {
                    $details = $billingService->extractSquarePaymentDetails($payment, $result['card'] ?? null);
                    $billingService->recordSuccessfulPayment($nursery, $details);
                    $billingService->sendReceipt($nursery, $details);
                    continue;
                }

                $billingService->markPastDue($nursery);
            } catch (\Throwable $e) {
                Log::warning('Nursery Square payment failed.', [
                    'nursery_id' => $nursery->id,
                    'message' => $e->getMessage(),
                ]);
                $billingService->markPastDue($nursery);
            }
        }

        $missingMethod = Nursery::where('payment_gateway', 'square')
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', now())
            ->whereNull('gateway_payment_method_id')
            ->whereIn('gateway_status', ['active', 'past_due'])
            ->where('billing_enabled', true)
            ->whereNull('billing_paused_at')
            ->get();

        foreach ($missingMethod as $nursery) {
            $billingService->markPastDue($nursery);
        }

        $lockThreshold = now()->subDays(7);
        $overdue = Nursery::whereNotNull('current_period_end')
            ->whereNull('locked_at')
            ->where('current_period_end', '<', $lockThreshold)
            ->where('gateway_status', '!=', 'active')
            ->get();

        foreach ($overdue as $nursery) {
            $nursery->locked_at = now();
            $nursery->save();
        }

        return Command::SUCCESS;
    }
}
