<?php

namespace App\Jobs;

use App\Models\Child;
use App\Models\Sign;
use App\Services\AppSettingsService;
use App\Services\TraccarSmsGatewayService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendChildSignSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $signId;
    public int $childId;

    public function __construct(int $signId, int $childId)
    {
        $this->signId = $signId;
        $this->childId = $childId;
    }

    public function handle(AppSettingsService $settings, TraccarSmsGatewayService $sms): void
    {
        $child = Child::query()->find($this->childId);
        if (!$child) {
            return;
        }

        $parentPhone = trim((string) ($child->parent_phone ?? ''));
        if ($parentPhone === '' || !$child->parent_receives_text_messages) {
            return;
        }

        $sign = Sign::query()->with(['nursery:id,name'])->find($this->signId);
        if (!$sign) {
            return;
        }

        $when = $sign->signed_at ?? $sign->created_at;
        $type = (string) ($sign->sign_type ?? '');
        $typeLabel = $type ? strtoupper(str_replace('_', ' ', $type)) : 'SIGN UPDATE';
        $nurseryName = $sign->nursery?->name ?? config('app.name');

        $message = sprintf(
            '%s: %s %s at %s',
            $nurseryName,
            $child->name,
            $typeLabel,
            optional($when)->format('d M Y, g:i A')
        );

        // Never throw. If gateway missing/unreachable, service returns false.
        $sms->send((int) $child->nursery_id, $settings, $parentPhone, $message);
    }
}
