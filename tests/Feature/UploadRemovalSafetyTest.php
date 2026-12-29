<?php

namespace Tests\Feature;

use App\Models\Diaper;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** S1: editing a log may only remove that log's own images, never any other file. */
class UploadRemovalSafetyTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    private string $folder;
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
        $this->folder = 'uploads/s1-test-' . uniqid();
        File::makeDirectory(public_path($this->folder), 0755, true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path($this->folder));
        foreach ($this->files as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function file(string $relative): string
    {
        $full = public_path($relative);
        file_put_contents($full, 'x');
        $this->files[] = $full;

        return $relative;
    }

    private function diaper(array $imagePaths): Diaper
    {
        $diaper = Diaper::create([
            'nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'user_id' => $this->owner->id,
            'changed_at' => now(), 'type' => 'wet', 'image_paths' => $imagePaths,
        ]);
        $diaper->children()->attach($this->child->id);

        return $diaper;
    }

    public function test_paths_the_record_does_not_have_are_never_deleted(): void
    {
        $own = $this->file("{$this->folder}/own.jpg");
        $kept = $this->file("{$this->folder}/kept.jpg");
        $otherNursery = $this->file("{$this->folder}/other-nursery.jpg");
        $outside = $this->file('s1-canary-' . uniqid() . '.txt');
        $diaper = $this->diaper([$own, $kept]);
        $staff = $this->makeStaff();

        $this->actingAs($staff)->put(route('diapers.update', $diaper), [
            'diaper_children' => [$this->child->id],
            'remove_diaper_images' => [
                $own,
                $otherNursery,
                $outside,
                '../.env',
                '../' . $outside,
                public_path($outside),
            ],
        ])->assertSessionHasNoErrors();

        $this->assertFileDoesNotExist(public_path($own));
        $this->assertFileExists(public_path($kept));
        $this->assertFileExists(public_path($otherNursery));
        $this->assertFileExists(public_path($outside));
        $this->assertFileExists(base_path('.env'));
        $this->assertSame([$kept], $diaper->fresh()->image_paths);
    }

    public function test_the_website_form_and_the_app_both_remove_the_records_image(): void
    {
        // The website edit form sends the image URL with ".../public/uploads/" stripped.
        $web = $this->file("{$this->folder}/web.jpg");
        $diaper = $this->diaper([$web]);
        $this->actingAs($this->owner)->put(route('diapers.update', $diaper), [
            'diaper_children' => [$this->child->id],
            'remove_diaper_images' => [substr($web, strlen('uploads/'))],
        ])->assertSessionHasNoErrors();
        $this->assertFileDoesNotExist(public_path($web));
        $this->assertSame([], $diaper->fresh()->image_paths);

        // The app sends the stored path back.
        $app = $this->file("{$this->folder}/app.jpg");
        $diaper = $this->diaper([$app]);
        Sanctum::actingAs($this->owner);
        $this->putJson("/api/v1/logs/diapers/{$diaper->id}", [
            'child_ids' => [$this->child->id],
            'remove_images' => [$app, '../.env'],
        ])->assertOk();
        $this->assertFileDoesNotExist(public_path($app));
        $this->assertSame([], $diaper->fresh()->image_paths);
        $this->assertFileExists(base_path('.env'));
    }
}
