<?php

namespace App\Mail;

use App\Models\Child;
use App\Models\Sign;
use App\Models\StaffActionLog;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class ChildSignNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public Child $child;
    public Sign $sign;
    public ?User $staff;
    public ?\Carbon\Carbon $signedInAt;
    public array $activityRows;
    public string $summaryHeadline;
    public string $summaryActivityText;
    public string $summaryText;
    public array $activitySections;
    public ?\Carbon\Carbon $activityWindowStartedAt;
    public ?\Carbon\Carbon $activityWindowEndedAt;

    /**
     * @param array<int, array<string, mixed>> $activityRows
     * @param array<int, array{type: string, title: string, lines: array<int, string>}> $activitySections
     */
    public function __construct(
        Child $child,
        Sign $sign,
        ?User $staff = null,
        ?\Carbon\Carbon $signedInAt = null,
        array $activityRows = [],
        string $summaryHeadline = '',
        string $summaryActivityText = '',
        string $summaryText = '',
        array $activitySections = [],
        ?\Carbon\Carbon $activityWindowStartedAt = null,
        ?\Carbon\Carbon $activityWindowEndedAt = null
    )
    {
        $this->child = $child;
        $this->sign = $sign;
        $this->staff = $staff;
        $this->signedInAt = $signedInAt;
        $this->activityRows = $activityRows;
        $this->summaryHeadline = $summaryHeadline;
        $this->summaryActivityText = $summaryActivityText;
        $this->summaryText = $summaryText;
        $this->activitySections = $activitySections;
        $this->activityWindowStartedAt = $activityWindowStartedAt;
        $this->activityWindowEndedAt = $activityWindowEndedAt;
    }

    public function build()
    {
        $type = (string) ($this->sign->sign_type ?? '');
        $subjectType = $type ? strtoupper(str_replace('_', ' ', $type)) : 'SIGN UPDATE';

        $mail = $this
            ->subject("{$this->child->name} - {$subjectType}")
            ->view('emails.child_sign_notification');

        foreach ($this->attachmentFiles() as $attachment) {
            $mail->attach($attachment['path'], [
                'as' => $attachment['name'],
            ]);
        }

        return $mail;
    }

    /**
     * @return array<int, array{path: string, name: string}>
     */
    private function attachmentFiles(): array
    {
        if (($this->sign->sign_type ?? null) !== 'sign_out') {
            return [];
        }

        $outAt = $this->activityWindowEndedAt ?? $this->sign->created_at ?? $this->sign->signed_at ?? now();
        $startAt = $this->activityWindowStartedAt ?? $outAt->copy()->startOfDay();

        $logs = StaffActionLog::query()
            ->where('nursery_id', (int) $this->child->nursery_id)
            ->where('action', 'created')
            ->whereJsonContains('child_ids', (int) $this->child->id)
            ->whereRaw('COALESCE(occurred_at, created_at) >= ?', [$startAt->toDateTimeString()])
            ->whereRaw('COALESCE(occurred_at, created_at) <= ?', [$outAt->toDateTimeString()])
            ->get(['entity_type', 'entity_id']);

        $attachments = [];
        $seen = [];

        foreach ($logs as $log) {
            $modelClass = '\\App\\Models\\' . Str::studly((string) $log->entity_type);
            if (!class_exists($modelClass) || empty($log->entity_id)) {
                continue;
            }

            $model = $modelClass::query()->find($log->entity_id);
            if (!$model || !isset($model->image_paths) || !is_array($model->image_paths)) {
                continue;
            }
            if ($this->isPrivateParentActivity($model)) {
                continue;
            }

            foreach ($model->image_paths as $storedPath) {
                $absolutePath = $this->resolveAttachmentPath((string) $storedPath);
                if (!$absolutePath || isset($seen[$absolutePath])) {
                    continue;
                }

                $seen[$absolutePath] = true;
                $attachments[] = [
                    'path' => $absolutePath,
                    'name' => basename($absolutePath),
                ];
            }
        }

        return $attachments;
    }

    private function isPrivateParentActivity($model): bool
    {
        if (!method_exists($model, 'getAttributes') || !array_key_exists('staff_only', $model->getAttributes())) {
            return false;
        }

        return (bool) $model->staff_only;
    }

    private function resolveAttachmentPath(string $storedPath): ?string
    {
        $storedPath = trim($storedPath);
        if ($storedPath === '') {
            return null;
        }

        $normalized = str_replace('\\', '/', ltrim($storedPath, '/\\'));
        if (Str::startsWith($normalized, 'public/')) {
            $normalized = substr($normalized, 7);
        }

        $absolutePath = public_path($normalized);

        return is_file($absolutePath) ? $absolutePath : null;
    }
}
