<?php

namespace Tests\Feature;

use App\Models\Nursery;
use App\Models\RiskAssessmentCheck;
use App\Models\RiskAssessmentItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RiskAssessmentComplianceReportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_report_uses_weekly_checks_and_excludes_inactive_items(): void
    {
        $owner = User::factory()->create([
            'role' => 'nursery',
            'email_verified_at' => now(),
        ]);

        $nursery = Nursery::create([
            'user_id' => $owner->id,
            'name' => 'Nursery Flow',
            'billing_enabled' => false,
        ]);

        $owner->update(['nursery_id' => $nursery->id]);

        $staffOne = User::factory()->create([
            'role' => 'staff',
            'nursery_id' => $nursery->id,
            'email_verified_at' => now(),
        ]);

        $staffTwo = User::factory()->create([
            'role' => 'staff',
            'nursery_id' => $nursery->id,
            'email_verified_at' => now(),
        ]);

        $activeOne = RiskAssessmentItem::create([
            'nursery_id' => $nursery->id,
            'title' => 'Fire exit clear',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $activeTwo = RiskAssessmentItem::create([
            'nursery_id' => $nursery->id,
            'title' => 'Room temperature',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $activeThree = RiskAssessmentItem::create([
            'nursery_id' => $nursery->id,
            'title' => 'Outdoor gate locked',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $inactive = RiskAssessmentItem::create([
            'nursery_id' => $nursery->id,
            'title' => 'Old inactive item',
            'sort_order' => 4,
            'is_active' => false,
        ]);

        RiskAssessmentCheck::create([
            'nursery_id' => $nursery->id,
            'risk_assessment_item_id' => $activeOne->id,
            'week_start_date' => '2026-04-06',
            'mon' => true,
            'updated_by' => $owner->id,
        ]);

        RiskAssessmentCheck::create([
            'nursery_id' => $nursery->id,
            'risk_assessment_item_id' => $activeTwo->id,
            'week_start_date' => '2026-04-06',
            'mon' => true,
            'tue' => true,
            'updated_by' => $staffOne->id,
        ]);

        RiskAssessmentCheck::create([
            'nursery_id' => $nursery->id,
            'risk_assessment_item_id' => $activeThree->id,
            'week_start_date' => '2026-04-06',
            'updated_by' => $staffTwo->id,
        ]);

        RiskAssessmentCheck::create([
            'nursery_id' => $nursery->id,
            'risk_assessment_item_id' => $inactive->id,
            'week_start_date' => '2026-04-06',
            'mon' => true,
            'updated_by' => $staffTwo->id,
        ]);

        $response = $this->actingAs($owner)->get(route('reports.risk-compliance.index', [
            'from' => '2026-04-06',
            'to' => '2026-04-07',
        ]));

        $response->assertOk();
        $response->assertSee('Updated by');
        $response->assertSee('2026-04-06');
        $response->assertSee('2026-04-07');
        $response->assertSee('67%');
        $response->assertSee('33%');

        $csvResponse = $this->actingAs($owner)->get(route('reports.risk-compliance.export.csv', [
            'from' => '2026-04-06',
            'to' => '2026-04-07',
        ]));

        $csvResponse->assertOk();

        $csv = str_replace("\r\n", "\n", $csvResponse->streamedContent());

        $this->assertStringContainsString('Date,"Total items",Ticked,"Completion %","Updated by (users)"', $csv);
        $this->assertStringContainsString("2026-04-06,3,2,67,2\n", $csv);
        $this->assertStringContainsString("2026-04-07,3,1,33,1\n", $csv);
    }
}
