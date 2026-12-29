<?php

namespace Tests\Feature;

use App\Support\TwoFactor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PragmaRX\Google2FA\Google2FA;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** Website top bar staff list: switching needs that person's password (and code when two-step login is on). */
class StaffSwitchTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
    }

    public function test_switching_needs_the_other_staff_members_password(): void
    {
        $me = $this->makeStaff();
        $other = $this->makeStaff(['name' => 'Other Staff']);

        // The staff list opens a window that asks for the password.
        $html = $this->actingAs($me)->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('id="staffSwitchModal"', $html);
        $this->assertStringContainsString('data-staff-switch="' . route('staff.switch', $other) . '"', $html);

        $this->actingAs($me)->post(route('staff.switch', $other))->assertSessionHasErrors('password');
        $this->assertAuthenticatedAs($me);

        $this->actingAs($me)->post(route('staff.switch', $other), ['password' => 'wrong'])
            ->assertSessionHasErrors(['password'], null, 'staffSwitch')
            ->assertSessionHas('staff_switch_target', $other->id);
        $this->assertAuthenticatedAs($me);

        $this->actingAs($me)->post(route('staff.switch', $other), ['password' => 'password123'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($other);
    }

    public function test_two_step_login_code_is_needed_when_theirs_is_on(): void
    {
        $me = $this->makeStaff();
        $other = $this->makeStaff();
        TwoFactor::start($other);
        TwoFactor::confirm($other->fresh(), (new Google2FA())->getCurrentOtp($other->fresh()->two_factor_secret));
        Cache::forget('two_factor_last_step:' . $other->id);

        $html = $this->actingAs($me)->get(route('home'))->getContent();
        $this->assertMatchesRegularExpression('/data-staff-switch-id="' . $other->id . '"[^>]*data-staff-switch-code="1"/s', $html);

        $this->actingAs($me)->post(route('staff.switch', $other), ['password' => 'password123'])
            ->assertSessionHasErrors(['code'], null, 'staffSwitch');
        $this->assertAuthenticatedAs($me);

        $this->actingAs($me)->post(route('staff.switch', $other), ['password' => 'password123', 'code' => '000000'])
            ->assertSessionHasErrors(['code'], null, 'staffSwitch');
        $this->assertAuthenticatedAs($me);

        $code = (new Google2FA())->getCurrentOtp($other->fresh()->two_factor_secret);
        $this->actingAs($me)->post(route('staff.switch', $other), ['password' => 'password123', 'code' => $code])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($other);
    }

    public function test_too_many_wrong_passwords_are_blocked(): void
    {
        $me = $this->makeStaff();
        $other = $this->makeStaff();

        foreach (range(1, 5) as $try) {
            $this->actingAs($me)->post(route('staff.switch', $other), ['password' => 'wrong']);
        }
        $this->actingAs($me)->post(route('staff.switch', $other), ['password' => 'password123'])
            ->assertSessionHasErrors(['password'], null, 'staffSwitch');
        $this->assertAuthenticatedAs($me);
    }

    public function test_only_staff_of_the_same_nursery(): void
    {
        $me = $this->makeStaff();
        $elsewhere = $this->makeUser('staff', ['nursery_id' => null]);

        $this->actingAs($me)->post(route('staff.switch', $elsewhere), ['password' => 'password123'])->assertForbidden();
        $this->actingAs($this->owner)->post(route('staff.switch', $me), ['password' => 'password123'])->assertForbidden();
    }
}
