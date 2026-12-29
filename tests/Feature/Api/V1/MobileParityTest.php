<?php

namespace Tests\Feature\Api\V1;

use App\Models\Child;
use App\Models\LessonPlan;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class MobileParityTest extends TestCase
{
    use DatabaseTransactions, CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake();
        $this->createNursery();
        $this->actingAsOwner();
    }

    public function test_child_form_and_nested_profile_round_trip_preserve_existing_data()
    {
        $this->child->forceFill(['about_child_details' => ['funding_code' => 'F123'], 'medical_notes' => 'Keep this'])->save();
        $schema = $this->getJson('/api/v1/children/form?id=' . $this->child->id)->assertOk()->json('data');
        $this->assertSame('F123', $schema['values']['about_child_details']['funding_code']);
        $keys = array_column($schema['fields'], 'key');
        foreach (['allergies', 'medical_conditions', 'consent_permissions', 'required_items', 'getting_to_know'] as $key) $this->assertContains($key, $keys);
        $this->putJson('/api/v1/children/' . $this->child->id, [
            'consent_permissions' => ['first_aid' => true, 'signed_by' => 'Parent'],
            'allergies' => [['name' => 'Peanuts', 'severity' => 'severe', 'epipen_required' => true]],
            'booking_morning' => true, 'booking_morning_days' => ['mon', 'wed'],
            'getting_to_know' => ['sleep_routine' => ['nap_times' => '12:30']],
        ])->assertOk()->assertJsonPath('data.profile.medical_notes', 'Keep this')
            ->assertJsonPath('data.profile.about_child_details.funding_code', 'F123')
            ->assertJsonPath('data.profile.allergies.0.name', 'Peanuts');
        $this->getJson('/api/v1/children/form?id=999999999')->assertNotFound();
    }

    public function test_attendance_export_and_preview_apply_the_requested_range()
    {
        $this->postJson('/api/v1/logs/attendance', ['child_ids' => [$this->child->id], 'date' => '2026-09-03', 'time' => '09:00', 'type' => 'sign_in'])->assertCreated();
        $response = $this->get('/api/v1/exports/reports.attendance.csv?from=2026-09-03&to=2026-09-03')->assertOk();
        $this->assertStringContainsString('Ada Lovelace', $response->streamedContent());
        $this->getJson('/api/v1/reports/attendance?from=2026-09-03&to=2026-09-03')->assertOk()->assertJsonCount(1, 'data.tables.0.rows');
        $this->getJson('/api/v1/reports/attendance?from=2026-09-04&to=2026-09-04')->assertOk()->assertJsonCount(0, 'data.tables.0.rows');
    }

    public function test_all_report_previews_return_tables_and_the_web_filters()
    {
        foreach (['child-logs', 'staff-activity', 'incidents', 'medical-events', 'sleep', 'meals-intake', 'risk-compliance', 'parent-communication'] as $key) {
            $this->getJson('/api/v1/reports/' . $key . '?from=2026-09-01&to=2026-09-07')->assertOk()->assertJsonStructure(['data' => ['filters', 'tables', 'page', 'last_page']]);
        }
        $this->getJson('/api/v1/reports/child-logs?from=2026-09-07&to=2026-09-01')->assertUnprocessable();

        // The website page heading and each card's title / caption come with the tables.
        $this->getJson('/api/v1/reports/sleep?from=2026-09-01&to=2026-09-07')
            ->assertOk()
            ->assertJsonPath('data.title', 'Sleep report')
            ->assertJsonPath('data.subtitle', 'Sleep sessions and totals.')
            ->assertJsonPath('data.tables.0.title', 'Totals by day')
            ->assertJsonPath('data.tables.1.title', 'Sessions')
            ->assertJsonPath('data.tables.1.subtitle', '0 record(s) found.');
        $this->getJson('/api/v1/reports/staff-activity?from=2026-09-01&to=2026-09-07')
            ->assertOk()
            ->assertJsonPath('data.tables.0.title', 'Summary by type')
            ->assertJsonPath('data.tables.1.title', 'Summary by action');
    }

    public function test_attendance_sheet_and_its_pdf_match_the_website()
    {
        $this->postJson('/api/v1/logs/attendance', ['child_ids' => [$this->child->id], 'date' => '2026-09-08', 'time' => '08:30', 'type' => 'sign_in'])->assertCreated();
        $this->postJson('/api/v1/logs/attendance', ['child_ids' => [$this->child->id], 'date' => '2026-09-08', 'time' => '16:45', 'type' => 'sign_out'])->assertCreated();

        $this->getJson("/api/v1/reports/attendance-sheet?date=2026-09-10&room_id={$this->room->id}")
            ->assertOk()
            ->assertJsonPath('data.week_start', '2026-09-07')
            ->assertJsonCount(5, 'data.days')
            ->assertJsonPath('data.rows.0.name', $this->child->name)
            ->assertJsonPath('data.rows.0.days.2026-09-08.arrive', '08:30')
            ->assertJsonPath('data.rows.0.days.2026-09-08.depart', '16:45');
        $this->get('/api/v1/reports/attendance-sheet/pdf?date=2026-09-10')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_risk_sheet_saves_action_taken_and_prints()
    {
        $item = \App\Models\RiskAssessmentItem::forceCreate(['nursery_id' => $this->nursery->id, 'title' => 'Gate locked', 'sort_order' => 1]);

        $this->postJson('/api/v1/risk-assessment/weekly', ['item_id' => $item->id, 'week_start_date' => '2026-09-07', 'day' => 'mon', 'checked' => true])->assertOk();
        // The website saves the "Action Taken" note on its own, without a day tick.
        $this->postJson('/api/v1/risk-assessment/weekly', ['item_id' => $item->id, 'week_start_date' => '2026-09-07', 'action_taken' => 'Fixed latch'])
            ->assertOk()
            ->assertJsonPath('data.items.0.weekly.mon', true)
            ->assertJsonPath('data.items.0.weekly.action_taken', 'Fixed latch');
        $this->get('/api/v1/risk-assessment/pdf?date=2026-09-08')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_reports_dashboard_has_the_websites_summary_and_recent_activity()
    {
        $this->postJson('/api/v1/logs/bottles', ['child_ids' => [$this->child->id], 'date' => now()->toDateString(), 'time' => '09:00', 'quantity' => 120, 'unit' => 'ml'])->assertCreated();

        $data = $this->getJson('/api/v1/reports/dashboard')->assertOk()->json('data');
        $this->assertSame(now()->toDateString(), $data['date_from']);
        $this->assertSame($this->room->id, $data['rooms'][0]['id']);
        $bottles = collect($data['summary'])->firstWhere('key', 'bottles');
        $this->assertSame(1, $bottles['count'] ?? null);
        $this->assertSame('Bottle', $data['recent'][0]['type']);

        $this->getJson('/api/v1/reports/dashboard?date_from=2020-01-01&date_to=2020-01-02')
            ->assertOk()
            ->assertJsonPath('data.recent.0.type', 'Bottle');
        $this->get('/api/v1/exports/reports.summary.csv?date_from=2020-01-01&date_to=2020-01-02')->assertOk();
    }

    public function test_weekly_plan_categories_share_and_options()
    {
        $data = $this->getJson('/api/v1/schedule/weekly?week_start=2026-09-07')->assertOk()->json('data');
        $this->assertNotEmpty($data['learning_area_options']);
        $this->assertNotEmpty($data['activity_options']);
        $plan = $data['id'];
        $staff = $this->makeStaff();
        $categoryId = $data['categories'][0]['id'];
        $area = array_key_first($data['learning_area_options']);
        $this->putJson('/api/v1/schedule/weekly', ['weekly_plan_id' => $plan, 'cells' => [1 => [$categoryId => [
            'content' => 'Count leaves', 'learning_areas' => [$area], 'activity' => 'outdoor_play',
            'custom_activity' => 'Garden', 'responsible_user_id' => $staff->id,
        ]]]])->assertOk()->assertJsonPath('data.cells.0.content', 'Count leaves')->assertJsonPath('data.cells.0.responsible.id', $staff->id);
        $this->postJson('/api/v1/schedule/weekly/categories', ['weekly_plan_id' => $plan, 'title' => 'Outdoor learning'])->assertOk();
        $categories = $this->getJson('/api/v1/schedule/weekly/categories?weekly_plan_id=' . $plan)->assertOk()->json('data.items');
        $category = collect($categories)->firstWhere('title', 'Outdoor learning');
        $this->putJson('/api/v1/schedule/weekly/categories/' . $category['id'], ['title' => 'Outdoor', 'is_active' => false])->assertOk();
        $this->postJson('/api/v1/schedule/weekly/categories/reorder', ['weekly_plan_id' => $plan, 'ids' => array_reverse(array_column($categories, 'id'))])->assertOk();
        $this->postJson('/api/v1/schedule/weekly/' . $plan . '/share')->assertOk()->assertJsonStructure(['data' => ['url']]);
        $this->deleteJson('/api/v1/schedule/weekly/categories/' . $category['id'])->assertOk();
    }

    public function test_curriculum_subfolder_management_and_foreign_folder_protection()
    {
        $plan = LessonPlan::forceCreate(['nursery_id' => $this->nursery->id, 'name' => 'Learning', 'user_id' => $this->owner->id]);
        $course = $this->postJson('/api/v1/lesson-plans/' . $plan->id . '/courses', ['title' => 'Numbers'])->assertOk()->json('data.courses.0.id');
        $this->putJson('/api/v1/lesson-plans/' . $plan->id . '/courses/' . $course, ['title' => 'Counting'])->assertOk()->assertJsonPath('data.courses.0.title', 'Counting');
        $this->postJson('/api/v1/lesson-plans/' . $plan->id . '/courses/reorder', ['ordered_ids' => [$course]])->assertOk();
        $this->deleteJson('/api/v1/lesson-plans/' . $plan->id . '/courses/' . $course)->assertOk()->assertJsonCount(0, 'data.courses');
        $this->getJson('/api/v1/lesson-plans/' . $plan->id . '/attachments/999')->assertNotFound();
        $otherOwner = $this->makeUser('nursery');
        $otherNursery = \App\Models\Nursery::forceCreate(['user_id' => $otherOwner->id, 'name' => 'Other nursery']);
        $otherPlan = LessonPlan::forceCreate(['nursery_id' => $otherNursery->id, 'name' => 'Private', 'user_id' => $otherOwner->id]);
        $this->postJson('/api/v1/lesson-plans/' . $otherPlan->id . '/courses', ['title' => 'Forbidden'])->assertNotFound();
        $this->getJson('/api/v1/lesson-plans/' . $otherPlan->id . '/attachments/0')->assertNotFound();
    }

    public function test_formal_risk_assessment_creation_and_checklist_editing()
    {
        $this->getJson('/api/v1/compliance/risk-assessments/form')->assertOk();
        $id = $this->postJson('/api/v1/compliance/risk-assessments', ['frequency' => 'daily', 'assessed_on' => '2026-09-07'])->assertCreated()->json('data.id');
        $values = $this->getJson('/api/v1/compliance/risk-assessments/form?id=' . $id)->assertOk()->json('data.values');
        $this->assertNotEmpty($values['items']);
        foreach ($values['items'] as &$item) $item['checked'] = true;
        unset($item);
        $values['status'] = 'completed';
        $this->putJson('/api/v1/compliance/risk-assessments/' . $id, $values)->assertOk()->assertJsonPath('data.status', 'completed');
        Sanctum::actingAs($this->makeStaff());
        $this->getJson('/api/v1/compliance/risk-items/form')->assertForbidden();
        $this->getJson('/api/v1/compliance/policies/form')->assertOk();
    }

    public function test_staff_document_upload_download_delete_and_access_rules()
    {
        $staff = $this->makeStaff();
        $this->post('/api/v1/staff/' . $staff->id . '/documents', ['category' => 'dbs', 'title' => 'DBS check', 'document' => UploadedFile::fake()->create('dbs.pdf', 2, 'application/pdf')], ['Accept' => 'application/json'])->assertOk();
        $id = $this->getJson('/api/v1/staff/' . $staff->id . '/documents')->assertOk()->json('data.documents.0.id');
        $this->get('/api/v1/exports/staff-document/' . $id)->assertOk();
        Sanctum::actingAs($this->makeStaff());
        $this->getJson('/api/v1/staff/' . $staff->id . '/documents')->assertForbidden();
        $this->deleteJson('/api/v1/staff-documents/' . $id)->assertForbidden();
        $this->actingAsOwner();
        $this->deleteJson('/api/v1/staff-documents/' . $id)->assertOk();
    }

    public function test_nursery_setup_and_invoice_details_are_owner_only()
    {
        $this->getJson('/api/v1/nursery/form')->assertOk()->assertJsonPath('data.singleton', true);
        $this->putJson('/api/v1/nursery', ['name' => 'Updated nursery', 'timezone' => 'Europe/London', 'opening_days' => ['monday'], 'opening_times' => ['monday' => ['open' => '08:00', 'close' => '17:00']]])->assertOk()->assertJsonPath('data.name', 'Updated nursery');
        $payment = Payment::forceCreate(['nursery_id' => $this->nursery->id, 'payment_intent_id' => 'parity-' . \Illuminate\Support\Str::uuid(), 'amount' => 1000, 'currency' => 'gbp', 'status' => 'completed']);
        $this->getJson('/api/v1/finance/invoices/' . $payment->id)->assertOk()->assertJsonPath('data.payment.amount', 1000);
        Sanctum::actingAs($this->makeStaff());
        $this->getJson('/api/v1/nursery/form')->assertForbidden();
        $this->getJson('/api/v1/finance/invoices/' . $payment->id)->assertForbidden();
        $this->postJson('/api/v1/home/logs/clear', ['scope' => 'today'])->assertForbidden();
    }

    public function test_children_list_has_the_websites_text_message_flags()
    {
        $this->child->forceFill(['parent_phone' => '07700900000', 'parent_receives_text_messages' => false])->save();
        $this->getJson('/api/v1/children')
            ->assertOk()
            ->assertJsonPath('data.flagged_text_message_contacts', 1)
            ->assertJsonPath('data.items.0.text_message_flag', true);
    }

    public function test_staff_profiles_list_staff_only_and_staff_file_shows_form_statuses()
    {
        $staff = $this->makeStaff();
        $ids = collect($this->getJson('/api/v1/staff?role=staff')->assertOk()->json('data.items'))->pluck('id');
        $this->assertContains($staff->id, $ids);
        $this->assertNotContains($this->owner->id, $ids);
        $this->getJson('/api/v1/staff/' . $staff->id . '/documents')
            ->assertOk()
            ->assertJsonPath('data.contract_status', 'not started')
            ->assertJsonPath('data.reference_statuses.1', 'not started');
    }

    public function test_invoices_have_the_websites_stats_transaction_and_print_pdf()
    {
        $payment = Payment::forceCreate(['nursery_id' => $this->nursery->id, 'payment_intent_id' => 'pi-' . \Illuminate\Support\Str::uuid(), 'amount' => 2500, 'currency' => 'gbp', 'status' => 'succeeded', 'paid_at' => now()]);
        $this->getJson('/api/v1/finance/payments')
            ->assertOk()
            ->assertJsonPath('data.invoice_stats.0.label', 'Invoices')
            ->assertJsonPath('data.invoice_stats.1.value', '1')
            ->assertJsonPath('data.items.0.transaction_id', $payment->payment_intent_id);
        $this->getJson('/api/v1/finance/invoices/' . $payment->id)->assertOk()->assertJsonPath('data.contact_email', $this->owner->email);
        $this->get('/api/v1/finance/invoices/' . $payment->id . '/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->getJson('/api/v1/settings/billing')->assertOk()->assertJsonStructure(['data' => ['plan_amount', 'plan_currency', 'show_pay_form', 'subscription_active']]);
    }

    public function test_weekly_menu_prints_and_lists_saved_menus()
    {
        $this->putJson('/api/v1/meal-menu', ['title' => 'Week 1 Menu', 'week_start' => '2026-10-19', 'meals' => ['Monday' => ['lunch' => 'Pasta']]])->assertOk();
        $this->getJson('/api/v1/meal-menu?week_start=2026-10-19')->assertOk()->assertJsonStructure(['data' => ['saved_weeks' => [['id', 'title', 'week_start', 'updated_at']]]]);
        $this->get('/api/v1/meal-menu/pdf?week_start=2026-10-19')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_compliance_lists_carry_the_websites_page_and_row_columns()
    {
        $this->getJson('/api/v1/compliance/fire-drills')
            ->assertOk()
            ->assertJsonPath('data.page.title', 'Fire drill log')
            ->assertJsonPath('data.page.stats.0.label', 'Recorded drills');
        foreach (['policies', 'fire-risk-assessments', 'evacuation-maps', 'incident-forms', 'risk-assessments', 'safeguarding-concerns'] as $resource) {
            $this->getJson('/api/v1/compliance/' . $resource)->assertOk()->assertJsonStructure(['data' => ['page' => ['title']]]);
        }
        $this->getJson('/api/v1/nursery/form')->assertOk()->assertJsonPath('data.fields.1.key', 'operation')->assertJsonPath('data.fields.1.type', 'choice');
    }

    public function test_add_child_form_has_only_the_websites_create_fields()
    {
        $keys = array_column($this->getJson('/api/v1/children/form')->assertOk()->json('data.fields'), 'key');
        $this->assertContains('parent_guardian_details', $keys);
        $this->assertContains('emergency_contact_phone', $keys);
        foreach (['allergies', 'consent_permissions', 'getting_to_know', 'collection_name', 'booking_full_day'] as $editOnly) {
            $this->assertNotContains($editOnly, $keys);
        }
        $editKeys = array_column($this->getJson('/api/v1/children/form?id=' . $this->child->id)->json('data.fields'), 'key');
        $this->assertContains('_section_type_of_booking', $editKeys);
        $this->assertContains('consent_permissions', $editKeys);
    }

    public function test_print_pack_pdf_accepts_the_chosen_sections()
    {
        $this->get('/api/v1/settings/print-pack/pdf?date=2026-10-24&include[]=child_details&include[]=staff_details')
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_pay_link_signs_the_owner_in_on_the_website_billing_page()
    {
        $url = $this->getJson('/api/v1/settings/billing')->assertOk()->json('data.checkout_url');
        $this->assertStringContainsString('signature=', $url);
        auth()->forgetGuards();
        $this->get($url)->assertRedirect(route('billing.subscribe'));
        $this->assertAuthenticatedAs($this->owner, 'web');
        $this->get(route('billing.app-checkout', ['user' => $this->owner->id]))->assertForbidden();
    }

    public function test_child_record_rows_carry_the_websites_buttons()
    {
        $this->getJson('/api/v1/child-records/medical')
            ->assertOk()
            ->assertJsonPath('data.rows.0.action_links.0.label', 'Open Medical')
            ->assertJsonPath('data.rows.0.action_links.0.link.section', 'Medical & health')
            ->assertJsonPath('data.rows.0.action_links.1.link.target', 'medical-events');
    }

    public function test_switching_staff_requires_the_target_password_and_same_nursery()
    {
        $staff = $this->makeStaff();
        $target = $this->makeStaff();
        Sanctum::actingAs($staff);
        $this->postJson('/api/v1/auth/switch-staff/' . $target->id, ['password' => 'incorrect'])->assertUnprocessable();
        $this->postJson('/api/v1/auth/switch-staff/' . $this->owner->id, ['password' => 'password123'])->assertForbidden();
        $this->postJson('/api/v1/auth/switch-staff/' . $target->id, ['password' => 'password123'])->assertOk()->assertJsonPath('data.user.id', $target->id)->assertJsonStructure(['data' => ['token']]);
    }

    public function test_stock_reordering_and_map_version_history()
    {
        $first = $this->postJson('/api/v1/stock/low-stock/items', ['item' => 'Paper'])->assertCreated()->json('data.draft.items.0.id');
        $this->postJson('/api/v1/stock/low-stock/items', ['item' => 'Soap'])->assertCreated();
        $items = $this->getJson('/api/v1/stock/low-stock')->assertOk()->json('data.draft.items');
        $ids = array_reverse(array_column($items, 'id'));
        $this->postJson('/api/v1/stock/low-stock/items/reorder', ['ordered_ids' => $ids])->assertOk()->assertJsonPath('data.draft.items.0.id', $ids[0]);
        $key = array_key_first(config('fire_safety.map_fields'));
        $first = $this->postJson('/api/v1/compliance/evacuation-maps', ['details' => [$key => 'Site one']])->assertCreated()->json('data.id');
        $second = $this->postJson('/api/v1/compliance/evacuation-maps', ['details' => [$key => 'Site two']])->assertCreated()->json('data.id');
        $this->getJson('/api/v1/compliance/evacuation-maps')->assertOk()->assertJsonCount(2, 'data.items')->assertJsonPath('data.items.0.is_current', true);
        $this->putJson('/api/v1/compliance/evacuation-maps/' . $second, ['details' => [$key => 'Reviewed site'], 'review_notes' => 'Checked'])->assertOk();
        $this->getJson('/api/v1/compliance/evacuation-maps/form?id=' . $second)->assertOk()->assertJsonPath('data.values.review_notes', 'Checked');
        $this->putJson('/api/v1/compliance/evacuation-maps/' . $first, ['details' => [$key => 'Old map']])->assertUnprocessable();
    }
}
