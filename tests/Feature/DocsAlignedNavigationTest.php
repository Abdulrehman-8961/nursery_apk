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

    /** Client document, section 4: the 12-entry menu with no Overview pages. */
    public function test_menu_has_the_twelve_sections_in_order_and_no_overview_pages(): void
    {
        $owner = $this->createNurseryOwner();
        $html = $this->actingAs($owner)->get(route('children.index'))->assertOk()->getContent();

        $labels = ['Dashboard', 'Calendar', 'Children', 'Staff', 'Daily Log', 'Learning', 'Compliance &amp; Ofsted', 'Outings', 'Stock', 'Parent Fees', 'Reports', 'Settings'];
        $last = 0;
        foreach ($labels as $label) {
            $position = strpos($html, 'title="' . $label . '"', $last);
            $this->assertNotFalse($position, $label);
            $last = $position;
        }

        $this->assertStringNotContainsString('Overview</span>', $html);
        $this->assertStringNotContainsString('title="Child Reports"', $html);
        $this->assertStringNotContainsString('title="Attendance Reports"', $html);
        $this->assertStringNotContainsString('title="Missing Documents"', $html);
        $this->assertStringContainsString('href="' . route('reports.attendance.index') . '" title="Attendance"', $html);
        $this->assertStringContainsString('href="' . route('ofsted-ready.todo') . '" title="To-do for Ofsted"', $html);
        $this->assertStringContainsString('href="' . route('outings.index') . '"', $html);
        $this->assertStringContainsString('href="' . route('low-stock.index') . '"', $html);
        $this->assertStringContainsString('data-new-menu', $html);
        $this->assertStringContainsString('data-global-search', $html);
    }

    public function test_menu_stays_close_to_twenty_five_links_and_outings_have_tabs(): void
    {
        // 30 with Children > Door kiosk (section 6).
        $this->assertLessThanOrEqual(30, count(\App\Support\SidebarMenu::pages(true, false)));
        $this->assertLessThanOrEqual(30, count(\App\Support\SidebarMenu::pages(false, true)));

        $owner = $this->createNurseryOwner();
        $html = $this->actingAs($owner)->get(route('outings.create'))->assertOk()->getContent();
        foreach (['Details', 'Register', 'Cards', 'Risk', 'Checklist'] as $tab) {
            $this->assertMatchesRegularExpression('/data-tab="' . strtolower($tab) . '" role="tab">' . $tab . '</', $html);
        }

        \Laravel\Sanctum\Sanctum::actingAs($owner);
        $schema = $this->getJson('/api/v1/compliance/outings/form')->json('data');
        $this->assertTrue($schema['tabs'] ?? false);
        $this->assertSame(['Details', 'Register', 'Cards', 'Risk', 'Checklist'], collect($schema['fields'])->where('type', 'section')->pluck('label')->values()->all());
    }

    public function test_old_overview_pages_open_the_sections_main_page(): void
    {
        $owner = $this->createNurseryOwner();

        $redirects = [
            'children.overview' => route('children.index'),
            'staff.overview' => route('staff.index'),
            'curriculum.index' => route('weekly-plans.index'),
            'tracking.index' => route('tracking.termly-tracking'),
            'compliance.index' => route('ofsted-ready.inspection-dashboard'),
            'ofsted-ready.index' => route('ofsted-ready.inspection-dashboard'),
            'ofsted-ready.missing-documents' => route('ofsted-ready.todo', ['show' => 'documents']),
            'ofsted-ready.action-list' => route('ofsted-ready.todo'),
            'outings.register' => route('outings.index'),
            'stock.index' => route('low-stock.index'),
            'stock.orders' => route('low-stock.history'),
            'finance.index' => route('parent-fees.index'),
            'settings.index' => route('nurseries.create'),
        ];
        foreach ($redirects as $name => $target) {
            $this->actingAs($owner)->get(route($name))->assertRedirect($target);
        }

        foreach (['ofsted-ready.todo' => 'To-do for Ofsted', 'outings.index' => 'Create outing', 'low-stock.index' => 'Low stock', 'reports.attendance.index' => 'Print weekly sheet', 'finance.funding-codes' => 'Funding Codes'] as $name => $text) {
            $this->actingAs($owner)->get(route($name))->assertOk()->assertSee($text);
        }
    }

    public function test_each_page_opens_its_own_menu_section(): void
    {
        $owner = $this->createNurseryOwner();
        $cases = [
            route('reports.child-logs.index') => 'Daily Log',
            route('reports.parent-communication.index') => 'Children',
            route('reports.meals-intake.index') => 'Children',
            route('reports.staff-activity.index') => 'Reports',
            route('reports.incidents.index') => 'Reports',
            route('risk-assessment.index') => 'Compliance &amp; Ofsted',
            route('ofsted-ready.todo') => 'Compliance &amp; Ofsted',
            route('outings.create') => 'Outings',
            route('finance.funding-codes') => 'Parent Fees',
        ];
        foreach ($cases as $url => $section) {
            $html = $this->actingAs($owner)->get($url)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/<(div class="nav-group active"[^>]*>\s*<button|a class="nav-link active")[^>]+title="' . preg_quote($section, '/') . '"/', $html, $url);
        }
    }

    public function test_top_bar_search_finds_children_staff_and_records(): void
    {
        [$owner, $nursery] = $this->createNurseryOwnerWithNursery();
        $room = Room::forceCreate(['nursery_id' => $nursery->id, 'name' => 'Search Room', 'is_visible' => true]);
        \App\Models\Child::forceCreate(['nursery_id' => $nursery->id, 'room_id' => $room->id, 'name' => 'Zebedee Quill']);
        User::factory()->create(['nursery_id' => $nursery->id, 'role' => 'staff', 'name' => 'Zebedee Staffer']);

        $json = $this->actingAs($owner)->getJson(route('search', ['q' => 'Zebedee']))->assertOk()->json('groups');
        $this->assertSame(['children', 'staff'], array_column($json, 'key'));
        $this->actingAs($owner)->get(route('search', ['q' => 'Zebedee']))->assertOk()->assertSee('Zebedee Quill')->assertSee('Zebedee Staffer');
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

    public function test_child_funding_codes_and_finance_funding_codes_use_separate_urls(): void
    {
        $this->assertNotSame(route('children.records.funding-codes'), route('finance.funding-codes'));
        $this->assertSame(url('/children/records/funding-codes'), route('children.records.funding-codes'));
        $this->assertSame(url('/finance/funding-codes'), route('finance.funding-codes'));
    }

    public function test_finance_invoices_and_parent_payments_use_separate_urls(): void
    {
        $this->assertNotSame(route('finance.invoices'), route('billing.history'));
        $this->assertSame(url('/finance/invoices'), route('finance.invoices'));
        $this->assertSame(url('/billing/history'), route('billing.history'));
    }

    /** The subscription pages (billing, its payments and invoices) open Settings > My subscription. */
    public function test_subscription_pages_mark_my_subscription_active(): void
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

        foreach ([route('billing.subscribe'), route('billing.history'), route('finance.invoices'), route('billing.invoice', $payment)] as $url) {
            $html = $this->actingAs($owner)->get($url)->assertOk()->getContent();

            $this->assertMatchesRegularExpression('/<a class="nav-link nav-sub-link active"\s+href="[^"]*\/billing" title="My subscription"/', $html, $url);
            $this->assertStringNotContainsString('title="Parent Payments"', $html, $url);
        }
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
