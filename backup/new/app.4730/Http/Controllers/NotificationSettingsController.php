<?php

namespace App\Http\Controllers;

use App\Services\AppSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationSettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function resolveNurseryId(): ?int
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        if (($user->role ?? null) === 'super_admin') {
            return null;
        }

        if (($user->role ?? null) !== 'nursery') {
            abort(403);
        }

        $nursery = $user->ownedNursery ?? $user->nursery;
        if (!$nursery) {
            abort(403);
        }

        return (int) $nursery->id;
    }

    public function edit(AppSettingsService $settings)
    {
        $nurseryId = $this->resolveNurseryId();

        return view('settings.notifications', [
            'smtp' => [
                'host' => $settings->get($nurseryId, 'smtp', 'host', ''),
                'port' => $settings->get($nurseryId, 'smtp', 'port', ''),
                'username' => $settings->get($nurseryId, 'smtp', 'username', ''),
                'password' => $settings->get($nurseryId, 'smtp', 'password', ''),
                'encryption' => $settings->get($nurseryId, 'smtp', 'encryption', 'tls'),
                'from_address' => $settings->get($nurseryId, 'smtp', 'from_address', ''),
                'from_name' => $settings->get($nurseryId, 'smtp', 'from_name', ''),
            ],
            'sms' => [
                'enabled' => $settings->get($nurseryId, 'sms', 'enabled', '0'),
                'base_url' => $settings->get($nurseryId, 'sms', 'base_url', ''),
                'token' => $settings->get($nurseryId, 'sms', 'token', ''),
                'send_path' => $settings->get($nurseryId, 'sms', 'send_path', '/send'),
                'timeout_seconds' => $settings->get($nurseryId, 'sms', 'timeout_seconds', '3'),
            ],
            'scope' => $nurseryId === null ? 'global' : 'nursery',
        ]);
    }

    public function update(Request $request, AppSettingsService $settings)
    {
        $nurseryId = $this->resolveNurseryId();

        $validated = $request->validate([
            'smtp_host' => ['nullable', 'string', 'max:255'],
            'smtp_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'smtp_encryption' => ['nullable', 'in:tls,ssl,none'],
            'smtp_from_address' => ['nullable', 'email', 'max:255'],
            'smtp_from_name' => ['nullable', 'string', 'max:255'],

            'sms_enabled' => ['nullable', 'boolean'],
            'sms_base_url' => ['nullable', 'url', 'max:255'],
            'sms_token' => ['nullable', 'string', 'max:255'],
            'sms_send_path' => ['nullable', 'string', 'max:50'],
            'sms_timeout_seconds' => ['nullable', 'integer', 'min:1', 'max:15'],
        ]);

        $settings->set($nurseryId, 'smtp', 'host', $validated['smtp_host'] ?? null);
        $settings->set($nurseryId, 'smtp', 'port', isset($validated['smtp_port']) ? (string) $validated['smtp_port'] : null);
        $settings->set($nurseryId, 'smtp', 'username', $validated['smtp_username'] ?? null);
        if (!empty($validated['smtp_password'])) {
            $settings->set($nurseryId, 'smtp', 'password', $validated['smtp_password'], true);
        }
        $settings->set($nurseryId, 'smtp', 'encryption', $validated['smtp_encryption'] ?? null);
        $settings->set($nurseryId, 'smtp', 'from_address', $validated['smtp_from_address'] ?? null);
        $settings->set($nurseryId, 'smtp', 'from_name', $validated['smtp_from_name'] ?? null);

        $settings->set($nurseryId, 'sms', 'enabled', !empty($validated['sms_enabled']) ? '1' : '0');
        $settings->set($nurseryId, 'sms', 'base_url', $validated['sms_base_url'] ?? null);
        if (!empty($validated['sms_token'])) {
            $settings->set($nurseryId, 'sms', 'token', $validated['sms_token'], true);
        }
        $settings->set($nurseryId, 'sms', 'send_path', $validated['sms_send_path'] ?? '/send');
        $settings->set($nurseryId, 'sms', 'timeout_seconds', isset($validated['sms_timeout_seconds']) ? (string) $validated['sms_timeout_seconds'] : '3');

        return redirect()->route('settings.notifications.edit')->with('status', 'Settings saved.');
    }
}
