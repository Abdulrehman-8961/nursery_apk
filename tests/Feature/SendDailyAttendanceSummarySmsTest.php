<?php

namespace Tests\Feature;

use App\Models\AttendanceDispatchLog;
use App\Models\Child;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SendDailyAttendanceSummarySmsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_daily_attendance_sms_skips_unsupported_parent_numbers(): void
    {
        Http::fake();

        [$nursery, $child] = $this->createNurseryChild([
            'parent_phone' => '07878 246699',
        ]);

        $this->artisan('attendance:send-daily', [
            '--date' => '2026-05-04',
            '--nursery_id' => $nursery->id,
            '--sms' => true,
        ])->assertExitCode(0);

        $log = AttendanceDispatchLog::query()
            ->where('child_id', $child->id)
            ->where('channel', 'sms')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('skipped', $log->status);
        $this->assertSame('07878246699', $log->to);
        $this->assertStringContainsString('international format', (string) $log->error_message);

        Http::assertNothingSent();
    }

    private function createNurseryChild(array $childAttributes = []): array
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

        $room = Room::create([
            'nursery_id' => $nursery->id,
            'name' => 'Sunflowers',
        ]);

        $child = Child::create(array_merge([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'name' => 'Mina',
        ], $childAttributes));

        return [$nursery, $child];
    }
}
