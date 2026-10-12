<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SuperAdminUserDeleteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_users_data_includes_delete_button_for_other_users(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'email_verified_at' => now(),
        ]);

        $target = User::factory()->create([
            'role' => 'staff',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($superAdmin)->getJson(route('super_admin.users.data'));

        $response->assertOk();

        $targetRow = collect($response->json('data'))
            ->firstWhere('id', '#' . $target->id);

        $this->assertNotNull($targetRow);
        $this->assertStringContainsString(route('super_admin.users.destroy', $target), $targetRow['actions']);
        $this->assertStringContainsString('Delete', $targetRow['actions']);
    }

    public function test_super_admin_can_delete_another_user(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'email_verified_at' => now(),
        ]);

        $target = User::factory()->create([
            'role' => 'staff',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($superAdmin)->delete(route('super_admin.users.destroy', $target));

        $response->assertRedirect(route('super_admin.users.index'));
        $response->assertSessionHas('status', 'User deleted successfully.');

        $this->assertDatabaseMissing('users', [
            'id' => $target->id,
        ]);
    }

    public function test_super_admin_cannot_delete_their_own_account(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($superAdmin)->delete(route('super_admin.users.destroy', $superAdmin));

        $response->assertRedirect(route('super_admin.users.index'));
        $response->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', [
            'id' => $superAdmin->id,
        ]);
    }
}
