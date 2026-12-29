<?php

namespace Tests\Feature\Api\V1;

use App\Jobs\SendChildSignNotificationJob;
use App\Models\Bottle;
use App\Models\Child;
use App\Models\Nursery;
use App\Models\Photo;
use App\Models\Room;
use App\Models\Sleep;
use App\Models\StaffActionLog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class LogTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    private array $uploadedPaths = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
        $this->actingAsOwner();
    }

    protected function tearDown(): void
    {
        foreach ($this->uploadedPaths as $path) {
            @unlink((string) \App\Support\Uploads::path($path));
        }
        parent::tearDown();
    }

    public function test_modules_endpoint_lists_field_definitions()
    {
        $response = $this->getJson('/api/v1/logs/modules')->assertOk();

        $bottles = collect($response->json('data.items'))->firstWhere('key', 'bottles');
        $this->assertSame('bottle', $bottles['entity_type']);
        $this->assertTrue($bottles['supports_images']);
        $this->assertContains('type', array_column($bottles['fields'], 'key'));
        $this->assertCount(33, $response->json('data.items'));
    }

    public function test_store_bottle_runs_web_logic_and_maps_fields()
    {
        $response = $this->postJson('/api/v1/logs/bottles', [
            'child_ids' => [$this->child->id],
            'room_id' => $this->room->id,
            'date' => '2026-10-13',
            'time' => '09:30',
            'type' => 'formula',
            'quantity' => '120',
            'unit' => 'ml',
            'note' => 'Finished it all',
            'extra_note' => 'Burped twice',
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.module', 'bottles')
            ->assertJsonPath('data.values.type', 'formula')
            ->assertJsonPath('data.values.time', '09:30')
            ->assertJsonPath('data.values.child_ids', [$this->child->id])
            ->assertJsonPath('data.values.extra_note', 'Burped twice');

        $bottle = Bottle::findOrFail($response->json('data.id'));
        $this->assertSame('Finished it all', $bottle->note);
        $this->assertSame('Burped twice', $bottle->extra_note);

        // Same staff action log entity type as the website (previously "bottles" from /api/mobile).
        $this->assertTrue(StaffActionLog::where('entity_type', 'bottle')->where('entity_id', $bottle->id)->exists());
    }

    public function test_sign_out_dispatches_parent_notification_like_the_web()
    {
        Bus::fake([SendChildSignNotificationJob::class]);

        // Only a signed-in child can be signed out.
        $this->postJson('/api/v1/logs/attendance', [
            'child_ids' => [$this->child->id],
            'time' => now()->subMinute()->format('H:i'),
            'type' => 'sign_in',
        ])->assertCreated();

        $this->postJson('/api/v1/logs/attendance', [
            'child_ids' => [$this->child->id],
            'type' => 'sign_out',
        ])->assertCreated()->assertJsonPath('data.values.type', 'sign_out');

        Bus::assertDispatched(SendChildSignNotificationJob::class);
    }

    public function test_photo_upload_is_stored_and_returned_with_url()
    {
        $response = $this->post('/api/v1/logs/photos', [
            'child_ids' => [$this->child->id],
            'title' => 'Painting',
            'portfolio' => 'true',
            'images' => [UploadedFile::fake()->image('painting.jpg', 40, 40)],
        ], ['Accept' => 'application/json'])->assertCreated();

        $photo = Photo::findOrFail($response->json('data.id'));
        $this->uploadedPaths = $photo->image_paths;

        $this->assertCount(1, $photo->image_paths);
        $this->assertTrue($photo->add_to_portfolio);
        $this->assertFileExists((string) \App\Support\Uploads::path($photo->image_paths[0]));
        $this->assertStringContainsString('/files/photo-images/', $response->json('data.images.0.url'));
    }

    public function test_validation_errors_use_api_field_names()
    {
        $this->postJson('/api/v1/logs/bottles', ['type' => 'formula'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['child_ids']]);

        $this->postJson('/api/v1/logs/attendance', ['child_ids' => [$this->child->id], 'type' => 'wrong'])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['type']]);
    }

    public function test_children_from_another_nursery_are_rejected()
    {
        $otherOwner = $this->makeUser('nursery');
        $otherNursery = Nursery::forceCreate(['user_id' => $otherOwner->id, 'name' => 'Other']);
        $otherRoom = Room::forceCreate(['nursery_id' => $otherNursery->id, 'name' => 'Other room', 'is_visible' => true]);
        $otherChild = Child::forceCreate(['nursery_id' => $otherNursery->id, 'room_id' => $otherRoom->id, 'name' => 'Not yours']);

        $this->postJson('/api/v1/logs/bottles', ['child_ids' => [$otherChild->id]])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['child_ids.0']]);
    }

    public function test_index_filters_by_date_and_paginates()
    {
        foreach (['2026-10-12', '2026-10-13', '2026-10-13'] as $date) {
            $this->postJson('/api/v1/logs/diapers', [
                'child_ids' => [$this->child->id],
                'date' => $date,
                'time' => '10:00',
                'type' => 'wet',
            ])->assertCreated();
        }

        $this->getJson('/api/v1/logs/diapers?date=2026-10-13&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.pagination.last_page', 2)
            ->assertJsonPath('data.module.key', 'diapers');
    }

    public function test_update_and_delete_go_through_web_controller()
    {
        $id = $this->postJson('/api/v1/logs/bottles', [
            'child_ids' => [$this->child->id],
            'type' => 'formula',
            'quantity' => '100',
        ])->json('data.id');

        $this->putJson("/api/v1/logs/bottles/{$id}", [
            'child_ids' => [$this->child->id],
            'type' => 'water',
            'quantity' => '50',
        ])->assertOk()->assertJsonPath('data.values.type', 'water');

        $this->deleteJson("/api/v1/logs/bottles/{$id}")->assertOk();
        $this->assertDatabaseMissing('bottles', ['id' => $id]);
        $this->getJson("/api/v1/logs/bottles/{$id}")->assertNotFound()->assertJsonPath('message', 'Resource not found.');
    }

    public function test_stop_sleep_closes_active_sleep()
    {
        $today = now('Europe/London')->toDateString();
        $sleepId = $this->postJson('/api/v1/logs/sleeps', [
            'child_ids' => [$this->child->id],
            'date' => $today,
            'start_time' => '00:01',
        ])->assertCreated()->json('data.id');

        $this->assertNull(Sleep::findOrFail($sleepId)->end_time);

        $this->postJson('/api/v1/logs/sleeps/stop', ['child_ids' => [$this->child->id], 'date' => $today])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotNull(Sleep::whereHas('children', fn ($q) => $q->where('children.id', $this->child->id))->latest('id')->first()->end_time);
    }

    public function test_messages_module_is_available()
    {
        $this->postJson('/api/v1/logs/messages', [
            'child_ids' => [$this->child->id],
            'body' => 'Please bring spare clothes tomorrow.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.values.body', 'Please bring spare clothes tomorrow.');
    }
}
