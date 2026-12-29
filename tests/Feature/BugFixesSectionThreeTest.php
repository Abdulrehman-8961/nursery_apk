<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\IncidentReport;
use App\Models\Room;
use App\Support\ChildAge;
use App\Support\FeedText;
use App\Support\TodayCompliance;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** Client document, section 3 (bugs 3.1 to 3.10). */
class BugFixesSectionThreeTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
    }

    public function test_subscription_lives_under_settings_and_shows_its_real_status(): void
    {
        $this->nursery->forceFill([
            'payment_gateway' => 'square', 'gateway_status' => 'active', 'current_period_end' => now()->addDays(20),
        ])->save();

        $html = $this->actingAs($this->owner)->get(route('billing.subscribe'))->assertOk()->getContent();
        $this->assertStringContainsString('Your subscription is active', $html);
        $this->assertStringContainsString(now()->addDays(20)->format('d/m/Y'), $html);
        $this->assertStringNotContainsString('Activate your nursery', $html);

        // 3.1 / 3.3: no "Parent Payments" in Finance; the subscription is Settings > My subscription.
        $this->assertStringNotContainsString('>Parent Payments<', $html);
        $this->assertStringContainsString('<span class="nav-label">My subscription</span>', $html);
        $this->actingAs($this->owner)->get(route('finance.funding-codes'))->assertOk()->assertDontSee('Parent Payments');

        // The page hero is hidden site-wide, so the status and buttons must sit outside it.
        $visible = preg_replace('/<div class="page-hero">.*?<\/div>\s*<\/div>/s', '', $html);
        $this->assertStringContainsString('data-subscription-summary', $visible);
        $this->assertStringContainsString('href="' . route('billing.history') . '">Payment history</a>', $visible);
        $this->assertStringContainsString('href="' . route('finance.invoices') . '">Invoices</a>', $visible);
        foreach ([route('billing.history'), route('finance.invoices')] as $url) {
            $page = $this->actingAs($this->owner)->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('Back to my subscription</a>', preg_replace('/<div class="page-hero">.*?<\/div>\s*<\/div>/s', '', $page), $url);
            $this->assertStringNotContainsString('Parent Payments', $page, $url);
        }
    }

    public function test_nursery_setup_is_titled_nursery_details_once_it_exists(): void
    {
        $this->actingAs($this->owner)->get(route('nurseries.create'))->assertOk()
            ->assertSee('Nursery details')
            ->assertDontSee('Create your nursery');
    }

    public function test_rooms_can_be_deleted_only_when_empty_and_only_by_the_owner(): void
    {
        $spare = Room::forceCreate(['nursery_id' => $this->nursery->id, 'name' => 'Spare Room', 'is_visible' => true]);

        $this->actingAs($this->owner)->get(route('rooms.create'))->assertOk()
            ->assertSee('<h1 class="page-title">Rooms</h1>', false)
            ->assertSee(route('rooms.destroy', $spare));

        // Children in the room: refused, the room stays.
        $this->actingAs($this->owner)->delete(route('rooms.destroy', $this->room))
            ->assertRedirect(route('rooms.create'))->assertSessionHasErrors('room');
        $this->assertDatabaseHas('rooms', ['id' => $this->room->id]);

        $this->actingAs($this->makeStaff())->delete(route('rooms.destroy', $spare))->assertForbidden();

        $this->actingAs($this->owner)->delete(route('rooms.destroy', $spare))->assertRedirect(route('rooms.create'));
        $this->assertDatabaseMissing('rooms', ['id' => $spare->id]);

        // App: same rules through the API.
        $other = Room::forceCreate(['nursery_id' => $this->nursery->id, 'name' => 'Other Room', 'is_visible' => true]);
        Sanctum::actingAs($this->owner);
        $this->deleteJson("/api/v1/rooms/{$this->room->id}")->assertStatus(422);
        $this->deleteJson("/api/v1/rooms/{$other->id}")->assertOk();
        $this->assertDatabaseMissing('rooms', ['id' => $other->id]);
    }

    public function test_compliance_shows_nothing_recorded_instead_of_complete(): void
    {
        $rows = collect(TodayCompliance::rows($this->nursery, now()->toDateString(), null, [], 0, 1, 0))->keyBy('key');

        foreach (['medication', 'incidents', 'sleep', 'registers', 'safeguarding'] as $key) {
            $this->assertSame(TodayCompliance::NOTHING, $rows[$key]['status'], $key);
        }
        $this->assertNotSame('Complete', $rows['risk']['status']);

        $html = $this->actingAs($this->owner)->get('/home')->assertOk()->getContent();
        $this->assertStringContainsString(TodayCompliance::NOTHING, $html);

        Sanctum::actingAs($this->owner);
        $api = collect($this->getJson('/api/v1/home')->assertOk()->json('data.compliance_rows'))->keyBy('key');
        $this->assertSame(TodayCompliance::NOTHING, $api['safeguarding']['status']);
    }

    public function test_incident_report_says_it_shows_seven_days_and_can_show_all(): void
    {
        $old = IncidentReport::forceCreate([
            'nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'user_id' => $this->owner->id,
            'recorded_at' => now()->subDays(30), 'title' => 'Old bump',
        ]);
        $old->forceFill(['created_at' => now()->subDays(30)])->save();

        $this->actingAs($this->owner)->get(route('reports.incidents.index'))->assertOk()
            ->assertSee('Showing the last 7 days.')
            ->assertSee('0 record(s) found.');
        $this->actingAs($this->owner)->get(route('reports.incidents.index', ['all' => 1]))->assertOk()
            ->assertSee('Showing all dates.')
            ->assertSee('1 record(s) found.');
    }

    public function test_feed_says_what_happened_to_whom_and_by_whom(): void
    {
        $this->assertSame('Moishi Marelus signed in', FeedText::signTitle('Moishi Marelus', 'sign_in'));
        $this->assertSame('Moishi Marelus signed out', FeedText::signTitle('Moishi Marelus', 'sign_out'));
        $this->assertSame('Moishi arrived with grandma', FeedText::signTitle('Moishi', 'sign_in', '<name> arrived with grandma'));

        $this->assertStringNotContainsString(' about {{', file_get_contents(resource_path('views/partials/home_feed.blade.php')));
    }

    public function test_every_child_age_uses_one_format(): void
    {
        $now = now();
        $this->assertSame('1 year 2 months', ChildAge::label(new Child(['date_of_birth' => $now->copy()->subMonths(14)->subDay()]), $now));
        $this->assertSame('8 months', ChildAge::label(new Child(['date_of_birth' => $now->copy()->subMonths(8)->subDay()]), $now));
        $this->assertSame('2 years', ChildAge::label(new Child(['date_of_birth' => $now->copy()->subYears(2)]), $now));
        $this->assertSame('1 year', ChildAge::label(new Child(['age' => '1'])));
        $this->assertNull(ChildAge::label(new Child()));
    }
}
