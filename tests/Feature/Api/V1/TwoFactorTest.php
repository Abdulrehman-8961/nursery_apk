<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PragmaRX\Google2FA\Google2FA;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** Client document, section 8: two-step login in the app API (same rules as the website). */
class TwoFactorTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
    }

    private function code(User $user): string
    {
        return (new Google2FA())->getCurrentOtp($user->fresh()->two_factor_secret);
    }

    private function turnOn(User $user): array
    {
        TwoFactor::start($user);
        $codes = TwoFactor::confirm($user->fresh(), $this->code($user));
        Cache::forget('two_factor_last_step:' . $user->id);

        return $codes;
    }

    public function test_login_gives_no_token_until_the_code_is_right(): void
    {
        $this->turnOn($this->owner);

        $response = $this->postJson('/api/v1/auth/login', ['email' => $this->owner->email, 'password' => 'password123'])
            ->assertOk()
            ->assertJsonPath('data.two_factor_required', true)
            ->assertJsonMissingPath('data.token');
        $ticket = $response->json('data.two_factor_token');
        $this->assertNotEmpty($ticket);

        $this->postJson('/api/v1/auth/two-factor-challenge', ['two_factor_token' => $ticket, 'code' => '000000'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');

        $this->postJson('/api/v1/auth/two-factor-challenge', ['two_factor_token' => 'not-a-ticket', 'code' => $this->code($this->owner)])
            ->assertStatus(401)
            ->assertJsonPath('data.code', 'two_factor_expired');

        $token = $this->postJson('/api/v1/auth/two-factor-challenge', [
            'two_factor_token' => $ticket,
            'code' => $this->code($this->owner),
            'device_name' => 'Pixel 8',
        ])->assertOk()->assertJsonPath('data.user.two_factor_enabled', true)->json('data.token');

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_a_backup_code_signs_in_once(): void
    {
        $codes = $this->turnOn($this->owner);
        $ticket = fn () => $this->postJson('/api/v1/auth/login', ['email' => $this->owner->email, 'password' => 'password123'])->json('data.two_factor_token');

        $this->postJson('/api/v1/auth/two-factor-challenge', ['two_factor_token' => $ticket(), 'recovery_code' => $codes[1]])
            ->assertOk()->assertJsonStructure(['data' => ['token']]);
        $this->postJson('/api/v1/auth/two-factor-challenge', ['two_factor_token' => $ticket(), 'recovery_code' => $codes[1]])
            ->assertStatus(422)->assertJsonValidationErrors('recovery_code');
    }

    public function test_a_password_change_cancels_an_open_code_step(): void
    {
        $this->turnOn($this->owner);
        $ticket = $this->postJson('/api/v1/auth/login', ['email' => $this->owner->email, 'password' => 'password123'])->json('data.two_factor_token');

        $this->owner->forceFill(['password' => bcrypt('a-new-password-1')])->save();

        $this->postJson('/api/v1/auth/two-factor-challenge', ['two_factor_token' => $ticket, 'code' => $this->code($this->owner)])
            ->assertStatus(401);
    }

    public function test_set_up_from_the_app(): void
    {
        $this->actingAs($this->owner, 'sanctum');

        $this->getJson('/api/v1/auth/two-factor')->assertOk()->assertJsonPath('data.enabled', false);

        $this->postJson('/api/v1/auth/two-factor/enable', ['current_password' => 'wrong'])
            ->assertStatus(422)->assertJsonValidationErrors('current_password');

        $state = $this->postJson('/api/v1/auth/two-factor/enable', ['current_password' => 'password123'])
            ->assertOk()
            ->assertJsonPath('data.setting_up', true)
            ->json('data');
        $this->assertStringStartsWith('otpauth://totp/', $state['otpauth_url']);
        $this->assertStringContainsString('<svg', $state['qr_svg']);
        $this->assertNotEmpty($state['secret']);

        $this->postJson('/api/v1/auth/two-factor/confirm', ['code' => '000000'])->assertStatus(422);

        $codes = $this->postJson('/api/v1/auth/two-factor/confirm', ['code' => $this->code($this->owner)])
            ->assertOk()
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('data.secret', null)
            ->json('data.recovery_codes');
        $this->assertCount(8, $codes);

        $this->postJson('/api/v1/auth/two-factor/recovery-codes', ['current_password' => 'password123'])
            ->assertOk()->assertJsonCount(8, 'data.recovery_codes');

        $this->deleteJson('/api/v1/auth/two-factor', ['current_password' => 'password123'])
            ->assertOk()->assertJsonPath('data.enabled', false);
        $this->assertFalse($this->owner->fresh()->hasTwoFactorEnabled());
    }

    public function test_switching_to_a_staff_member_with_two_step_login_needs_their_code(): void
    {
        $me = $this->makeStaff();
        $target = $this->makeStaff(['email' => 'target-' . uniqid() . '@example.test']);
        $this->turnOn($target);
        $this->actingAs($me, 'sanctum');

        $this->postJson("/api/v1/auth/switch-staff/{$target->id}", ['password' => 'password123'])
            ->assertStatus(422)
            ->assertJsonPath('data.code', 'two_factor_required');

        $this->postJson("/api/v1/auth/switch-staff/{$target->id}", ['password' => 'password123', 'code' => '000000'])
            ->assertStatus(422);

        $this->postJson("/api/v1/auth/switch-staff/{$target->id}", ['password' => 'password123', 'code' => $this->code($target)])
            ->assertOk()->assertJsonPath('data.user.id', $target->id);
    }

    public function test_the_older_mobile_login_refuses_accounts_with_two_step_login(): void
    {
        $this->turnOn($this->owner);

        $this->postJson('/api/mobile/login', ['email' => $this->owner->email, 'password' => 'password123'])
            ->assertStatus(422)
            ->assertJsonMissingPath('token');
    }
}
