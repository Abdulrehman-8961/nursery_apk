<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Weekly Plan &bull; {{ $nursery->name }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
</head>
<body class="bg-light">
    <div class="container">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted small">{{ $nursery->name }}</div>
                <h3 class="mb-0">Weekly Plan</h3>
                <div class="text-muted small">Week starting {{ $weekStart }}</div>

                <hr>

                <div class="table-responsive">
                    <table class="table table-bordered align-top mb-0" style="min-width: 980px;">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 110px;"></th>
                                @foreach ($categories as $cat)
                                    <th>
                                        <div class="fw-bold">{{ $cat->title }}</div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($days as $day)
                                <tr>
                                    <th class="table-light">
                                        <div class="fw-bold">{{ $day['label'] }}</div>
                                        <div class="text-muted small">{{ $day['date'] }}</div>
                                    </th>
                                    @foreach ($categories as $cat)
                                        @php
                                            $key = $day['dow'] . ':' . $cat->id;
                                            $cell = $cells->get($key);
                                        @endphp
                                        <td>
                                            @if ($cell && ($cell->content || !empty($cell->learning_areas) || !empty($cell->activity) || !empty($cell->custom_activity)))
                                                @if (!empty($cell->learning_areas))
                                                    <div class="small text-muted mb-1">Areas: {{ implode(', ', $cell->learning_areas) }}</div>
                                                @endif
                                                @if (!empty($cell->activity) || !empty($cell->custom_activity))
                                                    <div class="small text-muted mb-1">
                                                        Activity: {{ $cell->activity === 'custom' ? $cell->custom_activity : \Illuminate\Support\Str::headline((string) $cell->activity) }}
                                                    </div>
                                                @endif
                                                <div class="fw-semibold">{!! nl2br(e($cell->content ?? '')) !!}</div>
                                                @if (!empty($cell->responsible_user_id) && !empty($cell->responsible?->name))
                                                    <div class="small text-muted mt-1">Responsible: {{ $cell->responsible->name }}</div>
                                                @endif
                                            @else
                                                <div class="text-muted small">&mdash;</div>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
