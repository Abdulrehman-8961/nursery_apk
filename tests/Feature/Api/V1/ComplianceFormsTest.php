<?php

namespace Tests\Feature\Api\V1;

use App\Models\CompliancePolicy;
use App\Models\FireDrill;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class ComplianceFormsTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
        $this->actingAsOwner();
    }

    public function test_form_describes_fields_with_live_choices_and_defaults()
    {
        $this->getJson('/api/v1/compliance/safeguarding-concerns/form')
            ->assertOk()
            ->assertJsonPath('data.can_create', true)
            ->assertJsonPath('data.values.status', 'open')
            ->assertJsonPath('data.fields.0.key', 'child_id')
            ->assertJsonPath("data.fields.0.options.{$this->child->id}", 'Ada Lovelace');

        // The website's 16 template hazards prefill a new fire risk assessment.
        $this->getJson('/api/v1/compliance/fire-risk-assessments/form')->assertOk()->assertJsonCount(16, 'data.values.items');
        $this->getJson('/api/v1/compliance/nope/form')->assertNotFound();
    }

    public function test_safeguarding_concern_create_and_update()
    {
        $id = $this->postJson('/api/v1/compliance/safeguarding-concerns', [
            'child_id' => $this->child->id,
            'occurred_at' => '2026-10-16 10:30',
            'concern_type' => 'injury_mark',
            'concern_details' => 'Bruise on left arm noticed at drop off.',
            'status' => 'open',
        ])->assertCreated()->json('data.id');

        $this->putJson("/api/v1/compliance/safeguarding-concerns/{$id}", [
            'occurred_at' => '2026-10-16 10:30',
            'concern_type' => 'injury_mark',
            'concern_details' => 'Bruise on left arm noticed at drop off.',
            'status' => 'monitoring',
        ])->assertOk()->assertJsonPath('data.status', 'monitoring');

        $this->postJson('/api/v1/compliance/safeguarding-concerns', ['status' => 'open'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['occurred_at', 'concern_type', 'concern_details']);
    }

    public function test_fire_drill_with_a_failed_check_opens_a_follow_up_and_can_be_deleted()
    {
        $id = $this->postJson('/api/v1/compliance/fire-drills', [
            'drill_date' => '2026-10-16',
            'outcome' => 'action_required',
            'exit_route_clear' => false,
            'action_needed' => 'Move the buggies away from the side exit.',
        ])->assertCreated()->json('data.id');

        $this->assertSame('open', FireDrill::find($id)->action_status);
        $this->getJson("/api/v1/compliance/fire-drills/form?id={$id}")
            ->assertOk()
            ->assertJsonPath('data.values.exit_route_clear', false)
            ->assertJsonPath('data.values.action_resolution', 'open');

        $this->deleteJson("/api/v1/compliance/fire-drills/{$id}")->assertOk();
        $this->assertNull(FireDrill::find($id));
    }

    public function test_fire_risk_assessment_saves_its_hazard_rows()
    {
        $items = $this->getJson('/api/v1/compliance/fire-risk-assessments/form')->json('data.values.items');

        $id = $this->postJson('/api/v1/compliance/fire-risk-assessments', [
            'title' => 'Fire risk assessment 2026',
            'assessment_date' => '2026-10-16',
            'next_review_date' => '2027-10-16',
            'status' => 'completed',
            'items' => array_slice($items, 0, 2),
        ])->assertCreated()->json('data.id');

        $this->getJson("/api/v1/compliance/fire-risk-assessments/form?id={$id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.values.items')
            ->assertJsonPath('data.values.items.0.hazard', 'Curtain strings');
    }

    public function test_incident_form_draft_then_completion_needs_signatures()
    {
        $id = $this->postJson('/api/v1/compliance/incident-forms', [
            'child_id' => $this->child->id,
            'record_type' => 'accident',
            'form_status' => 'draft',
            'place_occurred' => 'Garden',
        ])->assertCreated()->json('data.id');

        $this->putJson("/api/v1/compliance/incident-forms/{$id}", [
            'child_id' => $this->child->id,
            'record_type' => 'accident',
            'form_status' => 'completed',
        ])->assertStatus(422)->assertJsonValidationErrors(['witness_signature', 'parent_signature']);

        $this->getJson('/api/v1/compliance/incident-forms')->assertOk()->assertJsonPath('data.items.0.id', $id);
    }

    public function test_outing_with_children_checklist_and_card()
    {
        $staff = $this->makeStaff();

        $id = $this->postJson('/api/v1/compliance/outings', [
            'title' => 'Park walk',
            'outing_date' => '2026-10-20',
            'departure_time' => '10:00',
            'status' => 'planned',
            'staff_in_charge_id' => $staff->id,
            'children' => [$this->child->id],
            'checklist' => ['first_aid_kit' => true],
            'card_details' => ['transport' => 'Walking'],
        ])->assertCreated()->json('data.id');

        $this->getJson("/api/v1/compliance/outings/form?id={$id}")
            ->assertOk()
            ->assertJsonPath('data.values.children', [$this->child->id])
            ->assertJsonPath('data.values.checklist.first_aid_kit', true)
            ->assertJsonPath('data.values.checklist.medication', false)
            ->assertJsonPath('data.values.card_details.transport', 'Walking')
            ->assertJsonPath('data.values.departure_time', '10:00');

        $this->deleteJson("/api/v1/compliance/outings/{$id}")->assertOk();
    }

    public function test_policy_edit_creates_a_version_review_and_staff_cannot_edit()
    {
        $policy = CompliancePolicy::forceCreate([
            'nursery_id' => $this->nursery->id,
            'category' => 'safeguarding',
            'title' => 'Safeguarding policy',
            'slug' => 'safeguarding-policy',
            'content' => ['text' => 'Original text'],
            'version' => '1.0',
            'effective_date' => '2026-01-01',
            'next_review_at' => '2027-01-01',
            'status' => 'current',
            'is_applicable' => true,
        ]);

        $this->getJson("/api/v1/compliance/policies/form?id={$policy->id}")->assertOk()->assertJsonPath('data.values.content_text', 'Original text');

        $this->putJson("/api/v1/compliance/policies/{$policy->id}", [
            'title' => 'Safeguarding policy',
            'content_text' => 'Updated text',
            'effective_date' => '2026-10-16',
            'next_review_at' => '2027-10-16',
            'status' => 'current',
            'is_applicable' => true,
            'change_summary' => 'New DSL contact details',
        ])->assertOk();

        $this->getJson("/api/v1/compliance/policies/{$policy->id}/history")
            ->assertOk()
            ->assertJsonPath('data.items.0.change_summary', 'New DSL contact details')
            ->assertJsonPath('data.items.0.content_text', 'Original text');

        $this->postJson("/api/v1/compliance/policies/{$policy->id}/review", ['reviewed_at' => '2026-10-17', 'next_review_at' => '2027-10-17'])->assertOk();

        Sanctum::actingAs($this->makeStaff());
        $this->putJson("/api/v1/compliance/policies/{$policy->id}", ['title' => 'x'])->assertForbidden();
    }

    public function test_fire_plan_and_new_evacuation_map_version()
    {
        $this->getJson('/api/v1/compliance/fire-plan/form')->assertOk()->assertJsonPath('data.singleton', true);
        $this->putJson('/api/v1/compliance/fire-plan', ['title' => 'Our fire procedure', 'assembly_point' => 'Front gate'])
            ->assertOk()
            ->assertJsonPath('data.assembly_point', 'Front gate');

        $this->postJson('/api/v1/compliance/evacuation-maps', ['details' => ['main_exit' => 'Front door']])->assertCreated()->assertJsonPath('data.version', 1);
        $this->postJson('/api/v1/compliance/evacuation-maps', ['details' => []])->assertStatus(422)->assertJsonValidationErrors('map');
    }
}
