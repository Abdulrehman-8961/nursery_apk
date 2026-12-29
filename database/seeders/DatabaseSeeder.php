<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * On the live site only the super admin is seeded (from .env). Demo users, the demo
     * nursery and its children are added on local and test databases only.
     *
     * @return void
     */
    public function run()
    {
        if (app()->environment('production')) {
            $this->call(SuperAdminSeeder::class);

            return;
        }

        $this->call(UsersSeeder::class);
        $this->call(NurserySeeder::class);
        $this->call(DemoNurserySeeder::class);
    }
}
