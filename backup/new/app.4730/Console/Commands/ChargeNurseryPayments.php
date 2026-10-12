<?php

namespace App\Console\Commands;

use App\Models\Nursery;
use App\Services\NurseryBillingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Stripe\StripeClient;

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
    public function handle()
    {
        $secret = config('services.stripe.secret');
        if (!$secret) {
            $this->error('Stripe secret is missing.');
            return Command::FAILURE;
        }

        $amount = (int) config('services.stripe.amount', 5000);
        $currency = config('services.stripe.currency', 'gbp');
        $stripe = new StripeClient($secret);
        $billingService = app(NurseryBillingService::class);

        $dueNurseries = Nursery::whereNotNull('stripe_customer_id')
            ->whereNotNull('stripe_payment_method_id')
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', now())
            ->whereIn('stripe_status', ['active', 'past_due'])
            ->get();

        foreach ($dueNurseries as $nursery) {
            try {
                $paymentIntent = $stripe->paymentIntents->create([
                    'amount' => $amount,
                    'currency' => $currency,
                    'customer' => $nursery->stripe_customer_id,
                    'payment_method' => $nursery->stripe_payment_method_id,
                    'off_session' => true,
                    'confirm' => true,
                    'metadata' => [
                        'nursery_id' => (string) $nursery->id,
                    ],
                    'description' => 'Nursery monthly subscription',
                ]);

                if ($paymentIntent->status === 'succeeded') {
                    $paymentIntent = $stripe->paymentIntents->retrieve($paymentIntent->id, [
                        'expand' => ['charges.data.payment_method_details'],
                    ]);
                    $details = $billingService->extractPaymentDetails($paymentIntent, $stripe);
                    $billingService->recordSuccessfulPayment($nursery, $details);
                    $billingService->sendReceipt($nursery, $details);
                    continue;
                }

                $billingService->markPastDue($nursery);
            } catch (\Throwable $e) {
                Log::warning('Nursery payment failed.', [
                    'nursery_id' => $nursery->id,
                    'message' => $e->getMessage(),
                ]);
                $billingService->markPastDue($nursery);
            }
        }

        $missingMethod = Nursery::whereNotNull('current_period_end')
            ->where('current_period_end', '<=', now())
            ->whereNull('stripe_payment_method_id')
            ->whereIn('stripe_status', ['active', 'past_due'])
            ->get();

        foreach ($missingMethod as $nursery) {
            $billingService->markPastDue($nursery);
        }

        $lockThreshold = now()->subDays(7);
        $overdue = Nursery::whereNotNull('current_period_end')
            ->whereNull('locked_at')
            ->where('current_period_end', '<', $lockThreshold)
            ->where('stripe_status', '!=', 'active')
            ->get();

        foreach ($overdue as $nursery) {
            $nursery->locked_at = now();
            $nursery->save();
        }

        return Command::SUCCESS;
    }
}
