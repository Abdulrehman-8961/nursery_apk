<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        .wrap { padding: 6px; }
        .header { display: flex; align-items: center; gap: 10px; }
        .logo { max-height: 40px; max-width: 160px; object-fit: contain; display: block; margin-bottom: 4px; }
        .brand { font-size: 18px; font-weight: 700; }
        .meta { margin-top: 2px; color: #4b5563; font-size: 11px; }
        .title { text-align: center; font-weight: 700; margin: 10px 0 8px; }

        table { width: 100%; border-collapse: collapse; border: 2px solid #111827; }
        th, td { border: 1px solid #111827; padding: 8px; vertical-align: top; }
        th { background: #ffffff; font-weight: 700; text-align: center; }
        .day { width: 70px; font-weight: 700; text-align: center; vertical-align: middle; }
        .cell { height: 70px; text-align: center; vertical-align: middle; }
        .muted { color: #6b7280; }
    </style>
</head>
<body>
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => 'Weekly Plan',
            'meta' => 'Week starting ' . $weekStart,
        ])

        <table>
            <thead>
                <tr>
                    <th class="day"></th>
                    @foreach ($categories as $cat)
                        <th>{{ $cat->title }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($days as $day)
                    <tr>
                        <td class="day">
                            <div>{{ $day['label'] }}</div>
                        </td>
                        @foreach ($categories as $cat)
                            @php
                                $key = $day['dow'] . ':' . $cat->id;
                                $cell = $cells->get($key);
                            @endphp
                            <td class="cell">
                                @if ($cell && ($cell->content || !empty($cell->learning_areas) || !empty($cell->activity) || !empty($cell->custom_activity)))
                                    @if (!empty($cell->learning_areas))
                                        <div style="font-size:9px; color:#4b5563; margin-bottom:3px;">Areas: {{ implode(', ', $cell->learning_areas) }}</div>
                                    @endif
                                    @if (!empty($cell->activity) || !empty($cell->custom_activity))
                                        <div style="font-size:9px; color:#4b5563; margin-bottom:3px;">Activity:
                                            {{ $cell->activity === 'custom' ? $cell->custom_activity : \Illuminate\Support\Str::headline((string) $cell->activity) }}
                                        </div>
                                    @endif
                                    {!! nl2br(e($cell->content ?? '')) !!}
                                    @if (!empty($cell->responsible_user_id) && !empty($cell->responsible?->name))
                                        <div style="margin-top:4px; font-size:10px; color:#4b5563;">Responsible: {{ $cell->responsible->name }}</div>
                                    @endif
                                @else
                                    <span class="muted"></span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</body>
</html>
