<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class SmsService
{
    /**
     * @return array{available: bool, number: string, reason: ?string}
     */
    public function smsAvailability(?string $phoneNumber): array
    {
        $normalized = $this->normalizeNumber($phoneNumber);

        if ($normalized === '') {
            return [
                'available' => false,
                'number' => '',
                'reason' => 'SMS is unavailable because no parent phone number is saved.',
            ];
        }

        if (!preg_match('/^\+[1-9]\d{7,14}$/', $normalized)) {
            return [
                'available' => false,
                'number' => $normalized,
                'reason' => 'SMS is unavailable because this phone number is not in international format. Use a mobile number like +441234567890.',
            ];
        }

        $supportedCountryPrefixes = $this->supportedCountryPrefixes();
        if ($supportedCountryPrefixes !== []) {
            foreach ($supportedCountryPrefixes as $prefix) {
                if (str_starts_with($normalized, $prefix)) {
                    return [
                        'available' => true,
                        'number' => $normalized,
                        'reason' => null,
                    ];
                }
            }

            return [
                'available' => false,
                'number' => $normalized,
                'reason' => 'SMS is unavailable for this phone number because its country code is not supported by the SMS provider.',
            ];
        }

        return [
            'available' => true,
            'number' => $normalized,
            'reason' => null,
        ];
    }

    public function canSendTo(?string $phoneNumber): bool
    {
        return $this->smsAvailability($phoneNumber)['available'];
    }

    public function normalizeNumber(?string $phoneNumber): string
    {
        $number = trim((string) $phoneNumber);
        if ($number === '') {
            return '';
        }

        $number = preg_replace('/[^\d+]/', '', $number) ?? '';
        if (str_starts_with($number, '00')) {
            $number = '+' . substr($number, 2);
        }

        return $number;
    }

    public function send(string $to, string $message): array
    {
        $apiKey = trim((string) config('services.telnyx.api_key'));
        $messagingProfileId = trim((string) config('services.telnyx.messaging_profile_id'));
        $from = trim((string) config('services.telnyx.from'));
        $url = trim((string) config('services.telnyx.messages_url', 'https://api.telnyx.com/v2/messages'));
        $timeout = (int) config('services.telnyx.timeout', 30);

        $availability = $this->smsAvailability($to);
        if (!$availability['available']) {
            throw new RuntimeException((string) $availability['reason']);
        }

        $to = $availability['number'];
        $message = trim($message);

        if ($apiKey === '') {
            throw new RuntimeException('TELNYX_API_KEY is not configured.');
        }

        if ($messagingProfileId === '') {
            throw new RuntimeException('TELNYX_MESSAGING_PROFILE_ID is not configured.');
        }

        if ($from === '') {
            throw new RuntimeException('TELNYX_FROM is not configured.');
        }

        if ($url === '') {
            throw new RuntimeException('TELNYX_MESSAGES_URL is not configured.');
        }

        if ($message === '') {
            throw new RuntimeException('SMS message is missing.');
        }

        $response = Http::asJson()
            ->acceptJson()
            ->timeout(max(1, $timeout))
            ->withToken($apiKey)
            ->post($url, [
                'from' => $from,
                'to' => $to,
                'text' => $message,
                'messaging_profile_id' => $messagingProfileId,
            ])
            ->throw();

        return $response->json() ?? [];
    }

    /**
     * @return array<int, string>
     */
    private function supportedCountryPrefixes(): array
    {
        $configured = config('services.telnyx.supported_country_prefixes', []);

        if (is_string($configured)) {
            $configured = explode(',', $configured);
        }

        if (!is_array($configured)) {
            return [];
        }

        $prefixes = [];
        foreach ($configured as $prefix) {
            $prefix = trim((string) $prefix);
            if ($prefix === '' || !preg_match('/^\+[1-9]\d{0,4}$/', $prefix)) {
                continue;
            }

            $prefixes[] = $prefix;
        }

        $prefixes = array_values(array_unique($prefixes));
        usort($prefixes, fn(string $a, string $b): int => strlen($b) <=> strlen($a));

        return $prefixes;
    }
}
