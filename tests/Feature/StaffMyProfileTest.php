<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class StaffMyProfileTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
    }

    public function test_staff_can_fill_in_their_own_profile_but_not_the_owners_fields(): void
    {
        $staff = $this->makeStaff(['staff_profile_details' => ['job_title' => 'Practitioner', 'notes' => 'Owner note']]);

        $this->actingAs($staff)->get(route('staff.overview'))->assertRedirect(route('staff.my-profile'));
        $this->actingAs($staff)->get(route('staff.records.sign-in-out'))->assertOk()->assertSee('<span class="nav-label">My Profile</span>', false);
        $this->actingAs($staff)->get(route('staff.my-profile'))->assertOk()
            ->assertSee('My profile')
            ->assertSee('Rainbow Room')
            ->assertDontSee('Staff notes');

        $this->actingAs($staff)->put(route('staff.my-profile.update'), [
            'name' => 'Sara Khan',
            'dbs_expiry_date' => '2027-05-01',
            'staff_profile_details' => [
                'phone' => '07123 456789',
                'emergency_contact_name' => 'Ali Khan',
                'job_title' => 'Manager',
                'notes' => 'Changed by staff',
            ],
            'rooms' => [],
        ])->assertRedirect(route('staff.my-profile'));

        $staff->refresh();
        $this->assertSame('Sara Khan', $staff->name);
        $this->assertSame('2027-05-01', $staff->dbs_expiry_date->toDateString());
        $this->assertSame('07123 456789', $staff->staff_profile_details['phone']);
        $this->assertSame('Ali Khan', $staff->staff_profile_details['emergency_contact_name']);
        // Owner-only fields and rooms are unchanged.
        $this->assertSame('Practitioner', $staff->staff_profile_details['job_title']);
        $this->assertSame('Owner note', $staff->staff_profile_details['notes']);
        $this->assertSame([$this->room->id], $staff->rooms()->pluck('rooms.id')->all());
    }

    public function test_staff_get_the_staff_file_tabs_except_references(): void
    {
        $staff = $this->makeStaff();
        $colleague = $this->makeStaff();

        $this->actingAs($staff)->get(route('staff.my-profile'))->assertOk()
            ->assertSee('Certificates &amp; documents', false)
            ->assertSee(route('staff.contract', $staff))
            ->assertDontSee(route('staff.references', $staff));

        // Documents: staff add their own certificates, not references, and cannot remove.
        $this->actingAs($staff)->get(route('staff.documents.index', $staff))->assertOk()->assertSee('Upload document');
        $this->actingAs($staff)->post(route('staff.documents.store', $staff), [
            'category' => array_key_first(collect(\App\Models\StaffDocument::CATEGORIES)->except(['reference_1', 'reference_2'])->all()),
            'title' => 'My DBS',
            'document' => \Illuminate\Http\UploadedFile::fake()->create('dbs.pdf', 10, 'application/pdf'),
        ])->assertRedirect();
        $document = $staff->staffDocuments()->sole();
        $this->assertSame('My DBS', $document->title);
        @unlink(public_path($document->file_path));
        $this->actingAs($staff)->post(route('staff.documents.store', $staff), [
            'category' => 'reference_1', 'title' => 'Ref',
            'document' => \Illuminate\Http\UploadedFile::fake()->create('ref.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('category');
        $this->actingAs($staff)->delete(route('staff.documents.destroy', $document))->assertForbidden();
        $this->actingAs($staff)->post(route('staff.documents.store', $colleague), [
            'category' => 'other', 'title' => 'x',
            'document' => \Illuminate\Http\UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])->assertForbidden();

        // References stay with the owner; staff print only their own profile.
        $this->actingAs($staff)->get(route('staff.references', $staff))->assertForbidden();
        $this->actingAs($staff)->get(route('staff.profile.download', $colleague))->assertForbidden();
        $this->actingAs($staff)->get(route('staff.contract', $colleague))->assertForbidden();
    }

    public function test_staff_fill_their_part_of_the_agreement_and_the_owner_completes_it(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($staff)->get(route('staff.contract', $staff))->assertOk()
            ->assertSee('Save my details')
            ->assertDontSee('Complete Agreement');

        $this->actingAs($staff)->put(route('staff.contract.update', $staff), [
            'status' => 'completed',
            'mobile_number' => '0700 111',
            'bank_account_number' => '12345678',
            'employee_signature' => 'Sara Khan',
            'payment_consent' => '1',
            'payment_per_hour' => '99',
            'job_title' => 'Manager',
            'employer_signature' => 'Fake',
        ])->assertRedirect(route('staff.contract', $staff));

        $contract = $staff->fresh()->staffContract;
        $this->assertSame('draft', $contract->status);
        $this->assertSame('0700 111', $contract->mobile_number);
        $this->assertSame('12345678', $contract->bank_account_number);
        $this->assertSame('Sara Khan', $contract->employee_signature);
        $this->assertTrue($contract->payment_consent);
        $this->assertNull($contract->payment_per_hour);
        $this->assertNull($contract->employer_signature);
        $this->assertNotSame('Manager', $contract->job_title);

        // Once the owner completes it, the staff member can only read it.
        $contract->update(['status' => 'completed']);
        $this->actingAs($staff)->get(route('staff.contract', $staff))->assertOk()->assertDontSee('Save my details');
        $this->actingAs($staff)->put(route('staff.contract.update', $staff), ['status' => 'draft', 'mobile_number' => 'changed'])
            ->assertSessionHasErrors('status');
        $this->assertSame('0700 111', $contract->fresh()->mobile_number);

        // App: same rules through the API.
        Sanctum::actingAs($staff);
        $this->getJson("/api/v1/staff/{$staff->id}/contract")->assertOk()
            ->assertJsonPath('data.self_service', true)
            ->assertJsonPath('data.contract.status', 'completed');
        $this->getJson("/api/v1/staff/{$staff->id}/references")->assertForbidden();
        $this->getJson("/api/v1/staff/{$staff->id}/documents")->assertOk()
            ->assertJsonPath('data.can_upload', true)
            ->assertJsonPath('data.can_manage', false);
    }

    public function test_owner_keeps_staff_profiles_and_has_no_my_profile(): void
    {
        $this->actingAs($this->owner)->get(route('staff.my-profile'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('staff.overview'))->assertRedirect(route('staff.index'));
        $this->actingAs($this->owner)->get(route('staff.index'))->assertOk()
            ->assertSee('<span class="nav-label">Staff Profiles</span>', false)
            ->assertDontSee('<span class="nav-label">My Profile</span>', false);
    }

    public function test_app_my_profile_reads_and_saves_through_the_website(): void
    {
        $staff = $this->makeStaff(['staff_profile_details' => ['job_title' => 'Practitioner']]);
        Sanctum::actingAs($staff);

        $this->getJson('/api/v1/staff/me')->assertOk()
            ->assertJsonPath('data.id', $staff->id)
            ->assertJsonPath('data.staff_profile_details.job_title', 'Practitioner')
            ->assertJsonPath('data.owner_only_fields', ['job_title', 'employment_type', 'start_date', 'notes']);

        $this->putJson('/api/v1/staff/me', [
            'name' => 'Sara Khan',
            'staff_profile_details' => ['phone' => '0700', 'job_title' => 'Manager'],
        ])->assertOk()
            ->assertJsonPath('data.name', 'Sara Khan')
            ->assertJsonPath('data.staff_profile_details.phone', '0700')
            ->assertJsonPath('data.staff_profile_details.job_title', 'Practitioner');

        Sanctum::actingAs($this->owner);
        $this->getJson('/api/v1/staff/me')->assertForbidden();
    }
}
