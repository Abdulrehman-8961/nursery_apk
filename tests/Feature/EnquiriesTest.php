<?php

namespace Tests\Feature;

use App\Mail\NewEnquiryMail;
use App\Models\Child;
use App\Models\Enquiry;
use App\Services\Enquiries;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** Section 8: public enquiry form, pipeline, waiting list order, enrolment and occupancy forecast. */
class EnquiriesTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-19 10:00:00');
        $this->createNursery();
        $this->room->update(['capacity' => 2]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_family_enquires_through_the_public_form(): void
    {
        Mail::fake();
        $url = Enquiries::formUrl($this->nursery->fresh());
        $this->get($url)->assertOk()->assertSee('Enquire about a place');

        $token = $this->nursery->fresh()->enquiry_form_token;
        $this->post(route('enquiry-form.submit', $token), ['child_name' => 'Noah', 'parent_name' => 'Ana', 'session_type' => 'full_day', 'consent' => '1'])
            ->assertSessionHasErrors('parent_email');
        $this->post(route('enquiry-form.submit', $token), [
            'child_name' => 'Noah Lee', 'child_date_of_birth' => '2025-01-10', 'parent_name' => 'Ana Lee', 'parent_email' => 'ana@example.test',
            'preferred_start_date' => '2027-01-04', 'session_type' => 'morning', 'days' => ['mon', 'wed'], 'consent' => '1',
            'room_id' => $this->room->id,
        ])->assertRedirect(route('enquiry-form.show', $token));

        $enquiry = Enquiry::where('child_name', 'Noah Lee')->firstOrFail();
        $this->assertSame('web_form', $enquiry->source);
        $this->assertSame('new', $enquiry->status);
        $this->assertNull($enquiry->room_id); // families cannot pick a room
        $this->assertSame('Mornings: Mon, Wed', $enquiry->sessionsText());
        Mail::assertSent(NewEnquiryMail::class, fn ($mail) => $mail->hasTo($this->owner->email));

        // Bots that fill the hidden field are ignored.
        $this->post(route('enquiry-form.submit', $token), ['website' => 'spam', 'child_name' => 'Bot', 'parent_name' => 'Bot', 'parent_email' => 'b@x.test', 'session_type' => 'full_day', 'consent' => '1']);
        $this->assertSame(0, Enquiry::where('child_name', 'Bot')->count());

        $this->actingAs($this->owner)->get(route('enquiries.index'))->assertOk()->assertSee('Noah Lee')->assertSee($url);
        $this->actingAs($this->owner)->get(route('children.index'))->assertOk()->assertSee(route('enquiries.index'));
    }

    public function test_waiting_list_order_and_enrolment(): void
    {
        $late = Enquiries::create($this->nursery, ['child_name' => 'Late Start', 'parent_name' => 'P1', 'session_type' => 'full_day', 'days' => ['mon'], 'preferred_start_date' => '2027-03-01', 'status' => 'waiting', 'room_id' => $this->room->id], 'staff', $this->owner);
        $early = Enquiries::create($this->nursery, ['child_name' => 'Early Start', 'parent_name' => 'P2', 'parent_email' => 'p2@example.test', 'child_date_of_birth' => '2025-02-02', 'session_type' => 'full_day', 'days' => ['tue', 'thu'], 'preferred_start_date' => '2027-01-04', 'status' => 'waiting', 'room_id' => $this->room->id], 'staff', $this->owner);

        $this->assertSame(['Early Start', 'Late Start'], Enquiries::waitingList($this->nursery)->pluck('child_name')->all());
        $this->actingAs($this->owner)->get(route('enquiries.show', $late))->assertOk()->assertSee('Waiting list #2');

        // Staff can update but only the owner enrols.
        $staff = $this->makeStaff();
        $this->actingAs($staff)->put(route('enquiries.update', $late), ['child_name' => 'Late Start', 'parent_name' => 'P1', 'session_type' => 'full_day', 'status' => 'visit_booked', 'visit_at' => '2026-11-25 10:00'])->assertSessionHasNoErrors();
        $this->assertSame('visit_booked', $late->fresh()->status);
        $this->actingAs($staff)->post(route('enquiries.enrol', $early), ['room_id' => $this->room->id])->assertForbidden();

        $this->actingAs($this->owner)->post(route('enquiries.enrol', $early), ['room_id' => $this->room->id, 'start_date' => '2027-01-04'])
            ->assertRedirect();
        $child = Child::where('name', 'Early Start')->firstOrFail();
        $this->assertTrue($child->booking_full_day);
        $this->assertSame(['tue', 'thu'], $child->booking_full_day_days);
        $this->assertSame('2027-01-04', $child->booking_period_from->toDateString());
        $this->assertSame('p2@example.test', $child->parent_email);
        $this->assertSame('enrolled', $early->fresh()->status);
        $this->actingAs($this->owner)->post(route('enquiries.enrol', $early), ['room_id' => $this->room->id])->assertSessionHasErrors('enrol');
    }

    public function test_occupancy_forecast_counts_staying_children_and_offers(): void
    {
        // The existing child stays; another leaves at the end of December; one family is offered a February start.
        Child::create(['nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'name' => 'Leaver', 'booking_period_to' => '2026-12-31']);
        Enquiries::create($this->nursery, ['child_name' => 'Starter', 'parent_name' => 'P', 'session_type' => 'full_day', 'preferred_start_date' => '2027-02-01', 'status' => 'offered', 'room_id' => $this->room->id], 'staff');
        Enquiries::create($this->nursery, ['child_name' => 'Hopeful', 'parent_name' => 'P', 'session_type' => 'full_day', 'preferred_start_date' => '2027-01-15', 'status' => 'waiting', 'room_id' => $this->room->id], 'staff');

        $forecast = Enquiries::occupancy($this->nursery, 4);
        $row = collect($forecast['rooms'])->firstWhere('room.id', $this->room->id)['months'];
        $this->assertSame(['staying' => 2, 'starters' => 0, 'waiting' => 0, 'free' => 0], array_intersect_key($row['2026-12'], array_flip(['staying', 'starters', 'waiting', 'free'])));
        $this->assertSame(1, $row['2027-01']['staying']);
        $this->assertSame(1, $row['2027-01']['waiting']);
        $this->assertSame(1, $row['2027-01']['free']);
        $this->assertSame(1, $row['2027-02']['starters']);
        $this->assertSame(0, $row['2027-02']['free']);

        $this->actingAs($this->owner)->get(route('enquiries.occupancy'))->assertOk()->assertSee('Occupancy forecast')->assertSee('Feb 2027');
    }
}
