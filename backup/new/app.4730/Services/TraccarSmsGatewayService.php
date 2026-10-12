<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TraccarSmsGatewayService
{
    public function send(?int $nurseryId, AppSettingsService $settings, string $toPhone, string $message): bool
    {
        $enabled = $settings->get($nurseryId, 'sms', 'enabled', '0') === '1';
        if (!$enabled) {
            return false;
        }

        $baseUrl = trim((string) $settings->get($nurseryId, 'sms', 'base_url', ''));
        $token = trim((string) $settings->get($nurseryId, 'sms', 'token', ''));
        $sendPath = trim((string) $settings->get($nurseryId, 'sms', 'send_path', '/send'));
        $timeout = (int) ($settings->get($nurseryId, 'sms', 'timeout_seconds', '3') ?? 3);
        $timeout = max(1, min(15, $timeout));

        if ($baseUrl === '' || $token === '') {
            if (config('app.debug')) {
                Log::debug('SMS gateway config missing; skipping SMS', ['nursery_id' => $nurseryId]);
            }
            return false;
        }

        $toPhone = trim($toPhone);
        if ($toPhone === '' || trim($message) === '') {
            if (config('app.debug')) {
                Log::debug('SMS missing phone or message; skipping SMS', ['nursery_id' => $nurseryId]);
            }
            return false;
        }

        if ($sendPath === '') {
            $sendPath = '/send';
        }
        if ($sendPath[0] !== '/') {
            $sendPath = '/' . $sendPath;
        }

        $authHeader = $token;
        if (!str_starts_with(strtolower($token), 'bearer ')) {
            // Some gateways expect raw token, others expect Bearer; send raw token as-is by default.
            // Admin can paste "Bearer xxx" if their gateway requires it.
            $authHeader = $token;
        }

        try {
            $response = Http::timeout($timeout)
                ->connectTimeout(min(5, $timeout))
                ->withHeaders([
                    'Authorization' => $authHeader,
                    'Accept' => 'application/json',
                ])
                ->post(rtrim($baseUrl, '/') . $sendPath, [
                    'to' => $toPhone,
                    'message' => $message,
                ]);

            if (config('app.debug') && !$response->successful()) {
                Log::debug('SMS gateway response not successful', [
                    'nursery_id' => $nurseryId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }

            return $response->successful();
        } catch (\Throwable $e) {
            if (config('app.debug')) {
                Log::debug('SMS gateway request failed', [
                    'nursery_id' => $nurseryId,
                    'error' => $e->getMessage(),
                ]);
            }
            return false;
        }
    }
}
