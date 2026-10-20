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

    public function test_staff_cannot_open_employment_records()
    {
        $staff = $this->makeStaff();
        Sanctum::actingAs($staff);

        $this->getJson("/api/v1/staff/{$staff->id}/contract")->assertForbidden();
    }
}
