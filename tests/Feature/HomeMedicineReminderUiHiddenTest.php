<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\MedicineReminder;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HomeMedicineReminderUiHiddenTest extends TestCase
{
    use DatabaseTransactions;

    public function test_home_page_keeps_reminder_ui_available_but_hides_inactive_reminders(): void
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

            $reminder = MedicineReminder::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'reminder_at' => '2026-05-05 12:15:00',
                'is_daily' => false,
                'medicine' => 'Panadol',
                'quantity' => '5',
                'unit' => 'ml',
            ]);

            $reminder->children()->sync([$child->id]);

            $pageResponse = $this->actingAs($owner)->get(route('home', [
                'date' => '2026-05-05',
            ]));

            $pageResponse->assertOk();
            $pageResponse->assertDontSee('data-medicine-reminder-trigger', false);
            $pageResponse->assertSee('data-reminder-trigger', false);
            $pageResponse->assertSee('data-home-reminders', false);
            $pageResponse->assertDontSee('name="medicine_reminder_children[]"', false);
            $pageResponse->assertSee('name="medicine_reminder_time"', false);
            $pageResponse->assertSee('name="medicine_reminder_repeat"', false);
            $pageResponse->assertSee('value="daily"', false);
            $pageResponse->assertSee('value="hourly"', false);
            $pageResponse->assertSee('value="every_3_hours"', false);

            $feedResponse = $this->actingAs($owner)->getJson(route('home.feed', [
                'date' => '2026-05-05',
            ]));

            $feedResponse->assertOk();

            $quickActionsHtml = (string) $feedResponse->json('quick_actions_html');
            $timelineHtml = (string) $feedResponse->json('html');
            $remindersHtml = (string) $feedResponse->json('reminders_html');

            $this->assertStringNotContainsString('data-medicine-reminder-trigger', $quickActionsHtml);
            $this->assertStringContainsString('data-reminder-trigger', $quickActionsHtml);
            $this->assertStringNotContainsString('data-feed-type="medicine_reminder"', $timelineHtml);
            $this->assertStringNotContainsString('Panadol', $remindersHtml);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_quick_action_reminder_request_saves_and_displays_generic_reminder(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-05 09:00:00', 'Asia/Karachi'));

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

            $storeResponse = $this->actingAs($owner)->postJson(route('medicine-reminders.store'), [
                'room_id' => $room->id,
                'medicine_reminder_date' => '2026-05-05',
                'medicine_reminder_time' => '09:00',
                'medicine_reminder_name' => 'Parent pick-up',
            ]);

            $storeResponse->assertOk()->assertJson([
                'message' => 'Reminder saved.',
            ]);

            $this->assertDatabaseHas('medicine_reminders', [
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'medicine' => 'Parent pick-up',
            ]);

            $feedResponse = $this->actingAs($owner)->getJson(route('home.feed', [
                'date' => '2026-05-05',
            ]));

            $feedResponse->assertOk();

            $this->assertStringContainsString('Reminder: Parent pick-up', (string) $feedResponse->json('reminders_html'));
            $this->assertStringContainsString('data-reminder-stop-sound', (string) $feedResponse->json('reminders_html'));
            $this->assertStringContainsString('data-reminder-trigger', (string) $feedResponse->json('quick_actions_html'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_reminder_disappears_after_five_minutes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-05 12:19:00', 'Asia/Karachi'));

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

            $reminder = MedicineReminder::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'reminder_at' => '2026-05-05 12:15:00',
                'is_daily' => false,
                'medicine' => 'Parent pick-up',
            ]);

            $reminder->children()->sync([$child->id]);

            $visibleResponse = $this->actingAs($owner)->getJson(route('home.feed', [
                'date' => '2026-05-05',
            ]));

            $visibleResponse->assertOk();
            $this->assertStringContainsString('Reminder: Parent pick-up', (string) $visibleResponse->json('reminders_html'));
            $this->assertStringContainsString('data-reminder-stop-sound', (string) $visibleResponse->json('reminders_html'));

            Carbon::setTestNow(Carbon::parse('2026-05-05 12:20:00', 'Asia/Karachi'));

            $hiddenResponse = $this->actingAs($owner)->getJson(route('home.feed', [
                'date' => '2026-05-05',
            ]));

            $hiddenResponse->assertOk();
            $this->assertStringNotContainsString('Reminder: Parent pick-up', (string) $hiddenResponse->json('reminders_html'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_hourly_reminder_repeats_at_each_hour_occurrence(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-05 12:02:00', 'Asia/Karachi'));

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

            $storeResponse = $this->actingAs($owner)->postJson(route('medicine-reminders.store'), [
                'room_id' => $room->id,
                'medicine_reminder_date' => '2026-05-05',
                'medicine_reminder_time' => '09:00',
                'medicine_reminder_repeat' => 'hourly',
                'medicine_reminder_name' => 'Hydration',
            ]);

            $storeResponse->assertOk();

            $this->assertDatabaseHas('medicine_reminders', [
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'medicine' => 'Hydration',
                'is_daily' => 0,
                'repeat_interval_minutes' => 60,
            ]);

            $feedResponse = $this->actingAs($owner)->getJson(route('home.feed', [
                'date' => '2026-05-05',
            ]));

            $feedResponse->assertOk();
            $remindersHtml = (string) $feedResponse->json('reminders_html');

            $this->assertStringContainsString('Every hour Reminder: Hydration', $remindersHtml);
            $this->assertStringContainsString('data-feed-occurrence="2026-05-05 12:00"', $remindersHtml);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_three_hour_reminder_repeats_at_three_hour_occurrence(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-05 15:03:00', 'Asia/Karachi'));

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

            MedicineReminder::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'reminder_at' => '2026-05-05 09:00:00',
                'is_daily' => false,
                'repeat_interval_minutes' => 180,
                'medicine' => 'Temperature check',
            ]);

            $feedResponse = $this->actingAs($owner)->getJson(route('home.feed', [
                'date' => '2026-05-05',
            ]));

            $feedResponse->assertOk();
            $remindersHtml = (string) $feedResponse->json('reminders_html');

            $this->assertStringContainsString('Every 3 hours Reminder: Temperature check', $remindersHtml);
            $this->assertStringContainsString('data-feed-occurrence="2026-05-05 15:00"', $remindersHtml);
        } finally {
            Carbon::setTestNow();
        }
    }
}
