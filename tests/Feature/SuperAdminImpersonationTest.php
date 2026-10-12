<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Impersonation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SuperAdminImpersonationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_super_admin_can_impersonate_user_in_local_instance(): void
    {
        config(['app.instance' => 'local']);

        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'email_verified_at' => now(),
        ]);

        $target = User::factory()->create([
            'role' => 'nursery',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($superAdmin)->post(route('super_admin.users.impersonate', $target));

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($target);
        $this->assertSame($superAdmin->id, session(Impersonation::ORIGINAL_USER_SESSION_KEY));
    }

    public function test_impersonation_is_not_available_outside_local_instance(): void
    {
        config(['app.instance' => 'production']);

        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'email_verified_at' => now(),
        ]);

        $target = User::factory()->create([
            'role' => 'nursery',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($superAdmin)->post(route('super_admin.users.impersonate', $target));

        $response->assertNotFound();
        $this->assertAuthenticatedAs($superAdmin);
        $this->assertNull(session(Impersonation::ORIGINAL_USER_SESSION_KEY));
    }

    public function test_super_admin_can_return_to_original_account(): void
    {
        config(['app.instance' => 'local']);

        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'email_verified_at' => now(),
        ]);

        $target = User::factory()->create([
            'role' => 'staff',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->post(route('super_admin.users.impersonate', $target))
            ->assertRedirect(route('home'));

        $response = $this->post(route('impersonation.stop'));

        $response->assertRedirect(route('super_admin.users.index'));
        $response->assertSessionHas('status', 'You are back in your Super Admin account.');
        $this->assertAuthenticatedAs($superAdmin);
        $this->assertNull(session(Impersonation::ORIGINAL_USER_SESSION_KEY));
    }

    public function test_unverified_impersonated_user_can_still_return_to_original_account(): void
    {
        config(['app.instance' => 'local']);

        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'email_verified_at' => now(),
        ]);

        $target = User::factory()->unverified()->create([
            'role' => 'nursery',
        ]);

        $this->actingAs($superAdmin)
            ->post(route('super_admin.users.impersonate', $target))
            ->assertRedirect(route('home'));

        $response = $this->post(route('impersonation.stop'));

        $response->assertRedirect(route('super_admin.users.index'));
        $this->assertAuthenticatedAs($superAdmin);
    }
}
