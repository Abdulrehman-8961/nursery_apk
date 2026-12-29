<?php

namespace Tests\Feature\Api\V1;

use App\Models\Outing;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class WebPagesAndSettingsTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
        $this->actingAsOwner();
    }

    public function test_every_ofsted_page_loads_with_rows_and_app_links()
    {
        foreach ([
            'ofsted-policies', 'ofsted-fire-drills', 'ofsted-fire-plan', 'inspection-readiness-dashboard', 'ofsted-todo',
            'evidence-folder', 'ofsted-parent-feedback', 'checklist', 'safer-sleep-checklist',
        ] as $page) {
            $data = $this->getJson("/api/v1/web-pages/{$page}")->assertOk()->json('data');
            $this->assertNotEmpty($data['title'], $page);
            $this->assertIsArray($data['rows'], $page);
        }

        // Website links become app links, e.g. the fire drill log opens the app's fire drills.
        $rows = collect($this->getJson('/api/v1/web-pages/ofsted-fire-drills')->json('data.rows'));
        $this->assertSame(['type' => 'compliance', 'target' => 'fire-drills', 'id' => null], $rows->first()['link']);

        // The old overview and Ofsted pages are gone.
        foreach (['nope', 'children-overview', 'stock-overview', 'missing-documents', 'action-list', 'outing-register', 'ofsted-ready-overview'] as $gone) {
            $this->getJson("/api/v1/web-pages/{$gone}")->assertNotFound();
        }
    }

    public function test_to_do_for_ofsted_lists_open_items_with_filters()
    {
        $data = $this->getJson('/api/v1/web-pages/ofsted-todo')->assertOk()->json('data');
        $this->assertSame('To-do for Ofsted', $data['title']);
        $this->assertSame(['all', 'documents', 'certificates', 'policies', 'other'], array_column($data['filters'], 'key'));
        foreach ($data['rows'] as $row) {
            $this->assertContains($row['group'], ['documents', 'certificates', 'policies', 'other']);
        }

        foreach (['safeguarding', 'health-safety', 'finance-funding-codes'] as $page) {
            $this->assertNotEmpty($this->getJson("/api/v1/web-pages/{$page}")->assertOk()->json('data.title'), $page);
        }
    }

    public function test_outings_list_opens_each_outing_with_pdfs()
    {
        $outing = Outing::forceCreate([
            'nursery_id' => $this->nursery->id, 'title' => 'Library visit', 'outing_date' => '2026-10-20', 'status' => 'planned',
            'checklist' => ['first_aid_kit' => true],
        ]);
        $outing->children()->attach($this->child->id);

        $this->getJson('/api/v1/web-pages/outings')
            ->assertOk()
            ->assertJsonPath('data.title', 'Outings')
            ->assertJsonPath('data.rows.0.item', 'Library visit')
            ->assertJsonPath('data.rows.0.status', 'Planned')
            ->assertJsonPath('data.rows.0.action', 'Open')
            ->assertJsonPath('data.rows.0.link', ['type' => 'compliance', 'target' => 'outings', 'id' => $outing->id])
            ->assertJsonPath('data.rows.0.pdfs.0.key', 'outing-register.pdf')
            ->assertJsonPath('data.rows.0.pdfs.1.key', 'outing-card.pdf')
            ->assertJsonPath('data.rows.0.delete.resource', 'outings');
        $detail = $this->getJson('/api/v1/web-pages/outings')->json('data.rows.0.detail');
        $this->assertStringContainsString('Children: 1', $detail);
        $this->assertStringContainsString('Checklist: 1/7', $detail);
    }

    public function test_app_search_finds_children()
    {
        $this->getJson('/api/v1/search?q=' . urlencode(substr($this->child->name, 0, 4)))
            ->assertOk()
            ->assertJsonPath('data.groups.0.key', 'children')
            ->assertJsonPath('data.groups.0.items.0.kind', 'child');
    }

    public function test_customize_home_saves_per_room_and_copies()
    {
        // "All rooms" (id 0) comes first, then each room.
        $this->getJson('/api/v1/settings/home-actions')->assertOk()
            ->assertJsonPath('data.rooms.0.id', 0)
            ->assertJsonPath('data.rooms.0.name', 'All rooms')
            ->assertJsonPath('data.rooms.1.id', $this->room->id);

        $this->putJson('/api/v1/settings/home-actions', ['room_id' => $this->room->id, 'enabled' => ['sign', 'bottle']])
            ->assertOk()
            ->assertJsonPath('data.rooms.1.enabled', ['sign', 'bottle']);

        // Switching everything off is kept, not treated as "show all".
        $this->putJson('/api/v1/settings/home-actions', ['room_id' => 0, 'enabled' => []])
            ->assertOk()
            ->assertJsonPath('data.rooms.0.enabled', [])
            ->assertJsonPath('data.rooms.1.enabled', ['sign', 'bottle']);
    }

    public function test_customize_labels_plain_and_message_kinds()
    {
        $this->getJson("/api/v1/settings/labels?room_id={$this->room->id}&action=bottle")
            ->assertOk()
            ->assertJsonPath('data.kind', 'plain')
            ->assertJsonPath('data.labels.0.title', 'Milk');

        $this->putJson('/api/v1/settings/labels', [
            'room_id' => $this->room->id, 'action' => 'bottle', 'title' => 'Drinks',
            'labels' => [['title' => 'Oat milk'], ['title' => 'Water']],
        ])->assertOk()->assertJsonPath('data.title', 'Drinks')->assertJsonPath('data.labels.0.title', 'Oat milk');

        $this->putJson('/api/v1/settings/labels', [
            'room_id' => $this->room->id, 'action' => 'solid',
            'labels' => [['title' => 'Pasta', 'message' => '<name> ate pasta']],
        ])->assertOk()->assertJsonPath('data.kind', 'message')->assertJsonPath('data.labels.0.message', '<name> ate pasta');
    }

    public function test_print_pack_tables_and_pdf_and_billing()
    {
        $this->getJson('/api/v1/settings/print-pack?include[]=child_details&include[]=emergency_contacts')
            ->assertOk()
            ->assertJsonCount(2, 'data.sections')
            ->assertJsonPath('data.sections.0.rows.0.0', 'Ada Lovelace');

        $this->get('/api/v1/settings/print-pack/pdf', ['Accept' => 'application/json'])
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->getJson('/api/v1/settings/billing')->assertOk()->assertJsonStructure(['data' => ['active', 'payments', 'checkout_url']]);
    }
}
