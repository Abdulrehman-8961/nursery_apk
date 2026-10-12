<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class SmsService
{
    public function send(string $to, string $message): void
    {
        $url = trim((string) config('services.sms_gateway.url'));
        $token = trim((string) config('services.sms_gateway.token'));
        $sim = trim((string) config('services.sms_gateway.sim', '1'));

        if ($url === '') {
            throw new RuntimeException('SMS_GATEWAY_URL is not configured.');
        }

        $request = Http::acceptJson()->timeout(15);

        if ($token !== '') {
            $request = $request->withToken($token);
        }

        $request->post($url, [
                'phone' => $to,
                'message' => $message,
                'sim' => $sim !== '' ? $sim : '1',
            ])
            ->throw();
    }
}
