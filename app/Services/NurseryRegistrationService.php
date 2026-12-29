<?php

namespace App\Services;

use App\Models\Nursery;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Creates a nursery owner account together with its nursery.
 * Shared by the mobile APIs (/api/mobile/register and /api/v1/auth/register).
 */
class NurseryRegistrationService
{
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', \App\Support\SpamName::rule()],
            'email' => ['required', 'email', 'max:255', 'unique:users,email', \App\Support\DisposableEmail::rule()],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'nursery_name' => ['required', 'string', 'max:255', \App\Support\SpamName::rule()],
            'phone' => ['nullable', 'string', 'max:50'],
            'city' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'timezone' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array{0: User, 1: Nursery}
     */
    public function register(array $validated): array
    {
        $timezone = $validated['timezone'] ?? config('app.timezone');
        if ($timezone && !in_array($timezone, \DateTimeZone::listIdentifiers(), true)) {
            throw ValidationException::withMessages([
                'timezone' => ['Please select a valid timezone.'],
            ]);
        }

        return DB::transaction(function () use ($validated, $timezone) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'nursery',
            ]);

            $nursery = Nursery::create([
                'user_id' => $user->id,
                'name' => $validated['nursery_name'],
                'phone' => $validated['phone'] ?? null,
                'city' => $validated['city'] ?? null,
                'country' => $validated['country'] ?? null,
                'timezone' => $timezone,
                'opening_days' => [],
                'opening_times' => [],
            ]);

            $user->nursery_id = $nursery->id;
            $user->save();

            event(new Registered($user));

            return [$user->fresh(), $nursery];
        });
    }
}
