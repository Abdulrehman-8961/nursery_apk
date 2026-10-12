<?php

namespace App\Services;

class MailSettingsService
{
    public function apply(?int $nurseryId, AppSettingsService $settings): void
    {
        $host = $settings->get($nurseryId, 'smtp', 'host');
        $port = $settings->get($nurseryId, 'smtp', 'port');
        $username = $settings->get($nurseryId, 'smtp', 'username');
        $password = $settings->get($nurseryId, 'smtp', 'password');
        $encryption = $settings->get($nurseryId, 'smtp', 'encryption');
        $fromAddress = $settings->get($nurseryId, 'smtp', 'from_address');
        $fromName = $settings->get($nurseryId, 'smtp', 'from_name');

        if (!$host || !$port) {
            return;
        }

        config([
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => (int) $port,
            'mail.mailers.smtp.username' => $username,
            'mail.mailers.smtp.password' => $password,
            'mail.mailers.smtp.encryption' => ($encryption === 'none' ? null : $encryption),
        ]);

        if ($fromAddress) {
            config(['mail.from.address' => $fromAddress]);
        }
        if ($fromName) {
            config(['mail.from.name' => $fromName]);
        }
    }
}

