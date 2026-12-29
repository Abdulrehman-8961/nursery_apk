<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 11px; }
    h1 { font-size: 20px; margin: 0 0 4px; }
    .meta { color: #6b7280; margin-bottom: 14px; }
    .room { page-break-inside: avoid; margin-bottom: 16px; }
    .room-title { background: #5b21b6; color: #fff; font-size: 14px; font-weight: bold; padding: 7px 10px; border-radius: 6px 6px 0 0; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #ede9fe; color: #4c1d95; text-align: left; padding: 6px 8px; border: 1px solid #ddd6fe; }
    td { padding: 5px 8px; border: 1px solid #e5e7eb; vertical-align: top; }
    .staff { font-weight: bold; font-size: 12px; }
    .job { color: #6b7280; font-size: 10px; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; background: #ede9fe; color: #5b21b6; font-weight: bold; }
    .child { padding: 3px 0; border-bottom: 1px solid #f3f4f6; }
    .child:last-child { border-bottom: 0; }
    .empty { color: #9ca3af; font-style: italic; }
</style>
</head>
<body>
<h1>Key Children Chart — {{ $room->name ?? 'All rooms' }}</h1>
<div class="meta">{{ $nursery->name }} &middot; Printed {{ now()->format('d/m/Y') }}</div>

@forelse ($groups as $roomName => $rows)
    <div class="room">
        <div class="room-title">{{ $roomName }}</div>
        <table>
            <thead>
                <tr><th style="width: 32%">Staff</th><th style="width: 18%">Status</th><th>Details</th></tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>
                            <div class="staff">{{ $row['member']->name }}</div>
                            <div class="job">{{ data_get($row['member']->staff_profile_details, 'job_title', 'Staff member') }}</div>
                        </td>
                        <td><span class="badge">{{ $row['status'] }}</span></td>
                        <td>
                            @forelse ($row['details'] as $child)
                                <div class="child">{{ $loop->iteration }}. {{ $child }}</div>
                            @empty
                                <span class="empty">No children in this room.</span>
                            @endforelse
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@empty
    <p class="empty">No staff is assigned to {{ $room->name ?? 'a room' }}.</p>
@endforelse
</body>
</html>
