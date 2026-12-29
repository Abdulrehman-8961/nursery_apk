<?php

namespace Tests\Feature\Api\V1;

use App\Models\Nursery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class FreeTrialTest extends TestCase
{
    use DatabaseTransactions, CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake();
        Mail::fake();
        config([
            'services.square.application_id' => 'app',
            'services.square.access_token' => 'token',
            'services.square.location_id' => 'loc',
        ]);
        $this->createNursery();
        $this->nursery->forceFill(['billing_enabled' => true, 'billing_monthly_amount' => 3000, 'trial_available' => true])->save();
    }

    public function test_new_nurseries_get_the_trial_and_existing_ones_do_not()
    {
        $fresh = Nursery::create(['user_id' => $this->owner->id, 'name' => 'Fresh'])->fresh();
        $this->assertTrue($fresh->trial_available);
        $this->assertTrue($fresh->billing_enabled);
        $this->assertSame(5000, (int) $fresh->billing_monthly_amount);
        $this->nursery->forceFill(['trial_available' => false])->save();
        $this->assertFalse($this->nursery->fresh()->canStartTrial());
    }

    public function test_card_is_saved_without_charge_then_charged_when_the_month_ends()
    {
        Http::fake([
            '*/v2/customers' => Http::response(['customer' => ['id' => 'cust_1']]),
            '*/v2/cards' => Http::response(['card' => ['id' => 'card_1', 'last_4' => '1111', 'card_brand' => 'VISA']]),
            '*/v2/payments' => Http::response(['payment' => [
                'id' => 'pay_1', 'status' => 'COMPLETED', 'customer_id' => 'cust_1',
                'amount_money' => ['amount' => 3000, 'currency' => 'GBP'],
            ]]),
        ]);

        $this->actingAs($this->owner, 'web');
        $this->get(route('billing.subscribe'))->assertOk()->assertSee('Start 1 month free trial');
        $this->postJson(route('billing.trial'), ['source_id' => 'cnon:ok'])->assertOk();
        $this->get(route('billing.subscribe'))->assertOk()->assertSee('Free trial')->assertSee('Cancel trial');
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/v2/payments'));

        $nursery = $this->nursery->fresh();
        $this->assertSame('trialing', $nursery->gateway_status);
        $this->assertTrue($nursery->isSubscriptionActive());
        $this->assertTrue($nursery->trial_ends_at->between(now()->addMonth()->subMinute(), now()->addMonth()->addMinute()));
        $this->postJson(route('billing.trial'), ['source_id' => 'cnon:ok'])->assertStatus(409);

        $this->actingAsOwner();
        $this->getJson('/api/v1/settings/billing')->assertOk()
            ->assertJsonPath('data.on_trial', true)
            ->assertJsonPath('data.can_start_trial', false)
            ->assertJsonPath('data.show_pay_form', false);

        // The free month ends: the daily nursery:charge bills the saved card.
        $nursery->forceFill(['current_period_end' => now()->subMinute(), 'trial_ends_at' => now()->subMinute()])->save();
        $this->artisan('nursery:charge');
        $nursery->refresh();
        $this->assertSame('active', $nursery->gateway_status);
        $this->assertTrue($nursery->current_period_end->isFuture());
        $this->assertDatabaseHas('payments', ['nursery_id' => $nursery->id, 'gateway_payment_id' => 'pay_1', 'amount' => 3000]);
    }

    public function test_a_customer_missing_from_square_is_created_again()
    {
        Http::fake([
            '*/v2/customers/old_cust' => Http::response(['errors' => [['code' => 'NOT_FOUND', 'detail' => 'Customer with ID `old_cust` not found.']]], 404),
            '*/v2/customers' => Http::response(['customer' => ['id' => 'new_cust']]),
            '*/v2/cards' => Http::response(['card' => ['id' => 'card_2', 'last_4' => '1111', 'card_brand' => 'VISA']]),
        ]);
        $this->nursery->forceFill(['payment_gateway' => 'square', 'gateway_customer_id' => 'old_cust'])->save();

        $this->actingAs($this->owner, 'web');
        $this->postJson(route('billing.trial'), ['source_id' => 'cnon:ok'])->assertOk();
        $this->assertSame('new_cust', $this->nursery->fresh()->gateway_customer_id);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/v2/cards') && $request['card']['customer_id'] === 'new_cust');
    }

    public function test_app_sign_up_waits_for_the_card_and_gets_a_billing_link()
    {
        $email = 'trial-' . uniqid() . '@example.test';
        $token = $this->postJson('/api/v1/auth/register', [
            'name' => 'Owner', 'email' => $email, 'password' => 'password123', 'password_confirmation' => 'password123',
            'nursery_name' => 'Trial Nursery',
        ])->assertCreated()->json('data.token');

        \App\Models\User::where('email', $email)->update(['email_verified_at' => now()]);
        $this->withToken($token)->getJson('/api/v1/home')->assertStatus(402)->assertJsonPath('data.code', 'subscription_required');
        $this->withToken($token)->getJson('/api/v1/auth/billing-link')->assertOk()
            ->assertJsonPath('data.can_start_trial', true)
            ->assertJson(fn ($json) => $json->where('data.checkout_url', fn ($url) => str_contains($url, 'signature='))->etc());
    }

    public function test_super_admin_gives_free_months_and_pauses_charging()
    {
        Http::fake(['*/v2/payments' => Http::response(['payment' => ['id' => 'pay_x', 'status' => 'COMPLETED', 'amount_money' => ['amount' => 3000, 'currency' => 'GBP']]])]);
        $this->nursery->forceFill([
            'payment_gateway' => 'square', 'gateway_customer_id' => 'cust_1', 'gateway_payment_method_id' => 'card_1',
            'gateway_status' => 'active', 'current_period_end' => now()->addDays(5), 'trial_available' => false,
        ])->save();
        $admin = $this->makeUser('super_admin');
        $this->actingAs($admin, 'web');

        $this->get(route('super_admin.nurseries.show', $this->nursery))->assertOk()->assertSee('Give free months')->assertSee('Pause charging');
        $this->post(route('super_admin.nurseries.billing.free-until', $this->nursery), ['free_months' => 2])->assertRedirect();
        $this->assertTrue($this->nursery->fresh()->current_period_end->isSameDay(now()->addDays(5)->addMonthsNoOverflow(2)));
        $this->post(route('super_admin.nurseries.billing.free-until', $this->nursery), ['next_charge_date' => now()->addDays(40)->toDateString()])->assertRedirect();
        $this->assertTrue($this->nursery->fresh()->current_period_end->isSameDay(now()->addDays(40)));

        // Paused: the date passes, nothing is charged and the nursery keeps working.
        $this->post(route('super_admin.nurseries.billing.pause', $this->nursery))->assertRedirect();
        $this->nursery->forceFill(['current_period_end' => now()->subDays(30)])->save();
        $this->artisan('nursery:charge');
        Http::assertNothingSent();
        $paused = $this->nursery->fresh();
        $this->assertTrue($paused->isSubscriptionActive());
        $this->assertFalse($paused->isSubscriptionLocked());
        $this->actingAsOwner();
        $this->getJson('/api/v1/home')->assertOk();
        $this->getJson('/api/v1/settings/billing')->assertJsonPath('data.paused', true)->assertJsonPath('data.show_pay_form', false);

        // Resumed: the overdue date moves to today and the next run charges the card.
        $this->actingAs($admin, 'web');
        $this->post(route('super_admin.nurseries.billing.pause', $this->nursery))->assertRedirect();
        $this->assertFalse($this->nursery->fresh()->isSubscriptionLocked());
        $this->artisan('nursery:charge');
        $this->assertDatabaseHas('payments', ['nursery_id' => $this->nursery->id, 'gateway_payment_id' => 'pay_x']);
    }

    public function test_cancelling_the_trial_removes_the_card_and_it_is_never_charged()
    {
        Http::fake(['*/v2/cards/card_1/disable' => Http::response(['card' => ['id' => 'card_1', 'enabled' => false]])]);
        $this->nursery->forceFill([
            'payment_gateway' => 'square', 'gateway_customer_id' => 'cust_1', 'gateway_payment_method_id' => 'card_1',
            'gateway_status' => 'trialing', 'current_period_end' => now()->addDays(10), 'trial_ends_at' => now()->addDays(10),
            'trial_available' => false,
        ])->save();

        $this->actingAsOwner();
        $this->postJson('/api/v1/settings/billing/cancel-trial')->assertOk()
            ->assertJsonPath('data.trial_canceled', true)
            ->assertJsonPath('data.show_pay_form', true);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/v2/cards/card_1/disable'));

        $nursery = $this->nursery->fresh();
        $this->assertNull($nursery->gateway_payment_method_id);
        $this->assertTrue($nursery->isSubscriptionActive());

        // After the trial end: no charge, and access is locked until they pay.
        $nursery->forceFill(['current_period_end' => now()->subMinute()])->save();
        $this->artisan('nursery:charge');
        // Other nurseries in the database may be due too; this one's card must never be charged.
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/v2/payments')
            && ($request['customer_id'] ?? null) === 'cust_1');
        $nursery->refresh();
        $this->assertFalse($nursery->isSubscriptionActive());
        $this->assertTrue($nursery->isSubscriptionLocked());
    }
}
