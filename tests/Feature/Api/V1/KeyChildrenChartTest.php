<?php

namespace Tests\Feature\Api\V1;

use App\Models\Child;
use App\Models\Room;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class KeyChildrenChartTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    private Room $green;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
        $this->green = Room::forceCreate(['nursery_id' => $this->nursery->id, 'name' => 'Green Room', 'is_visible' => true, 'capacity' => 10]);
        foreach (['Zara', 'Ben'] as $name) {
            Child::forceCreate(['nursery_id' => $this->nursery->id, 'room_id' => $this->green->id, 'name' => $name, 'parent_name' => 'P', 'parent_email' => strtolower($name) . '@example.test']);
        }
    }

    public function test_chart_lists_staff_in_order_of_rooms_with_children_in_rows()
    {
        // Amy works in Rainbow Room only, Cara in Green Room and Rainbow Room, Dan has no room.
        $this->makeStaff(['name' => 'Amy']);
        $cara = $this->makeStaff(['name' => 'Cara']);
        $cara->rooms()->attach($this->green->id);
        $this->makeUser('staff', ['name' => 'Dan', 'nursery_id' => $this->nursery->id]);
        $this->actingAsOwner();

        $rows = $this->getJson('/api/v1/staff-records/key-children')->assertOk()
            ->assertJsonPath('data.stats.total', 3)
            ->assertJsonPath('data.stats.ready', 2)
            ->json('data.rows');

        $this->assertSame(
            [['Cara', 'Green Room'], ['Amy', 'Rainbow Room'], ['Cara', 'Rainbow Room'], ['Dan', 'No room']],
            array_map(fn ($row) => [$row['staff']['name'], $row['status']], $rows),
        );
        $this->assertSame(['Ben', 'Zara'], $rows[0]['details']);
        $this->assertSame(['Ada Lovelace'], $rows[1]['details']);
        $this->assertSame([], $rows[3]['details']);

        // One room only, e.g. Green Room.
        $this->getJson("/api/v1/staff-records/key-children?room_id={$this->green->id}")->assertOk()
            ->assertJsonCount(1, 'data.rows')
            ->assertJsonPath('data.rows.0.staff.id', $cara->id)
            ->assertJsonPath('data.rows.0.status', 'Green Room');
    }

    public function test_website_chart_has_no_links_and_prints_all_rooms_or_one_room()
    {
        $staff = $this->makeStaff(['name' => 'Amy']);
        $this->actingAs($this->owner, 'web');

        $html = $this->get(route('staff.records.key-children'))->assertOk()
            ->assertSee('Key children chart')
            ->assertSee('All rooms')
            ->assertSee('1. Ada Lovelace')
            ->assertSee(route('staff.records.key-children.print'), false)
            ->getContent();
        $this->assertStringNotContainsString(route('staff.edit', $staff), $html);
        $this->assertStringNotContainsString(route('staff.profile.download', $staff), $html);

        foreach ([[], ['room_id' => $this->green->id]] as $query) {
            $pdf = $this->get(route('staff.records.key-children.print', $query))->assertOk();
            $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        }
        $this->assertStringContainsString('all-rooms', $this->get(route('staff.records.key-children.print'))->headers->get('Content-Disposition'));

        $this->actingAsOwner();
        $this->get('/api/v1/exports/key-children.pdf')->assertOk();
    }
}
