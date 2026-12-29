<?php

namespace Tests\Feature\Api\V1;

use App\Models\Enquiry;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** The app's rota, live ratios, enquiries and Direct Debit: the same rules as the website. */
class RotaEnquiryApiTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-19 10:00:00');
        $this->createNursery();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_rota_and_ratios_from_the_app(): void
    {
        $staff = $this->makeStaff(['name' => 'Sam Staff']);
        Sanctum::actingAs($this->owner);

        $this->postJson('/api/v1/staff/rota/shifts', ['user_id' => $staff->id, 'room_id' => $this->room->id, 'shift_date' => '2026-11-19', 'start_time' => '08:00', 'end_time' => '16:00', 'break_minutes' => 30, 'repeat_days' => ['2026-11-20']])
            ->assertOk()->assertJsonCount(2, 'data');
        $rota = $this->getJson('/api/v1/staff/rota?week=2026-11-19')->assertOk()
            ->assertJsonPath('data.week_start', '2026-11-16')
            ->assertJsonPath('data.can_manage', true)
            ->assertJsonPath('data.shifts.0.staff', 'Sam Staff');
        $this->assertEquals(15, $rota->json('data.hours_by_staff.' . $staff->id));

        $this->postJson('/api/v1/staff/rota/copy-week', ['week' => '2026-11-23'])->assertOk()->assertJsonPath('data.copied', 2);
        $this->getJson('/api/v1/staff/ratios')->assertOk()->assertJsonPath('data.rooms.0.room_id', $this->room->id);

        Sanctum::actingAs($staff);
        $this->getJson('/api/v1/staff/rota')->assertOk()->assertJsonPath('data.can_manage', false);
        $this->postJson('/api/v1/staff/rota/copy-week', ['week' => '2026-11-30'])->assertForbidden();
    }

    public function test_enquiries_from_the_app(): void
    {
        Sanctum::actingAs($this->owner);

        $id = $this->postJson('/api/v1/enquiries', ['child_name' => 'Ivy', 'parent_name' => 'Rae', 'parent_phone' => '0770000000', 'session_type' => 'full_day', 'days' => ['mon'], 'status' => 'waiting', 'room_id' => $this->room->id])
            ->assertOk()->assertJsonPath('data.sessions_text', 'Full days: Mon')->json('data.id');
        $this->getJson('/api/v1/enquiries?status=waiting')->assertOk()->assertJsonPath('data.items.0.child_name', 'Ivy')->assertJsonPath('data.counts.waiting', 1);
        $this->getJson("/api/v1/enquiries/{$id}")->assertOk()->assertJsonPath('data.waiting_position', 1);
        $this->postJson("/api/v1/enquiries/{$id}/enrol", ['room_id' => $this->room->id, 'start_date' => '2027-01-04'])->assertOk()->assertJsonPath('data.status', 'enrolled');
        $this->assertNotNull(Enquiry::find($id)->child_id);
        $this->getJson('/api/v1/enquiries/occupancy')->assertOk()->assertJsonCount(12, 'data.months');
    }

    public function test_direct_debit_settings_and_parent_set_up_from_the_app(): void
    {
        Http::fake([
            'api-sandbox.gocardless.com/billing_requests' => Http::response(['billing_requests' => ['id' => 'BRQ9']]),
            'api-sandbox.gocardless.com/billing_request_flows' => Http::response(['billing_request_flows' => ['authorisation_url' => 'https://pay-sandbox.gocardless.com/flow/X']]),
            'api-sandbox.gocardless.com/billing_requests/BRQ9' => Http::response(['billing_requests' => ['id' => 'BRQ9', 'status' => 'pending', 'links' => []]]),
        ]);
        Sanctum::actingAs($this->owner);
        $this->putJson('/api/v1/parent-fees/settings', [
            'full_day_price' => 50, 'full_day_hours' => 10, 'morning_hours' => 5, 'afternoon_hours' => 5, 'due_days' => 14, 'reminder_every_days' => 7,
            'invoice_prefix' => 'INV', 'square_environment' => 'production', 'gocardless_access_token' => 'gc', 'gocardless_environment' => 'sandbox',
        ])->assertOk()->assertJsonPath('data.gocardless_ready', true)->assertJsonPath('data.dd_auto_collect', true)->assertJsonMissingPath('data.gocardless_access_token');

        $parent = new \App\Models\User();
        $parent->forceFill(['name' => 'Rae', 'email' => 'rae.app@example.test', 'password' => bcrypt('x-pass-123'), 'role' => 'parent', 'nursery_id' => $this->nursery->id, 'email_verified_at' => now()])->save();
        $parent->parentChildren()->attach($this->child->id);
        Sanctum::actingAs($parent);

        $this->getJson('/api/v1/family/invoices?child_id=' . $this->child->id)->assertOk()->assertJsonPath('data.direct_debit.ready', true)->assertJsonPath('data.direct_debit.active', false);
        $this->postJson('/api/v1/family/direct-debit', ['child_id' => $this->child->id])->assertOk()->assertJsonPath('data.url', 'https://pay-sandbox.gocardless.com/flow/X');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/billing_request_flows') && data_get($r->data(), 'billing_request_flows.redirect_uri') === route('family.direct-debit.done'));
        $this->get(route('family.direct-debit.done'))->assertOk()->assertSee('go back to the NurseryFlow app');
    }
}
