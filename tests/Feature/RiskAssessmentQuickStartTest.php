<?php

namespace Tests\Feature;

use App\Models\ComplianceRiskAssessment;
use App\Models\Nursery;
use App\Models\RiskAssessmentItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RiskAssessmentQuickStartTest extends TestCase
{
    use DatabaseTransactions;

    private function owner(): array
    {
        $owner = User::factory()->create(['role' => 'nursery', 'email_verified_at' => now()]);
        $nursery = Nursery::create(['user_id' => $owner->id, 'name' => 'Nursery Flow', 'billing_enabled' => false]);
        $owner->update(['nursery_id' => $nursery->id]);

        return [$owner->fresh(), $nursery];
    }

    public function test_daily_assessment_includes_nursery_items_and_reopens_todays_draft(): void
    {
        [$owner, $nursery] = $this->owner();
        RiskAssessmentItem::create(['nursery_id' => $nursery->id, 'title' => 'Check window', 'sort_order' => 1, 'is_active' => true]);
        RiskAssessmentItem::create(['nursery_id' => $nursery->id, 'title' => 'Old item', 'sort_order' => 2, 'is_active' => false]);

        $payload = ['frequency' => 'daily', 'assessed_on' => today()->toDateString()];
        $this->actingAs($owner)->post(route('compliance.risk-assessments.store'), $payload)->assertRedirect();

        $assessment = ComplianceRiskAssessment::where('nursery_id', $nursery->id)->sole();
        $first = $assessment->items()->first();
        $this->assertSame('Nursery checks', $first->category);
        $this->assertSame('Check window', $first->checklist_item);
        $this->assertFalse($assessment->items()->where('checklist_item', 'Old item')->exists());

        // Tapping "Start assessment" again the same day reopens the same checklist.
        $this->actingAs($owner)->post(route('compliance.risk-assessments.store'), $payload)
            ->assertRedirect(route('compliance.risk-assessments.edit', $assessment));
        $this->assertSame(1, ComplianceRiskAssessment::where('nursery_id', $nursery->id)->count());
    }

    public function test_breadcrumb_links_each_level_and_shows_a_name_instead_of_the_id(): void
    {
        [$owner, $nursery] = $this->owner();
        $assessment = ComplianceRiskAssessment::create([
            'nursery_id' => $nursery->id, 'frequency' => 'daily', 'template_key' => 'daily',
            'title' => 'Daily Risk Assessment', 'assessed_on' => '2026-11-14', 'status' => 'draft', 'created_by' => $owner->id,
        ]);

        $html = $this->actingAs($owner)->get(route('compliance.risk-assessments.edit', $assessment))->assertOk()->getContent();

        $this->assertStringContainsString('href="' . url('/compliance') . '"', $html);
        $this->assertStringContainsString('href="' . url('/compliance/risk-assessments') . '"', $html);
        $this->assertStringContainsString('Daily Risk Assessment – 14/11/2026', $html);
        $this->assertDoesNotMatchRegularExpression('/<li class="breadcrumb-item[^"]*"[^>]*>\s*' . $assessment->id . '\s*<\/li>/', $html);
        // Section 6: no "Back" link; the breadcrumb above links back to each level.
        $this->assertStringNotContainsString('breadcrumb-back', $html);
    }
}
