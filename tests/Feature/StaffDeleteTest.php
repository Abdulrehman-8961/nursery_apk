<?php

namespace Tests\Feature;

use App\Models\Nursery;
use App\Models\Room;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StaffDeleteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_nursery_user_can_delete_staff_member(): void
    {
        $owner = User::factory()->create([
            'role' => 'nursery',
            'email_verified_at' => now(),
        ]);

        $nursery = Nursery::create([
            'user_id' => $owner->id,
            'name' => 'Little Sprouts',
            'billing_enabled' => false,
        ]);

        $owner->update(['nursery_id' => $nursery->id]);

        $room = Room::create([
            'nursery_id' => $nursery->id,
            'name' => 'Sunflowers',
        ]);

        $staff = User::factory()->create([
            'role' => 'staff',
            'nursery_id' => $nursery->id,
            'email_verified_at' => now(),
        ]);

        $staff->rooms()->attach($room->id);

        $response = $this->actingAs($owner)->delete(route('staff.delete', $staff));

        $response->assertRedirect(route('staff.index'));
        $response->assertSessionHas('status', 'Staff member removed.');

        $this->assertDatabaseMissing('users', [
            'id' => $staff->id,
        ]);

        $this->assertDatabaseMissing('room_user', [
            'room_id' => $room->id,
            'user_id' => $staff->id,
        ]);
    }

    public function test_nursery_user_can_delete_pending_staff_invitation(): void
    {
        $owner = User::factory()->create([
            'role' => 'nursery',
            'email_verified_at' => now(),
        ]);

        $nursery = Nursery::create([
            'user_id' => $owner->id,
            'name' => 'Little Sprouts',
            'billing_enabled' => false,
        ]);

        $owner->update(['nursery_id' => $nursery->id]);

        $invitation = StaffInvitation::create([
            'nursery_id' => $nursery->id,
            'invited_by' => $owner->id,
            'email' => 'pending@example.com',
            'token' => hash('sha256', 'pending-token'),
            'rooms' => [],
            'expires_at' => now()->addDays(7),
        ]);

        $response = $this->actingAs($owner)->delete(route('staff.invitation.delete', $invitation));

        $response->assertRedirect(route('staff.index'));
        $response->assertSessionHas('status', 'Invitation removed.');

        $this->assertDatabaseMissing('staff_invitations', [
            'id' => $invitation->id,
        ]);
    }
}
