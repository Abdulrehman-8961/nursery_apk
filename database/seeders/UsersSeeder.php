<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Demo owner and staff for nursery_id=3. Local and test databases only. */
class UsersSeeder extends Seeder
{
    public function run(): void
    {
        SeederGuard::forbidOnProduction(self::class);

        $this->call(SuperAdminSeeder::class);

        // Nursery owner (for nursery_id=3)
        $nurseryOwnerEmail = env('DEMO_NURSERY_OWNER_EMAIL', 'owner3@nursery.test');
        $demoPassword = SeederGuard::requireEnv('DEMO_USER_PASSWORD');

        User::updateOrCreate(
            ['email' => $nurseryOwnerEmail],
            [
                'name' => 'Nursery Owner (ID 3)',
                'password' => Hash::make($demoPassword),
                'role' => 'nursery',
                'email_verified_at' => now(),
                'remember_token' => Str::random(10),
            ]
        );

        // Staff users (attached to nursery_id=3 by NurserySeeder)
        foreach ([
            ['email' => 'staff1@nursery.test', 'name' => 'Staff One'],
            ['email' => 'staff2@nursery.test', 'name' => 'Staff Two'],
        ] as $staff) {
            User::updateOrCreate(
                ['email' => $staff['email']],
                [
                    'name' => $staff['name'],
                    'password' => Hash::make($demoPassword),
                    'role' => 'staff',
                    'email_verified_at' => now(),
                    'remember_token' => Str::random(10),
                ]
            );
        }
    }
}
