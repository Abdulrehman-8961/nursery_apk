<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class StaffRecordsTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
        $this->actingAsOwner();
    }

    public function test_sections_return_the_websites_rows()
    {
        $staff = $this->makeStaff(['dbs_expiry_date' => now()->addYear()->toDateString()]);

        $this->getJson('/api/v1/staff-records/dbs-records')
            ->assertOk()
            ->assertJsonPath('data.title', 'DBS Records')
            ->assertJsonPath('data.rows.0.staff.id', $staff->id)
            // Valid date but no uploaded DBS file: the website asks for review.
            ->assertJsonPath('data.rows.0.status', 'Due soon')
            ->assertJsonPath('data.rows.0.needs_review', true);

        foreach (['training-certificates', 'references', 'contracts', 'key-children'] as $section) {
            $this->getJson("/api/v1/staff-records/{$section}")->assertOk()->assertJsonPath('data.stats.total', 1);
        }
        $this->getJson("/api/v1/staff-records/key-children?room_id={$this->room->id}")->assertOk();
        $this->getJson('/api/v1/staff-records/nope')->assertNotFound();
    }

    public function test_contract_draft_and_completion_rules()
    {
        $staff = $this->makeStaff();

        $this->getJson("/api/v1/staff/{$staff->id}/contract")
            ->assertOk()
            ->assertJsonPath('data.contract.status', 'draft')
            ->assertJsonPath('data.contract.exists', false);

        $this->putJson("/api/v1/staff/{$staff->id}/contract", ['status' => 'draft', 'job_title' => 'Nursery Practitioner'])
            ->assertOk()
            ->assertJsonPath('data.contract.job_title', 'Nursery Practitioner')
            ->assertJsonPath('data.contract.exists', true);

        $this->putJson("/api/v1/staff/{$staff->id}/contract", ['status' => 'completed'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('employee_address');
    }

    public function test_references_save_by_number()
    {
        $staff = $this->makeStaff();

        $this->putJson("/api/v1/staff/{$staff->id}/references/2", ['status' => 'draft', 'referee_name' => 'Jane Smith'])
            ->assertOk()
            ->assertJsonPath('data.references.1.number', 2)
            ->assertJsonPath('data.references.1.referee_name', 'Jane Smith')
            ->assertJsonPath('data.references.0.exists', false);
    }

    public function test_staff_open_only_their_own_agreement_and_never_references()
    {
        $staff = $this->makeStaff();
        $colleague = $this->makeStaff();
        Sanctum::actingAs($staff);

        $this->getJson("/api/v1/staff/{$staff->id}/contract")->assertOk()->assertJsonPath('data.self_service', true);
        $this->getJson("/api/v1/staff/{$colleague->id}/contract")->assertForbidden();
        $this->getJson("/api/v1/staff/{$staff->id}/references")->assertForbidden();
    }

    public function test_sign_in_out_register_matches_the_website()
    {
        $staff = $this->makeStaff(['dbs_expiry_date' => now()->addDays(10)->toDateString()]);

        $this->postJson('/api/v1/staff-attendance', [
            'staff_user_id' => $staff->id, 'room_id' => $this->room->id, 'period' => 'am', 'action' => 'check_in',
        ])->assertOk();

        $this->getJson('/api/v1/staff-attendance/register')
            ->assertOk()
            ->assertJsonPath('data.can_manage_staff', true)
            ->assertJsonPath('data.stats.total', 1)
            ->assertJsonPath('data.stats.dbs_expiring', 1)
            ->assertJsonPath('data.stats.signed_in_today', 1)
            ->assertJsonPath('data.staff.0.id', $staff->id)
            ->assertJsonPath('data.staff.0.sessions.am.is_open', true)
            ->assertJsonPath('data.staff.0.sessions.pm', null);

        $this->getJson("/api/v1/staff-attendance?staff_user_id={$staff->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.items');
    }

    public function test_staff_logs_have_the_websites_filters()
    {
        $staff = $this->makeStaff();
        foreach (['created', 'deleted'] as $action) {
            \App\Models\StaffActionLog::forceCreate([
                'nursery_id' => $this->nursery->id, 'user_id' => $staff->id, 'action' => $action,
                'entity_type' => 'bottle', 'entity_id' => 1, 'child_ids' => [$this->child->id],
                'meta' => ['note' => 'Drank well'], 'occurred_at' => now(),
            ]);
        }

        $this->getJson('/api/v1/staff-action-logs')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.filters.entity_types.0', 'bottle')
            ->assertJsonPath('data.items.0.children.0', $this->child->name)
            ->assertJsonPath('data.items.0.details.0', 'Note: Drank well');
        $this->getJson("/api/v1/staff-action-logs?action=deleted&staff_user_id={$staff->id}&child_id={$this->child->id}")
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.action', 'deleted');

        Sanctum::actingAs($staff);
        $this->getJson('/api/v1/staff-action-logs')->assertForbidden();
    }
}
