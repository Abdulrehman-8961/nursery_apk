<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileAuthTest extends TestCase
{
    use DatabaseTransactions;

    public function test_mobile_register_creates_nursery_and_returns_token()
    {
        $email = 'mobile-auth-' . Str::uuid() . '@example.test';

        $response = $this->postJson('/api/mobile/register', [
            'name' => 'Mobile Owner',
            'nursery_name' => 'Mobile Test Nursery',
            'email' => $email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_name' => 'Feature test',
        ]);

        $response
            ->assertCreated()
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email', 'role', 'nursery_id'],
                'nursery' => ['id', 'name', 'timezone'],
            ])
            ->assertJsonPath('user.email', $email)
            ->assertJsonPath('user.role', 'nursery')
            ->assertJsonPath('nursery.name', 'Mobile Test Nursery');

        $this->assertDatabaseHas('users', [
            'email' => $email,
            'role' => 'nursery',
        ]);
        $this->assertDatabaseHas('nurseries', [
            'name' => 'Mobile Test Nursery',
        ]);

        $this
            ->withHeader('Authorization', 'Bearer ' . $response->json('token'))
            ->getJson('/api/mobile/bootstrap')
            ->assertOk()
            ->assertJsonPath('me.user.email', $email)
            ->assertJsonPath('dashboard.counts.rooms', 0);
    }

    public function test_mobile_forgot_password_returns_generic_message()
    {
        $response = $this->postJson('/api/mobile/forgot-password', [
            'email' => 'missing-mobile-user@example.test',
        ]);

        $response
            ->assertOk()
            ->assertJson([
                'message' => 'If that email exists, a password reset link has been sent.',
            ]);
    }

    public function test_mobile_info_page_endpoint_returns_website_page_summary()
    {
        $email = 'mobile-pages-' . Str::uuid() . '@example.test';

        $login = $this->postJson('/api/mobile/register', [
            'name' => 'Mobile Owner',
            'nursery_name' => 'Mobile Pages Nursery',
            'email' => $email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_name' => 'Feature test',
        ]);

        $this
            ->withHeader('Authorization', 'Bearer ' . $login->json('token'))
            ->getJson('/api/mobile/pages/staff-sign-in-out')
            ->assertOk()
            ->assertJsonPath('key', 'staff-sign-in-out')
            ->assertJsonPath('title', 'Staff Sign In / Out')
            ->assertJsonStructure([
                'key',
                'title',
                'subtitle',
                'icon',
                'stats',
                'items',
                'actions',
            ]);

        $this
            ->withHeader('Authorization', 'Bearer ' . $login->json('token'))
            ->getJson('/api/mobile/pages/print-templates')
            ->assertOk()
            ->assertJsonPath('key', 'print-customisation')
            ->assertJsonPath('title', 'Print Templates');
    }
}
