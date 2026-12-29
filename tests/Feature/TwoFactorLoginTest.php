<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PragmaRX\Google2FA\Google2FA;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** Client document, section 8: two-step login (authenticator app) on the website. */
class TwoFactorLoginTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
    }

    private function currentCode(User $user): string
    {
        return (new Google2FA())->getCurrentOtp($user->fresh()->two_factor_secret);
    }

    /** Turns two-step login on and returns the backup codes. */
    private function turnOn(User $user): array
    {
        TwoFactor::start($user);
        $codes = TwoFactor::confirm($user->fresh(), $this->currentCode($user));
        $this->assertIsArray($codes);
        // The code used to confirm cannot be used again; tests that sign in with a code start fresh.
        Cache::forget('two_factor_last_step:' . $user->id);

        return $codes;
    }

    public function test_owner_turns_two_step_login_on_from_the_profile_page(): void
    {
        $this->actingAs($this->owner)
            ->post(route('two-factor.enable'), ['current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->assertNull($this->owner->fresh()->two_factor_secret);

        $this->actingAs($this->owner)->post(route('two-factor.enable'), ['current_password' => 'password123'])->assertRedirect();
        $owner = $this->owner->fresh();
        $this->assertNotEmpty($owner->two_factor_secret);
        $this->assertFalse($owner->hasTwoFactorEnabled(), 'Not on until a code is confirmed');

        // The profile page shows the QR code and the key while setting up.
        $html = $this->actingAs($owner)->get(route('profile.edit'))->assertOk()->getContent();
        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString(TwoFactor::readableSecret($owner), $html);

        $this->actingAs($owner)->post(route('two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertFalse($owner->fresh()->hasTwoFactorEnabled());

        $this->actingAs($owner)->post(route('two-factor.confirm'), ['code' => $this->currentCode($owner)])
            ->assertSessionHas('two_factor_recovery_codes');
        $this->assertTrue($owner->fresh()->hasTwoFactorEnabled());
        $this->assertSame(8, TwoFactor::remainingRecoveryCodes($owner->fresh()));

        // The secret and codes are stored encrypted, never as plain text.
        $raw = \DB::table('users')->where('id', $owner->id)->first();
        $this->assertNotSame($owner->fresh()->two_factor_secret, $raw->two_factor_secret);
    }

    public function test_login_asks_for_the_code_and_only_signs_in_once_it_is_right(): void
    {
        $this->turnOn($this->owner);

        $this->post(route('login'), ['email' => $this->owner->email, 'password' => 'password123'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        // Pages stay closed until the code is entered.
        $this->get(route('home'))->assertRedirect(route('login'));
        $this->get(route('two-factor.challenge'))->assertOk()->assertSee('Two-step login');

        $this->post(route('two-factor.challenge.store'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post(route('two-factor.challenge.store'), ['code' => $this->currentCode($this->owner)])
            ->assertRedirect('/home');
        $this->assertAuthenticatedAs($this->owner);
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        $this->turnOn($this->owner);
        $code = $this->currentCode($this->owner);

        $this->post(route('login'), ['email' => $this->owner->email, 'password' => 'password123']);
        $this->post(route('two-factor.challenge.store'), ['code' => $code])->assertRedirect('/home');
        $this->post(route('logout'));

        $this->post(route('login'), ['email' => $this->owner->email, 'password' => 'password123']);
        $this->post(route('two-factor.challenge.store'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_backup_code_works_once(): void
    {
        $codes = $this->turnOn($this->owner);

        $this->post(route('login'), ['email' => $this->owner->email, 'password' => 'password123']);
        $this->post(route('two-factor.challenge.store'), ['recovery_code' => strtolower($codes[0])])->assertRedirect('/home');
        $this->assertAuthenticatedAs($this->owner);
        $this->assertSame(7, TwoFactor::remainingRecoveryCodes($this->owner->fresh()));
        $this->post(route('logout'));

        $this->post(route('login'), ['email' => $this->owner->email, 'password' => 'password123']);
        $this->post(route('two-factor.challenge.store'), ['recovery_code' => $codes[0]])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_too_many_wrong_codes_are_blocked(): void
    {
        $this->turnOn($this->owner);
        $this->post(route('login'), ['email' => $this->owner->email, 'password' => 'password123']);

        foreach (range(1, 5) as $try) {
            $this->post(route('two-factor.challenge.store'), ['code' => '000000']);
        }
        $this->post(route('two-factor.challenge.store'), ['code' => $this->currentCode($this->owner)])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_the_code_step_needs_a_correct_password_first(): void
    {
        $this->turnOn($this->owner);

        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));
        $this->post(route('two-factor.challenge.store'), ['code' => $this->currentCode($this->owner)])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_people_without_two_step_login_sign_in_as_before(): void
    {
        $this->post(route('login'), ['email' => $this->owner->email, 'password' => 'password123'])->assertRedirect('/home');
        $this->assertAuthenticatedAs($this->owner);
    }

    public function test_owner_can_turn_it_off_for_their_staff_but_not_for_other_nurseries(): void
    {
        $staff = $this->makeStaff();
        $this->turnOn($staff);

        $this->actingAs($staff)->delete(route('two-factor.reset', $this->owner))->assertForbidden();

        $other = $this->makeUser('staff', ['nursery_id' => null]);
        $this->turnOn($other);
        $this->actingAs($this->owner)->delete(route('two-factor.reset', $other))->assertForbidden();
        $this->assertTrue($other->fresh()->hasTwoFactorEnabled());

        $this->actingAs($this->owner)->delete(route('two-factor.reset', $staff))->assertRedirect();
        $this->assertFalse($staff->fresh()->hasTwoFactorEnabled());
    }

    public function test_turning_off_needs_the_password(): void
    {
        $this->turnOn($this->owner);

        $this->actingAs($this->owner)->delete(route('two-factor.disable'), ['current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->assertTrue($this->owner->fresh()->hasTwoFactorEnabled());

        $this->actingAs($this->owner)->delete(route('two-factor.disable'), ['current_password' => 'password123']);
        $this->assertFalse($this->owner->fresh()->hasTwoFactorEnabled());
    }
}
