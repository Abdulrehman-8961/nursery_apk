<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        // Super admin
        $superAdminEmail = env('SUPER_ADMIN_EMAIL', 'superadmin@gmail.com');
        $superAdminPassword = env('SUPER_ADMIN_PASSWORD', 'admin123');
        $superAdminName = env('SUPER_ADMIN_NAME', 'Super Admin');

        User::updateOrCreate(
            ['email' => $superAdminEmail],
            [
                'name' => $superAdminName,
                'password' => Hash::make($superAdminPassword),
                'role' => 'super_admin',
                'email_verified_at' => now(),
                'remember_token' => Str::random(10),
            ]
        );

        // Nursery owner (for nursery_id=3)
        $nurseryOwnerEmail = env('DEMO_NURSERY_OWNER_EMAIL', 'owner3@nursery.test');
        $nurseryOwnerPassword = env('DEMO_NURSERY_OWNER_PASSWORD', 'password');

        User::updateOrCreate(
            ['email' => $nurseryOwnerEmail],
            [
                'name' => 'Nursery Owner (ID 3)',
                'password' => Hash::make($nurseryOwnerPassword),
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
                    'password' => Hash::make('password'),
                    'role' => 'staff',
                    'email_verified_at' => now(),
                    'remember_token' => Str::random(10),
                ]
            );
        }
    }
}

