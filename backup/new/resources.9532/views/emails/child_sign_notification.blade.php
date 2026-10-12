@php
    /** @var \App\Models\Child $child */
    /** @var \App\Models\Sign $sign */
    /** @var \App\Models\User|null $staff */
    $when = $sign->signed_at ?? $sign->created_at;
    $type = (string) ($sign->sign_type ?? '');
    $typeLabel = $type ? ucfirst(str_replace('_', ' ', $type)) : 'Sign update';
    $nurseryName = $sign->nursery?->name ?? config('app.name');
    $roomName = $sign->room?->name ?? null;
    $logoUrl = !empty($sign->nursery?->logo_path) ? asset('public/' . $sign->nursery->logo_path) : null;
    $signedInAt = $signedInAt ?? null;
    $activityRows = $activityRows ?? [];
    $summaryHeadline = $summaryHeadline ?? '';
    $summaryActivityText = $summaryActivityText ?? '';
    $summaryText = $summaryText ?? '';
    $activitySections = $activitySections ?? [];
    $groupedActivityRows = collect($activityRows)
        ->filter(fn ($row) => !empty($row['summary']))
        ->groupBy(fn ($row) => $row['type'] ?? 'activity');

    $icons = [
        'sign' => 'home_v2.svg',
        'message' => 'msg_v2.svg',
        'bottle' => 'bib_v2.svg',
        'diaper' => 'diapers_v2.svg',
        'sleep' => 'sleep_v2.svg',
        'activity' => 'toys_v2.svg',
        'photo' => 'camera_v2.svg',
        'diary' => 'diary_v2.svg',
        'solid' => 'eat_v2.svg',
        'potty' => 'potty_v2.svg',
        'cup' => 'cup_v2.svg',
        'medical' => 'doctor_v2.svg',
        'mood' => 'mood_v2.svg',
        'milestone' => 'milestone_v2.svg',
        'document' => 'doc_v2.svg',
        'incident_report' => 'incident_v2.svg',
        'need' => 'need_v2.svg',
        'behavior' => 'behavior_v2.svg',
        'observation' => 'observation_v2.svg',
        'name_to_face' => 'nametoface.svg',
        'nursing' => 'nursing_v2.svg',
        'pumping' => 'pump_v2.svg',
        'bath' => 'bath_v2.svg',
        'vaccine' => 'vaccine_v2.svg',
        'medicine' => 'medicine_v2.svg',
        'health' => 'sickness_v2.svg',
        'temperature' => 'temperature_v2.svg',
        'doctor_visit' => 'rdv_v2.svg',
        'height' => 'height_v2.svg',
        'weight' => 'scale_v2.svg',
        'head_size' => 'headsize_v2.svg',
        'teething' => 'teeth_v2.svg',
    ];
@endphp

<div style="font-family: Arial, Helvetica, sans-serif; background:#f6f7fb; padding:24px;">
    <div
        style="max-width:640px; margin:0 auto; background:#ffffff; border:1px solid #e5e7eb; border-radius:14px; overflow:hidden;">
        <div style="padding:18px 20px; background:#111827; color:#ffffff;">
            @if ($logoUrl)
                <div style="margin-bottom:10px;">
                    <img src="{{ $logoUrl }}" alt="Nursery logo"
                        style="max-height:44px; max-width:180px; object-fit:contain; display:block;">
                </div>
            @endif
            <div style="font-size:14px; opacity:0.9;">{{ $nurseryName }}</div>
            <div style="font-size:18px; font-weight:700; margin-top:2px;">{{ $child->name }} - {{ $typeLabel }}</div>
        </div>

        <div style="padding:18px 20px; color:#111827;">
            <p style="margin:0 0 10px 0; font-size:14px;">
                {{ $typeLabel }} recorded for <strong>{{ $child->name }}</strong>.
            </p>

            <table style="width:100%; border-collapse:collapse; font-size:14px;">
                <tr>
                    <td style="padding:8px 0; color:#6b7280; width:160px;">Date & time</td>
                    <td style="padding:8px 0; font-weight:600;">{{ optional($when)->format('d M Y, g:i A') }}</td>
                </tr>
                @if ($roomName)
                    <tr>
                        <td style="padding:8px 0; color:#6b7280;">Room</td>
                        <td style="padding:8px 0; font-weight:600;">{{ $roomName }}</td>
                    </tr>
                @endif
                {{-- @if (!empty($sign->note))
                    <tr>
                        <td style="padding:8px 0; color:#6b7280; vertical-align:top;">Note</td>
                        <td style="padding:8px 0;">{!! nl2br(e($sign->note)) !!}</td>
                    </tr>
                @endif --}}
                @if (!empty($sign->note))
                    <tr>
                        <td style="padding:8px 0; color:#6b7280; vertical-align:top;">Note</td>
                        <td style="padding:8px 0;">
                            @php
                                $details = $sign->note;

                                // replace multiple names with current child
                                $details = preg_replace('/([a-zA-Z]+,\s*)+[a-zA-Z]+/', $child->name, $details);

                                echo nl2br(e(trim($details)));
                            @endphp
                        </td>
                    </tr>
                @endif

                @if (!empty($sign->extra_note))
                    <tr>
                        <td style="padding:8px 0; color:#6b7280; vertical-align:top;">Extra note</td>
                        <td style="padding:8px 0;">{!! nl2br(e($sign->extra_note)) !!}</td>
                    </tr>
                @endif
            </table>

            @if (($sign->sign_type ?? null) === 'sign_out')
                <div style="margin-top:16px;">
                    <div style="font-size:14px; font-weight:700; margin-bottom:8px;">Today's activity</div>
                    <div style="font-size:12px; color:#6b7280; margin-bottom:10px;">
                        @if ($signedInAt)
                            From {{ $signedInAt->format('g:i A') }} to {{ optional($when)->format('g:i A') }}
                        @else
                            {{ optional($when)->format('d M Y') }}
                        @endif
                    </div>
                    @if ($summaryText !== '' || !empty($activitySections))
                        @if ($summaryHeadline !== '')
                            <div style="font-size:14px; color:#111827; font-weight:600; margin-bottom:10px;">
                                {{ $summaryHeadline }}
                            </div>
                        @endif

                        @if ($groupedActivityRows->isNotEmpty())
                            <div style="margin-top:12px;">
                                @foreach ($groupedActivityRows as $type => $rows)
                                    @php
                                        $icon = $icons[$type] ?? 'default.svg';
                                    @endphp
                                    <div style="border:1px solid #d9d9d9; background:#ffffff; margin-bottom:14px;">
                                        <div
                                            style="background:#dfe8fb; padding:14px 16px; text-align:center; font-size:20px; font-weight:700; color:#2d3748;">
                                            {{ ucfirst(str_replace('_', ' ', $type ?: 'Activity')) }}
                                        </div>

                                        <div style="padding:16px 18px;">
                                            <table role="presentation" style="width:100%; border-collapse:collapse;">
                                                <tr>
                                                    <td style="width:56px; vertical-align:top;">
                                                        <div
                                                            style="width:42px; height:42px; border-radius:50%; background:#f3f4f6; text-align:center; line-height:42px;">
                                                            <img src="{{ asset('public/icons/' . $icon) }}"
                                                                alt="{{ $type }}"
                                                                style="width:22px; height:22px; margin-top:10px;">
                                                        </div>
                                                    </td>

                                                    <td style="vertical-align:top;">
                                                        @foreach ($rows as $row)
                                                            <div style="{{ !$loop->last ? 'margin-bottom:14px;' : '' }}">
                                                                <div
                                                                    style="font-size:15px; font-weight:500; color:#2d3748; line-height:1.7; white-space:pre-line;">
                                                                    {{ $row['summary'] ?? '' }}
                                                                </div>
                                                                @if (!empty($row['time_label']))
                                                                    <div
                                                                        style="font-size:12px; color:#6b7280; margin-top:4px;">
                                                                        Time:
                                                                        {{ $row['time_label'] }}
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        @endforeach
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @elseif (!empty($activitySections))
                            <div style="margin-top:12px;">
                                @foreach ($activitySections as $section)
                                    @php
                                        $type = $section['type'] ?? '';
                                        $icon = $icons[$type] ?? 'default.svg';
                                        $lines = $section['lines'] ?? [];
                                    @endphp
                                    <div style="border:1px solid #d9d9d9; background:#ffffff; margin-bottom:14px;">
                                        <div
                                            style="background:#dfe8fb; padding:14px 16px; text-align:center; font-size:20px; font-weight:700; color:#2d3748;">
                                            {{ $section['title'] ?? ucfirst(str_replace('_', ' ', $type ?: 'Activity')) }}
                                        </div>

                                        <div style="padding:16px 18px;">
                                            <table role="presentation" style="width:100%; border-collapse:collapse;">
                                                <tr>
                                                    <td style="width:56px; vertical-align:top;">
                                                        <div
                                                            style="width:42px; height:42px; border-radius:50%; background:#f3f4f6; text-align:center; line-height:42px;">
                                                            <img src="{{ asset('public/icons/' . $icon) }}"
                                                                alt="{{ $type }}"
                                                                style="width:22px; height:22px; margin-top:10px;">
                                                        </div>
                                                    </td>

                                                    <td style="vertical-align:top;">
                                                        <div
                                                            style="font-size:15px; font-weight:500; color:#2d3748; line-height:1.7; white-space:pre-line;">
                                                            {{ implode("\n", $lines) }}
                                                        </div>
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @elseif ($summaryActivityText !== '')
                            <div
                                style="font-size:14px; color:#2d3748; line-height:1.7; white-space:pre-line; border:1px solid #d9d9d9; background:#ffffff; padding:16px 18px;">
                                {{ $summaryActivityText }}
                            </div>
                        @endif
                    @else
                        <div style="font-size:13px; color:#6b7280;">No other activity was recorded for this period.
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div style="padding:14px 20px; background:#f9fafb; color:#6b7280; font-size:12px;">
            This email was sent automatically. If you have questions, please contact {{ $nurseryName }}.
        </div>
    </div>
</div>

{{-- @php
    dd('k');
@endphp --}}
