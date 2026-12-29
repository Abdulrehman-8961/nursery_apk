<?php

namespace Database\Seeders;

use App\Models\Child;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\Sign;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * LOCAL ONLY: a demo nursery with made-up children, for Play Store screenshots.
 * Never run this on the live server.
 *
 *   php artisan db:seed --class=PlayStoreDemoSeeder
 *
 * Login: demo@nurseryflow.test / the password below.
 */
class PlayStoreDemoSeeder extends Seeder
{
    public const EMAIL = 'demo@nurseryflow.test';
    public const PASSWORD = 'Sunbeam-Demo-4827';

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('PlayStoreDemoSeeder is for local use only.');
            return;
        }

        $user = User::query()->firstOrNew(['email' => self::EMAIL]);
        $user->forceFill([
            'name' => 'Sarah Mitchell',
            'password' => Hash::make(self::PASSWORD),
            'role' => 'nursery',
            'email_verified_at' => now(),
        ])->save();

        $nursery = Nursery::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['name' => 'Little Acorns Nursery']
        );
        $nursery->forceFill([
            'name' => 'Little Acorns Nursery',
            'operation' => 'private',
            'country' => 'United Kingdom',
            'city' => 'London',
            'timezone' => 'Europe/London',
            'billing_enabled' => false,
        ])->save();

        $user->forceFill(['nursery_id' => $nursery->id])->save();

        // Start clean each run.
        Sign::query()->where('nursery_id', $nursery->id)->each(function (Sign $sign) {
            $sign->children()->detach();
            $sign->delete();
        });
        Child::query()->where('nursery_id', $nursery->id)->delete();
        Room::query()->where('nursery_id', $nursery->id)->delete();

        $rooms = [
            'Baby Room' => Room::create(['nursery_id' => $nursery->id, 'name' => 'Baby Room', 'is_visible' => true, 'capacity' => 9, 'age_group' => '0-2 years', 'ratio_teachers' => 1, 'ratio_children' => 3]),
            'Toddler Room' => Room::create(['nursery_id' => $nursery->id, 'name' => 'Toddler Room', 'is_visible' => true, 'capacity' => 12, 'age_group' => '2-3 years', 'ratio_teachers' => 1, 'ratio_children' => 4]),
        ];

        // Two staff members signed in this morning, so the staff ratio looks normal.
        $today = now('Europe/London');
        foreach ([['Hannah Price', 'Baby Room'], ['Tom Ellis', 'Toddler Room']] as $i => [$staffName, $staffRoom]) {
            $staff = User::query()->firstOrNew(['email' => 'staff' . ($i + 1) . '@nurseryflow.test']);
            $staff->forceFill([
                'name' => $staffName,
                'password' => Hash::make(\Illuminate\Support\Str::random(32)),
                'role' => 'staff',
                'nursery_id' => $nursery->id,
                'email_verified_at' => now(),
            ])->save();

            DB::table('staff_attendance_sessions')->where('staff_user_id', $staff->id)->delete();
            DB::table('staff_attendance_sessions')->insert([
                'nursery_id' => $nursery->id,
                'room_id' => $rooms[$staffRoom]->id,
                'staff_user_id' => $staff->id,
                'recorded_by_user_id' => $user->id,
                'session_date' => $today->toDateString(),
                'period' => 'am',
                'checked_in_at' => $today->copy()->setTime(7, 50 + $i * 5),
                'checked_out_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $children = [
            ['Amelia Hughes', 'female', '2024-03-14', 'Baby Room', 'Emma Hughes'],
            ['Oliver Bennett', 'male', '2023-11-02', 'Toddler Room', 'James Bennett'],
            ['Isla Carter', 'female', '2024-06-21', 'Baby Room', 'Sophie Carter'],
            ['Noah Turner', 'male', '2023-08-09', 'Toddler Room', 'Daniel Turner'],
            ['Ava Robinson', 'female', '2023-09-30', 'Toddler Room', 'Laura Robinson'],
            ['Leo Walker', 'male', '2024-01-17', 'Baby Room', 'Mark Walker'],
        ];

        $created = [];
        foreach ($children as $i => [$name, $gender, $dob, $room, $parent]) {
            $child = new Child();
            $child->forceFill([
                'nursery_id' => $nursery->id,
                'room_id' => $rooms[$room]->id,
                'name' => $name,
                'gender' => $gender,
                'date_of_birth' => $dob,
                'first_language' => 'English',
                'parent_name' => $parent,
                'parent_email' => 'parent' . ($i + 1) . '@example.com',
                'parent_phone' => '07700 900' . str_pad((string) (100 + $i), 3, '0', STR_PAD_LEFT),
                // 07700 900xxx is Ofcom's reserved range for fiction: no real phone.
                'parent_receives_text_messages' => true,
            ])->save();
            $created[] = $child;
        }

        // Four children signed in this morning, so the dashboard shows people present.
        $morning = now('Europe/London')->setTime(8, 15);
        foreach (array_slice($created, 0, 4) as $i => $child) {
            $sign = Sign::create([
                'nursery_id' => $nursery->id,
                'room_id' => $child->room_id,
                'user_id' => $user->id,
                'signed_at' => $morning->copy()->addMinutes($i * 7),
                'sign_type' => 'sign_in',
            ]);
            $sign->children()->sync([$child->id]);
        }

        $this->command?->info('Demo nursery ready: ' . self::EMAIL);
    }
}
