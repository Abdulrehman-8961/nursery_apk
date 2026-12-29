<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SuperAdminSeeder extends Seeder
{
    /**
     * Creates or updates the super admin from .env. There is no default email or password:
     * the seeder stops with an error when SUPER_ADMIN_EMAIL or SUPER_ADMIN_PASSWORD is missing.
     */
    public function run()
    {
        $email = SeederGuard::requireEnv('SUPER_ADMIN_EMAIL');
        $password = SeederGuard::requireStrongPassword('SUPER_ADMIN_PASSWORD');
        $name = env('SUPER_ADMIN_NAME', 'Super Admin');

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => 'super_admin',
                'email_verified_at' => now(),
                'remember_token' => Str::random(10),
            ]
        );
    }
}
