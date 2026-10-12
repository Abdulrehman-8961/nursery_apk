<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        .wrap { padding: 10px; }
        .meta { margin: 8px 0 12px; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; border: 1px solid #111827; }
        th, td { border: 1px solid #111827; padding: 8px; vertical-align: top; }
        th { font-weight: 700; text-align: left; background: #f3f4f6; }
        .num { width: 35px; text-align: center; }
        .qty { width: 90px; text-align: center; }
        .notes { margin-top: 14px; border: 1px solid #111827; padding: 10px; min-height: 50px; white-space: pre-wrap; }
    </style>
</head>
<body>
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => 'Low Stock Report',
            'meta' => 'List #' . $list->id . ' | ' . ucfirst($list->status) . ($list->sent_at ? ' | Sent ' . $list->sent_at->format('d M Y g:i A') : ''),
        ])

        <div class="meta">
            Created by {{ $list->user?->name ?? '—' }}
            @if ($list->user?->email)
                ({{ $list->user->email }})
            @endif
        </div>

        <table>
            <thead>
                <tr>
                    <th class="num">#</th>
                    <th>Item</th>
                    <th class="qty">Qty</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($list->items as $idx => $item)
                    <tr>
                        <td class="num">{{ $idx + 1 }}</td>
                        <td>{{ $item->item }}</td>
                        <td class="qty">{{ !is_null($item->quantity) ? $item->quantity : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">No items.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="notes">
            <strong>Message / Notes</strong><br>
            {{ $list->message ?: '—' }}
        </div>
    </div>
</body>
</html>
