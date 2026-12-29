<?php

namespace Tests\Feature\Api\V1\Concerns;

use App\Models\Child;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

trait CreatesNursery
{
    protected User $owner;
    protected Nursery $nursery;
    protected Room $room;
    protected Child $child;

    protected function createNursery(array $nurseryAttributes = []): void
    {
        $this->owner = $this->makeUser('nursery');

        $this->nursery = Nursery::forceCreate(array_merge([
            'user_id' => $this->owner->id,
            'name' => 'API Test Nursery ' . Str::random(6),
            'timezone' => 'Europe/London',
            'opening_days' => [],
            'opening_times' => [],
            // Existing nurseries: billing off unless a test turns it on.
            'billing_enabled' => false,
        ], $nurseryAttributes));

        $this->owner->forceFill(['nursery_id' => $this->nursery->id])->save();

        $this->room = Room::forceCreate([
            'nursery_id' => $this->nursery->id,
            'name' => 'Rainbow Room',
            'is_visible' => true,
            'capacity' => 12,
        ]);

        $this->child = Child::forceCreate([
            'nursery_id' => $this->nursery->id,
            'room_id' => $this->room->id,
            'name' => 'Ada Lovelace',
            'date_of_birth' => '2024-03-01',
            'parent_name' => 'Parent One',
            'parent_email' => 'parent-' . Str::random(6) . '@example.test',
        ]);
    }

    protected function makeUser(string $role, array $attributes = []): User
    {
        return User::forceCreate(array_merge([
            'name' => ucfirst($role) . ' User',
            'email' => $role . '-' . Str::uuid() . '@example.test',
            'password' => Hash::make('password123'),
            'role' => $role,
            'email_verified_at' => now(),
        ], $attributes));
    }

    protected function makeStaff(array $attributes = []): User
    {
        $staff = $this->makeUser('staff', array_merge(['nursery_id' => $this->nursery->id], $attributes));
        $staff->rooms()->attach($this->room->id);

        return $staff;
    }

    protected function actingAsOwner(): User
    {
        Sanctum::actingAs($this->owner);

        return $this->owner;
    }
}
