<?php

namespace Tests\Feature;

use App\Models\Nursery;
use App\Models\PhotoPdfDraft;
use App\Models\PhotoPdfHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PhotoPdfFeatureTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_add_photo_draft_from_photos_page(): void
    {
        [$owner, $nursery] = $this->createFixtures();
        $cleanupPaths = [];

        try {
            $pageResponse = $this->actingAs($owner)->get(route('photo-pdfs.index'));
            $pageResponse->assertOk();
            $pageResponse->assertSee('Weekly Child Photo');

            $response = $this->actingAs($owner)->post(route('photo-pdfs.drafts.store'), [
                'photo_name' => 'Ayla',
                'photo_image' => UploadedFile::fake()->image('ayla.jpg'),
            ]);

            $response->assertRedirect(route('photo-pdfs.index'));

            $draft = PhotoPdfDraft::query()
                ->where('nursery_id', $nursery->id)
                ->where('user_id', $owner->id)
                ->first();

            $this->assertNotNull($draft);
            $this->assertSame('Ayla', $draft->name);
            $this->assertTrue(is_file((string) \App\Support\Uploads::path($draft->image_path)));

            $cleanupPaths[] = $draft->image_path;
        } finally {
            $this->cleanupPaths($cleanupPaths);
        }
    }

    public function test_photo_name_may_not_exceed_twenty_letters(): void
    {
        [$owner, $nursery] = $this->createFixtures();

        $response = $this->from(route('photo-pdfs.index'))
            ->actingAs($owner)
            ->post(route('photo-pdfs.drafts.store'), [
                'photo_name' => 'abcdefghijklmnopqrstu',
                'photo_image' => UploadedFile::fake()->image('too-long.jpg'),
            ]);

        $response->assertRedirect(route('photo-pdfs.index'));
        $response->assertSessionHasErrors('photo_name');
        $this->assertSame(0, PhotoPdfDraft::query()
            ->where('nursery_id', $nursery->id)
            ->where('user_id', $owner->id)
            ->count());
    }

    public function test_generating_photo_pdf_saves_history_and_clears_current_drafts(): void
    {
        [$owner, $nursery] = $this->createFixtures();
        $cleanupPaths = [];

        try {
            $this->actingAs($owner)->post(route('photo-pdfs.drafts.store'), [
                'photo_name' => 'Ayla',
                'photo_image' => $this->createDistinctUpload('ayla.jpg', 1),
            ])->assertRedirect(route('photo-pdfs.index'));

            $this->actingAs($owner)->post(route('photo-pdfs.drafts.store'), [
                'photo_name' => 'Hassan',
                'photo_image' => $this->createDistinctUpload('hassan.jpg', 2),
            ])->assertRedirect(route('photo-pdfs.index'));

            $response = $this->actingAs($owner)->post(route('photo-pdfs.generate'));

            $response->assertRedirect(route('photo-pdfs.index'));
            $response->assertSessionHas('status', 'PDF created and saved to history.');

            $history = PhotoPdfHistory::query()
                ->where('nursery_id', $nursery->id)
                ->latest()
                ->first();

            $this->assertNotNull($history);
            $this->assertSame(2, $history->item_count);
            $this->assertTrue(is_file((string) \App\Support\Uploads::path($history->pdf_path)));
            $this->assertGreaterThanOrEqual(2, $this->countEmbeddedImages(\App\Support\Uploads::path($history->pdf_path)));

            $this->assertSame(0, PhotoPdfDraft::query()
                ->where('nursery_id', $nursery->id)
                ->where('user_id', $owner->id)
                ->count());

            $cleanupPaths[] = $history->pdf_path;

            $downloadResponse = $this->actingAs($owner)
                ->get(route('photo-pdfs.history.download', $history));

            $downloadResponse->assertOk();
        } finally {
            $this->cleanupPaths($cleanupPaths);
        }
    }

    public function test_generated_pdf_embeds_all_uploaded_images_on_the_page(): void
    {
        [$owner, $nursery] = $this->createFixtures();
        $cleanupPaths = [];

        try {
            $names = ['Ayla', 'Hassan', 'Huzaifa', 'Maryam', 'Noor', 'Zoya'];
            foreach ($names as $index => $name) {
                $this->actingAs($owner)->post(route('photo-pdfs.drafts.store'), [
                    'photo_name' => $name,
                    'photo_image' => $this->createDistinctUpload(strtolower($name) . '.jpg', $index + 1),
                ])->assertRedirect(route('photo-pdfs.index'));
            }

            $response = $this->actingAs($owner)->post(route('photo-pdfs.generate'));
            $response->assertRedirect(route('photo-pdfs.index'));

            $history = PhotoPdfHistory::query()
                ->where('nursery_id', $nursery->id)
                ->latest()
                ->first();

            $this->assertNotNull($history);
            $this->assertSame(6, $history->item_count);
            $this->assertSame(6, $this->countEmbeddedImages(\App\Support\Uploads::path($history->pdf_path)));

            $this->assertSame(0, PhotoPdfDraft::query()
                ->where('nursery_id', $nursery->id)
                ->where('user_id', $owner->id)
                ->count());

            $cleanupPaths[] = $history->pdf_path;
        } finally {
            $this->cleanupPaths($cleanupPaths);
        }
    }

    public function test_photos_page_paginates_drafts_and_history_by_six_items(): void
    {
        [$owner, $nursery] = $this->createFixtures();

        PhotoPdfDraft::query()->insert([
            [
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'name' => 'Photo One',
                'image_path' => 'uploads/photo-pdf-drafts/one.jpg',
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'name' => 'Photo Two',
                'image_path' => 'uploads/photo-pdf-drafts/two.jpg',
                'sort_order' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'name' => 'Photo Three',
                'image_path' => 'uploads/photo-pdf-drafts/three.jpg',
                'sort_order' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'name' => 'Photo Four',
                'image_path' => 'uploads/photo-pdf-drafts/four.jpg',
                'sort_order' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'name' => 'Photo Five',
                'image_path' => 'uploads/photo-pdf-drafts/five.jpg',
                'sort_order' => 5,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'name' => 'Photo Six',
                'image_path' => 'uploads/photo-pdf-drafts/six.jpg',
                'sort_order' => 6,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'name' => 'Photo Seven',
                'image_path' => 'uploads/photo-pdf-drafts/seven.jpg',
                'sort_order' => 7,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        foreach (range(1, 7) as $index) {
            PhotoPdfHistory::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'file_name' => 'history-' . $index . '.pdf',
                'pdf_path' => 'uploads/photo-pdf-history/' . $index . '.pdf',
                'item_count' => $index,
            ]);
        }

        $firstPageResponse = $this->actingAs($owner)->get(route('photo-pdfs.index'));
        $firstPageResponse->assertOk();
        $firstPageResponse->assertSee('Photo Six');
        $firstPageResponse->assertDontSee('Photo Seven');
        $firstPageResponse->assertSee('history-7.pdf');
        $firstPageResponse->assertDontSee('history-1.pdf');

        $secondPageResponse = $this->actingAs($owner)->get(route('photo-pdfs.index', [
            'drafts_page' => 2,
            'history_page' => 2,
        ]));
        $secondPageResponse->assertOk();
        $secondPageResponse->assertSee('Photo Seven');
        $secondPageResponse->assertDontSee('Photo Six');
        $secondPageResponse->assertSee('history-1.pdf');
        $secondPageResponse->assertDontSee('history-7.pdf');
    }

    public function test_user_can_delete_saved_pdf_history_item(): void
    {
        [$owner, $nursery] = $this->createFixtures();
        $cleanupPaths = [];

        try {
            $pdfPath = 'uploads/photo-pdf-history/test-delete.pdf';
            $fullPath = public_path($pdfPath);
            $directory = dirname($fullPath);

            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            file_put_contents($fullPath, 'fake-pdf');

            $history = PhotoPdfHistory::create([
                'nursery_id' => $nursery->id,
                'user_id' => $owner->id,
                'file_name' => 'test-delete.pdf',
                'pdf_path' => $pdfPath,
                'item_count' => 3,
            ]);

            $response = $this->actingAs($owner)->delete(route('photo-pdfs.history.destroy', $history));

            $response->assertRedirect(route('photo-pdfs.index'));
            $response->assertSessionHas('status', 'PDF deleted.');
            $this->assertDatabaseMissing('photo_pdf_histories', [
                'id' => $history->id,
            ]);
            $this->assertFalse(is_file($fullPath));
        } finally {
            $this->cleanupPaths($cleanupPaths);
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

        return [$owner, $nursery];
    }

    private function cleanupPaths(array $paths): void
    {
        foreach (array_unique(array_filter($paths)) as $path) {
            $fullPath = \App\Support\Uploads::path($path);
            if ($fullPath) {
                @unlink($fullPath);
            }
        }
    }

    private function countEmbeddedImages(string $pdfPath): int
    {
        clearstatcache(true, $pdfPath);
        $contents = @file_get_contents($pdfPath);
        if ($contents === false) {
            return 0;
        }

        return preg_match_all('/\/Subtype \/Image/', $contents) ?: 0;
    }

    private function createDistinctUpload(string $fileName, int $seed): UploadedFile
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'photo_pdf_');
        if ($tempPath === false) {
            throw new \RuntimeException('Could not create a temporary file for the test image.');
        }

        $jpgPath = $tempPath . '.jpg';
        rename($tempPath, $jpgPath);

        $image = imagecreatetruecolor(1600, 1000);
        $background = imagecolorallocate($image, ($seed * 37) % 255, ($seed * 73) % 255, ($seed * 109) % 255);
        imagefilledrectangle($image, 0, 0, 1600, 1000, $background);

        $accent = imagecolorallocate($image, 255, 255, 255);
        imagestring($image, 5, 70, 70, strtoupper(pathinfo($fileName, PATHINFO_FILENAME)), $accent);
        imagejpeg($image, $jpgPath, 90);
        imagedestroy($image);

        return new UploadedFile($jpgPath, $fileName, 'image/jpeg', null, true);
    }
}
