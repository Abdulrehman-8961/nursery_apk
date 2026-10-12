<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Child;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\Sleep;
use App\Models\StaffActionLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SleepStopTodayOnlyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_today_started_active_sleep_surfaces_in_children_endpoint(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-21 10:00:00'));

        try {
            [$owner, $room, $child] = $this->createSleepFixtures();

            $sleep = Sleep::create([
                'nursery_id' => $owner->nursery_id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'sleep_date' => '2026-04-20 23:00:00',
                'start_time' => '2026-04-20 23:00:00',
                'end_time' => null,
                'duration_minutes' => 0,
                'note' => 'Overnight sleep',
            ]);

            $sleep->children()->sync([$child->id]);

            $pastResponse = $this->actingAs($owner)->get(route('home.children', [
                'room_id' => $room->id,
                'date' => '2026-04-20',
            ]));

            $pastResponse->assertOk();
            $pastResponse->assertJsonPath('children.0.is_sleeping', false);
            $pastResponse->assertJsonPath('children.0.active_sleep_id', null);

            $todayResponse = $this->actingAs($owner)->get(route('home.children', [
                'room_id' => $room->id,
                'date' => '2026-04-21',
            ]));

            $todayResponse->assertOk();
            $todayResponse->assertJsonPath('children.0.is_sleeping', false);
            $todayResponse->assertJsonPath('children.0.active_sleep_id', null);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_store_ignores_old_open_sleep_when_starting_today_sleep(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-21 10:00:00'));
        $this->withoutMiddleware(VerifyCsrfToken::class);

        try {
            [$owner, $room, $child] = $this->createSleepFixtures();

            $oldSleep = Sleep::create([
                'nursery_id' => $owner->nursery_id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'sleep_date' => '2026-04-02 16:16:21',
                'start_time' => '2026-04-02 16:16:21',
                'end_time' => null,
                'duration_minutes' => 0,
                'note' => 'Old sleep',
            ]);

            $oldSleep->children()->sync([$child->id]);

            $response = $this->actingAs($owner)->postJson(route('sleeps.store'), [
                'room_id' => $room->id,
                'sleep_children' => [$child->id],
                'sleep_date' => '2026-04-21',
                'sleep_start_time' => '11:00',
                'sleep_note' => 'Today sleep',
            ]);

            $response->assertOk();
            $response->assertJson([
                'message' => 'Sleep saved.',
            ]);

            $this->assertSame(2, Sleep::where('nursery_id', $owner->nursery_id)->count());

            $newSleep = Sleep::where('nursery_id', $owner->nursery_id)
                ->where('id', '!=', $oldSleep->id)
                ->latest('id')
                ->first();

            $this->assertNotNull($newSleep);
            $this->assertSame('2026-04-21 11:00:00', $newSleep->start_time?->format('Y-m-d H:i:s'));
            $this->assertNull($newSleep->end_time);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_store_saves_exact_selected_start_and_end_times(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-21 10:00:00', 'Asia/Karachi'));
        $this->withoutMiddleware(VerifyCsrfToken::class);

        try {
            [$owner, $room, $child] = $this->createSleepFixtures();

            $response = $this->actingAs($owner)->postJson(route('sleeps.store'), [
                'room_id' => $room->id,
                'sleep_children' => [$child->id],
                'sleep_date' => '2026-04-21',
                'sleep_start_time' => '08:07',
                'sleep_end_time' => '09:13',
                'sleep_note' => 'Exact time sleep',
            ]);

            $response->assertOk();

            $sleep = Sleep::query()->latest('id')->first();

            $this->assertNotNull($sleep);
            $this->assertSame('2026-04-21 08:07:00', $sleep->start_time?->format('Y-m-d H:i:s'));
            $this->assertSame('2026-04-21 09:13:00', $sleep->end_time?->format('Y-m-d H:i:s'));
            $this->assertSame(66, (int) $sleep->duration_minutes);

            $log = StaffActionLog::query()
                ->where('entity_type', 'sleep')
                ->where('entity_id', $sleep->id)
                ->where('action', 'created')
                ->latest('id')
                ->first();

            $this->assertNotNull($log);
            $this->assertSame('2026-04-21 08:07:00', $log->meta['start_time'] ?? null);
            $this->assertSame('2026-04-21 09:13:00', $log->meta['end_time'] ?? null);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_stop_active_rejects_old_open_sleep_even_on_today_context(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-21 10:00:00'));
        $this->withoutMiddleware(VerifyCsrfToken::class);

        try {
            [$owner, $room, $child] = $this->createSleepFixtures();

            $sleep = Sleep::create([
                'nursery_id' => $owner->nursery_id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'sleep_date' => '2026-04-02 16:16:21',
                'start_time' => '2026-04-02 16:16:21',
                'end_time' => null,
                'duration_minutes' => 0,
                'note' => 'Old sleep',
            ]);

            $sleep->children()->sync([$child->id]);

            $response = $this->actingAs($owner)->postJson(route('sleeps.stopActive'), [
                'room_id' => $room->id,
                'sleep_children' => [$child->id],
                'sleep_context_date' => '2026-04-21',
                'sleep_end_time' => '10:05',
            ]);

            $response->assertStatus(422);
            $response->assertJson([
                'message' => 'No active sleep found for the selected child.',
            ]);

            $this->assertNull($sleep->fresh()->end_time);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_stop_active_rejects_past_date_context(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-21 10:00:00'));
        $this->withoutMiddleware(VerifyCsrfToken::class);

        try {
            [$owner, $room, $child] = $this->createSleepFixtures();

            $sleep = Sleep::create([
                'nursery_id' => $owner->nursery_id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'sleep_date' => '2026-04-21 09:00:00',
                'start_time' => '2026-04-21 09:00:00',
                'end_time' => null,
                'duration_minutes' => 0,
                'note' => 'Morning nap',
            ]);

            $sleep->children()->sync([$child->id]);

            $response = $this->actingAs($owner)->postJson(route('sleeps.stopActive'), [
                'room_id' => $room->id,
                'sleep_children' => [$child->id],
                'sleep_context_date' => '2026-04-20',
                'sleep_end_time' => '10:05',
            ]);

            $response->assertStatus(422);
            $response->assertJson([
                'message' => 'Stop Sleeping only works on today\'s date.',
            ]);

            $this->assertNull($sleep->fresh()->end_time);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_stop_active_uses_selected_end_time_and_logs_that_end_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-21 10:00:00', 'Asia/Karachi'));
        $this->withoutMiddleware(VerifyCsrfToken::class);

        try {
            [$owner, $room, $child] = $this->createSleepFixtures();

            $sleep = Sleep::create([
                'nursery_id' => $owner->nursery_id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'sleep_date' => '2026-04-21 09:00:00',
                'start_time' => '2026-04-21 09:00:00',
                'end_time' => null,
                'duration_minutes' => 0,
                'note' => 'Morning nap',
            ]);

            $sleep->children()->sync([$child->id]);

            $response = $this->actingAs($owner)->postJson(route('sleeps.stopActive'), [
                'room_id' => $room->id,
                'sleep_children' => [$child->id],
                'sleep_context_date' => '2026-04-21',
                'sleep_end_time' => '10:05',
            ]);

            $response->assertOk();
            $sleep = $sleep->fresh();

            $this->assertSame('2026-04-21 10:05:00', $sleep->end_time?->format('Y-m-d H:i:s'));
            $this->assertSame(65, (int) $sleep->duration_minutes);

            $log = StaffActionLog::query()
                ->where('entity_type', 'sleep')
                ->where('entity_id', $sleep->id)
                ->where('action', 'updated')
                ->latest('id')
                ->first();

            $this->assertNotNull($log);
            $this->assertSame('2026-04-21 10:05:00', optional($log->occurred_at)->format('Y-m-d H:i:s'));
            $this->assertSame('2026-04-21 09:00:00', $log->meta['start_time'] ?? null);
            $this->assertSame('2026-04-21 10:05:00', $log->meta['end_time'] ?? null);
        } finally {
            Carbon::setTestNow();
        }
    }

    private function createSleepFixtures(): array
    {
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

        return [$owner, $room, $child];
    }
}
