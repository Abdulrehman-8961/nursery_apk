<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #111827;
        }

        .wrap {
            padding: 8px;
        }

        .header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .logo {
            max-height: 40px;
            max-width: 160px;
            object-fit: contain;
            display: block;
        }

        .title {
            font-size: 18px;
            font-weight: 700;
            margin: 0;
        }

        .meta {
            margin-top: 2px;
            color: #4b5563;
            font-size: 11px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #111827;
        }

        th,
        td {
            border: 1px solid #111827;
            padding: 8px;
            vertical-align: top;
        }

        th {
            background: #ffffff;
            font-weight: 700;
            text-align: left;
        }

        .when {
            width: 110px;
            white-space: nowrap;
        }

        .user {
            width: 160px;
        }

        .action {
            width: 70px;
            text-transform: uppercase;
        }

        .type {
            width: 90px;
        }

        .children {
            width: 180px;
        }
    </style>
</head>

<body>
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => 'Incident Report',
            'meta' => $from ? $from->toDateString() . ' to ' . $to->toDateString() : 'All dates',
        ])

        <table>
            <thead>
                <tr>
                    <th>When</th>
                    <th>Title</th>
                    <th>Notes</th>
                    <th>Children</th>
                    <th>Room</th>
                    <th>User</th>
                    <th>Role</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    @php
                        $when = $log->occurred_at ?? $log->created_at;
                    @endphp
                    <tr>
                        <td>{{ optional($when)->format('Y-m-d H:i') }}</td>
                        <td>{{ $log->title ?? '' }}</td>
                        <td>{{ $log->notes ?? '' }}</td>
                        <td>{{ $log->children?->pluck('name')->implode(', ') ?: '-' }}</td>
                        <td>{{ $log->room?->name ?? '-' }}</td>
                        <td>{{ $log->user?->name ?? 'User #' . $log->user_id }}</td>
                        <td>{{ $log->user?->role ?? '' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center;">No incident found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>

</html>
