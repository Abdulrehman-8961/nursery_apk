<?php

namespace Tests\Feature;

use App\Models\IncidentReport;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** Photos whose file is gone show "Photo unavailable" on the nursery's pages (partials/photo_guard). */
class MissingPhotoTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    public function test_incident_page_handles_an_attachment_that_cannot_be_loaded(): void
    {
        $this->createNursery();
        $incident = IncidentReport::create([
            'nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'user_id' => $this->owner->id,
            'title' => 'Bump', 'image_paths' => ['uploads/incident-images/gone.png'],
        ]);
        $incident->children()->attach($this->child->id);

        $html = $this->actingAs($this->owner)->get(route('incident-reports.show', $incident))
            ->assertOk()
            ->assertSee('data-lightbox="incident-attachments"', false)
            ->assertSee('Photo unavailable')
            ->getContent();

        // The guard must be listening before the first photo can fail.
        $this->assertLessThan(strpos($html, '<body'), strpos($html, 'data-photo-guard'));
    }
}
