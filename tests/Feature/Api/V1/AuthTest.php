<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
    }

    public function test_login_returns_token_in_envelope()
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => $this->owner->email,
            'password' => 'password123',
            'device_name' => 'Pixel 8',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('errors', null)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', $this->owner->email)
            ->assertJsonPath('data.nursery.id', $this->nursery->id)
            ->assertJsonPath('data.permissions.manage_staff', true)
            ->assertJsonStructure(['success', 'message', 'data' => ['token', 'user', 'nursery', 'permissions'], 'errors']);
    }

    public function test_login_with_wrong_password_returns_validation_envelope()
    {
        $this->postJson('/api/v1/auth/login', ['email' => $this->owner->email, 'password' => 'wrong-password'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_super_admin_cannot_log_in_to_the_app()
    {
        $admin = $this->makeUser('super_admin');

        $this->postJson('/api/v1/auth/login', ['email' => $admin->email, 'password' => 'password123'])
            ->assertForbidden()
            ->assertJsonPath('data.code', 'role_not_allowed');
    }

    public function test_requests_without_token_get_401_envelope()
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => 'Unauthenticated.', 'data' => null, 'errors' => null]);
    }

    public function test_token_auth_me_and_logout_revokes_token()
    {
        $token = $this->postJson('/api/v1/auth/login', ['email' => $this->owner->email, 'password' => 'password123'])
            ->json('data.token');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.id', $this->owner->id);

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $this->owner->id]);
    }

    public function test_register_creates_owner_and_nursery_but_requires_email_verification()
    {
        $email = 'v1-register-' . Str::uuid() . '@example.test';

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New Owner',
            'nursery_name' => 'Sunny Days',
            'email' => $email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'timezone' => 'Europe/London',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.email_verified', false)
            ->assertJsonPath('data.nursery.name', 'Sunny Days');

        $this->withToken($response->json('data.token'))
            ->getJson('/api/v1/home')
            ->assertForbidden()
            ->assertJsonPath('data.code', 'email_unverified');
    }

    public function test_disabled_nursery_is_blocked()
    {
        $this->nursery->forceFill(['disabled_at' => now(), 'disabled_reason' => 'Paused by admin'])->save();
        Sanctum::actingAs($this->owner);

        $this->getJson('/api/v1/home')
            ->assertForbidden()
            ->assertJsonPath('message', 'Paused by admin')
            ->assertJsonPath('data.code', 'nursery_disabled');
    }

    public function test_staff_cannot_use_owner_only_endpoints()
    {
        Sanctum::actingAs($this->makeStaff());

        $this->getJson('/api/v1/finance/payments')->assertForbidden()->assertJsonPath('data.code', 'forbidden');
        $this->postJson('/api/v1/staff/invitations', ['email' => 'x@example.test', 'rooms' => [$this->room->id]])->assertForbidden();
        $this->getJson('/api/v1/staff')->assertOk();
    }

    public function test_device_token_registration_is_idempotent()
    {
        Sanctum::actingAs($this->owner);

        $this->postJson('/api/v1/devices', ['token' => 'fcm-token-123', 'platform' => 'android'])->assertCreated();
        $this->postJson('/api/v1/devices', ['token' => 'fcm-token-123', 'platform' => 'android'])->assertOk();

        $this->assertSame(1, $this->owner->deviceTokens()->count());
    }

    public function test_unknown_endpoint_returns_envelope()
    {
        $this->getJson('/api/v1/does-not-exist')->assertNotFound()->assertJsonPath('success', false);
    }
}
