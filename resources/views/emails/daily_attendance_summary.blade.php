@php
    $presentDays = collect($rows)->filter(function ($r) {
        return ($r['am_in'] || $r['pm_in'] || $r['am_out'] || $r['pm_out']);
    })->count();
    $totalDays = max(1, collect($rows)->count());
    $rate = round(($presentDays / $totalDays) * 100);
    $logoUrl = !empty($nursery?->logo_path) ? \App\Support\Uploads::url($nursery->logo_path) : null;
@endphp

<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1" />
</head>
<body style="margin:0;padding:0;background:#f6f7fb;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f6f7fb;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="640" cellspacing="0" cellpadding="0" style="width:640px;max-width:640px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 18px 45px rgba(15,23,42,0.10);">
                    <tr>
                        <td style="padding:20px 22px;background:linear-gradient(135deg,#0f3d3a,#1b6f6a);color:#ffffff;">
                            @if ($logoUrl)
                                <div style="margin-bottom:10px;">
                                    <img src="{{ $logoUrl }}" alt="Nursery logo" style="max-height:44px; max-width:180px; object-fit:contain; display:block;">
                                </div>
                            @endif
                            <div style="font-family:Arial,Helvetica,sans-serif;font-size:12px;letter-spacing:1.8px;text-transform:uppercase;opacity:0.9;">
                                Attendance Report
                            </div>
                            <div style="font-family:Arial,Helvetica,sans-serif;font-size:20px;font-weight:700;margin-top:6px;">
                                {{ $child->name }}
                            </div>
                            <div style="font-family:Arial,Helvetica,sans-serif;font-size:13px;margin-top:6px;opacity:0.95;">
                                {{ $nursery->name }} • {{ $startDate->format('d/m/Y') }} to {{ $endDate->format('d/m/Y') }}
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:18px 22px 6px 22px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="font-family:Arial,Helvetica,sans-serif;padding:12px;border-radius:14px;background:#f1f5f9;">
                                        <div style="font-size:12px;color:#475569;text-transform:uppercase;letter-spacing:1.2px;">Summary</div>
                                        <div style="margin-top:6px;font-size:14px;color:#0f172a;">
                                            Days with attendance: <strong>{{ $presentDays }}</strong> / {{ $totalDays }}
                                            <span style="color:#64748b;">(≈ {{ $rate }}%)</span>
                                        </div>
                                        <div style="margin-top:6px;font-size:12px;color:#64748b;">
                                            AM/PM check-in and check-out times are listed below.
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:0 22px 16px 22px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:separate;border-spacing:0;margin-top:12px;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;">
                                <tr style="background:#f8fafc;">
                                    <th align="left" style="font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#475569;padding:10px 12px;border-bottom:1px solid #e2e8f0;">Date</th>
                                    <th align="left" style="font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#475569;padding:10px 12px;border-bottom:1px solid #e2e8f0;">AM In</th>
                                    <th align="left" style="font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#475569;padding:10px 12px;border-bottom:1px solid #e2e8f0;">AM Out</th>
                                    <th align="left" style="font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#475569;padding:10px 12px;border-bottom:1px solid #e2e8f0;">PM In</th>
                                    <th align="left" style="font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#475569;padding:10px 12px;border-bottom:1px solid #e2e8f0;">PM Out</th>
                                </tr>
                                @foreach ($rows as $row)
                                    <tr>
                                        <td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#0f172a;padding:10px 12px;border-bottom:1px solid #eef2f7;">{{ $row['date'] }}</td>
                                        <td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#334155;padding:10px 12px;border-bottom:1px solid #eef2f7;">{{ $row['am_in'] ?? '-' }}</td>
                                        <td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#334155;padding:10px 12px;border-bottom:1px solid #eef2f7;">{{ $row['am_out'] ?? '-' }}</td>
                                        <td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#334155;padding:10px 12px;border-bottom:1px solid #eef2f7;">{{ $row['pm_in'] ?? '-' }}</td>
                                        <td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#334155;padding:10px 12px;border-bottom:1px solid #eef2f7;">{{ $row['pm_out'] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:4px 22px 18px 22px;">
                            <div style="font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#334155;line-height:1.6;">
                                Hello,<br>
                                Here is the attendance report for <strong>{{ $child->name }}</strong>.
                                If you have any questions, reply to this email.
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:14px 22px;background:#0b1220;color:#94a3b8;">
                            <div style="font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.5;">
                                Sent on {{ now()->toDayDateTimeString() }} ({{ config('app.timezone') }})<br>
                                <span style="color:#64748b;">This is an automated message.</span>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
