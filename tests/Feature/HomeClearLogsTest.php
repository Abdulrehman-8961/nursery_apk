<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Bottle;
use App\Models\Child;
use App\Models\Document;
use App\Models\Message;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\Sign;
use App\Models\StaffActionLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomeClearLogsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @var array<int,string>
     */
    private array $createdFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $path) {
            $fullPath = public_path($path);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        parent::tearDown();
    }

    public function test_nursery_owner_can_clear_all_dashboard_logs_and_related_staff_logs_even_if_room_id_is_sent(): void
    {
        [$owner, $nursery, $room, $childA, $childB] = $this->createFixtures();
        $otherRoom = Room::create([
            'nursery_id' => $nursery->id,
            'name' => 'Daisies',
        ]);
        $childC = Child::create([
            'nursery_id' => $nursery->id,
            'room_id' => $otherRoom->id,
            'name' => 'Zoya',
        ]);

        $messageImagePath = $this->createUploadFixture('dashboard-clear-tests', 'message-image.jpg');
        $documentFilePath = $this->createUploadFixture('dashboard-clear-tests', 'daily-report.pdf');

        $message = Message::create([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'user_id' => $owner->id,
            'body' => 'Shared dashboard message',
            'image_paths' => [$messageImagePath],
        ]);
        $message->children()->sync([$childA->id]);

        $sign = Sign::create([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'user_id' => $owner->id,
            'signed_at' => now(),
            'sign_type' => 'sign_in',
            'note' => 'Ayla: Sign In',
        ]);
        $sign->children()->sync([$childA->id]);

        $document = Document::create([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'user_id' => $owner->id,
            'recorded_at' => now(),
            'title' => 'Daily Report',
            'file_path' => $documentFilePath,
            'original_name' => 'daily-report.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 12,
        ]);
        $document->children()->sync([$childB->id]);

        $otherMessage = Message::create([
            'nursery_id' => $nursery->id,
            'room_id' => $otherRoom->id,
            'user_id' => $owner->id,
            'body' => 'Other room dashboard message',
        ]);
        $otherMessage->children()->sync([$childC->id]);

        StaffActionLog::create([
            'nursery_id' => $nursery->id,
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'action' => 'created',
            'entity_type' => 'message',
            'entity_id' => $message->id,
            'child_ids' => [$childA->id],
            'occurred_at' => now(),
            'meta' => ['body' => $message->body],
        ]);

        StaffActionLog::create([
            'nursery_id' => $nursery->id,
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'action' => 'created',
            'entity_type' => 'sign',
            'entity_id' => $sign->id,
            'child_ids' => [$childA->id],
            'occurred_at' => now(),
            'meta' => ['note' => $sign->note],
        ]);

        StaffActionLog::create([
            'nursery_id' => $nursery->id,
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'action' => 'created',
            'entity_type' => 'document',
            'entity_id' => $document->id,
            'child_ids' => [$childB->id],
            'occurred_at' => now(),
            'meta' => ['title' => $document->title],
        ]);

        StaffActionLog::create([
            'nursery_id' => $nursery->id,
            'user_id' => $owner->id,
            'room_id' => $otherRoom->id,
            'action' => 'created',
            'entity_type' => 'message',
            'entity_id' => $otherMessage->id,
            'child_ids' => [$childC->id],
            'occurred_at' => now(),
            'meta' => ['body' => $otherMessage->body],
        ]);

        $this->assertFileExists(public_path($messageImagePath));
        $this->assertFileExists(public_path($documentFilePath));

        $response = $this->actingAs($owner)->postJson(route('home.logs.clear'), [
            'scope' => 'all',
            'room_id' => $room->id,
        ]);

        $response->assertOk();
        $response->assertJsonPath('summary.deleted_records', 4);
        $response->assertJsonPath('summary.updated_records', 0);
        $response->assertJsonPath('summary.deleted_staff_logs', 4);
        $response->assertJsonPath('summary.updated_staff_logs', 0);

        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
        $this->assertDatabaseMissing('messages', ['id' => $otherMessage->id]);
        $this->assertDatabaseMissing('signs', ['id' => $sign->id]);
        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
        $this->assertSame(
            0,
            StaffActionLog::where('nursery_id', $nursery->id)
                ->whereIn('entity_type', ['message', 'sign', 'document'])
                ->count()
        );
        $this->assertDatabaseMissing('message_child', ['message_id' => $message->id, 'child_id' => $childA->id]);
        $this->assertDatabaseMissing('message_child', ['message_id' => $otherMessage->id, 'child_id' => $childC->id]);

        $this->assertFileDoesNotExist(public_path($messageImagePath));
        $this->assertFileDoesNotExist(public_path($documentFilePath));
    }

    public function test_nursery_owner_can_clear_all_dashboard_logs_via_standard_form_post(): void
    {
        [$owner, $nursery, $room, $childA] = $this->createFixtures();

        $message = Message::create([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'user_id' => $owner->id,
            'body' => 'Form post clear',
        ]);
        $message->children()->sync([$childA->id]);

        StaffActionLog::create([
            'nursery_id' => $nursery->id,
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'action' => 'created',
            'entity_type' => 'message',
            'entity_id' => $message->id,
            'child_ids' => [$childA->id],
            'occurred_at' => now(),
            'meta' => ['body' => $message->body],
        ]);

        $response = $this->actingAs($owner)->post(route('home.logs.clear'), [
            'scope' => 'all',
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('status', 'All dashboard logs cleared.');

        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
        $this->assertSame(0, StaffActionLog::where('nursery_id', $nursery->id)->count());
    }

    public function test_nursery_owner_can_clear_selected_child_logs_without_removing_shared_entries(): void
    {
        [$owner, $nursery, $room, $childA, $childB] = $this->createFixtures();

        $sharedImagePath = $this->createUploadFixture('dashboard-clear-tests', 'shared-note.jpg');

        $message = Message::create([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'user_id' => $owner->id,
            'body' => 'Shared update',
            'image_paths' => [$sharedImagePath],
        ]);
        $message->children()->sync([$childA->id, $childB->id]);

        $sign = Sign::create([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'user_id' => $owner->id,
            'signed_at' => now(),
            'sign_type' => 'sign_out',
            'note' => 'Ayla: Sign Out',
        ]);
        $sign->children()->sync([$childA->id]);

        $messageLog = StaffActionLog::create([
            'nursery_id' => $nursery->id,
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'action' => 'created',
            'entity_type' => 'message',
            'entity_id' => $message->id,
            'child_ids' => [$childA->id, $childB->id],
            'occurred_at' => now(),
            'meta' => ['body' => $message->body],
        ]);

        $signLog = StaffActionLog::create([
            'nursery_id' => $nursery->id,
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'action' => 'created',
            'entity_type' => 'sign',
            'entity_id' => $sign->id,
            'child_ids' => [$childA->id],
            'occurred_at' => now(),
            'meta' => ['note' => $sign->note],
        ]);

        $this->assertFileExists(public_path($sharedImagePath));

        $response = $this->actingAs($owner)->postJson(route('home.logs.clear'), [
            'scope' => 'all',
            'child_ids' => [$childA->id],
        ]);

        $response->assertOk();
        $response->assertJsonPath('summary.deleted_records', 1);
        $response->assertJsonPath('summary.updated_records', 1);
        $response->assertJsonPath('summary.deleted_staff_logs', 1);
        $response->assertJsonPath('summary.updated_staff_logs', 1);

        $this->assertDatabaseHas('messages', ['id' => $message->id]);
        $this->assertDatabaseMissing('signs', ['id' => $sign->id]);
        $this->assertDatabaseMissing('message_child', ['message_id' => $message->id, 'child_id' => $childA->id]);
        $this->assertDatabaseHas('message_child', ['message_id' => $message->id, 'child_id' => $childB->id]);

        $remainingChildIds = $message->fresh()->children()->pluck('children.id')->map(fn ($id) => (int) $id)->all();
        $this->assertSame([$childB->id], $remainingChildIds);

        $this->assertSame([$childB->id], $messageLog->fresh()->child_ids);
        $this->assertNull($signLog->fresh());
        $this->assertFileExists(public_path($sharedImagePath));
    }

    public function test_nursery_owner_can_clear_only_today_logs_without_touching_previous_or_future_days_using_created_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-05 09:00:00', 'Asia/Karachi'));

        try {
            [$owner, $nursery, $room, $childA, $childB] = $this->createFixtures();
            $otherRoom = Room::create([
                'nursery_id' => $nursery->id,
                'name' => 'Daisies',
            ]);
            $childC = Child::create([
                'nursery_id' => $nursery->id,
                'room_id' => $otherRoom->id,
                'name' => 'Zoya',
            ]);

            $todayMessage = Message::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'body' => 'Today room one message',
                'scheduled_for' => Carbon::parse('2026-05-06 08:30:00', 'Asia/Karachi'),
            ]);
            $todayMessage->children()->sync([$childA->id]);

            $todayOtherRoomMessage = Message::create([
                'nursery_id' => $nursery->id,
                'room_id' => $otherRoom->id,
                'user_id' => $owner->id,
                'body' => 'Today room two message',
                'scheduled_for' => Carbon::parse('2026-05-04 08:45:00', 'Asia/Karachi'),
            ]);
            $todayOtherRoomMessage->children()->sync([$childC->id]);

            $yesterdayMessage = Message::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'body' => 'Yesterday message',
                'scheduled_for' => Carbon::parse('2026-05-05 11:00:00', 'Asia/Karachi'),
            ]);
            $yesterdayMessage->children()->sync([$childB->id]);

            $tomorrowMessage = Message::create([
                'nursery_id' => $nursery->id,
                'room_id' => $otherRoom->id,
                'user_id' => $owner->id,
                'body' => 'Tomorrow message',
                'scheduled_for' => Carbon::parse('2026-05-05 09:15:00', 'Asia/Karachi'),
            ]);
            $tomorrowMessage->children()->sync([$childC->id]);

            $this->setTableDateAttributes('messages', $todayMessage->id, [
                'created_at' => '2026-05-05 08:30:00',
                'updated_at' => '2026-05-05 08:30:00',
            ]);
            $this->setTableDateAttributes('messages', $todayOtherRoomMessage->id, [
                'created_at' => '2026-05-05 08:45:00',
                'updated_at' => '2026-05-05 08:45:00',
            ]);
            $this->setTableDateAttributes('messages', $yesterdayMessage->id, [
                'created_at' => '2026-05-04 11:00:00',
                'updated_at' => '2026-05-04 11:00:00',
            ]);
            $this->setTableDateAttributes('messages', $tomorrowMessage->id, [
                'created_at' => '2026-05-06 09:15:00',
                'updated_at' => '2026-05-06 09:15:00',
            ]);

            $todayLog = StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'created',
                'entity_type' => 'message',
                'entity_id' => $todayMessage->id,
                'child_ids' => [$childA->id],
                'occurred_at' => Carbon::parse('2026-05-06 08:30:00', 'Asia/Karachi'),
                'meta' => ['body' => $todayMessage->body],
            ]);

            $todayOtherRoomLog = StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $otherRoom->id,
                'action' => 'created',
                'entity_type' => 'message',
                'entity_id' => $todayOtherRoomMessage->id,
                'child_ids' => [$childC->id],
                'occurred_at' => Carbon::parse('2026-05-04 08:45:00', 'Asia/Karachi'),
                'meta' => ['body' => $todayOtherRoomMessage->body],
            ]);

            $yesterdayLog = StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $room->id,
                'action' => 'created',
                'entity_type' => 'message',
                'entity_id' => $yesterdayMessage->id,
                'child_ids' => [$childB->id],
                'occurred_at' => Carbon::parse('2026-05-05 11:00:00', 'Asia/Karachi'),
                'meta' => ['body' => $yesterdayMessage->body],
            ]);

            $tomorrowLog = StaffActionLog::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'room_id' => $otherRoom->id,
                'action' => 'created',
                'entity_type' => 'message',
                'entity_id' => $tomorrowMessage->id,
                'child_ids' => [$childC->id],
                'occurred_at' => Carbon::parse('2026-05-05 09:15:00', 'Asia/Karachi'),
                'meta' => ['body' => $tomorrowMessage->body],
            ]);

            $this->setTableDateAttributes('staff_action_logs', $todayLog->id, [
                'created_at' => '2026-05-05 08:30:00',
                'updated_at' => '2026-05-05 08:30:00',
                'occurred_at' => '2026-05-06 08:30:00',
            ]);
            $this->setTableDateAttributes('staff_action_logs', $todayOtherRoomLog->id, [
                'created_at' => '2026-05-05 08:45:00',
                'updated_at' => '2026-05-05 08:45:00',
                'occurred_at' => '2026-05-04 08:45:00',
            ]);
            $this->setTableDateAttributes('staff_action_logs', $yesterdayLog->id, [
                'created_at' => '2026-05-04 11:00:00',
                'updated_at' => '2026-05-04 11:00:00',
                'occurred_at' => '2026-05-05 11:00:00',
            ]);
            $this->setTableDateAttributes('staff_action_logs', $tomorrowLog->id, [
                'created_at' => '2026-05-06 09:15:00',
                'updated_at' => '2026-05-06 09:15:00',
                'occurred_at' => '2026-05-05 09:15:00',
            ]);

            $response = $this->actingAs($owner)->postJson(route('home.logs.clear'), [
                'scope' => 'today',
                'room_id' => $room->id,
            ]);

            $response->assertOk();
            $response->assertJsonPath('summary.deleted_records', 2);
            $response->assertJsonPath('summary.updated_records', 0);
            $response->assertJsonPath('summary.deleted_staff_logs', 2);
            $response->assertJsonPath('summary.updated_staff_logs', 0);

            $this->assertDatabaseMissing('messages', ['id' => $todayMessage->id]);
            $this->assertDatabaseMissing('messages', ['id' => $todayOtherRoomMessage->id]);
            $this->assertDatabaseHas('messages', ['id' => $yesterdayMessage->id]);
            $this->assertDatabaseHas('messages', ['id' => $tomorrowMessage->id]);

            $this->assertSame(
                2,
                StaffActionLog::where('nursery_id', $nursery->id)
                    ->where('entity_type', 'message')
                    ->count()
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_feed_date_filter_uses_created_time_not_user_selected_time(): void
    {
        [$owner, $nursery, $room, $childA, $childB] = $this->createFixtures();

        $todayMessage = Message::create([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'user_id' => $owner->id,
            'body' => 'Created today message',
            'scheduled_for' => Carbon::parse('2026-05-06 08:00:00', 'Asia/Karachi'),
        ]);
        $todayMessage->children()->sync([$childA->id]);

        $futureMessage = Message::create([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'user_id' => $owner->id,
            'body' => 'Created tomorrow message',
            'scheduled_for' => Carbon::parse('2026-05-05 10:00:00', 'Asia/Karachi'),
        ]);
        $futureMessage->children()->sync([$childB->id]);

        $todayBottle = Bottle::create([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'user_id' => $owner->id,
            'served_at' => Carbon::parse('2026-05-06 09:00:00', 'Asia/Karachi'),
            'quantity' => 5,
            'unit' => 'oz',
            'type' => 'Formula',
        ]);
        $todayBottle->children()->sync([$childA->id]);

        $pastBottle = Bottle::create([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'user_id' => $owner->id,
            'served_at' => Carbon::parse('2026-05-05 11:00:00', 'Asia/Karachi'),
            'quantity' => 4,
            'unit' => 'oz',
            'type' => 'Milk',
        ]);
        $pastBottle->children()->sync([$childB->id]);

        $this->setTableDateAttributes('messages', $todayMessage->id, [
            'created_at' => '2026-05-05 08:00:00',
            'updated_at' => '2026-05-05 08:00:00',
        ]);
        $this->setTableDateAttributes('messages', $futureMessage->id, [
            'created_at' => '2026-05-06 10:00:00',
            'updated_at' => '2026-05-06 10:00:00',
        ]);
        $this->setTableDateAttributes('bottles', $todayBottle->id, [
            'created_at' => '2026-05-05 09:00:00',
            'updated_at' => '2026-05-05 09:00:00',
        ]);
        $this->setTableDateAttributes('bottles', $pastBottle->id, [
            'created_at' => '2026-05-04 11:00:00',
            'updated_at' => '2026-05-04 11:00:00',
        ]);

        $controller = app(HomeController::class);
        $method = new \ReflectionMethod($controller, 'buildFeedItems');
        $method->setAccessible(true);

        $items = $method->invoke(
            $controller,
            $nursery->id,
            $room->id,
            '2026-05-05',
            ['message', 'bottle'],
            'Asia/Karachi'
        );

        $feedKeys = $items
            ->map(fn (array $item) => $item['type'] . ':' . $item['model']->id)
            ->values()
            ->all();

        $this->assertContains('message:' . $todayMessage->id, $feedKeys);
        $this->assertContains('bottle:' . $todayBottle->id, $feedKeys);
        $this->assertNotContains('message:' . $futureMessage->id, $feedKeys);
        $this->assertNotContains('bottle:' . $pastBottle->id, $feedKeys);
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

        $childA = Child::create([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'name' => 'Ayla',
        ]);

        $childB = Child::create([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'name' => 'Noah',
        ]);

        return [$owner, $nursery, $room, $childA, $childB];
    }

    private function setTableDateAttributes(string $table, int $id, array $attributes): void
    {
        DB::table($table)
            ->where('id', $id)
            ->update($attributes);
    }

    private function createUploadFixture(string $folder, string $filename): string
    {
        $relativePath = 'uploads/' . trim($folder, '/') . '/' . uniqid('clear_', true) . '_' . $filename;
        $fullPath = public_path($relativePath);
        $directory = dirname($fullPath);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($fullPath, 'fixture');
        $this->createdFiles[] = $relativePath;

        return $relativePath;
    }
}
