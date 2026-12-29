<?php

namespace Tests\Feature;

use App\Models\DirectDebitMandate;
use App\Models\FeeSetting;
use App\Models\Invoice;
use App\Services\ParentInvoicing;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** Section 8: parent Direct Debit through the nursery's own GoCardless account. */
class DirectDebitTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-19 10:00:00');
        Mail::fake();
        $this->createNursery();
        $this->child->update(['parent_name' => 'Pat Khan', 'parent_email' => 'pat@example.test', 'booking_full_day' => true, 'booking_full_day_days' => ['mon']]);
        $this->actingAs($this->owner)->put(route('parent-fees.settings.update'), [
            'full_day_price' => '50', 'full_day_hours' => 10, 'morning_hours' => 5, 'afternoon_hours' => 5,
            'due_days' => 14, 'reminder_every_days' => 7, 'invoice_prefix' => 'INV', 'square_environment' => 'sandbox',
            'gocardless_access_token' => 'gc-token', 'gocardless_environment' => 'sandbox', 'gocardless_webhook_secret' => 'gc-secret',
            'dd_auto_collect' => '1',
        ])->assertSessionHasNoErrors();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function sentInvoice(): Invoice
    {
        $invoice = ParentInvoicing::createInvoice($this->nursery, $this->child, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'));
        ParentInvoicing::send($invoice);

        return $invoice->fresh();
    }

    public function test_settings_keep_the_gocardless_secrets(): void
    {
        $fees = FeeSetting::forNursery($this->nursery->id);
        $this->assertTrue($fees->directDebitReady());
        $this->assertSame('gc-token', $fees->gocardless_access_token);
        $this->assertSame('sandbox', $fees->gocardless_environment);
        $this->assertTrue($fees->dd_auto_collect);
        $this->actingAs($this->owner)->get(route('parent-fees.settings'))->assertOk()->assertSee('Direct Debit (GoCardless)')->assertDontSee('gc-token');
    }

    public function test_parent_sets_up_direct_debit_and_the_invoice_is_collected(): void
    {
        Http::fake([
            'api-sandbox.gocardless.com/billing_requests' => Http::response(['billing_requests' => ['id' => 'BRQ1', 'status' => 'pending']]),
            'api-sandbox.gocardless.com/billing_request_flows' => Http::response(['billing_request_flows' => ['authorisation_url' => 'https://pay-sandbox.gocardless.com/flow/BRF1']]),
            'api-sandbox.gocardless.com/billing_requests/BRQ1' => Http::response(['billing_requests' => ['id' => 'BRQ1', 'status' => 'fulfilled', 'links' => ['mandate_request_mandate' => 'MD1']]]),
            'api-sandbox.gocardless.com/mandates/MD1' => Http::response(['mandates' => ['id' => 'MD1', 'status' => 'pending_submission']]),
            'api-sandbox.gocardless.com/payments' => Http::response(['payments' => ['id' => 'PM1', 'status' => 'pending_submission', 'charge_date' => '2026-11-25']]),
            'api-sandbox.gocardless.com/payments/PM1' => Http::response(['payments' => ['id' => 'PM1', 'status' => 'confirmed', 'amount' => 25000, 'charge_date' => '2026-11-25']]),
        ]);
        $invoice = $this->sentInvoice();
        $this->assertSame(25000, $invoice->total); // 5 Mondays at £50
        $this->assertNull($invoice->gocardless_payment_id); // no Direct Debit yet

        $this->get(route('parent-invoices.public', $invoice->public_token))->assertSee('Pay by Direct Debit');
        $this->get(route('parent-invoices.direct-debit', $invoice->public_token))->assertRedirect('https://pay-sandbox.gocardless.com/flow/BRF1');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/billing_requests') && $r->hasHeader('Authorization', 'Bearer gc-token')
            && data_get($r->data(), 'billing_requests.mandate_request.scheme') === 'bacs');

        // Back from GoCardless: the mandate is picked up and the invoice is collected automatically.
        $this->get(route('parent-invoices.public', $invoice->public_token) . '?dd=1')->assertOk()->assertSee('being collected by Direct Debit');
        $this->assertSame('MD1', DirectDebitMandate::where('child_id', $this->child->id)->value('mandate_id'));
        $invoice->refresh();
        $this->assertSame('PM1', $invoice->gocardless_payment_id);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/payments') && data_get($r->data(), 'payments.amount') === 25000
            && data_get($r->data(), 'payments.links.mandate') === 'MD1' && $r->hasHeader('Idempotency-Key'));

        // GoCardless webhook: wrong signature refused; a signed "confirmed" event records the payment once.
        $body = json_encode(['events' => [['id' => 'EV1', 'resource_type' => 'payments', 'action' => 'confirmed', 'links' => ['payment' => 'PM1']]]]);
        $url = route('parent-invoices.gocardless-webhook', $this->nursery->id);
        $this->call('POST', $url, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_WEBHOOK_SIGNATURE' => 'bad'], $body)->assertStatus(498);
        $signature = hash_hmac('sha256', $body, 'gc-secret');
        $this->call('POST', $url, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_WEBHOOK_SIGNATURE' => $signature], $body)->assertOk();
        $this->call('POST', $url, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_WEBHOOK_SIGNATURE' => $signature], $body)->assertOk();

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(1, $invoice->payments()->count());
        $this->assertSame('direct_debit', $invoice->payments()->first()->method);

        // The next invoice is collected as soon as it is sent.
        $next = ParentInvoicing::createInvoice($this->nursery, $this->child, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'));
        ParentInvoicing::send($next);
        $this->assertSame('PM1', $next->fresh()->gocardless_payment_id);
    }

    public function test_family_area_offers_direct_debit_set_up(): void
    {
        Http::fake([
            'api-sandbox.gocardless.com/billing_requests' => Http::response(['billing_requests' => ['id' => 'BRQ2']]),
            'api-sandbox.gocardless.com/billing_request_flows' => Http::response(['billing_request_flows' => ['authorisation_url' => 'https://pay-sandbox.gocardless.com/flow/BRF2']]),
        ]);
        $parent = new \App\Models\User();
        $parent->forceFill(['name' => 'Pat Khan', 'email' => 'pat.dd@example.test', 'password' => bcrypt('x-password-1'), 'role' => 'parent', 'nursery_id' => $this->nursery->id, 'email_verified_at' => now()])->save();
        $parent->parentChildren()->attach($this->child->id);

        $this->actingAs($parent)->get(route('family.invoices'))->assertOk()->assertSee('Set up Direct Debit');
        $this->actingAs($parent)->get(route('family.direct-debit', ['child' => $this->child->id]))->assertRedirect('https://pay-sandbox.gocardless.com/flow/BRF2');
        $this->assertSame('pending', DirectDebitMandate::where('child_id', $this->child->id)->value('status'));
    }
}
