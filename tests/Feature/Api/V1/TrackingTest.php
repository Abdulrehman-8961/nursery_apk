<?php

namespace Tests\Feature\Api\V1;

use App\Models\ChildProgressReview;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
        $this->actingAsOwner();
    }

    public function test_tracking_pages_return_the_websites_rows()
    {
        $this->child->forceFill(['date_of_birth' => now()->subMonths(30)->toDateString()])->save();

        $this->getJson('/api/v1/tracking/termly-tracking')
            ->assertOk()
            ->assertJsonPath('data.stats.children', 1)
            ->assertJsonPath('data.rows.0.child.name', 'Ada Lovelace')
            ->assertJsonPath('data.rows.0.status', 'Needs evidence');

        $this->getJson('/api/v1/tracking/27-month-check')
            ->assertOk()
            ->assertJsonPath('data.rows.0.status', 'Review window')
            ->assertJsonPath('data.rows.0.needs_review', true);

        $this->getJson('/api/v1/tracking/termly-reminders')
            ->assertOk()
            ->assertJsonPath('data.rows.0.status', 'Funding code missing');

        $this->getJson('/api/v1/tracking/learning-evidence')->assertOk()->assertJsonPath('data.stats.children', 1);
        $this->getJson('/api/v1/tracking/unknown')->assertNotFound();
    }

    public function test_termly_review_draft_then_complete_validation()
    {
        $this->getJson('/api/v1/tracking/reviews/form')
            ->assertOk()
            ->assertJsonPath('data.termly_areas.0.key', 'communication_language')
            ->assertJsonCount(6, 'data.twenty_seven_sections');

        $id = $this->postJson('/api/v1/tracking/reviews', [
            'child_id' => $this->child->id,
            'review_type' => 'termly',
            'term' => 'Autumn Term 2026',
            'review_date' => '2026-10-16',
            'status' => 'draft',
            'assessment_data' => ['literacy' => ['books_stories' => 'secure']],
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.assessment_data.literacy.books_stories', 'secure')
            ->assertJsonPath('data.completion.completed', 1)
            ->json('data.id');

        // Completing needs every criterion, exactly as on the website.
        $this->putJson("/api/v1/tracking/reviews/{$id}", [
            'term' => 'Autumn Term 2026',
            'review_date' => '2026-10-16',
            'status' => 'completed',
        ])->assertStatus(422);

        $all = collect(ChildProgressReview::TERMLY_AREAS)->map(fn ($area) => array_fill_keys(array_keys($area['criteria']), 'developing'))->all();
        $this->putJson("/api/v1/tracking/reviews/{$id}", [
            'term' => 'Autumn Term 2026',
            'review_date' => '2026-10-16',
            'status' => 'completed',
            'assessment_data' => $all,
        ])->assertOk()->assertJsonPath('data.status', 'completed')->assertJsonPath('data.completion.percent', 100);

        $this->getJson('/api/v1/tracking/reviews?type=termly')->assertOk()->assertJsonPath('data.items.0.id', $id);
        $this->deleteJson("/api/v1/tracking/reviews/{$id}")->assertOk();
    }
}
