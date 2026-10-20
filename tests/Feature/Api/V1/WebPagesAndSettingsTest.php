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
            'ofsted-policies', 'ofsted-fire-drills', 'ofsted-fire-plan', 'inspection-readiness-dashboard', 'missing-documents',
            'expiring-certificates', 'evidence-folder', 'ofsted-parent-feedback', 'policy-review-dates', 'action-list',
            'checklist', 'safer-sleep-checklist', 'outing-risk-assessments',
        ] as $page) {
            $data = $this->getJson("/api/v1/web-pages/{$page}")->assertOk()->json('data');
            $this->assertNotEmpty($data['title'], $page);
            $this->assertIsArray($data['rows'], $page);
        }

        // Website links become app links, e.g. the fire drill log opens the app's fire drills.
        $rows = collect($this->getJson('/api/v1/web-pages/ofsted-fire-drills')->json('data.rows'));
        $this->assertSame(['type' => 'compliance', 'target' => 'fire-drills', 'id' => null], $rows->first()['link']);

        $this->getJson('/api/v1/web-pages/nope')->assertNotFound();
    }

    public function test_outing_pages_list_outings_with_pdfs_and_checklist_progress()
    {
        $outing = Outing::forceCreate([
            'nursery_id' => $this->nursery->id, 'title' => 'Library visit', 'outing_date' => '2026-10-20', 'status' => 'planned',
            'checklist' => ['first_aid_kit' => true],
        ]);
        $outing->children()->attach($this->child->id);

        $this->getJson('/api/v1/web-pages/outing-register')
            ->assertOk()
            ->assertJsonPath('data.rows.0.item', 'Library visit')
            ->assertJsonPath('data.rows.0.status', '1 child')
            ->assertJsonPath('data.rows.0.pdf.key', 'outing-register.pdf');

        $this->getJson('/api/v1/web-pages/outing-checklist')->assertOk()->assertJsonPath('data.rows.0.status', '1 / 7 checks');
        $this->getJson('/api/v1/web-pages/outing-cards')->assertOk()->assertJsonPath('data.rows.0.pdf.key', 'outing-card.pdf');
    }

    public function test_customize_home_saves_per_room_and_copies()
    {
        $this->getJson('/api/v1/settings/home-actions')->assertOk()->assertJsonPath('data.rooms.0.id', $this->room->id);

        $this->putJson('/api/v1/settings/home-actions', ['room_id' => $this->room->id, 'enabled' => ['sign', 'bottle']])
            ->assertOk()
            ->assertJsonPath('data.rooms.0.enabled', ['sign', 'bottle']);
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
