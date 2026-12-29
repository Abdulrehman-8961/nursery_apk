<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 30px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #172033; }
        h1 { font-size: 21px; margin: 0; color: #9b1c1c; }
        h2 { font-size: 13px; background: #fee2e2; padding: 7px; margin: 12px 0 5px; }
        .meta { color: #4b5563; margin: 4px 0 10px; }
        .box { border: 1px solid #9ca3af; padding: 8px; white-space: pre-wrap; line-height: 1.45; page-break-inside: avoid; }
        .map { max-width: 100%; max-height: 420px; display: block; margin: 8px auto; }
        .notice { background: #fff3cd; border: 1px solid #e0bd54; padding: 8px; }
        .drills { width: 100%; border-collapse: collapse; font-size: 7.5px; }
        .drills thead { display: table-header-group; }
        .drills tr { page-break-inside: avoid; }
        .drills th, .drills td { border: 1px solid #9ca3af; padding: 5px; text-align: left; vertical-align: top; }
        .drills th { background: #f3f4f6; }
        .map-details { width: 100%; border-collapse: collapse; margin-top: 7px; }
        .map-details th, .map-details td { border: 1px solid #9ca3af; padding: 5px; text-align: left; vertical-align: top; }
        .map-details th { width: 29%; background: #f3f4f6; }
        .footer { margin-top: 8px; color: #6b7280; font-size: 7px; }
    </style>
</head>
<body>
    <h1>{{ $plan->title }}</h1>
    <div class="meta">
        <strong>{{ $nursery->name }}</strong>
        - Assembly point: {{ $plan->assembly_point ?: '-' }}
        - Emergency contact: {{ $plan->emergency_contact ?: '-' }}
    </div>

    <div class="notice">
        This procedure and its evacuation map are site-specific. Review them after drills and whenever rooms, exits,
        furniture, staffing responsibilities or the assembly point change.
    </div>

    <h2>Evacuation instructions</h2>
    <div class="box">{{ $plan->instructions ?: '-' }}</div>

    <h2>Staff responsibilities</h2>
    <div class="box">{{ $plan->staff_responsibilities ?: '-' }}</div>

    <h2>Fire reduction and risk controls</h2>
    <div class="box">{{ $plan->risk_notes ?: '-' }}</div>

    @if($currentMap)
        <h2>Current evacuation map - Version {{ $currentMap->version }}</h2>
        <p>
            Uploaded/updated {{ $currentMap->uploaded_at->format('d/m/Y H:i') }}
            - Review {{ $currentMap->review_date?->format('d/m/Y') ?: '-' }}
            - Next review {{ $currentMap->next_review_date?->format('d/m/Y') ?: '-' }}
        </p>

        @if($currentMap->map_path && preg_match('/\.(jpe?g|png)$/i', $currentMap->map_path) && is_file((string) \App\Support\Uploads::path($currentMap->map_path)))
            <img class="map" src="{{ \App\Support\Uploads::path($currentMap->map_path) }}" alt="Current evacuation map">
        @elseif($currentMap->map_path)
            <p>PDF map attachment: {{ $currentMap->original_filename ?: basename($currentMap->map_path) }}</p>
        @endif

        <table class="map-details">
            <tbody>
                @foreach(config('fire_safety.map_fields') as $key => $label)
                    <tr>
                        <th>{{ $label }}</th>
                        <td>{{ data_get($currentMap->details ?? [], $key) ?: 'Not specified' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Recent drill recording chart</h2>
    <table class="drills">
        <thead>
            <tr>
                <th>Date</th>
                <th>Time</th>
                <th>Evacuation</th>
                <th>Present</th>
                <th>Accounted</th>
                <th>Outcome</th>
                <th>Action</th>
                <th>Next due</th>
            </tr>
        </thead>
        <tbody>
            @forelse($drills as $drill)
                <tr>
                    <td>{{ $drill->drill_date->format('d/m/Y') }}</td>
                    <td>{{ $drill->drill_time ? substr($drill->drill_time, 0, 5) : '-' }}</td>
                    <td>{{ $drill->evacuation_seconds ? $drill->evacuation_seconds . ' sec' : '-' }}</td>
                    <td>{{ $drill->child_count }} / {{ $drill->staff_count }}</td>
                    <td>{{ is_null($drill->all_children_accounted_for) ? '-' : ($drill->all_children_accounted_for ? 'Yes' : 'No') }}</td>
                    <td>{{ $drill->outcome === 'action_required' ? 'Action Required' : 'Satisfactory' }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $drill->action_status)) }}</td>
                    <td>{{ $drill->next_due_on?->format('d/m/Y') ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No drill records.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Fire and evacuation plan generated {{ now()->format('d/m/Y H:i') }}</div>
</body>
</html>
