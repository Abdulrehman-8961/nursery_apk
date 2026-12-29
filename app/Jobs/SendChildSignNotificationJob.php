<?php

namespace App\Jobs;

use App\Mail\ChildSignNotificationMail;
use App\Models\Child;
use App\Models\Sign;
use App\Models\Solid;
use App\Models\User;
use App\Models\StaffActionLog;
use App\Services\AppSettingsService;
use App\Services\DailyParentTextService;
use App\Services\MailSettingsService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

use App\Services\SmsService;

class SendChildSignNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $signId;
    public int $childId;
    public int $staffUserId;

    public function __construct(int $signId, int $childId, int $staffUserId)
    {
        $this->signId = $signId;
        $this->childId = $childId;
        $this->staffUserId = $staffUserId;
    }

    public function handle(AppSettingsService $settings, MailSettingsService $mailSettings, SmsService $smsService): void
    {
        $child = Child::query()->with('nursery:id,timezone')->find($this->childId);
        if (!$child) {
            return;
        }

        $parentEmail = trim((string) ($child->parent_email ?? ''));
        $parentPhone = trim((string) ($child->parent_phone ?? ''));
        $parentReceivesTextMessages = (bool) $child->parent_receives_text_messages;

        if ($parentEmail === '' && ($parentPhone === '' || !$parentReceivesTextMessages)) {
            return;
        }

        $sign = Sign::query()->with(['nursery:id,name', 'room:id,name'])->find($this->signId);
        if (!$sign) {
            return;
        }

        $staff = User::query()->find($this->staffUserId);
        $nurseryTimezone = $child->nursery?->timezone ?? config('app.timezone');

        $mailSettings->apply((int) $child->nursery_id, $settings);

        $signedInAt = null;
        $activityWindowStartedAt = null;
        $activityWindowEndedAt = null;
        $activityRows = [];
        $notificationSummary = [
            'headline' => '',
            'activity_text' => '',
            'text' => '',
            'sections' => [],
        ];
        if (($sign->sign_type ?? null) === 'sign_out') {
            $activityWindowEndedAt = ($sign->signed_at ?? $sign->created_at ?? now())->copy();
            $day = $activityWindowEndedAt->copy()->startOfDay();
            $signMomentExpression = 'COALESCE(signs.signed_at, signs.created_at)';

            $signedInRow = DB::table('sign_child')
                ->join('signs', 'signs.id', '=', 'sign_child.sign_id')
                ->where('sign_child.child_id', $child->id)
                ->where('signs.nursery_id', $child->nursery_id)
                ->where('signs.sign_type', 'sign_in')
                ->whereDate(DB::raw($signMomentExpression), $day->toDateString())
                ->whereRaw($signMomentExpression . ' <= ?', [$activityWindowEndedAt->toDateTimeString()])
                ->orderByRaw($signMomentExpression . ' desc')
                ->select([
                    DB::raw($signMomentExpression . ' as boundary_started_at'),
                    DB::raw($signMomentExpression . ' as display_started_at'),
                ])
                ->first();

            if ($signedInRow) {
                $activityWindowStartedAt = Carbon::parse($signedInRow->boundary_started_at);
                $signedInAt = Carbon::parse($signedInRow->display_started_at);
            }

            $sessionActivityRows = $this->loadActivityRows(
                (int) $child->nursery_id,
                (int) $child->id,
                $activityWindowStartedAt ?? $day,
                $activityWindowEndedAt,
                $nurseryTimezone
            );

            $activityRows = $sessionActivityRows;

            $hasNonSignActivities = collect($activityRows)->contains(function ($row) {
                return ($row['type'] ?? '') !== 'sign';
            });

            // If the latest sign-in window only produces sign rows, fall back to the full day
            // so parents still receive the day's recorded activities.
            if ($activityWindowStartedAt && !$hasNonSignActivities) {
                $fallbackRows = $this->loadActivityRows(
                    (int) $child->nursery_id,
                    (int) $child->id,
                    $day,
                    $activityWindowEndedAt,
                    $nurseryTimezone
                );

                $fallbackHasNonSignActivities = collect($fallbackRows)->contains(function ($row) {
                    return ($row['type'] ?? '') !== 'sign';
                });

                if ($fallbackHasNonSignActivities) {
                    $activityRows = collect($sessionActivityRows)
                        ->filter(function ($row) {
                            return ($row['type'] ?? '') === 'sign';
                        })
                        ->concat(
                            collect($fallbackRows)->filter(function ($row) {
                                return ($row['type'] ?? '') !== 'sign';
                            })
                        )
                        ->values()
                        ->all();
                    $signedInAt = null;
                    $activityWindowStartedAt = $day;
                }
            }

            $activityWindowStartedAt = $activityWindowStartedAt ?? $day;
            $activityRows = $this->prepareDisplayActivityRows($activityRows, $child);
            $notificationSummary = $this->buildSignOutSummaryPayload($child, $sign, $activityRows);
        }

        // Daily text to parents: only for nurseries the super admin has switched on,
        // built in the agreed layout, and never for an absent child.
        $dailyText = app(DailyParentTextService::class);
        if (($sign->sign_type ?? null) === 'sign_out' && $dailyText->isEnabledFor((int) $child->nursery_id)) {
            $signedOutAt = ($sign->signed_at ?? $sign->created_at ?? now())->copy();
            $smsMessage = (string) ($dailyText->build($child, $signedOutAt) ?? '');
            if ($smsMessage !== '') {
                $this->appendMessageLog($smsMessage);
            }
            if ($parentPhone !== '' && $parentReceivesTextMessages && $smsMessage !== '') {
                $smsAvailability = $smsService->smsAvailability($parentPhone);
                if (!$smsAvailability['available']) {
                    Log::info('Skipped child sign-out SMS notification because SMS is unavailable.', [
                        'child_id' => $child->id,
                        'sign_id' => $sign->id,
                        'phone' => $parentPhone,
                        'reason' => $smsAvailability['reason'],
                    ]);
                } else {
                    try {
                        $smsService->send($smsAvailability['number'], $smsMessage);
                    } catch (\Throwable $exception) {
                        report($exception);
                        Log::warning('Unable to send child sign-out SMS notification.', [
                            'child_id' => $child->id,
                            'sign_id' => $sign->id,
                            'phone' => $smsAvailability['number'],
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            }
        }


        // if (($sign->sign_type ?? null) === 'sign_out') {
        //     $smsMessage = (string) ($notificationSummary['text'] ?? '');
        //     if ($smsMessage !== '') {
        //         $this->appendMessageLog($smsMessage);
        //     }

        //     if ($parentPhone !== '' && $smsMessage !== '') {
        //         try {
        //             $smsResponse = $smsService->send($parentPhone, $smsMessage);

        //             dd([
        //                 'sms_sent' => true,
        //                 'status' => 'sent',
        //                 'phone' => $parentPhone,
        //                 'message' => $smsMessage,
        //                 'telnyx_response' => $smsResponse,
        //             ]);
        //         } catch (\Throwable $exception) {
        //             report($exception);

        //             Log::warning('Unable to send child sign-out SMS notification.', [
        //                 'child_id' => $child->id,
        //                 'sign_id' => $sign->id,
        //                 'phone' => $parentPhone,
        //                 'error' => $exception->getMessage(),
        //             ]);

        //             dd([
        //                 'sms_sent' => false,
        //                 'status' => 'failed',
        //                 'phone' => $parentPhone,
        //                 'message' => $smsMessage,
        //                 'error' => $exception->getMessage(),
        //                 'exception' => get_class($exception),
        //             ]);
        //         }
        //     }
        // }


        if ($parentEmail !== '') {
            Mail::to($parentEmail)->send(new ChildSignNotificationMail(
                $child,
                $sign,
                $staff,
                $signedInAt,
                $activityRows,
                (string) ($notificationSummary['headline'] ?? ''),
                (string) ($notificationSummary['activity_text'] ?? ''),
                (string) ($notificationSummary['text'] ?? ''),
                (array) ($notificationSummary['sections'] ?? []),
                $activityWindowStartedAt,
                $activityWindowEndedAt
            ));
        }
    }

    private function loadActivityRows(
        int $nurseryId,
        int $childId,
        Carbon $startAt,
        Carbon $endAt,
        ?string $nurseryTimezone = null
    ): array {
        $updatedMetaByEntityKey = StaffActionLog::query()
            ->where('nursery_id', $nurseryId)
            ->where('action', 'updated')
            ->whereJsonContains('child_ids', $childId)
            ->whereRaw('COALESCE(occurred_at, created_at) >= ?', [$startAt->toDateTimeString()])
            ->whereRaw('COALESCE(occurred_at, created_at) <= ?', [$endAt->toDateTimeString()])
            ->orderByDesc('created_at')
            ->get(['entity_type', 'entity_id', 'meta'])
            ->filter(function ($log) {
                return !empty($log->entity_id);
            })
            ->reject(function ($log) {
                return $this->isPrivateParentActivity($log);
            })
            ->groupBy(function ($log) {
                return $this->activityEntityKey((string) $log->entity_type, $log->entity_id) ?? '';
            })
            ->map(function ($rows) {
                return (array) ($rows->first()->meta ?? []);
            })
            ->all();

        $logs = StaffActionLog::query()
            ->where('nursery_id', $nurseryId)
            ->where('action', 'created')
            ->whereJsonContains('child_ids', $childId)
            ->whereRaw('COALESCE(occurred_at, created_at) >= ?', [$startAt->toDateTimeString()])
            ->whereRaw('COALESCE(occurred_at, created_at) <= ?', [$endAt->toDateTimeString()])
            ->with(['user:id,name,role'])
            ->orderByRaw('COALESCE(occurred_at, created_at) asc')
            ->orderBy('id', 'asc')
            ->get()
            ->reject(function ($log) {
                return $this->isPrivateParentActivity($log);
            });

        $signDisplayTimesById = [];
        $signIds = $logs
            ->where('entity_type', 'sign')
            ->pluck('entity_id')
            ->filter()
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (!empty($signIds)) {
            $signDisplayTimesById = Sign::query()
                ->whereIn('id', $signIds)
                ->get(['id', 'signed_at', 'created_at'])
                ->mapWithKeys(function (Sign $sign) {
                    return [(int) $sign->id => $sign->signed_at ?? $sign->created_at];
                })
                ->all();
        }

        return $logs->map(function ($log) use ($updatedMetaByEntityKey, $nurseryTimezone, $signDisplayTimesById) {
            $signDisplayAt = null;
            if ($log->entity_type === 'sign' && !empty($log->entity_id)) {
                $signDisplayAt = $signDisplayTimesById[(int) $log->entity_id] ?? null;
            }

            $when = $signDisplayAt ?? $log->occurred_at ?? $log->created_at;
            $displayAt = $this->copyDateTime($when);
            $meta = (array) ($log->meta ?? []);
            $entityKey = $this->activityEntityKey((string) $log->entity_type, $log->entity_id);

            if ($entityKey !== null && isset($updatedMetaByEntityKey[$entityKey])) {
                $meta = array_replace($meta, (array) $updatedMetaByEntityKey[$entityKey]);
            }

            // Older food logs were saved without the food name: read it from the record.
            if ($log->entity_type === 'solid' && empty($meta['food_item']) && !empty($log->entity_id)) {
                $meta['food_item'] = Solid::query()->whereKey($log->entity_id)->value('food_item');
            }

            $details = $this->buildActivityDetails((string) $log->entity_type, $meta, $nurseryTimezone);

            if ($log->entity_type === 'sign' && ($meta['sign_type'] ?? null) === 'sign_in') {
                $details = 'Sign: Sign in';
            }

            return [
                'entity_id' => (int) ($log->entity_id ?? 0),
                'time' => optional($displayAt)->format('H:i'),
                'time_label' => optional($displayAt)->format('g:i A'),
                'type' => (string) $log->entity_type,
                'user' => $log->user?->name ?? '',
                'details' => $details,
            ];
        })->filter(function ($row) {
            return !empty($row['type']);
        })->values()->all();
    }

    /**
     * @param array<int, array<string, mixed>> $activityRows
     * @return array<int, array<string, mixed>>
     */
    private function prepareDisplayActivityRows(array $activityRows, Child $child): array
    {
        return collect($activityRows)->map(function ($row) use ($child) {
            $summary = $this->summarizeActivityRow($row, $child);
            if ($summary === '') {
                return null;
            }

            $row['summary'] = $summary;

            return $row;
        })->filter()->values()->all();
    }

    /**
     * @param array<string, mixed> $row
     */
    private function summarizeActivityRow(array $row, Child $child): string
    {
        $typeKey = trim((string) ($row['type'] ?? 'activity'));
        $details = trim((string) ($row['details'] ?? ''));
        $childName = trim((string) ($child->name ?? 'Child'));
        $detailMap = $this->parseActivityDetails($details);

        if ($typeKey === 'sign') {
            $action = trim((string) ($detailMap['Sign'][0] ?? 'Sign update'));
            $action = preg_replace('/^sign\s+/i', '', $action);
            $action = ucfirst(trim((string) $action));

            $parts = [
                $childName . ' has been signed ' . ($action !== '' ? $action : 'updated'),
            ];

            foreach (['Note', 'Extra Note'] as $label) {
                $value = $this->filterTextByChild($detailMap[$label][0] ?? null, $childName);
                if ($value === '') {
                    continue;
                }

                $redundantSignNote = strtolower($value) === strtolower($childName . ': Sign ' . $action);
                if (!$redundantSignNote) {
                    $parts[] = $label . ': ' . $value;
                }
            }

            return implode(' | ', array_filter($parts));
        }

        if ($typeKey === 'message') {
            $messageText = collect($detailMap['Body'] ?? [])
                ->map(function ($value) use ($childName) {
                    return $this->filterTextByChild($value, $childName);
                })
                ->filter(function ($value) {
                    return trim((string) $value) !== '';
                })
                ->implode(' | ');

            return $messageText !== '' ? $messageText : 'Message';
        }

        $summaryParts = [];
        $labelsInOrder = ['Title', 'Food', 'Type', 'Menu', 'Reaction', 'Qty', 'Start', 'End', 'Duration', 'Body', 'Note', 'Extra Note'];

        foreach ($labelsInOrder as $label) {
            foreach (($detailMap[$label] ?? []) as $value) {
                $value = trim((string) $value);
                if ($value === '') {
                    continue;
                }

                if (in_array($label, ['Body', 'Note', 'Extra Note'], true)) {
                    $value = $this->filterTextByChild($value, $childName);
                    if ($value === '') {
                        continue;
                    }
                }

                $summaryParts[] = $label === 'Body'
                    ? $value
                    : ($label . ': ' . $value);
            }
        }

        foreach (($detailMap['text'] ?? []) as $value) {
            $value = $this->filterTextByChild($value, $childName);
            if ($value !== '') {
                $summaryParts[] = $value;
            }
        }

        if (!empty($summaryParts)) {
            return implode(' | ', $summaryParts);
        }

        $fallback = $this->filterTextByChild($this->stripActivityDetailLabels($details, ['Type']), $childName);
        if ($fallback !== '') {
            return $fallback;
        }

        return ucfirst(str_replace('_', ' ', $typeKey));
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function parseActivityDetails(string $details): array
    {
        $detailMap = [];

        foreach (explode(' | ', $details) as $detail) {
            $detail = trim($detail);
            if ($detail === '') {
                continue;
            }

            if (str_contains($detail, ': ')) {
                [$label, $value] = explode(': ', $detail, 2);
                $detailMap[trim($label)][] = trim($value);
                continue;
            }

            $detailMap['text'][] = $detail;
        }

        return $detailMap;
    }

    /**
     * @param array<int, string> $labelsToStrip
     */
    private function stripActivityDetailLabels(string $details, array $labelsToStrip): string
    {
        $stripLookup = array_fill_keys(array_map('strtolower', $labelsToStrip), true);

        return collect(explode(' | ', $details))
            ->map(fn($detail) => trim((string) $detail))
            ->filter(function ($detail) use ($stripLookup) {
                if ($detail === '') {
                    return false;
                }

                if (!str_contains($detail, ': ')) {
                    return true;
                }

                [$label] = explode(': ', $detail, 2);

                return !isset($stripLookup[strtolower(trim($label))]);
            })
            ->implode(' | ');
    }

    private function filterTextByChild(?string $text, string $childName): string
    {
        $text = trim((string) $text);
        if ($text === '' || $childName === '') {
            return $text;
        }

        if (stripos($text, $childName) === false) {
            return $text;
        }

        if (preg_match('/^(.+?)\s*:\s*(.+)$/u', $text, $matches) && stripos($matches[1], $childName) !== false) {
            return trim($childName . ': ' . $matches[2]);
        }

        if (
            preg_match('/^(.+?)\s+(drank|had|ate|went|did|is|are|slept|sleep started|sleep ended)\b(.*)$/iu', $text, $matches)
            && stripos($matches[1], $childName) !== false
            && str_contains($matches[1], ',')
        ) {
            return trim($childName . ' ' . $matches[2] . $matches[3]);
        }

        $childPosition = stripos($text, $childName);
        if ($childPosition !== false) {
            $prefix = substr($text, 0, $childPosition);
            $suffix = substr($text, $childPosition + strlen($childName));

            if (str_contains($prefix, ',')) {
                return trim($childName . ' ' . ltrim($suffix, " ,"));
            }
        }

        return $text;
    }

    private function formatActivityTime(string $time): string
    {
        $time = trim($time);
        if ($time === '') {
            return '';
        }

        try {
            return Carbon::createFromFormat('H:i', $time)->format('g:i A');
        } catch (\Throwable $exception) {
            return $time;
        }
    }

    private function appendMessageLog(string $message): void
    {
        $logPath = storage_path('app/message.txt');
        $logDirectory = dirname($logPath);

        if (!is_dir($logDirectory) && !mkdir($logDirectory, 0777, true) && !is_dir($logDirectory)) {
            throw new \RuntimeException('Unable to create message log directory.');
        }

        if (!file_exists($logPath) && file_put_contents($logPath, '') === false) {
            throw new \RuntimeException('Unable to create message log file.');
        }

        clearstatcache(true, $logPath);

        $separator = (file_exists($logPath) && (filesize($logPath) ?: 0) > 0)
            ? (PHP_EOL . PHP_EOL)
            : '';

        $payload = $separator . rtrim($message);

        if (file_put_contents($logPath, $payload, FILE_APPEND | LOCK_EX) === false) {
            throw new \RuntimeException('Unable to append message log file.');
        }
    }

    private function copyDateTime($value): ?Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->copy();
        }

        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable $exception) {
            return null;
        }
    }

    /**
     * @param array<int, array<string, mixed>> $activityRows
     * @return array{
     *     headline: string,
     *     activity_text: string,
     *     text: string,
     *     sections: array<int, array{type: string, title: string, lines: array<int, string>}>
     * }
     */
    private function buildSignOutSummaryPayload(Child $child, Sign $sign, array $activityRows): array
    {
        $time = $sign->signed_at ?? $sign->created_at;
        $headline = trim(sprintf(
            '%s has been signed out at %s.',
            (string) ($child->name ?? 'Child'),
            optional($time)->format('g:i A')
        ));

        $sections = [];

        foreach ($activityRows as $row) {
            $summary = trim((string) ($row['summary'] ?? ''));
            if ($summary === '') {
                continue;
            }

            $type = trim((string) ($row['type'] ?? 'activity'));
            $type = $type !== '' ? $type : 'activity';
            $displayTime = $this->formatActivityTime((string) ($row['time'] ?? ''));
            $line = $displayTime !== ''
                ? ($displayTime . ' - ' . $summary)
                : $summary;

            if (!isset($sections[$type])) {
                $sections[$type] = [
                    'type' => $type,
                    'title' => ucfirst(str_replace('_', ' ', $type)),
                    'lines' => [],
                ];
            }

            $sections[$type]['lines'][] = $line;
        }

        $sections = array_values($sections);
        $activityText = collect($sections)
            ->map(function (array $section) {
                return $section['title'] . "\n" . implode("\n", $section['lines']);
            })
            ->implode("\n\n");

        $text = $headline;
        if ($activityText !== '') {
            $text .= "\n\n" . $activityText;
        }

        return [
            'headline' => $headline,
            'activity_text' => $activityText,
            'text' => $text,
            'sections' => $sections,
        ];
    }

    /**
     * @param array<string, mixed> $meta
     */
    private function buildActivityDetails(string $entityType, array $meta, ?string $timezone = null): string
    {
        $summary = trim((string) ($meta['summary'] ?? ''));
        if ($summary !== '') {
            return $summary;
        }

        $startAt = $this->resolveMetaDateTime($meta['start_time'] ?? null, $timezone);
        $endAt = $this->resolveMetaDateTime($meta['end_time'] ?? null, $timezone);
        $duration = null;
        $typeLabel = $meta['type'] ?? null;

        if ($entityType === 'solid') {
            $typeLabel = $this->normalizeSolidType($typeLabel);
        }

        // Agreed with the client: only sleep has a start, end and length.
        // Other logs (potty, food, activity...) are shown at their own time only.
        if ($entityType !== 'sleep') {
            $startAt = null;
            $endAt = null;
        }

        if ($startAt && $endAt && $endAt->greaterThan($startAt)) {
            $duration = $this->formatDurationMinutes((int) $startAt->diffInMinutes($endAt));
        } elseif ($startAt && $endAt) {
            $endAt = null;
        }

        return collect([
            !empty($meta['title']) ? ('Title: ' . $meta['title']) : null,
            !empty($meta['food_item']) ? ('Food: ' . $meta['food_item']) : null,
            !empty($typeLabel) ? ('Type: ' . $typeLabel) : null,
            !empty($meta['menu_type']) ? ('Menu: ' . $meta['menu_type']) : null,
            !empty($meta['reaction']) ? ('Reaction: ' . $meta['reaction']) : null,
            !empty($meta['quantity']) ? ('Qty: ' . $meta['quantity'] . (!empty($meta['unit']) ? (' ' . $meta['unit']) : '')) : null,
            !empty($meta['sign_type']) ? ('Sign: ' . ucfirst(str_replace('_', ' ', (string) $meta['sign_type']))) : null,
            $startAt ? ('Start: ' . $startAt->format('g:i A')) : null,
            $endAt ? ('End: ' . $endAt->format('g:i A')) : null,
            $duration ? ('Duration: ' . $duration) : null,
            !empty($meta['note']) ? ('Note: ' . $meta['note']) : null,
            !empty($meta['extra_note']) ? ('Extra Note: ' . $meta['extra_note']) : null,
            !empty($meta['body']) ? ('Body: ' . $meta['body']) : null,
        ])->filter()->implode(' | ');
    }

    private function resolveMetaDateTime($value, ?string $timezone = null): ?Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            $resolved = Carbon::instance($value);

            return $timezone ? $resolved->copy()->setTimezone($timezone) : $resolved;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $hasExplicitTimezone = (bool) preg_match('/(?:Z|[+\-]\d{2}:?\d{2})$/i', $value);

        try {
            $resolved = $hasExplicitTimezone
                ? Carbon::parse($value)
                : Carbon::parse($value, $timezone ?? config('app.timezone'));
        } catch (\Throwable $exception) {
            return null;
        }

        return $timezone ? $resolved->copy()->setTimezone($timezone) : $resolved;
    }

    private function activityEntityKey(string $entityType, $entityId): ?string
    {
        $entityType = trim($entityType);
        if ($entityType === '' || empty($entityId)) {
            return null;
        }

        return $entityType . ':' . (int) $entityId;
    }

    private function isPrivateParentActivity(StaffActionLog $log): bool
    {
        $entityType = trim((string) $log->entity_type);
        if ($entityType !== '' && !empty($log->entity_id)) {
            $modelClass = '\\App\\Models\\' . Str::studly($entityType);
            if (class_exists($modelClass)) {
                $model = $modelClass::query()->find($log->entity_id);
                if ($model && array_key_exists('staff_only', $model->getAttributes())) {
                    return (bool) $model->staff_only;
                }
            }
        }

        $meta = (array) ($log->meta ?? []);

        return array_key_exists('staff_only', $meta)
            && filter_var($meta['staff_only'], FILTER_VALIDATE_BOOLEAN);
    }

    private function formatDurationMinutes(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        return collect([
            $hours > 0 ? $hours . 'h' : null,
            $remainingMinutes > 0 ? $remainingMinutes . 'm' : null,
            $hours === 0 && $remainingMinutes === 0 ? '0m' : null,
        ])->filter()->implode(' ');
    }

    private function normalizeSolidType(?string $type): ?string
    {
        $value = trim((string) $type);
        if ($value === '') {
            return null;
        }

        $normalized = strtolower(str_replace(['-', ' '], '_', $value));

        $labels = [
            'ate_food' => 'Ate Food',
            'ate_snack' => 'Ate Snack',
            'refused_food' => 'Refused food',
            'cereal' => 'Cereal',
            'fruit' => 'Fruit',
            'dessert' => 'Dessert',
            'veggie' => 'Veggie',
            'meat' => 'Meat',
        ];

        return $labels[$normalized] ?? $value;
    }
}
