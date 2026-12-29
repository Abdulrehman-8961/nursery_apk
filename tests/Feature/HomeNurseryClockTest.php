<?php

namespace Tests\Feature;

use App\Models\Nursery;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HomeNurseryClockTest extends TestCase
{
    use DatabaseTransactions;

    public function test_top_bar_shows_the_nursery_time_next_to_the_date(): void
    {
        config(['app.instance' => 'local']);
        Carbon::setTestNow(Carbon::parse('2026-11-17 06:19:00', 'UTC'));

        try {
            $owner = User::factory()->create(['role' => 'nursery', 'email_verified_at' => now()]);
            $nursery = Nursery::create([
                'user_id' => $owner->id, 'name' => 'Nursery Flow', 'billing_enabled' => false, 'timezone' => 'Europe/London',
            ]);
            $owner->update(['nursery_id' => $nursery->id]);

            $this->actingAs($owner->fresh())->get(route('home'))->assertOk()
                ->assertSee('Tuesday 17/11/2026')
                ->assertSee('data-timezone="Europe/London"', false)
                ->assertSee('6:19 AM')
                ->assertSee('London time');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_the_time_is_hidden_unless_app_is_is_local(): void
    {
        config(['app.instance' => 'live']);
        Carbon::setTestNow(Carbon::parse('2026-11-17 06:19:00', 'UTC'));

        try {
            $owner = User::factory()->create(['role' => 'nursery', 'email_verified_at' => now()]);
            $nursery = Nursery::create([
                'user_id' => $owner->id, 'name' => 'Nursery Flow', 'billing_enabled' => false, 'timezone' => 'Europe/London',
            ]);
            $owner->update(['nursery_id' => $nursery->id]);

            // The date stays; the clock does not.
            $this->actingAs($owner->fresh())->get(route('home'))->assertOk()
                ->assertSee('Tuesday 17/11/2026')
                ->assertDontSee('data-nursery-clock', false)
                ->assertDontSee('London time');
        } finally {
            Carbon::setTestNow();
        }
    }
}
