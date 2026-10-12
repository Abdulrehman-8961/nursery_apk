<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\StaffActionLog;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ChildTodayLogsDownloadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_child_edit_page_shows_today_logs_print_button(): void
    {
        [$owner, $child] = $this->createNurseryChild();

        $response = $this->actingAs($owner)->get(route('children.edit', $child));

        $response->assertOk();
        $response->assertSee(route('children.logs.today.download', $child), false);
        $response->assertSee('Print logs', false);
    }

    public function test_children_index_action_menu_shows_today_logs_print_button(): void
    {
        [$owner, $child] = $this->createNurseryChild();

        $response = $this->actingAs($owner)->get(route('children.index'));

        $response->assertOk();
        $response->assertSee(route('children.logs.today.download', $child), false);
        $response->assertSee('Print logs', false);
    }

    public function test_user_can_download_child_today_logs_as_pdf(): void
    {
        [$owner, $child, $room] = $this->createNurseryChild();

        StaffActionLog::create([
            'nursery_id' => $child->nursery_id,
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'action' => 'created',
            'entity_type' => 'message',
            'entity_id' => 123,
            'child_ids' => [$child->id],
            'occurred_at' => now(),
            'meta' => [
                'body' => 'Had a lovely morning.',
                '_v' => 1,
            ],
        ]);

        $response = $this->actingAs($owner)->get(route('children.logs.today.download', $child));

        $response->assertOk();
        $this->assertStringStartsWith('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('mina-daily-log-', (string) $response->headers->get('content-disposition'));

        $content = $response->getContent();

        $this->assertStringStartsWith('%PDF', $content);
    }

    private function createNurseryChild(): array
    {
        $owner = User::factory()->create([
            'role' => 'nursery',
            'email_verified_at' => now(),
        ]);

        $nursery = Nursery::create([
            'user_id' => $owner->id,
            'name' => 'Little Sprouts',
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
            'name' => 'Mina',
        ]);

        return [$owner, $child, $room];
    }
}
