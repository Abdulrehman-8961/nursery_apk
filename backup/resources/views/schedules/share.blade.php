<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daily Schedule • {{ $nursery->name }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="text-muted small">{{ $nursery->name }}</div>
                        <h3 class="mb-0">Daily Schedule</h3>
                        <div class="text-muted small">{{ $schedule->schedule_date->toFormattedDateString() }}</div>
                    </div>
                </div>

                <hr>

                @if ($slots->isEmpty())
                    <div class="text-muted">No schedule slots.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 140px;">Time</th>
                                    <th>Activity</th>
                                    <th style="width: 240px;">Staff</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($slots as $slot)
                                    <tr>
                                        <td class="fw-semibold">{{ $slot->start_time }}–{{ $slot->end_time }}</td>
                                        <td>
                                            <div class="fw-semibold">{{ $slot->title }}</div>
                                            @if ($slot->notes)
                                                <div class="text-muted small">{{ $slot->notes }}</div>
                                            @endif
                                        </td>
                                        <td class="text-muted small">{{ $slot->staff->pluck('name')->implode(', ') ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</body>
</html>

