<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\Sleep;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HomeFeedSleepDisplayTest extends TestCase
{
    use DatabaseTransactions;

    public function test_home_feed_shows_sleep_start_end_and_duration(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-05 10:20:00', 'Asia/Karachi'));

        try {
            $owner = User::factory()->create([
                'role' => 'nursery',
                'email_verified_at' => now(),
            ]);

            $nursery = Nursery::create([
                'user_id' => $owner->id,
                'name' => 'Little Sprouts',
                'timezone' => 'Asia/Karachi',
                'billing_enabled' => false,
            ]);

            $owner->update(['nursery_id' => $nursery->id]);

            $room = Room::create([
                'nursery_id' => $nursery->id,
                'name' => 'Sunflowers',
            ]);

            $child = Child::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'name' => 'Ayla',
            ]);

            $sleep = Sleep::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'sleep_date' => '2026-05-05 08:07:00',
                'start_time' => '2026-05-05 08:07:00',
                'end_time' => '2026-05-05 09:13:00',
                'duration_minutes' => 66,
                'note' => 'Morning nap',
            ]);

            $sleep->children()->sync([$child->id]);

            $response = $this->actingAs($owner)->get(route('home.feed', [
                'date' => '2026-05-05',
            ]));

            $response->assertOk();
            $response->assertSeeText('Ayla sleep update');
            $response->assertSeeText('Start: 8:07 AM');
            $response->assertSeeText('End: 9:13 AM');
            $response->assertSeeText('Duration: 1h 6m');
            $response->assertDontSeeText('Recorded at');
        } finally {
            Carbon::setTestNow();
        }
    }
}
