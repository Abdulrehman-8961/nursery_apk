<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        .wrap { padding: 8px; }
        .header { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
        .logo { max-height: 40px; max-width: 160px; object-fit: contain; display: block; }
        .title { font-size: 18px; font-weight: 700; margin: 0; }
        .meta { margin-top: 2px; color: #4b5563; font-size: 11px; }

        table { width: 100%; border-collapse: collapse; border: 1px solid #111827; }
        th, td { border: 1px solid #111827; padding: 8px; vertical-align: top; }
        th { background: #ffffff; font-weight: 700; text-align: left; }
        .when { width: 110px; white-space: nowrap; }
        .user { width: 160px; }
        .action { width: 70px; text-transform: uppercase; }
        .type { width: 90px; }
        .children { width: 180px; }
    </style>
</head>
<body>
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => 'Child Log Report',
            'meta' => $from->toDateString() . ' to ' . $to->toDateString() . ($child ? (' | Child: ' . $child->name) : ''),
        ])

        <table>
            <thead>
                <tr>
                    <th class="when">When</th>
                    <th class="user">User</th>
                    <th class="action">Action</th>
                    <th class="type">Type</th>
                    <th class="children">Children</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    @php
                        $when = $log->occurred_at ?? $log->created_at;
                        $childNames = collect($log->child_ids ?? [])->map(function ($id) use ($childrenById) {
                            $c = $childrenById->get((int) $id);
                            return $c ? $c->name : ('#' . (int) $id);
                        })->implode(', ');
                        $meta = (array) ($log->meta ?? []);
                        $details = collect([
                            !empty($meta['title']) ? ('Title: ' . $meta['title']) : null,
                            !empty($meta['type']) ? ('Type: ' . $meta['type']) : null,
                            !empty($meta['quantity']) ? ('Qty: ' . $meta['quantity'] . (!empty($meta['unit']) ? (' ' . $meta['unit']) : '')) : null,
                            !empty($meta['sign_type']) ? ('Sign: ' . $meta['sign_type']) : null,
                            !empty($meta['note']) ? ('Note: ' . $meta['note']) : null,
                            !empty($meta['body']) ? ('Body: ' . $meta['body']) : null,
                        ])->filter()->implode(' | ');
                    @endphp
                    <tr>
                        <td class="when">{{ optional($when)->format('Y-m-d H:i') }}</td>
                        <td class="user">
                            <div><strong>{{ $log->user?->name ?? ('User #' . $log->user_id) }}</strong></div>
                            <div style="color:#6b7280; font-size:10px;">{{ $log->user?->role ?? '' }}</div>
                        </td>
                        <td class="action">{{ $log->action }}</td>
                        <td class="type">{{ $log->entity_type }}</td>
                        <td class="children">{{ $childNames }}</td>
                        <td>{{ $details }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No logs.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
