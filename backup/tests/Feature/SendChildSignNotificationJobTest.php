<?php

namespace Tests\Feature;

use App\Jobs\SendChildSignNotificationJob;
use App\Mail\ChildSignNotificationMail;
use App\Models\Bottle;
use App\Models\Child;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\Sign;
use App\Models\StaffActionLog;
use App\Models\User;
use App\Services\AppSettingsService;
use App\Services\MailSettingsService;
use App\Services\SmsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendChildSignNotificationJobTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sign_out_notification_keeps_sign_in_and_same_day_activity_details(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-04 17:10:00'));

        $logPath = storage_path('app/message.txt');
        $originalExists = file_exists($logPath);
        $originalContents = $originalExists ? file_get_contents($logPath) : null;

        try {
            Mail::fake();

            [$owner, $nursery, $room, $child] = $this->createFixtures();

            file_put_contents($logPath, '');

            $signInAt = Carbon::parse('2026-05-04 12:00:00');
            $signOutAt = Carbon::parse('2026-05-04 12:00:00');
            $bottleAt = Carbon::parse('2026-05-04 11:55:00');

            $signIn = Sign::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'signed_at' => $signInAt,
                'sign_type' => 'sign_in',
                'note' => 'Ayla: Sign In',
            ]);
            $signIn->children()->sync([$child->id]);

            $signOut = Sign::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'signed_at' => $signOutAt,
                'sign_type' => 'sign_out',
                'note' => 'Ayla: Sign Out',
            ]);
            $signOut->children()->sync([$child->id]);

            $this->setTableTimestamps('signs', $signIn->id, '2026-05-04 10:15:00');
            $this->setTableTimestamps('signs', $signOut->id, '2026-05-04 12:00:00');

            $signInLog = StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'created',
                'entity_type' => 'sign',
                'entity_id' => $signIn->id,
                'child_ids' => [$child->id],
                'occurred_at' => $signInAt,
                'meta' => [
                    'sign_type' => 'sign_in',
                    'note' => 'Ayla: Sign In',
                ],
            ]);

            $bottleLog = StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'created',
                'entity_type' => 'bottle',
                'entity_id' => 9991,
                'child_ids' => [$child->id],
                'occurred_at' => $bottleAt,
                'meta' => [
                    'type' => 'milk',
                    'quantity' => '10',
                    'unit' => 'oz',
                    'note' => 'Ayla, Noah drank 10 oz of milk',
                ],
            ]);

            $signOutLog = StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'created',
                'entity_type' => 'sign',
                'entity_id' => $signOut->id,
                'child_ids' => [$child->id],
                'occurred_at' => $signOutAt,
                'meta' => [
                    'sign_type' => 'sign_out',
                    'note' => 'Ayla: Sign Out',
                ],
            ]);

            $this->setTableTimestamps('staff_action_logs', $signInLog->id, '2026-05-04 11:50:00');
            $this->setTableTimestamps('staff_action_logs', $bottleLog->id, '2026-05-04 11:55:00');
            $this->setTableTimestamps('staff_action_logs', $signOutLog->id, '2026-05-04 12:00:00');

            $job = new SendChildSignNotificationJob($signOut->id, $child->id, $owner->id);
            $job->handle(
                app(AppSettingsService::class),
                app(MailSettingsService::class),
                app(SmsService::class)
            );

            $messageLog = file_get_contents($logPath) ?: '';

            $this->assertStringContainsString('Ayla has been signed In', $messageLog);
            $this->assertStringContainsString('Qty: 10 oz', $messageLog);
            $this->assertStringContainsString('Ayla drank 10 oz of milk', $messageLog);

            Mail::assertQueued(ChildSignNotificationMail::class, function (ChildSignNotificationMail $mail) use ($messageLog) {
                $summaries = collect($mail->activityRows)->pluck('summary')->filter()->implode("\n");

                return str_contains($summaries, 'Ayla has been signed In')
                    && str_contains($summaries, 'Qty: 10 oz')
                    && str_contains($summaries, 'Ayla drank 10 oz of milk')
                    && trim($mail->summaryText) === trim($messageLog);
            });
        } finally {
            Carbon::setTestNow();

            if ($originalExists) {
                file_put_contents($logPath, (string) $originalContents);
            } elseif (file_exists($logPath)) {
                unlink($logPath);
            }
        }
    }

    public function test_sign_out_notification_uses_created_log_window_and_keeps_sleep_start_end_details(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-04 17:10:00'));

        $logPath = storage_path('app/message.txt');
        $originalExists = file_exists($logPath);
        $originalContents = $originalExists ? file_get_contents($logPath) : null;

        try {
            Mail::fake();

            [$owner, $nursery, $room, $child] = $this->createFixtures();

            file_put_contents($logPath, '');

            $signInAt = Carbon::parse('2026-05-04 10:15:00');
            $signOutAt = Carbon::parse('2026-05-04 12:00:00');
            $legacySleepStart = Carbon::parse('2026-05-04 10:10:00', 'Asia/Karachi')->utc()->format('Y-m-d\TH:i:s.u\Z');
            $legacySleepEnd = Carbon::parse('2026-05-04 11:20:00', 'Asia/Karachi')->utc()->format('Y-m-d\TH:i:s.u\Z');

            $signIn = Sign::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'signed_at' => $signInAt,
                'sign_type' => 'sign_in',
                'note' => 'Ayla: Sign In',
            ]);
            $signIn->children()->sync([$child->id]);

            $signOut = Sign::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'signed_at' => $signOutAt,
                'sign_type' => 'sign_out',
                'note' => 'Ayla: Sign Out',
            ]);
            $signOut->children()->sync([$child->id]);

            $signInLog = StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'created',
                'entity_type' => 'sign',
                'entity_id' => $signIn->id,
                'child_ids' => [$child->id],
                'occurred_at' => $signInAt,
                'meta' => [
                    'sign_type' => 'sign_in',
                    'note' => 'Ayla: Sign In',
                ],
            ]);

            $sleepCreatedLog = StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'created',
                'entity_type' => 'sleep',
                'entity_id' => 9911,
                'child_ids' => [$child->id],
                'occurred_at' => Carbon::parse('2026-05-04 10:10:00'),
                'meta' => [
                    'start_time' => $legacySleepStart,
                    'note' => 'Ayla slept peacefully',
                ],
            ]);

            $sleepUpdatedLog = StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'updated',
                'entity_type' => 'sleep',
                'entity_id' => 9911,
                'child_ids' => [$child->id],
                'occurred_at' => Carbon::parse('2026-05-04 10:10:00'),
                'meta' => [
                    'start_time' => $legacySleepStart,
                    'end_time' => $legacySleepEnd,
                    'note' => 'Ayla slept peacefully',
                ],
            ]);

            $signOutLog = StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'created',
                'entity_type' => 'sign',
                'entity_id' => $signOut->id,
                'child_ids' => [$child->id],
                'occurred_at' => $signOutAt,
                'meta' => [
                    'sign_type' => 'sign_out',
                    'note' => 'Ayla: Sign Out',
                ],
            ]);

            $this->setTableTimestamps('staff_action_logs', $signInLog->id, '2026-05-04 10:15:00');
            $this->setTableTimestamps('staff_action_logs', $sleepCreatedLog->id, '2026-05-04 10:20:00');
            $this->setTableTimestamps('staff_action_logs', $sleepUpdatedLog->id, '2026-05-04 11:20:00');
            $this->setTableTimestamps('staff_action_logs', $signOutLog->id, '2026-05-04 12:00:00');

            $job = new SendChildSignNotificationJob($signOut->id, $child->id, $owner->id);
            $job->handle(
                app(AppSettingsService::class),
                app(MailSettingsService::class),
                app(SmsService::class)
            );

            $messageLog = file_get_contents($logPath) ?: '';

            $this->assertStringContainsString('Start: 10:10 AM', $messageLog);
            $this->assertStringContainsString('End: 11:20 AM', $messageLog);

            Mail::assertQueued(ChildSignNotificationMail::class, function (ChildSignNotificationMail $mail) use ($messageLog) {
                $html = app('view')->make('emails.child_sign_notification', [
                    'child' => $mail->child,
                    'sign' => $mail->sign,
                    'staff' => $mail->staff,
                    'signedInAt' => $mail->signedInAt,
                    'activityRows' => $mail->activityRows,
                    'summaryHeadline' => $mail->summaryHeadline,
                    'summaryActivityText' => $mail->summaryActivityText,
                    'summaryText' => $mail->summaryText,
                    'activitySections' => $mail->activitySections,
                ])->render();

                return str_contains($mail->summaryText, 'Start: 10:10 AM')
                    && str_contains($mail->summaryText, 'End: 11:20 AM')
                    && str_contains($mail->summaryText, '10:10 AM - Start: 10:10 AM')
                    && str_contains($html, 'Time:')
                    && str_contains($html, '10:10 AM')
                    && !str_contains($html, '10:20 AM')
                    && !str_contains($html, 'Recorded by')
                    && trim($mail->summaryText) === trim($messageLog);
            });
        } finally {
            Carbon::setTestNow();

            if ($originalExists) {
                file_put_contents($logPath, (string) $originalContents);
            } elseif (file_exists($logPath)) {
                unlink($logPath);
            }
        }
    }

    public function test_deleted_dashboard_activity_is_removed_from_sign_out_notification_sources(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-04 17:10:00'));

        $logPath = storage_path('app/message.txt');
        $originalExists = file_exists($logPath);
        $originalContents = $originalExists ? file_get_contents($logPath) : null;

        try {
            Mail::fake();

            [$owner, $nursery, $room, $child] = $this->createFixtures();

            file_put_contents($logPath, '');

            $signInAt = Carbon::parse('2026-05-04 09:00:00');
            $bottleAt = Carbon::parse('2026-05-04 11:55:00');
            $signOutAt = Carbon::parse('2026-05-04 12:00:00');

            $signIn = Sign::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'signed_at' => $signInAt,
                'sign_type' => 'sign_in',
                'note' => 'Ayla: Sign In',
            ]);
            $signIn->children()->sync([$child->id]);

            $bottle = Bottle::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'served_at' => $bottleAt,
                'type' => 'milk',
                'quantity' => '10',
                'unit' => 'oz',
                'note' => 'Ayla drank 10 oz of milk',
            ]);
            $bottle->children()->sync([$child->id]);

            $signOut = Sign::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'signed_at' => $signOutAt,
                'sign_type' => 'sign_out',
                'note' => 'Ayla: Sign Out',
            ]);
            $signOut->children()->sync([$child->id]);

            StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'created',
                'entity_type' => 'sign',
                'entity_id' => $signIn->id,
                'child_ids' => [$child->id],
                'occurred_at' => $signInAt,
                'meta' => [
                    'sign_type' => 'sign_in',
                    'note' => 'Ayla: Sign In',
                ],
            ]);

            StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'created',
                'entity_type' => 'bottle',
                'entity_id' => $bottle->id,
                'child_ids' => [$child->id],
                'occurred_at' => $bottleAt,
                'meta' => [
                    'type' => 'milk',
                    'quantity' => '10',
                    'unit' => 'oz',
                    'note' => 'Ayla drank 10 oz of milk',
                ],
            ]);

            StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'created',
                'entity_type' => 'sign',
                'entity_id' => $signOut->id,
                'child_ids' => [$child->id],
                'occurred_at' => $signOutAt,
                'meta' => [
                    'sign_type' => 'sign_out',
                    'note' => 'Ayla: Sign Out',
                ],
            ]);

            $this->actingAs($owner)
                ->deleteJson(route('bottles.destroy', $bottle))
                ->assertOk();

            $this->assertDatabaseMissing('bottles', ['id' => $bottle->id]);
            $this->assertSame(
                0,
                StaffActionLog::query()
                    ->where('entity_type', 'bottle')
                    ->where('entity_id', $bottle->id)
                    ->count()
            );

            $job = new SendChildSignNotificationJob($signOut->id, $child->id, $owner->id);
            $job->handle(
                app(AppSettingsService::class),
                app(MailSettingsService::class),
                app(SmsService::class)
            );

            $messageLog = file_get_contents($logPath) ?: '';

            $this->assertStringNotContainsString('Qty: 10 oz', $messageLog);
            $this->assertStringNotContainsString('Ayla drank 10 oz of milk', $messageLog);

            Mail::assertQueued(ChildSignNotificationMail::class, function (ChildSignNotificationMail $mail) {
                $summaries = collect($mail->activityRows)->pluck('summary')->filter()->implode("\n");

                return !str_contains($summaries, 'Qty: 10 oz')
                    && !str_contains($summaries, 'Ayla drank 10 oz of milk');
            });
        } finally {
            Carbon::setTestNow();

            if ($originalExists) {
                file_put_contents($logPath, (string) $originalContents);
            } elseif (file_exists($logPath)) {
                unlink($logPath);
            }
        }
    }

    public function test_sign_out_notification_includes_newly_logged_quick_actions(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-04 17:10:00'));

        $logPath = storage_path('app/message.txt');
        $originalExists = file_exists($logPath);
        $originalContents = $originalExists ? file_get_contents($logPath) : null;

        try {
            Mail::fake();

            [$owner, $nursery, $room, $child] = $this->createFixtures();
            $this->actingAs($owner);

            file_put_contents($logPath, '');

            Carbon::setTestNow(Carbon::parse('2026-05-04 09:00:00'));
            $signInAt = now();

            $signIn = Sign::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'signed_at' => $signInAt,
                'sign_type' => 'sign_in',
                'note' => 'Ayla: Sign In',
            ]);
            $signIn->children()->sync([$child->id]);

            StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'created',
                'entity_type' => 'sign',
                'entity_id' => $signIn->id,
                'child_ids' => [$child->id],
                'occurred_at' => $signInAt,
                'meta' => [
                    'sign_type' => 'sign_in',
                    'note' => 'Ayla: Sign In',
                ],
            ]);

            Carbon::setTestNow(Carbon::parse('2026-05-04 10:00:00'));
            $this->postJson(route('moods.store'), [
                'room_id' => $room->id,
                'mood_children' => [$child->id],
                'mood_date' => '2026-05-04',
                'mood_time' => '10:00',
                'mood_duration_minutes' => 30,
                'mood_type' => 'Happy',
                'mood_reaction' => 'Calm',
                'mood_note' => 'Ayla smiled',
                'mood_note_extra' => 'All morning',
            ])->assertOk();

            $moodLog = StaffActionLog::query()
                ->where('nursery_id', $nursery->id)
                ->where('entity_type', 'mood')
                ->latest('id')
                ->first();

            $this->assertNotNull($moodLog);
            $this->assertSame(
                'Type: Happy | Reaction: Calm | Duration: 30m | Note: Ayla smiled | Extra Note: All morning',
                data_get($moodLog?->meta, 'summary')
            );

            Carbon::setTestNow(Carbon::parse('2026-05-04 10:15:00'));
            $this->postJson(route('needs.store'), [
                'room_id' => $room->id,
                'need_children' => [$child->id],
                'need_date' => '2026-05-04',
                'need_time' => '10:15',
                'need_items' => ['Diaper', 'Wipes'],
                'need_note' => 'Please restock',
                'need_note_extra' => 'Soon',
            ])->assertOk();

            $needLog = StaffActionLog::query()
                ->where('nursery_id', $nursery->id)
                ->where('entity_type', 'need')
                ->latest('id')
                ->first();

            $this->assertNotNull($needLog);
            $this->assertSame(
                'Body: Items: Diaper, Wipes | Note: Please restock | Extra Note: Soon',
                data_get($needLog?->meta, 'summary')
            );

            Carbon::setTestNow(Carbon::parse('2026-05-04 11:00:00'));
            $signOutAt = now();

            $signOut = Sign::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'signed_at' => $signOutAt,
                'sign_type' => 'sign_out',
                'note' => 'Ayla: Sign Out',
            ]);
            $signOut->children()->sync([$child->id]);

            StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'created',
                'entity_type' => 'sign',
                'entity_id' => $signOut->id,
                'child_ids' => [$child->id],
                'occurred_at' => $signOutAt,
                'meta' => [
                    'sign_type' => 'sign_out',
                    'note' => 'Ayla: Sign Out',
                ],
            ]);

            $job = new SendChildSignNotificationJob($signOut->id, $child->id, $owner->id);
            $job->handle(
                app(AppSettingsService::class),
                app(MailSettingsService::class),
                app(SmsService::class)
            );

            $messageLog = file_get_contents($logPath) ?: '';

            $this->assertStringContainsString('Mood', $messageLog);
            $this->assertStringContainsString(
                'Type: Happy | Reaction: Calm | Duration: 30m | Note: Ayla smiled | Extra Note: All morning',
                $messageLog
            );
            $this->assertStringContainsString('Need', $messageLog);
            $this->assertStringContainsString(
                'Items: Diaper, Wipes | Note: Please restock | Extra Note: Soon',
                $messageLog
            );

            Mail::assertQueued(ChildSignNotificationMail::class, function (ChildSignNotificationMail $mail) use ($messageLog) {
                return str_contains($mail->summaryText, 'Type: Happy | Reaction: Calm | Duration: 30m | Note: Ayla smiled | Extra Note: All morning')
                    && str_contains($mail->summaryText, 'Items: Diaper, Wipes | Note: Please restock | Extra Note: Soon')
                    && trim($mail->summaryText) === trim($messageLog);
            });
        } finally {
            Carbon::setTestNow();

            if ($originalExists) {
                file_put_contents($logPath, (string) $originalContents);
            } elseif (file_exists($logPath)) {
                unlink($logPath);
            }
        }
    }

    private function createFixtures(): array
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
            'parent_email' => 'parent@example.com',
        ]);

        return [$owner, $nursery, $room, $child];
    }

    private function setTableTimestamps(string $table, int $id, string $createdAt): void
    {
        DB::table($table)
            ->where('id', $id)
            ->update([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
    }
}
