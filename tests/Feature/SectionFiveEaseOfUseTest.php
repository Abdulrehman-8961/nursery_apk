<?php

namespace Tests\Feature;

use App\Models\ChildAbsence;
use App\Models\Sign;
use App\Models\StaffAttendanceSession;
use App\Support\QuickActionGroups;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** Client document, section 5 (easier to use). */
class SectionFiveEaseOfUseTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
    }

    public function test_dashboard_shows_nine_quick_action_groups_instead_of_single_buttons(): void
    {
        $this->assertCount(9, QuickActionGroups::all());

        $html = $this->actingAs($this->owner)->get(route('home'))->assertOk()->getContent();
        foreach (['Arrive / Leave', 'Food &amp; drink', 'Nappy / toilet', 'Sleep', 'Health', 'Learning', 'Photo', 'Accident / incident', 'Message parent'] as $label) {
            $this->assertStringContainsString('<span class="home-action-label">' . $label . '</span>', $html, $label);
        }
        // The single forms' buttons stay, hidden, for the type picker and feed edits.
        $this->assertStringContainsString('data-qa-legacy', $html);
        $this->assertStringContainsString('data-bottle-trigger', $html);

        // A room that never uses a group hides it (Home layout switches all its types off).
        $this->actingAs($this->owner)->post(route('home.customize.save'), [
            'rooms' => [$this->room->id => ['present' => '1', 'enabled' => ['sign', 'diaper', 'potty']]],
        ]);
        $room = $this->actingAs($this->owner)->get(route('home', ['room_id' => $this->room->id]))->assertOk()->getContent();
        $this->assertStringContainsString('data-qa-group="nappy"', $room);
        $this->assertStringNotContainsString('data-qa-group="food"', $room);
    }

    public function test_sign_in_answers_with_a_summary_for_the_undo_message(): void
    {
        $response = $this->actingAs($this->owner)->postJson(route('signs.store'), [
            'room_id' => $this->room->id,
            'sign_type' => 'sign_in',
            'sign_children' => [$this->child->id],
            'sign_date' => now()->toDateString(),
            'sign_time' => '13:44',
        ])->assertOk();

        $this->assertSame($this->child->name . ' signed in at 1:44 PM', $response->json('summary'));

        // Undo deletes it again.
        $this->actingAs($this->owner)->deleteJson(route('signs.destroy', $response->json('id')))->assertOk();
        $this->assertDatabaseMissing('signs', ['id' => $response->json('id')]);
    }

    public function test_ratio_problem_is_a_red_banner_until_staff_sign_in(): void
    {
        Sign::forceCreate(['nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'user_id' => $this->owner->id, 'sign_type' => 'sign_in', 'signed_at' => now()])
            ->children()->sync([$this->child->id]);

        $html = $this->actingAs($this->owner)->get(route('home', ['room_id' => $this->room->id]))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/class="alert alert-danger[^"]*"\s+role="alert" data-ratio-banner>/', $html);
        $this->assertStringContainsString('No staff signed in in ' . $this->room->name, $html);
        $this->assertStringNotContainsString('nf-stat-rooms', $html);
        $this->assertStringContainsString('Staff Sign In / Out', $html);

        $staff = $this->makeStaff();
        StaffAttendanceSession::forceCreate([
            'nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'staff_user_id' => $staff->id,
            'recorded_by_user_id' => $staff->id, 'session_date' => now()->toDateString(), 'period' => 'am', 'sequence' => 1,
            'checked_in_at' => now(),
        ]);
        $html = $this->actingAs($this->owner)->get(route('home', ['room_id' => $this->room->id]))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/class="alert alert-danger[^"]*d-none[^"]*"/', $html);
    }

    public function test_remaining_children_can_be_marked_absent_with_a_reason(): void
    {
        $this->actingAs($this->owner)->postJson(route('child-absences.store'), [
            'date' => now()->toDateString(), 'reason' => 'sick', 'child_ids' => [$this->child->id],
        ])->assertOk()->assertJsonPath('count', 1);

        $this->assertDatabaseHas('child_absences', ['child_id' => $this->child->id, 'reason' => 'sick']);
        $this->actingAs($this->owner)->get(route('home'))->assertOk()->assertSee('Absent · Sick');

        $this->actingAs($this->owner)->postJson(route('child-absences.store'), [
            'date' => now()->toDateString(), 'reason' => 'nope', 'child_ids' => [$this->child->id],
        ])->assertStatus(422);
        $this->assertSame(1, ChildAbsence::where('child_id', $this->child->id)->count());
    }

    public function test_app_gets_the_same_groups_coming_up_and_absences(): void
    {
        \Laravel\Sanctum\Sanctum::actingAs($this->owner);
        $home = $this->getJson('/api/v1/home')->assertOk()->json('data');

        $this->assertCount(9, $home['quick_action_groups']);
        $this->assertSame(['sign-in', 'sign-out'], array_column($home['quick_action_groups'][0]['types'], 'key'));
        $this->assertSame('Food & drink', $home['quick_action_groups'][1]['label']);
        $this->assertIsArray($home['coming_up']);
        $this->assertSame('sick', $home['absence_reasons'][0]['key']);
        $this->assertArrayHasKey('ratio_problem', $home['top_metrics']);

        $this->postJson('/api/v1/child-absences', [
            'date' => now()->toDateString(), 'reason' => 'holiday', 'child_ids' => [$this->child->id],
        ])->assertOk();
        $child = collect($this->getJson('/api/v1/home')->json('data.children'))->firstWhere('id', $this->child->id);
        $this->assertSame('Holiday', $child['absence_reason']);
    }

    public function test_uk_wording_dates_and_labels_file(): void
    {
        $this->assertSame('en_GB', app()->getLocale());
        $labels = json_decode(file_get_contents(lang_path('en_GB.json')), true);
        foreach (['Food & drink', 'To-do for Ofsted', 'Nappy', 'Behaviour', 'GP visit'] as $label) {
            $this->assertArrayHasKey($label, $labels);
        }

        $html = $this->actingAs($this->owner)->get(route('home'))->assertOk()->getContent();
        foreach (['>Diaper<', '>Behavior<', '>Doctor Visit<', '>Customize<'] as $us) {
            $this->assertStringNotContainsString($us, $html);
        }
        $this->assertStringContainsString('>Nappy<', $html);
        $this->assertStringContainsString('>Behaviour<', $html);

        // Dates as 16/11/2026, never 2026-11-16 or "Nov 16, 2026" in page text.
        $views = collect(glob(resource_path('views/**/*.blade.php')) ?: [])->merge(glob(resource_path('views/*.blade.php')));
        foreach ($views as $view) {
            $this->assertDoesNotMatchRegularExpression("/format\\('(d M Y|M d, Y)/", file_get_contents($view), $view);
        }
    }

    public function test_duplicate_buttons_are_gone(): void
    {
        $welcome = $this->get('/')->getContent();
        $this->assertSame(1, substr_count($welcome, '>Sign in</a>'));
        $this->assertSame(1, substr_count($welcome, '>Create account</a>'));
        $this->assertSame(1, substr_count($welcome, 'Download APK'));

        $this->assertSame(1, substr_count(file_get_contents(resource_path('views/children/edit.blade.php')), '>Print About the child</a>'));
        $this->assertSame(1, substr_count(file_get_contents(resource_path('views/tracking/twenty_seven_month_check.blade.php')), '>All About Me</a>'));

        $html = $this->actingAs($this->owner)->get(route('ofsted-ready.inspection-dashboard'))->assertOk()->getContent();
        $this->assertStringNotContainsString('btn-sm" href="' . route('children.records') . '">Open</a>', $html);
        $this->assertStringContainsString('>Open Child files</a>', $html);
    }

    public function test_feed_rows_use_one_actions_menu_and_coming_up_is_a_list(): void
    {
        $feed = file_get_contents(resource_path('views/partials/home_feed.blade.php'));
        $this->assertStringNotContainsString('class="btn btn-primary btn-sm" aria-label="Delete" data-feed-delete', $feed);
        $this->assertStringContainsString('aria-label="Actions" title="Actions"', $feed);

        $html = $this->actingAs($this->owner)->get(route('home'))->assertOk()->getContent();
        $this->assertStringNotContainsString('nf-dashboard-calendar-grid', $html);
    }
}
