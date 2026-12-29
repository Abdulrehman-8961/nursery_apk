<?php

namespace Tests\Feature;

use App\Models\Diaper;
use App\Support\Uploads;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** S2/S3: uploads live outside the web root and open only through signed links. */
class PrivateUploadsTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    private array $cleanup = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
    }

    protected function tearDown(): void
    {
        foreach ($this->cleanup as $path) {
            is_dir($path) ? File::deleteDirectory($path) : @unlink($path);
        }
        parent::tearDown();
    }

    private function storedDiaperPath(): string
    {
        $this->actingAs($this->owner)->post(route('diapers.store'), [
            'diaper_children' => [$this->child->id],
            'diaper_images' => [UploadedFile::fake()->image('nappy.jpg', 20, 20)],
        ], ['Accept' => 'application/json'])->assertSuccessful();

        $path = Diaper::where('nursery_id', $this->nursery->id)->latest('id')->firstOrFail()->image_paths[0];
        $this->cleanup[] = Uploads::path($path);

        return $path;
    }

    public function test_new_uploads_are_saved_privately_under_a_random_name(): void
    {
        $path = $this->storedDiaperPath();

        $this->assertMatchesRegularExpression('#^uploads/diaper-images/[A-Za-z0-9]{40}\.jpg$#', $path);
        $this->assertFileExists(storage_path('app/private/' . $path));
        $this->assertFileDoesNotExist(public_path($path));
    }

    public function test_files_open_only_through_a_valid_signed_link(): void
    {
        $path = $this->storedDiaperPath();
        $url = Uploads::url($path);
        $this->assertStringContainsString('/files/diaper-images/', $url);
        $this->assertStringContainsString('signature=', $url);

        // No login needed for a valid link (the app loads photos this way)...
        auth()->logout();
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        // ...but the plain address, a changed path or an expired link is refused.
        $this->get('/files/' . substr($path, strlen('uploads/')))->assertForbidden();
        $this->get(str_replace('diaper-images', 'child-photos', $url))->assertForbidden();
        $this->travel(13)->hours();
        $this->get($url)->assertForbidden();
    }

    public function test_pages_and_the_app_hand_out_signed_links_not_public_paths(): void
    {
        $path = $this->storedDiaperPath();
        $file = substr($path, strlen('uploads/'));

        $html = $this->actingAs($this->owner)->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('/files/' . $file . '?expires=', $html);
        $this->assertStringNotContainsString('public/' . $path, $html);

        Sanctum::actingAs($this->owner);
        $diaper = Diaper::where('nursery_id', $this->nursery->id)->latest('id')->first();
        $url = $this->getJson("/api/v1/logs/diapers/{$diaper->id}")->assertOk()->json('data.images.0.url');
        $this->assertStringContainsString('/files/' . $file . '?expires=', $url);
    }

    public function test_svg_and_script_files_are_not_accepted_as_photos(): void
    {
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->actingAs($this->owner)->postJson(route('diapers.store'), [
            'diaper_children' => [$this->child->id],
            'diaper_images' => [$svg],
        ])->assertStatus(422);

        // The saved extension comes from the content, never from the name the device sent.
        $png = UploadedFile::fake()->image('a.png');
        $disguised = new UploadedFile($png->getPathname(), 'evil.php', 'image/png', null, true);
        $this->assertSame('png', Uploads::extensionFor($disguised));
        $text = UploadedFile::fake()->createWithContent('page.html', '<html><script>alert(1)</script></html>');
        $this->assertNotContains(Uploads::extensionFor($text), ['html', 'htm', 'php']);
    }

    public function test_old_public_files_still_open_and_the_command_moves_them(): void
    {
        $relative = 'uploads/s2-legacy-' . uniqid() . '/old.jpg';
        File::ensureDirectoryExists(dirname(public_path($relative)));
        $image = UploadedFile::fake()->image('old.jpg');
        File::copy($image->getPathname(), public_path($relative));
        $this->cleanup[] = dirname(public_path($relative));
        $this->cleanup[] = dirname(storage_path('app/private/' . $relative));

        $this->get(Uploads::url($relative))->assertOk();

        $this->artisan('uploads:move-private')->assertSuccessful();
        $this->assertFileDoesNotExist(public_path($relative));
        $this->assertFileExists(storage_path('app/private/' . $relative));
        $this->get(Uploads::url($relative))->assertOk();
        $this->assertNull(Uploads::path('uploads/../.env'));
    }
}
