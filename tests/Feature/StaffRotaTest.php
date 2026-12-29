<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\RotaShift;
use App\Models\Sign;
use App\Models\StaffAttendanceSession;
use App\Services\StaffRota;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** Section 8: staff rota (shifts, copy week, cover check) and live ratios from sign-ins. */
class StaffRotaTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        // Thursday 19 November 2026, 10:30 in London.
        Carbon::setTestNow(Carbon::parse('2026-11-19 10:30:00', 'Europe/London'));
        $this->createNursery();
        $this->nursery->update(['timezone' => 'Europe/London']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_owner_plans_shifts_and_copies_last_week(): void
    {
        $staff = $this->makeStaff(['name' => 'Sam Staff']);

        $this->actingAs($this->owner)->post(route('staff.rota.shifts.store'), [
            'user_id' => $staff->id, 'room_id' => $this->room->id, 'shift_date' => '2026-11-16',
            'start_time' => '08:00', 'end_time' => '16:30', 'break_minutes' => 30,
            'repeat_days' => ['2026-11-17', '2026-11-18'],
        ])->assertRedirect(route('staff.rota', ['week' => '2026-11-16']));
        $this->assertSame(3, RotaShift::where('user_id', $staff->id)->count());

        $html = $this->actingAs($this->owner)->get(route('staff.rota', ['week' => '2026-11-18']))->assertOk()->getContent();
        $this->assertStringContainsString('Sam Staff', $html);
        $this->assertStringContainsString('08:00–16:30', $html);
        $this->assertStringContainsString('>24<', $html); // 3 × 8 hours after breaks

        $this->actingAs($this->owner)->post(route('staff.rota.shifts.store'), [
            'user_id' => $staff->id, 'shift_date' => '2026-11-16', 'start_time' => '16:00', 'end_time' => '09:00',
        ])->assertSessionHasErrors('end_time');

        $this->actingAs($this->owner)->post(route('staff.rota.copy-week'), ['week' => '2026-11-23']);
        $this->assertSame(3, RotaShift::whereBetween('shift_date', ['2026-11-23', '2026-11-29'])->count());
        // Copying again adds nothing.
        $this->actingAs($this->owner)->post(route('staff.rota.copy-week'), ['week' => '2026-11-23']);
        $this->assertSame(3, RotaShift::whereBetween('shift_date', ['2026-11-23', '2026-11-29'])->count());

        // Staff can see the rota, not change it.
        $this->actingAs($staff)->get(route('staff.rota'))->assertOk()->assertDontSee('Add a shift');
        $this->actingAs($staff)->post(route('staff.rota.shifts.store'), ['user_id' => $staff->id, 'shift_date' => '2026-11-19', 'start_time' => '08:00', 'end_time' => '12:00'])->assertForbidden();
    }

    public function test_cover_check_uses_bookings_and_eyfs_ratios(): void
    {
        // Three babies (under 2) booked full days on Thursdays: EYFS needs 1 adult.
        $this->child->update(['date_of_birth' => '2025-06-01', 'booking_full_day' => true, 'booking_full_day_days' => ['thu']]);
        foreach (['Baby Two', 'Baby Three', 'Baby Four'] as $name) {
            Child::create(['nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'name' => $name, 'date_of_birth' => '2025-03-01',
                'country_of_birth' => 'UK', 'first_language' => 'English', 'booking_full_day' => true, 'booking_full_day_days' => ['thu']]);
        }
        $weekStart = Carbon::parse('2026-11-16');

        $cover = StaffRota::cover($this->nursery, $weekStart, collect());
        $thursday = $cover[0]['days']['2026-11-19'];
        $this->assertSame(4, $thursday['am']['children']);
        $this->assertSame(2, $thursday['am']['needed']); // 4 babies at 1:3
        $this->assertSame(2, $thursday['am']['short']);

        // A room ratio, when set, wins: 1 adult to 4.
        $this->room->update(['ratio_teachers' => 1, 'ratio_children' => 4]);
        $cover = StaffRota::cover($this->nursery, $weekStart, collect());
        $this->assertSame(1, $cover[0]['days']['2026-11-19']['am']['needed']);
    }

    public function test_live_ratios_count_children_and_staff_signed_in_now(): void
    {
        $staff = $this->makeStaff(['name' => 'Sam Staff']);
        $late = $this->makeStaff(['name' => 'Lee Late']);
        $this->child->update(['date_of_birth' => '2025-06-01']);
        $sign = Sign::create(['nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'user_id' => $this->owner->id, 'signed_at' => '2026-11-19 08:00:00', 'sign_type' => 'sign_in']);
        $sign->children()->attach($this->child->id);
        RotaShift::create(['nursery_id' => $this->nursery->id, 'user_id' => $late->id, 'room_id' => $this->room->id, 'shift_date' => '2026-11-19', 'start_time' => '09:00', 'end_time' => '17:00']);

        $live = StaffRota::live($this->nursery);
        $row = collect($live['rooms'])->firstWhere('room.id', $this->room->id);
        $this->assertSame(1, $row['children']);
        $this->assertSame(0, $row['staff_count']);
        $this->assertSame(1, $row['needed']);
        $this->assertFalse($row['ok']);
        $this->assertSame(['Lee Late (09:00–17:00)'], $row['rota_not_signed_in']);

        StaffAttendanceSession::create(['nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'staff_user_id' => $staff->id,
            'recorded_by_user_id' => $this->owner->id, 'session_date' => '2026-11-19', 'period' => 'am', 'sequence' => 1, 'checked_in_at' => now()]);
        $row = collect(StaffRota::live($this->nursery)['rooms'])->firstWhere('room.id', $this->room->id);
        $this->assertTrue($row['ok']);
        $this->assertSame(['Sam Staff'], $row['staff']);

        $this->actingAs($staff)->get(route('staff.ratios'))->assertOk()->assertSee('In ratio')->assertSee('Lee Late');
        $this->actingAs($this->owner)->get(route('staff.records.sign-in-out'))->assertOk()->assertSee(route('staff.rota'));
    }
}
