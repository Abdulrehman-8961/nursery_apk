<?php

namespace Tests\Feature\Api\V1;

use App\Models\PhotoPdfHistory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class PhotoPdfAndShareTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
        $this->actingAsOwner();
    }

    public function test_photo_pdf_drafts_generate_download_and_delete()
    {
        $this->postJson('/api/v1/photo-pdfs/generate')->assertStatus(422)->assertJsonValidationErrors('photo_pdf');
        $this->postJson('/api/v1/photo-pdfs/drafts', ['photo_name' => 'Ada 2', 'photo_image' => UploadedFile::fake()->image('a.jpg')])
            ->assertStatus(422)
            ->assertJsonValidationErrors('photo_name');

        $this->postJson('/api/v1/photo-pdfs/drafts', ['photo_name' => 'Ada Lovelace', 'photo_image' => UploadedFile::fake()->image('a.jpg', 300, 300)])
            ->assertCreated()
            ->assertJsonPath('data.drafts.0.name', 'Ada Lovelace');

        $historyId = $this->postJson('/api/v1/photo-pdfs/generate')
            ->assertCreated()
            ->assertJsonCount(0, 'data.drafts')
            ->json('data.history_id');
        $this->assertNotNull($historyId);

        $this->get("/api/v1/photo-pdfs/history/{$historyId}/download", ['Accept' => 'application/json'])->assertOk();

        $this->deleteJson("/api/v1/photo-pdfs/history/{$historyId}")->assertOk();
        $this->assertNull(PhotoPdfHistory::find($historyId));
    }

    public function test_schedule_share_link_needs_a_saved_day()
    {
        $this->postJson('/api/v1/schedule/daily/share', ['date' => '2026-10-20'])->assertStatus(422);

        $this->postJson('/api/v1/schedule/daily/slots', [
            'date' => '2026-10-20', 'start_time' => '09:00', 'end_time' => '10:00', 'title' => 'Circle time',
        ])->assertCreated();

        $url = $this->postJson('/api/v1/schedule/daily/share', ['date' => '2026-10-20'])->assertOk()->json('data.url');
        $this->assertStringContainsString('/schedule/share/', $url);
        // The same day keeps the same link.
        $this->assertSame($url, $this->postJson('/api/v1/schedule/daily/share', ['date' => '2026-10-20'])->json('data.url'));
    }
}
