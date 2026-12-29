<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NurserySeeder extends Seeder
{
    public function run(): void
    {
        SeederGuard::forbidOnProduction(self::class);

        $nurseryId = 3;
        $ownerEmail = env('DEMO_NURSERY_OWNER_EMAIL', 'owner3@nursery.test');
        $owner = User::where('email', $ownerEmail)->first();

        if (!$owner) {
            throw new \RuntimeException("NurserySeeder: nursery owner user not found for email={$ownerEmail}. Run UsersSeeder first.");
        }

        // We want a stable nursery_id=3 without relying on mass-assigning "id".
        DB::table('nurseries')->updateOrInsert(
            ['id' => $nurseryId],
            [
                'user_id' => $owner->id,
                'name' => env('DEMO_NURSERY_NAME', 'Nursery #3'),
                'operation' => null,
                'address' => null,
                'country' => null,
                'state' => null,
                'city' => null,
                'postal_code' => null,
                'phone' => null,
                'logo_path' => null,
                'opening_days' => json_encode(['monday', 'tuesday', 'wednesday', 'thursday', 'friday']),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // Ensure owner + staff are attached to nursery_id=3 for app logic that uses users.nursery_id.
        $owner->nursery_id = $nurseryId;
        $owner->save();

        User::where('role', 'staff')
            ->whereIn('email', ['staff1@nursery.test', 'staff2@nursery.test'])
            ->update(['nursery_id' => $nurseryId]);
    }
}

