<?php

namespace Tests\Feature;

use App\Mail\ParentInvoiceMail;
use App\Models\FeeSetting;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** Section 8: parent invoices from booked sessions, funded hours, sending, payments, reminders and Square. */
class ParentInvoicingTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-19 10:00:00');
        $this->createNursery();
        $this->child->update([
            'parent_name' => 'Pat Parent',
            'parent_email' => 'pat@example.test',
            'booking_full_day' => true,
            'booking_full_day_days' => ['mon', 'wed'],
            'about_child_details' => ['funded_hours_per_week' => '15'],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function saveSettings(array $extra = []): void
    {
        $this->actingAs($this->owner)->put(route('parent-fees.settings.update'), $extra + [
            'full_day_price' => '60.00', 'full_day_hours' => 10,
            'morning_price' => '35', 'morning_hours' => 5,
            'afternoon_price' => '35', 'afternoon_hours' => 5,
            'funded_hour_value' => '',
            'due_days' => 14, 'reminder_every_days' => 7, 'invoice_prefix' => 'inv',
            'payment_instructions' => 'Bank transfer please',
            'square_environment' => 'sandbox',
        ])->assertRedirect(route('parent-fees.settings'));
    }

    private function makeNovemberInvoice(): Invoice
    {
        $this->saveSettings();
        $this->actingAs($this->owner)->post(route('parent-fees.generate'), ['month' => '2026-11'])
            ->assertRedirect(route('parent-fees.index', ['month' => '2026-11']));

        return Invoice::where('child_id', $this->child->id)->firstOrFail();
    }

    public function test_month_invoice_charges_booked_sessions_less_funded_hours(): void
    {
        $invoice = $this->makeNovemberInvoice();

        // Mondays and Wednesdays in November 2026: 9 full days at £60.
        $this->assertSame('draft', $invoice->status);
        $this->assertSame('INV-0001', $invoice->number);
        $this->assertSame(54000, $invoice->subtotal);
        // 15 h a week for 4 weeks (20 h booked) + 10 h in the last week (Mon 30th only) = 70 h at £6.
        $this->assertSame(42000, $invoice->funding);
        $this->assertSame(12000, $invoice->total);
        $this->assertSame('2026-12-03', $invoice->due_date->toDateString());

        // Making the month again does not double-invoice.
        $this->actingAs($this->owner)->post(route('parent-fees.generate'), ['month' => '2026-11']);
        $this->assertSame(1, Invoice::where('child_id', $this->child->id)->count());

        $this->actingAs($this->owner)->get(route('parent-fees.index'))->assertOk()->assertSee('INV-0001')->assertSee('£120.00');
        $this->actingAs($this->owner)->get(route('parent-fees.show', $invoice))->assertOk()
            ->assertSee('Full day sessions')->assertSee('Funded hours (70 h at £6.00)');
    }

    public function test_draft_lines_send_payment_and_parent_page(): void
    {
        Mail::fake();
        $invoice = $this->makeNovemberInvoice();

        $this->actingAs($this->owner)->post(route('parent-fees.lines.store', $invoice), [
            'kind' => 'extra', 'description' => 'Late pick-up', 'quantity' => 2, 'unit_price' => '5.50',
        ])->assertSessionHasNoErrors();
        $this->assertSame(13100, $invoice->fresh()->total);

        // The parent link does not work for drafts.
        $this->get(route('parent-invoices.public', $invoice->public_token))->assertNotFound();

        $this->actingAs($this->owner)->post(route('parent-fees.send', $invoice))->assertSessionHas('status');
        Mail::assertSent(ParentInvoiceMail::class, fn ($mail) => $mail->hasTo('pat@example.test') && !$mail->reminder);
        $invoice->refresh();
        $this->assertSame('sent', $invoice->status);

        // Sent invoices cannot be changed.
        $this->actingAs($this->owner)->post(route('parent-fees.lines.store', $invoice), [
            'kind' => 'extra', 'description' => 'More', 'quantity' => 1, 'unit_price' => '1',
        ])->assertStatus(422);

        $this->get(route('parent-invoices.public', $invoice->public_token))->assertOk()
            ->assertSee('INV-0001')->assertSee('£131.00')->assertSee('Bank transfer please')
            ->assertDontSee('by card');

        $this->actingAs($this->owner)->post(route('parent-fees.payments.store', $invoice), [
            'amount' => '100', 'method' => 'bank_transfer', 'paid_at' => '2026-11-19', 'reference' => 'BACS',
        ])->assertSessionHasNoErrors();
        $this->assertSame('sent', $invoice->fresh()->status);
        $this->assertSame(3100, $invoice->fresh()->balance());

        $this->actingAs($this->owner)->post(route('parent-fees.payments.store', $invoice), [
            'amount' => '31', 'method' => 'cash', 'paid_at' => '2026-11-19',
        ]);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->get(route('parent-invoices.public', $invoice->public_token))->assertSee('This invoice is paid');
    }

    public function test_overdue_reminders_go_once_per_period(): void
    {
        Mail::fake();
        $invoice = $this->makeNovemberInvoice();
        $this->actingAs($this->owner)->post(route('parent-fees.send', $invoice));

        $this->artisan('invoices:send-reminders')->assertSuccessful();
        Mail::assertSent(ParentInvoiceMail::class, fn ($mail) => $mail->reminder === true ? false : true);
        Mail::assertNotSent(ParentInvoiceMail::class, fn ($mail) => $mail->reminder);

        Carbon::setTestNow('2026-12-10 09:00:00');
        $this->assertTrue($invoice->fresh()->isOverdue());
        $this->artisan('invoices:send-reminders');
        $this->artisan('invoices:send-reminders');
        Mail::assertSent(ParentInvoiceMail::class, fn ($mail) => $mail->reminder, 1);
        $this->assertSame(1, $invoice->fresh()->reminder_count);

        Carbon::setTestNow('2026-12-18 09:00:00');
        $this->artisan('invoices:send-reminders');
        $this->assertSame(2, $invoice->fresh()->reminder_count);
    }

    public function test_square_card_payment_goes_to_the_nurserys_own_account(): void
    {
        $invoice = $this->makeNovemberInvoice();
        $this->saveSettings(['square_access_token' => 'nursery-token', 'square_location_id' => 'LOC1', 'square_webhook_signature_key' => 'whkey']);
        $fees = FeeSetting::forNursery($this->nursery->id);
        $this->assertTrue($fees->squareReady());
        $this->assertSame('nursery-token', $fees->square_access_token);
        // Saving again with blank secrets keeps them.
        $this->saveSettings(['square_location_id' => 'LOC1']);
        $this->assertSame('nursery-token', FeeSetting::forNursery($this->nursery->id)->square_access_token);

        $this->actingAs($this->owner)->post(route('parent-fees.send', $invoice));

        Http::fake([
            'connect.squareupsandbox.com/v2/online-checkout/payment-links' => Http::response(['payment_link' => ['id' => 'PL1', 'order_id' => 'ORD1', 'url' => 'https://square.link/u/abc']]),
            'connect.squareupsandbox.com/v2/orders/ORD1' => Http::response(['order' => ['id' => 'ORD1', 'tenders' => [['id' => 'T1', 'payment_id' => 'PAY1', 'amount_money' => ['amount' => 12000]]]]]),
            'connect.squareupsandbox.com/v2/payments/PAY1' => Http::response(['payment' => ['id' => 'PAY1', 'status' => 'COMPLETED']]),
        ]);

        $this->get(route('parent-invoices.public', $invoice->public_token))->assertSee('Pay £120.00 by card');
        $this->get(route('parent-invoices.pay', $invoice->public_token))->assertRedirect('https://square.link/u/abc');
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer nursery-token')
            && data_get($request->data(), 'quick_pay.price_money.amount') === 12000
            && data_get($request->data(), 'quick_pay.location_id') === 'LOC1');

        // Square's webhook with a wrong signature is refused; a signed one records the payment once.
        $body = json_encode(['type' => 'payment.updated', 'data' => ['object' => ['payment' => ['id' => 'PAY1', 'order_id' => 'ORD1', 'status' => 'COMPLETED']]]]);
        $url = route('parent-invoices.square-webhook', $this->nursery->id);
        $this->call('POST', $url, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SQUARE_HMACSHA256_SIGNATURE' => 'bad'], $body)->assertForbidden();
        $signature = base64_encode(hash_hmac('sha256', $url . $body, 'whkey', true));
        $this->call('POST', $url, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SQUARE_HMACSHA256_SIGNATURE' => $signature], $body)->assertOk();
        $this->call('POST', $url, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SQUARE_HMACSHA256_SIGNATURE' => $signature], $body)->assertOk();

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(1, $invoice->payments()->count());
        $this->assertSame('card', $invoice->payments()->first()->method);
    }

    public function test_only_the_owner_of_this_nursery(): void
    {
        $invoice = $this->makeNovemberInvoice();
        $staff = $this->makeStaff();
        $this->actingAs($staff)->get(route('parent-fees.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('parent-fees.show', $invoice))->assertForbidden();

        $otherOwner = $this->makeUser('nursery', ['nursery_id' => null]);
        $other = $this->nursery->replicate();
        $other->fill(['user_id' => $otherOwner->id, 'name' => 'Other Nursery'])->save();
        $otherOwner->update(['nursery_id' => $other->id]);
        $this->actingAs($otherOwner->fresh())->get(route('parent-fees.show', $invoice))->assertNotFound();
    }

    public function test_menu_shows_parent_fees_pages_to_owners(): void
    {
        $html = $this->actingAs($this->owner)->get(route('parent-fees.settings'))->assertOk()->getContent();
        $this->assertStringContainsString(route('parent-fees.index'), $html);
        $this->assertStringContainsString('Funded hours per week', $this->actingAs($this->owner)->get(route('children.edit', $this->child))->getContent());
    }
}
