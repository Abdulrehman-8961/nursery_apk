<?php

namespace Tests\Feature\Api\V1;

use App\Mail\ParentInvoiceMail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** The app's Parent Fees: the same invoices and rules as the website. */
class ParentInvoiceApiTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-19 10:00:00');
        $this->createNursery();
        $this->child->update([
            'parent_email' => 'pat@example.test',
            'booking_morning' => true,
            'booking_morning_days' => ['tue', 'thu'],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_owner_makes_sends_and_records_payment_from_the_app(): void
    {
        Mail::fake();
        $this->actingAsOwner();

        $this->postJson('/api/v1/parent-fees/invoices/generate', ['month' => '2026-11'])->assertStatus(422);

        $this->putJson('/api/v1/parent-fees/settings', [
            'full_day_price' => 60, 'full_day_hours' => 10, 'morning_price' => 30, 'morning_hours' => 5,
            'afternoon_price' => 30, 'afternoon_hours' => 5, 'due_days' => 7, 'reminder_every_days' => 7,
            'invoice_prefix' => 'NF', 'square_environment' => 'production', 'square_access_token' => 'secret',
        ])->assertOk()->assertJsonPath('data.morning_price', 3000)->assertJsonPath('data.square_token_saved', true)
            ->assertJsonMissingPath('data.square_access_token');

        $this->postJson('/api/v1/parent-fees/invoices/generate', ['month' => '2026-11'])->assertOk()->assertJsonPath('data.created', 1);

        // Tuesdays and Thursdays in November 2026: 8 mornings at £30.
        $list = $this->getJson('/api/v1/parent-fees/invoices?month=2026-11')->assertOk()
            ->assertJsonPath('data.items.0.number', 'NF-0001')
            ->assertJsonPath('data.items.0.total', 24000)
            ->assertJsonPath('data.items.0.status', 'draft')
            ->assertJsonPath('data.stats.drafts', 1);
        $id = $list->json('data.items.0.id');

        $this->postJson("/api/v1/parent-fees/invoices/$id/lines", ['kind' => 'discount', 'description' => 'Sibling discount', 'quantity' => 1, 'unit_price' => 24])
            ->assertOk()->assertJsonPath('data.total', 21600);

        $this->postJson("/api/v1/parent-fees/invoices/$id/send")->assertOk()->assertJsonPath('data.status', 'sent');
        Mail::assertSent(ParentInvoiceMail::class);

        $this->postJson("/api/v1/parent-fees/invoices/$id/payments", ['amount' => 216, 'method' => 'childcare_voucher', 'paid_at' => '2026-11-19'])
            ->assertOk()->assertJsonPath('data.status', 'paid')->assertJsonPath('data.balance', 0)
            ->assertJsonPath('data.payments.0.method_label', 'Childcare voucher / Tax-Free Childcare');
    }

    public function test_staff_cannot_use_parent_fees(): void
    {
        Sanctum::actingAs($this->makeStaff());
        $this->getJson('/api/v1/parent-fees/invoices')->assertForbidden();
    }
}
