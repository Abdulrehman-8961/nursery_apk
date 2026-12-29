<?php

namespace Tests\Feature;

use App\Models\ChildRequiredItem;
use App\Models\ChildRequiredItemFile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class ChildRequiredFileViewTest extends TestCase
{
    use DatabaseTransactions, CreatesNursery;

    private ChildRequiredItemFile $file;
    private string $relativePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();

        $this->relativePath = 'uploads/child-required-files/test_' . uniqid() . '.pdf';
        @mkdir(dirname(public_path($this->relativePath)), 0755, true);
        file_put_contents(public_path($this->relativePath), "%PDF-1.4\n%%EOF\n");

        $item = ChildRequiredItem::create(['child_id' => $this->child->id, 'name' => 'Birth certificate', 'is_primary' => true]);
        $this->file = ChildRequiredItemFile::create([
            'child_required_item_id' => $item->id,
            'file_path' => $this->relativePath,
            'original_name' => 'birth certificate.pdf',
        ]);
    }

    protected function tearDown(): void
    {
        @unlink(public_path($this->relativePath));
        parent::tearDown();
    }

    public function test_the_file_opens_on_screen_and_downloads_separately()
    {
        $this->actingAs($this->owner, 'web');

        $this->view('children.partials.required_file_box', ['file' => $this->file])
            ->assertSee(route('children.required-files.open', $this->file), false)
            ->assertSee(route('children.required-files.download', $this->file), false)
            ->assertSee('View')->assertSee('Download');

        $open = $this->get(route('children.required-files.open', $this->file))->assertOk();
        $this->assertStringStartsWith('inline;', $open->headers->get('Content-Disposition'));
        $this->assertSame('application/pdf', $open->headers->get('Content-Type'));

        $download = $this->get(route('children.required-files.download', $this->file))->assertOk();
        $this->assertStringStartsWith('attachment;', $download->headers->get('Content-Disposition'));
    }

    public function test_the_app_edit_form_lists_uploaded_files_and_keeps_them_on_save()
    {
        $other = ChildRequiredItem::create(['child_id' => $this->child->id, 'name' => 'Red book', 'is_primary' => false]);
        $otherFile = ChildRequiredItemFile::create(['child_required_item_id' => $other->id, 'file_path' => $this->relativePath, 'original_name' => 'red book.pdf']);
        $this->actingAsOwner();

        $schema = $this->getJson('/api/v1/children/form?id=' . $this->child->id)->assertOk()->json('data');
        $this->assertSame([['id' => $this->file->id, 'name' => 'birth certificate.pdf', 'url' => null]], $schema['values']['required_primary_files']);
        $this->assertSame('Red book', $schema['values']['required_items'][0]['name']);
        $this->assertSame($otherFile->id, $schema['values']['required_items'][0]['stored_files'][0]['id']);
        $types = array_column($schema['fields'], 'type', 'key');
        $this->assertSame('stored_files', $types['required_primary_files']);

        // The app sends the rows back without stored_files: nothing uploaded is lost.
        $this->putJson('/api/v1/children/' . $this->child->id, [
            'required_items' => [['id' => $other->id, 'name' => 'Red book']],
        ])->assertOk();
        $this->assertDatabaseHas('child_required_item_files', ['id' => $otherFile->id]);
        $this->assertDatabaseHas('child_required_item_files', ['id' => $this->file->id]);

        $this->getJson('/api/v1/children/' . $this->child->id)->assertOk()
            ->assertJsonPath('data.required_items.0.files.0.id', $this->file->id);
    }

    public function test_collection_is_hidden_in_the_app_form_but_its_data_is_kept()
    {
        $this->child->forceFill(['collection_name' => 'Grandma', 'collection_phone' => '0700'])->save();
        $this->actingAsOwner();

        $keys = array_column($this->getJson('/api/v1/children/form?id=' . $this->child->id)->assertOk()->json('data.fields'), 'key');
        $this->assertNotContains('_section_collection_details', $keys);
        $this->assertNotContains('collection_name', $keys);

        $this->putJson('/api/v1/children/' . $this->child->id, ['medical_notes' => 'Updated'])->assertOk();
        $this->assertSame('Grandma', $this->child->fresh()->collection_name);
        $this->assertSame('0700', $this->child->fresh()->collection_phone);
    }

    public function test_about_the_child_prints_on_the_website_and_in_the_app()
    {
        $this->child->forceFill([
            'about_child_details' => ['funding_code' => 'FC-77'],
            'getting_to_know' => ['sleep_routine' => ['nap_times' => '12:30'], 'childcare_history' => ['attended_before' => 'yes']],
        ])->save();

        $this->actingAs($this->owner, 'web');
        $web = $this->get(route('children.about.download', $this->child))->assertOk();
        $this->assertSame('application/pdf', $web->headers->get('Content-Type'));
        $this->assertStringContainsString('about-the-child.pdf', $web->headers->get('Content-Disposition'));

        $html = view('pdf.child_about', [
            'nursery' => $this->nursery, 'child' => $this->child->fresh('room'),
            'sections' => \App\Support\Api\ChildProfileForm::gettingToKnowSections(), 'generatedAt' => now(),
        ])->render();
        foreach (['FC-77', '12:30', 'Sleep Routine', 'Has your child attended childcare before?', 'Yes'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $this->actingAsOwner();
        $app = $this->get('/api/v1/exports/child-about.pdf/' . $this->child->id)->assertOk();
        $this->assertSame('application/pdf', $app->headers->get('Content-Type'));

        $otherOwner = $this->makeUser('nursery');
        \App\Models\Nursery::forceCreate(['user_id' => $otherOwner->id, 'name' => 'Other', 'billing_enabled' => false, 'opening_days' => [], 'opening_times' => []]);
        $this->actingAs($otherOwner, 'web');
        $this->get(route('children.about.download', $this->child))->assertForbidden();
    }

    public function test_another_nursery_cannot_open_the_file()
    {
        $other = $this->makeUser('nursery');
        \App\Models\Nursery::forceCreate(['user_id' => $other->id, 'name' => 'Other', 'billing_enabled' => false, 'opening_days' => [], 'opening_times' => []]);

        $this->actingAs($other, 'web');
        $this->get(route('children.required-files.open', $this->file))->assertForbidden();
    }
}
