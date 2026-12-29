<?php

namespace Tests\Feature;

use App\Models\HomeCustomization;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HomeCustomizeAllRoomsTest extends TestCase
{
    use DatabaseTransactions;

    private function owner(): array
    {
        $owner = User::factory()->create(['role' => 'nursery', 'email_verified_at' => now()]);
        $nursery = Nursery::create(['user_id' => $owner->id, 'name' => 'Nursery Flow', 'billing_enabled' => false]);
        $owner->update(['nursery_id' => $nursery->id]);
        $room = Room::create(['nursery_id' => $nursery->id, 'name' => 'Toddlers']);

        return [$owner->fresh(), $nursery, $room];
    }

    public function test_all_rooms_setting_is_saved_and_used_when_no_room_is_selected(): void
    {
        [$owner, $nursery, $room] = $this->owner();

        $this->actingAs($owner)->get(route('home.customize'))->assertOk()
            ->assertSee('All rooms')
            ->assertSee('name="rooms[all][enabled][]"', false);

        $this->actingAs($owner)->postJson(route('home.customize.save'), [
            'rooms' => ['all' => ['present' => '1', 'enabled' => ['message', 'bottle']]],
        ])->assertOk();

        $this->assertSame(['message', 'bottle'], HomeCustomization::enabledActionsFor($nursery->id, $owner->id, null));
        // A room without its own setting follows "All rooms".
        $this->assertSame(['message', 'bottle'], HomeCustomization::enabledActionsFor($nursery->id, $owner->id, $room->id));

        $html = $this->actingAs($owner)->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('class="home-action-item" data-bottle-trigger', $html);
        $this->assertStringNotContainsString('class="home-action-item" data-reminder-trigger', $html);
        $this->assertStringNotContainsString('class="home-action-item" data-diaper-trigger', $html);
    }

    public function test_switching_every_action_off_hides_them_all(): void
    {
        [$owner, $nursery, $room] = $this->owner();

        $this->actingAs($owner)->postJson(route('home.customize.save'), [
            'rooms' => [$room->id => ['present' => '1']],
        ])->assertOk();

        $this->assertSame([], HomeCustomization::enabledActionsFor($nursery->id, $owner->id, $room->id));

        $html = $this->actingAs($owner)->get(route('home', ['room_id' => $room->id]))->assertOk()->getContent();
        $this->assertStringNotContainsString('class="home-action-item" data-bottle-trigger', $html);
        $this->assertStringNotContainsString('class="home-action-item" data-reminder-trigger', $html);

        // With no room selected nothing is saved, so every action still shows.
        $html = $this->actingAs($owner)->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('class="home-action-item" data-reminder-trigger', $html);
    }

    public function test_copy_from_a_room_also_sets_all_rooms(): void
    {
        [$owner, $nursery, $room] = $this->owner();

        $this->actingAs($owner)->postJson(route('home.customize.copy'), [
            'source_room_id' => $room->id,
            'enabled' => ['sleep'],
        ])->assertOk();

        $this->assertSame(['sleep'], HomeCustomization::enabledActionsFor($nursery->id, $owner->id, null));

        $this->actingAs($owner)->postJson(route('home.customize.copy'), [
            'source_room_id' => 'all',
            'enabled' => ['diaper'],
        ])->assertOk();

        $this->assertSame(['diaper'], HomeCustomization::enabledActionsFor($nursery->id, $owner->id, $room->id));
    }
}
