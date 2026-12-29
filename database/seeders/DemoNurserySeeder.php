<?php

namespace Database\Seeders;

use App\Models\Child;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\Sign;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoNurserySeeder extends Seeder
{
    public function run(): void
    {
        SeederGuard::forbidOnProduction(self::class);

        $nurseryId = 3;
        $nursery = Nursery::find($nurseryId);
        if (!$nursery) {
            throw new \RuntimeException("DemoNurserySeeder: nursery_id={$nurseryId} not found.");
        }

        $owner = User::find($nursery->user_id);
        if (!$owner) {
            $owner = User::where('nursery_id', $nursery->id)->orderBy('id')->first();
        }
        if (!$owner) {
            throw new \RuntimeException("DemoNurserySeeder: no user found for nursery_id={$nurseryId} (needed for signs.user_id).");
        }

        $room = Room::where('nursery_id', $nursery->id)->orderBy('id')->first();
        if (!$room) {
            // Children require room_id; creating a room is the smallest safe fallback.
            $room = Room::create([
                'nursery_id' => $nursery->id,
                'name' => 'Room A',
                'capacity' => 20,
                'age_group' => 'Mixed',
            ]);
        }

        $children = [];
        foreach ([
            'Demo - Ayaan Khan',
            'Demo - Hania Ali',
            'Demo - Ibrahim Ahmed',
            'Demo - Noor Fatima',
            'Demo - Zain Malik',
        ] as $childName) {
            $children[] = Child::updateOrCreate(
                ['nursery_id' => $nursery->id, 'name' => $childName],
                [
                    'room_id' => $room->id,
                    'date_of_birth' => now()->subYears(3)->subMonths(random_int(0, 24))->toDateString(),
                    'parent_name' => 'Parent of ' . $childName,
                    'parent_email' => 'demo.' . crc32($childName) . '@example.com',
                    'parent_phone' => '+1 555 ' . random_int(100, 999) . '-' . random_int(1000, 9999),
                ]
            );
        }

        // Keep seeding idempotent without touching real data: remove prior demo signs only.
        Sign::where('nursery_id', $nursery->id)
            ->where('note', 'like', 'DEMO:%')
            ->delete();

        $today = Carbon::today();
        // Seed 10 business days of attendance.
        $daysSeeded = 0;
        $cursor = $today->copy();
        while ($daysSeeded < 10) {
            if (in_array($cursor->dayOfWeekIso, [6, 7], true)) {
                $cursor->subDay();
                continue;
            }

            $signInAt = $cursor->copy()->setTime(9, 0);
            $signOutAt = $cursor->copy()->setTime(15, 30);

            // Some kids absent on some days to make reports interesting.
            $presentChildren = collect($children)
                ->filter(function (Child $child) use ($cursor) {
                    $hash = crc32($child->id . '|' . $cursor->toDateString());
                    return ($hash % 10) >= 2; // ~80% attendance
                })
                ->values();

            if ($presentChildren->isEmpty()) {
                $cursor->subDay();
                $daysSeeded++;
                continue;
            }

            $signIn = Sign::create([
                'nursery_id' => $nursery->id,
                'room_id' => $room->id,
                'user_id' => $owner->id,
                'signed_at' => $signInAt,
                'sign_type' => 'sign_in',
                'note' => 'DEMO: Attendance: Sign In',
            ]);
            $signIn->children()->sync($presentChildren->pluck('id')->all());

            // Some early pickups.
            $earlyPickupChildren = $presentChildren
                ->filter(fn (Child $child) => (crc32('early|' . $child->id . '|' . $cursor->toDateString()) % 10) === 0)
                ->values();

            $normalPickupChildren = $presentChildren
                ->reject(fn (Child $child) => $earlyPickupChildren->contains('id', $child->id))
                ->values();

            if ($earlyPickupChildren->isNotEmpty()) {
                $earlySignOut = Sign::create([
                    'nursery_id' => $nursery->id,
                    'room_id' => $room->id,
                    'user_id' => $owner->id,
                    'signed_at' => $cursor->copy()->setTime(13, 30),
                    'sign_type' => 'sign_out',
                    'note' => 'DEMO: Attendance: Early pickup',
                ]);
                $earlySignOut->children()->sync($earlyPickupChildren->pluck('id')->all());
            }

            if ($normalPickupChildren->isNotEmpty()) {
                $signOut = Sign::create([
                    'nursery_id' => $nursery->id,
                    'room_id' => $room->id,
                    'user_id' => $owner->id,
                    'signed_at' => $signOutAt,
                    'sign_type' => 'sign_out',
                    'note' => 'DEMO: Attendance: Sign Out',
                ]);
                $signOut->children()->sync($normalPickupChildren->pluck('id')->all());
            }

            $cursor->subDay();
            $daysSeeded++;
        }
    }
}
