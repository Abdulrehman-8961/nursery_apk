@php
    $nursery = $list->nursery;
    $sender = $list->user;
    $items = $list->items ?? collect();
    $logoUrl = !empty($nursery?->logo_path) ? \App\Support\Uploads::url($nursery->logo_path) : null;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Low Stock</title>
</head>
<body style="margin:0; padding:0; background:#f6f8fb; font-family: Arial, Helvetica, sans-serif; color:#111827;">
    <div style="max-width:680px; margin:0 auto; padding:28px 16px;">
        <div style="background:#ffffff; border:1px solid #e5e7eb; border-radius:14px; overflow:hidden; box-shadow:0 10px 28px rgba(17,24,39,0.08);">
            <div style="padding:18px 22px; background:#0f766e; color:#ffffff;">
                @if ($logoUrl)
                    <div style="margin-bottom:10px;">
                        <img src="{{ $logoUrl }}" alt="Nursery logo" style="max-height:44px; max-width:180px; object-fit:contain; display:block;">
                    </div>
                @endif
                <div style="font-size:14px; opacity:0.95;">Nursery Flow</div>
                <div style="font-size:22px; font-weight:700; margin-top:4px;">Low Stock / Needed Items</div>
            </div>

            <div style="padding:22px;">
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; margin-bottom:14px;">
                    <tr>
                        <td style="padding:0 0 10px 0;">
                            <div style="font-size:12px; color:#6b7280;">Nursery</div>
                            <div style="font-size:14px; font-weight:700;">{{ $nursery?->name ?? '—' }}</div>
                        </td>
                        <td style="padding:0 0 10px 0;" align="right">
                            <div style="font-size:12px; color:#6b7280;">Sent</div>
                            <div style="font-size:14px; font-weight:700;">{{ optional($list->sent_at ?? $list->created_at)->format('d/m/Y g:i A') }}</div>
                        </td>
                    </tr>
                </table>

                @if ($sender)
                    <div style="font-size:13px; color:#374151; margin-bottom:14px;">
                        <strong>Created by:</strong> {{ $sender->name ?? '—' }}
                        @if (!empty($sender->email))
                            <span style="color:#6b7280;">({{ $sender->email }})</span>
                        @endif
                    </div>
                @endif

                <div style="margin:16px 0 8px 0; font-size:13px; color:#6b7280;">Items</div>
                <div style="border:1px solid #e5e7eb; border-radius:12px; overflow:hidden;">
                    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
                        @if ($items->count() === 0)
                            <tr>
                                <td style="padding:14px 14px; font-size:14px; color:#6b7280;">No items were added.</td>
                            </tr>
                        @else
                            @foreach ($items as $idx => $item)
                                <tr style="background: {{ $idx % 2 === 0 ? '#ffffff' : '#f9fafb' }};">
                                    <td style="padding:12px 14px; border-bottom:1px solid #e5e7eb;">
                                        <span style="display:inline-block; width:22px; height:22px; line-height:22px; text-align:center; background:#e0f2fe; color:#075985; border-radius:7px; font-size:12px; font-weight:700; margin-right:10px;">
                                            {{ $idx + 1 }}
                                        </span>
                                        <span style="font-size:14px; font-weight:700;">{{ $item->item }}</span>
                                        @if (!is_null($item->quantity))
                                            <span style="margin-left:10px; display:inline-block; padding:2px 8px; border-radius:999px; background:#ecfeff; color:#155e75; font-size:12px; font-weight:700;">
                                                Qty: {{ $item->quantity }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </table>
                </div>

                @if (!empty($list->message))
                    <div style="margin-top:18px; font-size:13px; color:#6b7280;">Message / Notes</div>
                    <div style="margin-top:6px; padding:14px; border:1px solid #e5e7eb; border-radius:12px; background:#fff7ed; color:#7c2d12; white-space:pre-wrap; font-size:14px; line-height:1.45;">
                        {{ $list->message }}
                    </div>
                @endif

                <div style="margin-top:18px; font-size:12px; color:#9ca3af;">
                    This email was generated from Nursery Flow.
                </div>
            </div>
        </div>
    </div>
</body>
</html>
