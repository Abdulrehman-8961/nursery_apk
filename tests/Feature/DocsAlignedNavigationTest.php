<?php

namespace Tests\Feature;

use App\Models\Nursery;
use App\Models\Payment;
use App\Models\Room;
use App\Models\StaffAttendanceSession;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DocsAlignedNavigationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_docs_aligned_hub_routes_render_for_nursery_owner(): void
    {
        $owner = $this->createNurseryOwner();

        $routes = [
            'children.overview' => 'Children overview',
            'children.records' => 'Child records',
            'children.records.all-about-me' => 'All About Me',
            'children.records.contracts' => 'Contracts',
            'children.records.medical' => 'Medical',
            'children.records.documents' => 'Documents',
            'children.records.required-id' => 'Required ID',
            'children.records.funding-codes' => 'Funding Codes',
            'children.learning-journey' => 'Learning Journey',
            'staff.overview' => 'Staff overview',
            'staff.records' => 'Sign In / Out',
            'staff.records.sign-in-out' => 'Sign In / Out',
            'staff.records.dbs' => 'DBS Records',
            'staff.records.training' => 'Training Certificates',
            'staff.records.references' => 'References',
            'staff.records.contracts' => 'Contracts',
            'staff.records.key-children' => 'Key Children',
            'curriculum.index' => 'Curriculum overview',
            'curriculum.areas' => '7 areas of learning',
            'curriculum.folders' => 'Curriculum Folders',
            'tracking.index' => 'Tracking overview',
            'tracking.termly-tracking' => 'Termly Tracking',
            'tracking.termly-reminders' => 'Termly Reminders',
            'tracking.27-month-check' => '27 Month Check',
            'tracking.learning-evidence' => 'Learning Evidence',
            'compliance.index' => 'Compliance overview',
            'compliance.safeguarding' => 'Safeguarding',
            'compliance.health-safety' => 'Health & Safety',
            'ofsted-ready.index' => 'Ofsted ready',
            'ofsted-ready.policies' => 'Policies',
            'ofsted-ready.fire-drills' => 'Fire Drills',
            'ofsted-ready.fire-plan' => 'Fire Plan',
            'ofsted-ready.inspection-dashboard' => 'Inspection Readiness Dashboard',
            'ofsted-ready.missing-documents' => 'Missing Documents',
            'ofsted-ready.expiring-certificates' => 'Expiring Certificates',
            'ofsted-ready.evidence-folder' => 'Evidence Folder',
            'ofsted-ready.parent-feedback' => 'Ofsted Parent Feedback',
            'ofsted-ready.policy-review-dates' => 'Policy Review Dates',
            'ofsted-ready.action-list' => 'Action List',
            'ofsted-ready.checklist' => 'Checklist',
            'outings.index' => 'Outings Overview',
            'outings.register' => 'Outing Register',
            'outings.cards' => 'Outing Cards',
            'outings.risk-assessments' => 'Outing Risk Assessments',
            'outings.checklist' => 'Outing Checklist',
            'stock.index' => 'Stock overview',
            'stock.list' => 'Stock List',
            'stock.inventory' => 'Inventory',
            'stock.low-stock-alerts' => 'Low Stock Alerts',
            'stock.export-report' => 'Export Stock Report',
            'stock.orders' => 'Orders',
            'finance.index' => 'Finance overview',
            'finance.invoices' => 'Invoices',
            'finance.funding-codes' => 'Finance Funding Codes',
            'reports.index' => 'Reporting dashboard',
            'settings.index' => 'Settings overview',
        ];

        foreach ($routes as $routeName => $expectedText) {
            $response = $this->actingAs($owner)->get(route($routeName));

            $response->assertOk();
            $response->assertSee($expectedText);
        }
    }

    public function test_ofsted_ready_menu_routes_use_separate_urls(): void
    {
        $routes = [
            'ofsted-ready.index',
            'ofsted-ready.policies',
            'ofsted-ready.fire-drills',
            'ofsted-ready.fire-plan',
            'ofsted-ready.inspection-dashboard',
            'ofsted-ready.missing-documents',
            'ofsted-ready.expiring-certificates',
            'ofsted-ready.evidence-folder',
            'ofsted-ready.parent-feedback',
            'ofsted-ready.policy-review-dates',
            'ofsted-ready.action-list',
            'ofsted-ready.checklist',
        ];

        $urls = collect($routes)->map(fn ($route) => route($route))->all();

        $this->assertCount(count($routes), array_unique($urls));
        $this->assertSame(url('/ofsted-ready'), route('ofsted-ready.index'));
        $this->assertSame(url('/ofsted-ready/policies'), route('ofsted-ready.policies'));
        $this->assertSame(url('/ofsted-ready/fire-drills'), route('ofsted-ready.fire-drills'));
        $this->assertSame(url('/ofsted-ready/fire-plan'), route('ofsted-ready.fire-plan'));
        $this->assertSame(url('/ofsted-ready/inspection-readiness-dashboard'), route('ofsted-ready.inspection-dashboard'));
        $this->assertSame(url('/ofsted-ready/missing-documents'), route('ofsted-ready.missing-documents'));
        $this->assertSame(url('/ofsted-ready/expiring-certificates'), route('ofsted-ready.expiring-certificates'));
        $this->assertSame(url('/ofsted-ready/evidence-folder'), route('ofsted-ready.evidence-folder'));
        $this->assertSame(url('/ofsted-ready/parent-feedback'), route('ofsted-ready.parent-feedback'));
        $this->assertSame(url('/ofsted-ready/policy-review-dates'), route('ofsted-ready.policy-review-dates'));
        $this->assertSame(url('/ofsted-ready/action-list'), route('ofsted-ready.action-list'));
        $this->assertSame(url('/ofsted-ready/checklist'), route('ofsted-ready.checklist'));
    }

    public function test_staff_overview_uses_simplified_three_link_menu(): void
    {
        $owner = $this->createNurseryOwner();

        $html = $this->actingAs($owner)
            ->get(route('staff.overview'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('href="' . route('staff.records.sign-in-out') . '"', $html);
        $this->assertStringContainsString('href="' . route('staff.index') . '" title="Staff Profiles"', $html);
        $this->assertStringContainsString('href="' . route('staff.records.key-children') . '" title="Key Children"', $html);
        $this->assertStringNotContainsString('href="' . route('staff-action-logs.index') . '" title="Staff Logs"', $html);
        $this->assertStringNotContainsString('href="' . route('staff.records.dbs') . '" title="DBS Records"', $html);
        $this->assertStringNotContainsString('href="' . route('staff.records.training') . '" title="Training Certificates"', $html);
        $this->assertStringNotContainsString('href="' . route('staff.records.references') . '" title="References"', $html);
        $this->assertStringNotContainsString('href="' . route('staff.records.contracts') . '" title="Contracts"', $html);
    }

    public function test_documents_and_missing_documents_use_separate_urls(): void
    {
        $this->assertNotSame(route('children.records.documents'), route('ofsted-ready.missing-documents'));
        $this->assertSame(url('/children/records/documents'), route('children.records.documents'));
        $this->assertSame(url('/ofsted-ready/missing-documents'), route('ofsted-ready.missing-documents'));
    }

    public function test_training_certificates_and_expiring_certificates_use_separate_urls(): void
    {
        $this->assertNotSame(route('staff.records.training'), route('ofsted-ready.expiring-certificates'));
        $this->assertSame(url('/staff-records/training-certificates'), route('staff.records.training'));
        $this->assertSame(url('/ofsted-ready/expiring-certificates'), route('ofsted-ready.expiring-certificates'));
    }

    public function test_evidence_folder_and_reports_dashboard_use_separate_urls(): void
    {
        $this->assertNotSame(route('ofsted-ready.evidence-folder'), route('reports.index'));
        $this->assertSame(url('/ofsted-ready/evidence-folder'), route('ofsted-ready.evidence-folder'));
        $this->assertSame(url('/reports'), route('reports.index'));
    }

    public function test_outings_menu_routes_use_separate_urls(): void
    {
        $routes = [
            'outings.index',
            'outings.register',
            'outings.cards',
            'outings.risk-assessments',
            'outings.checklist',
        ];

        $urls = collect($routes)->map(fn ($route) => route($route))->all();

        $this->assertCount(count($routes), array_unique($urls));
        $this->assertSame(url('/outings'), route('outings.index'));
        $this->assertSame(url('/outings/register'), route('outings.register'));
        $this->assertSame(url('/outings/cards'), route('outings.cards'));
        $this->assertSame(url('/outings/risk-assessments'), route('outings.risk-assessments'));
        $this->assertSame(url('/outings/checklist'), route('outings.checklist'));
    }

    public function test_compliance_risk_assessments_and_outing_risk_assessments_use_separate_urls(): void
    {
        $this->assertNotSame(route('risk-assessment.index'), route('outings.risk-assessments'));
        $this->assertSame(url('/risk-assessment'), route('risk-assessment.index'));
        $this->assertSame(url('/outings/risk-assessments'), route('outings.risk-assessments'));
    }

    public function test_outing_risk_assessments_page_opens_outings_sidebar_group(): void
    {
        $owner = $this->createNurseryOwner();

        $html = $this->actingAs($owner)
            ->get(route('outings.risk-assessments'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('href="' . route('outings.risk-assessments') . '" title="Outing Risk Assessments"', $html);
        $this->assertMatchesRegularExpression('/<div class="nav-group is-collapsed">\s*<button[^>]+title="Compliance"/', $html);
        $this->assertMatchesRegularExpression('/<div class="nav-group active">\s*<button[^>]+title="Outings"/', $html);
    }

    public function test_main_risk_assessments_page_opens_compliance_sidebar_group(): void
    {
        $owner = $this->createNurseryOwner();

        $html = $this->actingAs($owner)
            ->get(route('risk-assessment.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('href="' . route('risk-assessment.index') . '" title="Risk Assessments"', $html);
        $this->assertMatchesRegularExpression('/<div class="nav-group active">\s*<button[^>]+title="Compliance"/', $html);
        $this->assertMatchesRegularExpression('/<div class="nav-group is-collapsed">\s*<button[^>]+title="Outings"/', $html);
    }

    public function test_stock_menu_routes_use_separate_urls(): void
    {
        $routes = [
            'stock.index',
            'stock.list',
            'stock.inventory',
            'stock.low-stock-alerts',
            'stock.export-report',
            'stock.orders',
        ];

        $urls = collect($routes)->map(fn ($route) => route($route))->all();

        $this->assertCount(count($routes), array_unique($urls));
        $this->assertSame(url('/stock'), route('stock.index'));
        $this->assertSame(url('/stock/list'), route('stock.list'));
        $this->assertSame(url('/stock/inventory'), route('stock.inventory'));
        $this->assertSame(url('/stock/low-stock-alerts'), route('stock.low-stock-alerts'));
        $this->assertSame(url('/stock/export-stock-report'), route('stock.export-report'));
        $this->assertSame(url('/stock/orders'), route('stock.orders'));
    }

    public function test_tracking_reminders_route_is_separate_from_termly_tracking(): void
    {
        $this->assertNotSame(route('tracking.termly-tracking'), route('tracking.termly-reminders'));
        $this->assertSame(url('/tracking/termly-tracking'), route('tracking.termly-tracking'));
        $this->assertSame(url('/tracking/termly-reminders'), route('tracking.termly-reminders'));
    }

    public function test_children_parent_feedback_and_ofsted_parent_feedback_use_separate_urls(): void
    {
        $this->assertNotSame(route('reports.parent-communication.index'), route('ofsted-ready.parent-feedback'));
        $this->assertSame(url('/reports/parent-communication'), route('reports.parent-communication.index'));
        $this->assertSame(url('/ofsted-ready/parent-feedback'), route('ofsted-ready.parent-feedback'));
    }

    public function test_children_parent_feedback_page_opens_children_sidebar_group(): void
    {
        $owner = $this->createNurseryOwner();

        $html = $this->actingAs($owner)
            ->get(route('reports.parent-communication.index'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<div class="nav-group active">\s*<button[^>]+title="Children"/', $html);
        $this->assertMatchesRegularExpression('/<div class="nav-group is-collapsed">\s*<button[^>]+title="Reports"/', $html);
    }

    public function test_meals_intake_page_opens_children_sidebar_group(): void
    {
        $owner = $this->createNurseryOwner();

        $html = $this->actingAs($owner)
            ->get(route('reports.meals-intake.index'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<div class="nav-group active">\s*<button[^>]+title="Children"/', $html);
        $this->assertMatchesRegularExpression('/<div class="nav-group is-collapsed">\s*<button[^>]+title="Reports"/', $html);
    }

    public function test_child_logs_page_opens_children_sidebar_group(): void
    {
        $owner = $this->createNurseryOwner();

        $html = $this->actingAs($owner)
            ->get(route('reports.child-logs.index'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<div class="nav-group active">\s*<button[^>]+title="Children"/', $html);
        $this->assertMatchesRegularExpression('/<div class="nav-group is-collapsed">\s*<button[^>]+title="Tracking"/', $html);
        $this->assertMatchesRegularExpression('/<div class="nav-group is-collapsed">\s*<button[^>]+title="Reports"/', $html);
        $this->assertStringContainsString('href="' . route('reports.child-logs.index') . '" title="Children Logs"', $html);
    }

    public function test_staff_reports_page_only_opens_reports_sidebar_group(): void
    {
        $owner = $this->createNurseryOwner();

        $html = $this->actingAs($owner)
            ->get(route('reports.staff-activity.index'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<div class="nav-group is-collapsed">\s*<button[^>]+title="Staff"/', $html);
        $this->assertMatchesRegularExpression('/<div class="nav-group active">\s*<button[^>]+title="Reports"/', $html);
    }

    public function test_report_incidents_and_risk_compliance_do_not_open_compliance_sidebar_group(): void
    {
        $owner = $this->createNurseryOwner();

        foreach ([route('reports.incidents.index'), route('reports.risk-compliance.index')] as $url) {
            $html = $this->actingAs($owner)
                ->get($url)
                ->assertOk()
                ->getContent();

            $this->assertMatchesRegularExpression('/<div class="nav-group is-collapsed">\s*<button[^>]+title="Compliance"/', $html);
            $this->assertMatchesRegularExpression('/<div class="nav-group active">\s*<button[^>]+title="Reports"/', $html);
        }
    }

    public function test_child_funding_codes_and_finance_funding_codes_use_separate_urls(): void
    {
        $this->assertNotSame(route('children.records.funding-codes'), route('finance.funding-codes'));
        $this->assertSame(url('/children/records/funding-codes'), route('children.records.funding-codes'));
        $this->assertSame(url('/finance/funding-codes'), route('finance.funding-codes'));
    }

    public function test_finance_funding_codes_page_opens_finance_sidebar_group(): void
    {
        $owner = $this->createNurseryOwner();

        $html = $this->actingAs($owner)
            ->get(route('finance.funding-codes'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('href="' . route('finance.funding-codes') . '" title="Finance Funding Codes"', $html);
        $this->assertMatchesRegularExpression('/<div class="nav-group is-collapsed">\s*<button[^>]+title="Children"/', $html);
        $this->assertMatchesRegularExpression('/<div class="nav-group active">\s*<button[^>]+title="Finance"/', $html);
    }

    public function test_finance_invoices_and_parent_payments_use_separate_urls(): void
    {
        $this->assertNotSame(route('finance.invoices'), route('billing.history'));
        $this->assertSame(url('/finance/invoices'), route('finance.invoices'));
        $this->assertSame(url('/billing/history'), route('billing.history'));
    }

    public function test_billing_history_only_marks_parent_payments_active(): void
    {
        $owner = $this->createNurseryOwner();

        $html = $this->actingAs($owner)
            ->get(route('billing.history'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<a class="nav-link nav-sub-link active"\s+href="[^"]*\/billing\/history" title="Parent Payments"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<a class="nav-link nav-sub-link active"\s+href="[^"]*\/billing" title="Billing"/', $html);
    }

    public function test_billing_page_only_marks_billing_active(): void
    {
        $owner = $this->createNurseryOwner();

        $html = $this->actingAs($owner)
            ->get(route('billing.subscribe'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<a class="nav-link nav-sub-link active"\s+href="[^"]*\/billing" title="Billing"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<a class="nav-link nav-sub-link active"\s+href="[^"]*\/billing\/history" title="Parent Payments"/', $html);
    }

    public function test_invoice_page_only_marks_invoices_active(): void
    {
        [$owner, $nursery] = $this->createNurseryOwnerWithNursery();

        $payment = Payment::create([
            'nursery_id' => $nursery->id,
            'gateway' => 'square',
            'gateway_payment_id' => 'pay_test',
            'payment_intent_id' => 'pi_docs_nav_test',
            'charge_id' => 'ch_docs_nav_test',
            'amount' => 1200,
            'currency' => 'gbp',
            'status' => 'succeeded',
            'paid_at' => now(),
        ]);

        $html = $this->actingAs($owner)
            ->get(route('billing.invoice', $payment))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<a class="nav-link nav-sub-link active"\s+href="[^"]*\/finance\/invoices" title="Invoices"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<a class="nav-link nav-sub-link active"\s+href="[^"]*\/billing\/history" title="Parent Payments"/', $html);
    }

    public function test_ofsted_ready_page_does_not_open_compliance_sidebar_group(): void
    {
        $owner = $this->createNurseryOwner();

        $html = $this->actingAs($owner)
            ->get(route('ofsted-ready.index'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<div class="nav-group is-collapsed">\s*<button[^>]+title="Compliance"/', $html);
        $this->assertMatchesRegularExpression('/<div class="nav-group active">\s*<button[^>]+title="Ofsted Ready"/', $html);
    }

    public function test_safeguarding_and_incident_reports_use_separate_urls(): void
    {
        $this->assertNotSame(route('compliance.safeguarding'), route('reports.incidents.index'));
        $this->assertSame(url('/compliance/safeguarding'), route('compliance.safeguarding'));
        $this->assertSame(url('/reports/incidents'), route('reports.incidents.index'));
    }

    public function test_health_safety_and_risk_compliance_use_separate_urls(): void
    {
        $this->assertNotSame(route('compliance.health-safety'), route('reports.risk-compliance.index'));
        $this->assertSame(url('/compliance/health-and-safety'), route('compliance.health-safety'));
        $this->assertSame(url('/reports/risk-compliance'), route('reports.risk-compliance.index'));
    }

    public function test_staff_sign_in_out_records_attendance_session(): void
    {
        [$owner, $nursery] = $this->createNurseryOwnerWithNursery();

        $room = Room::create([
            'nursery_id' => $nursery->id,
            'name' => 'Sunflowers',
        ]);

        $staff = User::factory()->create([
            'role' => 'staff',
            'nursery_id' => $nursery->id,
            'email_verified_at' => now(),
        ]);
        $staff->rooms()->attach($room->id);

        $this->actingAs($owner)->post(route('staff.attendance.store'), [
            'staff_user_id' => $staff->id,
            'room_id' => $room->id,
            'period' => 'am',
            'action' => 'check_in',
        ])->assertSessionHas('status');

        $session = StaffAttendanceSession::query()
            ->where('staff_user_id', $staff->id)
            ->where('period', 'am')
            ->whereDate('session_date', now()->toDateString())
            ->first();

        $this->assertNotNull($session);
        $this->assertNotNull($session->checked_in_at);
        $this->assertNull($session->checked_out_at);

        $this->actingAs($owner)->post(route('staff.attendance.store'), [
            'staff_user_id' => $staff->id,
            'room_id' => $room->id,
            'period' => 'am',
            'action' => 'check_out',
        ])->assertSessionHas('status');

        $this->assertNotNull($session->fresh()->checked_out_at);
    }

    public function test_staff_can_sign_in_and_out_multiple_times_in_same_period(): void
    {
        [$owner, $nursery] = $this->createNurseryOwnerWithNursery();

        $room = Room::create([
            'nursery_id' => $nursery->id,
            'name' => 'Sunflowers',
        ]);

        $staff = User::factory()->create([
            'role' => 'staff',
            'nursery_id' => $nursery->id,
            'email_verified_at' => now(),
        ]);
        $staff->rooms()->attach($room->id);

        foreach (['check_in', 'check_out', 'check_in'] as $action) {
            $this->actingAs($owner)->post(route('staff.attendance.store'), [
                'staff_user_id' => $staff->id,
                'room_id' => $room->id,
                'period' => 'am',
                'action' => $action,
            ])->assertSessionHas('status');
        }

        $sessions = StaffAttendanceSession::query()
            ->where('staff_user_id', $staff->id)
            ->where('period', 'am')
            ->whereDate('session_date', now()->toDateString())
            ->orderBy('sequence')
            ->get();

        $this->assertCount(2, $sessions);
        $this->assertSame(1, (int) $sessions[0]->sequence);
        $this->assertNotNull($sessions[0]->checked_out_at);
        $this->assertSame(2, (int) $sessions[1]->sequence);
        $this->assertNotNull($sessions[1]->checked_in_at);
        $this->assertNull($sessions[1]->checked_out_at);
    }

    public function test_staff_attendance_history_page_shows_all_cycles(): void
    {
        [$owner, $nursery] = $this->createNurseryOwnerWithNursery();

        $room = Room::create([
            'nursery_id' => $nursery->id,
            'name' => 'Sunflowers',
        ]);

        $staff = User::factory()->create([
            'role' => 'staff',
            'nursery_id' => $nursery->id,
            'email_verified_at' => now(),
        ]);
        $staff->rooms()->attach($room->id);

        foreach (['check_in', 'check_out', 'check_in'] as $action) {
            $this->actingAs($owner)->post(route('staff.attendance.store'), [
                'staff_user_id' => $staff->id,
                'room_id' => $room->id,
                'period' => 'am',
                'action' => $action,
            ])->assertSessionHas('status');
        }

        $this->actingAs($owner)
            ->get(route('staff.records.sign-in-out', ['date' => now()->toDateString()]))
            ->assertOk()
            ->assertSee('Action')
            ->assertSee(route('staff.records.attendance-history', ['staff' => $staff->id, 'date' => now()->toDateString()]), false)
            ->assertDontSee('Cycle #1');

        $this->actingAs($owner)
            ->get(route('staff.records.attendance-history', ['staff' => $staff->id, 'date' => now()->toDateString()]))
            ->assertOk()
            ->assertSee($staff->name)
            ->assertSee('Cycle #1')
            ->assertSee('Cycle #2')
            ->assertSee('Currently in');
    }

    private function createNurseryOwner(): User
    {
        return $this->createNurseryOwnerWithNursery()[0];
    }

    private function createNurseryOwnerWithNursery(): array
    {
        $owner = User::factory()->create([
            'role' => 'nursery',
            'email_verified_at' => now(),
        ]);

        $nursery = Nursery::create([
            'user_id' => $owner->id,
            'name' => 'Little Sprouts',
            'billing_enabled' => false,
        ]);

        $owner->update(['nursery_id' => $nursery->id]);

        return [$owner, $nursery];
    }
}
