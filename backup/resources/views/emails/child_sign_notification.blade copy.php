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
@endphp

<div style="font-family: Arial, Helvetica, sans-serif; background:#f6f7fb; padding:24px;">
    <div style="max-width:640px; margin:0 auto; background:#ffffff; border:1px solid #e5e7eb; border-radius:14px; overflow:hidden;">
        <div style="padding:18px 20px; background:#111827; color:#ffffff;">
            @if ($logoUrl)
                <div style="margin-bottom:10px;">
                    <img src="{{ $logoUrl }}" alt="Nursery logo" style="max-height:44px; max-width:180px; object-fit:contain; display:block;">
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
                @if ($staff)
                <tr>
                    <td style="padding:8px 0; color:#6b7280;">Recorded by</td>
                    <td style="padding:8px 0; font-weight:600;">{{ $staff->name }}</td>
                </tr>
                @endif
                @if (!empty($sign->note))
                <tr>
                    <td style="padding:8px 0; color:#6b7280; vertical-align:top;">Note</td>
                    <td style="padding:8px 0;">{!! nl2br(e($sign->note)) !!}</td>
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

                    @if (!empty($activityRows))
                        <table style="width:100%; border-collapse:collapse; font-size:13px; border:1px solid #e5e7eb;">
                            <thead>
                                <tr>
                                    <th align="left" style="padding:8px; background:#f9fafb; border-bottom:1px solid #e5e7eb; width:70px;">Time</th>
                                    <th align="left" style="padding:8px; background:#f9fafb; border-bottom:1px solid #e5e7eb; width:110px;">Type</th>
                                    <th align="left" style="padding:8px; background:#f9fafb; border-bottom:1px solid #e5e7eb; width:140px;">By</th>
                                    <th align="left" style="padding:8px; background:#f9fafb; border-bottom:1px solid #e5e7eb;">Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($activityRows as $row)
                                    <tr>
                                        <td style="padding:8px; border-bottom:1px solid #f3f4f6; white-space:nowrap;">{{ $row['time'] ?? '' }}</td>
                                        <td style="padding:8px; border-bottom:1px solid #f3f4f6; text-transform:capitalize;">{{ str_replace('_',' ', $row['type'] ?? '') }}</td>
                                        <td style="padding:8px; border-bottom:1px solid #f3f4f6;">{{ $row['user'] ?? '' }}</td>
                                        <td style="padding:8px; border-bottom:1px solid #f3f4f6;">{{ $row['details'] ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div style="font-size:13px; color:#6b7280;">No other activity was recorded for this period.</div>
                    @endif
                </div>
            @endif
        </div>

        <div style="padding:14px 20px; background:#f9fafb; color:#6b7280; font-size:12px;">
            This email was sent automatically. If you have questions, please contact {{ $nurseryName }}.
        </div>
    </div>
</div>

@php
    dd('kl')
@endphp
