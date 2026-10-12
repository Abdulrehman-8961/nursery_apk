<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class AppSettingsService
{
    private function cacheKey(?int $nurseryId, string $group, string $key): string
    {
        return 'app_settings:' . ($nurseryId ?? 'global') . ':' . $group . ':' . $key;
    }

    public function get(?int $nurseryId, string $group, string $key, ?string $default = null): ?string
    {
        $cacheKey = $this->cacheKey($nurseryId, $group, $key);

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($nurseryId, $group, $key, $default) {
            $setting = AppSetting::query()
                ->where('nursery_id', $nurseryId)
                ->where('group', $group)
                ->where('key', $key)
                ->first();

            if (!$setting) {
                return $default;
            }

            return $setting->decrypted_value ?? $default;
        });
    }

    public function set(?int $nurseryId, string $group, string $key, ?string $value, bool $encrypt = false): void
    {
        $storedValue = $value;
        if ($encrypt && $value !== null && $value !== '') {
            $storedValue = Crypt::encryptString($value);
        }

        AppSetting::query()->updateOrCreate(
            ['nursery_id' => $nurseryId, 'group' => $group, 'key' => $key],
            ['value' => $storedValue, 'is_encrypted' => $encrypt]
        );

        Cache::forget($this->cacheKey($nurseryId, $group, $key));
    }
}

