<?php

namespace Tests\Feature\Api\V1;

use App\Models\Child;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class ResourceTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
        $this->actingAsOwner();
    }

    public function test_home_and_bootstrap_wrap_the_dashboard()
    {
        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonPath('data.counts.children', 1)
            ->assertJsonPath('data.counts.rooms', 1);

        $quickActions = collect($this->getJson('/api/v1/bootstrap')->assertOk()->json('data.home.quick_actions'));
        $this->assertSame('messages', $quickActions->firstWhere('key', 'message')['module']);
    }

    public function test_home_has_the_website_dashboard_figures()
    {
        $this->makeStaff();

        $home = $this->getJson('/api/v1/home')
            ->assertOk()
            // Section 5: the ratio counts staff signed in now and children present; nobody is in yet.
            ->assertJsonPath('data.top_metrics.staff_count', 0)
            ->assertJsonPath('data.top_metrics.ratio_label', 'No staff')
            ->assertJsonPath('data.top_metrics.ratio_status', 'Good')
            ->assertJsonPath('data.top_metrics.ratio_problem', null)
            ->assertJsonPath('data.room_overview.0.staff', 1)
            ->assertJsonPath('data.room_overview.0.ratio_issue', false)
            ->assertJsonPath('data.compliance_rows.3.label', 'Registers')
            // Nobody signed in yet: the register says so instead of counting everyone as away.
            ->assertJsonPath('data.compliance_rows.3.status', \App\Support\TodayCompliance::NOTHING)
            ->assertJsonPath('data.children.0.status', 'absent')
            ->assertJsonPath('data.children.0.last_action.label', 'No update')
            ->json('data');

        $this->assertCount(6, $home['compliance_rows']);
        $this->assertIsArray($home['alerts']);
    }

    public function test_children_list_is_paginated()
    {
        $this->getJson('/api/v1/children?per_page=10')
            ->assertOk()
            ->assertJsonPath('data.items.0.name', 'Ada Lovelace')
            ->assertJsonPath('data.pagination.total', 1);
    }

    public function test_child_create_and_partial_update_keep_other_fields()
    {
        $id = $this->postJson('/api/v1/children', [
            'room_id' => $this->room->id,
            'name' => 'Grace Hopper',
            'date_of_birth' => '2023-05-01',
            'parent_name' => 'Mary',
            'parent_phone' => '7700900123',
            'parent_phone_prefix' => '+44',
            'medical_notes' => 'Peanut allergy',
            'doctors' => [['name' => 'Dr Smith', 'phone' => '0123']],
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Grace Hopper')
            ->assertJsonPath('data.parent_phone', '+447700900123')
            ->assertJsonPath('data.doctors.0.name', 'Dr Smith')
            ->json('data.id');

        $this->putJson("/api/v1/children/{$id}", ['name' => 'Grace B. Hopper'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Grace B. Hopper')
            ->assertJsonPath('data.parent_phone', '+447700900123')
            ->assertJsonPath('data.profile.medical_notes', 'Peanut allergy')
            ->assertJsonPath('data.date_of_birth', '2023-05-01')
            ->assertJsonPath('data.doctors.0.name', 'Dr Smith');
    }

    public function test_child_from_other_nursery_is_404()
    {
        $otherOwner = $this->makeUser('nursery');
        $otherNursery = \App\Models\Nursery::forceCreate(['user_id' => $otherOwner->id, 'name' => 'Other nursery']);
        $otherRoom = \App\Models\Room::forceCreate(['nursery_id' => $otherNursery->id, 'name' => 'Other room', 'is_visible' => true]);
        $other = Child::forceCreate(['nursery_id' => $otherNursery->id, 'room_id' => $otherRoom->id, 'name' => 'X']);

        $this->getJson("/api/v1/children/{$other->id}")->assertNotFound();
        $this->putJson("/api/v1/children/{$other->id}", ['name' => 'Hacked'])->assertNotFound();
        $this->assertSame('X', $other->fresh()->name);
    }

    public function test_room_create_and_partial_update()
    {
        $id = $this->postJson('/api/v1/rooms', ['name' => 'Sunflower', 'capacity' => 8])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Sunflower')
            ->json('data.id');

        $this->putJson("/api/v1/rooms/{$id}", ['capacity' => 10])
            ->assertOk()
            ->assertJsonPath('data.name', 'Sunflower')
            ->assertJsonPath('data.capacity', 10);
    }

    public function test_staff_attendance_sign_in_twice_returns_web_error_as_422()
    {
        $staff = $this->makeStaff();
        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/staff-attendance', ['room_id' => $this->room->id, 'period' => 'am', 'action' => 'check_in'])
            ->assertOk()
            ->assertJsonPath('data.is_open', true)
            ->assertJsonPath('data.staff_user_id', $staff->id);

        $this->postJson('/api/v1/staff-attendance', ['room_id' => $this->room->id, 'period' => 'am', 'action' => 'check_in'])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['action']]);

        $this->getJson('/api/v1/staff-attendance')
            ->assertOk()
            ->assertJsonPath('data.signed_in_now', [$staff->id]);
    }

    public function test_calendar_crud()
    {
        $id = $this->postJson('/api/v1/calendar', [
            'title' => 'Fire drill',
            'starts_on' => '2026-10-20',
            'priority' => 'high',
            'category' => 'fire_safety',
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/v1/calendar/{$id}/complete")->assertOk()->assertJsonPath('data.completed', true);
        $this->getJson('/api/v1/calendar?month=2026-10')->assertOk()->assertJsonPath('data.items.0.id', $id);
        $this->deleteJson("/api/v1/calendar/{$id}")->assertOk();
    }

    public function test_calendar_includes_the_websites_automatic_events()
    {
        $this->child->forceFill(['booking_period_to' => '2026-11-12'])->save();

        $items = collect($this->getJson('/api/v1/calendar?month=2026-11')->assertOk()->json('data.items'));
        $booking = $items->firstWhere('key', 'booking-' . $this->child->id);

        $this->assertNotNull($booking);
        $this->assertSame('automatic', $booking['source']);
        $this->assertNull($booking['id']);
        $this->assertSame('2026-11-12', $booking['starts_on']);
        $this->assertSame('Ada Lovelace booking/funding review', $booking['title']);
    }

    public function test_csv_export_streams_file()
    {
        $response = $this->get('/api/v1/exports/children.csv', ['Accept' => 'application/json']);

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Ada Lovelace', $response->streamedContent());
    }

    public function test_compliance_lists_are_read_only_and_paginated()
    {
        $this->getJson('/api/v1/compliance/fire-drills')
            ->assertOk()
            ->assertJsonPath('data.resource', 'fire-drills')
            ->assertJsonPath('data.pagination.total', 0);

        $this->getJson('/api/v1/compliance/unknown')->assertNotFound();
    }

    public function test_compliance_lists_have_the_websites_filters()
    {
        foreach (['2026-01-10', '2026-03-10'] as $date) {
            \App\Models\FireDrill::forceCreate(['nursery_id' => $this->nursery->id, 'recorded_by' => $this->owner->id, 'drill_date' => $date]);
        }
        foreach (['daily', 'weekly'] as $frequency) {
            \App\Models\ComplianceRiskAssessment::forceCreate(['nursery_id' => $this->nursery->id, 'frequency' => $frequency, 'template_key' => $frequency, 'title' => ucfirst($frequency), 'assessed_on' => '2026-02-01', 'status' => 'draft']);
        }

        $this->getJson('/api/v1/compliance/fire-drills?from=2026-02-01&to=2026-04-01')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1);
        $this->getJson('/api/v1/compliance/risk-assessments?frequency=weekly')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.frequency', 'weekly');
        foreach (['2020-01-01' => 'Overdue policy', '2099-01-01' => 'Future policy'] as $review => $title) {
            \App\Models\CompliancePolicy::forceCreate([
                'nursery_id' => $this->nursery->id, 'category' => 'safeguarding', 'title' => $title, 'slug' => \Illuminate\Support\Str::slug($title),
                'content' => ['text' => 'Text'], 'version' => '1.0', 'effective_date' => '2019-01-01', 'next_review_at' => $review,
                'status' => 'current', 'is_applicable' => true,
            ]);
        }
        $this->getJson('/api/v1/compliance/policies?due=1')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.title', 'Overdue policy');
        $this->getJson('/api/v1/compliance/incident-forms?record_type=accident')->assertOk();
        $this->getJson('/api/v1/compliance/incident-forms?record_type=nope')->assertStatus(422);
    }

    public function test_children_list_filters_contacts_not_receiving_text_messages()
    {
        Child::forceCreate([
            'nursery_id' => $this->nursery->id,
            'room_id' => $this->room->id,
            'name' => 'Opted Out',
            'parent_phone' => '07000000000',
            'parent_receives_text_messages' => false,
        ]);
        $this->child->forceFill(['parent_phone' => '07000000001', 'parent_receives_text_messages' => true])->save();

        $this->getJson('/api/v1/children?text_message_status=opted_out')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.name', 'Opted Out');
        $this->getJson('/api/v1/children?text_message_status=all')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2);
    }
}
