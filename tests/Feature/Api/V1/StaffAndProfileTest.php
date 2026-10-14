<?php

namespace Tests\Feature\Api\V1;

use App\Mail\StaffInvitationMail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class StaffAndProfileTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
    }

    public function test_profile_update_keeps_email_and_requires_current_password_for_new_password()
    {
        $this->actingAsOwner();

        $this->putJson('/api/v1/profile', ['name' => 'Renamed Owner'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed Owner')
            ->assertJsonPath('data.email', $this->owner->email);

        $this->putJson('/api/v1/profile', ['password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['current_password']]);

        $this->putJson('/api/v1/profile', [
            'current_password' => 'password123',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])->assertOk();

        $this->assertTrue(Hash::check('newpassword1', $this->owner->fresh()->password));
    }

    public function test_owner_invites_creates_updates_and_removes_staff()
    {
        Mail::fake();
        $this->actingAsOwner();

        $this->postJson('/api/v1/staff/invitations', ['email' => 'invitee-' . Str::random(5) . '@example.test', 'rooms' => [$this->room->id]])
            ->assertCreated()
            ->assertJsonPath('success', true);
        Mail::assertSent(StaffInvitationMail::class);
        $this->getJson('/api/v1/staff/invitations')->assertOk()->assertJsonCount(1, 'data.items');

        $staffId = $this->postJson('/api/v1/staff', [
            'name' => 'Sam Carer',
            'email' => 'sam-' . Str::random(5) . '@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'rooms' => [$this->room->id],
            'staff_profile_details' => ['job_title' => 'Practitioner'],
        ])->assertCreated()->assertJsonPath('data.rooms.0.id', $this->room->id)->json('data.id');

        $this->putJson("/api/v1/staff/{$staffId}", ['dbs_expiry_date' => '2027-06-30', 'staff_profile_details' => ['qualification' => 'Level 3']])
            ->assertOk()
            ->assertJsonPath('data.name', 'Sam Carer')
            ->assertJsonPath('data.dbs_expiry_date', '2027-06-30')
            ->assertJsonPath('data.staff_profile_details.job_title', 'Practitioner')
            ->assertJsonPath('data.staff_profile_details.qualification', 'Level 3')
            ->assertJsonPath('data.rooms.0.id', $this->room->id);

        $this->deleteJson("/api/v1/staff/{$staffId}")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $staffId, 'nursery_id' => $this->nursery->id]);
    }

    public function test_staff_sees_colleagues_without_hr_details()
    {
        $colleague = $this->makeStaff(['staff_profile_details' => ['national_insurance_number' => 'QQ123456C']]);
        Sanctum::actingAs($this->makeStaff());

        $item = collect($this->getJson('/api/v1/staff')->assertOk()->json('data.items'))->firstWhere('id', $colleague->id);

        $this->assertNotNull($item);
        $this->assertArrayNotHasKey('staff_profile_details', $item);
    }
}
