<!doctype html><html><head><meta charset="utf-8"><style>
@page{margin:34px}body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#172033}h1{font-size:22px;margin:0;color:#9b1c1c}.subtitle{color:#4b5563;margin:3px 0 12px}.grid{width:100%;border-collapse:collapse;margin-bottom:10px}.grid th,.grid td{border:1px solid #8b95a5;padding:7px;text-align:left;vertical-align:top}.grid th{background:#fee2e2;width:27%}.checks{width:100%;border-collapse:collapse}.checks td{border:1px solid #9ca3af;padding:8px}.label{width:62%;font-weight:bold}.yesno{font-size:11px}.box{border:1px solid #9ca3af;padding:8px;min-height:46px;white-space:pre-wrap;margin-bottom:9px}.warning{background:#fff3cd;border:1px solid #e0bd54;padding:8px;margin:8px 0}.footer{font-size:8px;color:#6b7280;margin-top:8px}
</style></head><body>
<h1>Fire Drill Record</h1><div class="subtitle"><strong>{{ $nursery->name }}</strong> - Fire-safety evidence record</div>
<table class="grid"><tr><th>Date</th><td>{{ $drill->drill_date->format('d M Y') }}</td><th>Time</th><td>{{ $drill->drill_time ? substr($drill->drill_time,0,5) : '-' }}</td></tr><tr><th>Children present</th><td>{{ $drill->child_count }}</td><th>Staff present</th><td>{{ $drill->staff_count }}</td></tr><tr><th>Evacuation time</th><td>{{ $drill->evacuation_seconds ? $drill->evacuation_seconds.' seconds' : '-' }}</td><th>Assembly point</th><td>{{ $drill->assembly_point ?: '-' }}</td></tr></table>
<table class="checks"><tbody>
@foreach([
    'All children accounted for'=>$drill->all_children_accounted_for,
    'Alarm / warning given'=>$drill->alarm_warning_given,
    'Exit route clear'=>$drill->exit_route_clear,
    'Assembly point reached'=>$drill->assembly_point_reached,
    'Any problems?'=>$drill->had_problems,
] as $label=>$answer)
    <tr>
        <td class="label">{{ $label }}</td>
        <td class="yesno">
            [{{ $answer === true ? 'X' : ' ' }}] Yes&nbsp;&nbsp;&nbsp;[{{ $answer === false ? 'X' : ' ' }}] No
            @if(is_null($answer))
                &nbsp; Not recorded
            @endif
        </td>
    </tr>
@endforeach
</tbody></table>
<p><strong>Outcome:</strong> [{{ $drill->outcome !== 'action_required' ? 'X' : ' ' }}] Satisfactory&nbsp;&nbsp;&nbsp;[{{ $drill->outcome === 'action_required' ? 'X' : ' ' }}] Action Required</p>
<strong>Action needed</strong><div class="box">{{ $drill->action_needed ?: '-' }}</div>
<strong>Comments</strong><div class="box">{{ $drill->comments ?: ($drill->details ?: '-') }}</div>
<table class="grid"><tr><th>Completed by</th><td>{{ $drill->completed_by_name ?: ($drill->recorder?->name ?? '-') }}</td><th>Next drill due</th><td>{{ $drill->next_due_on?->format('d M Y') ?: '-' }}</td></tr></table>
@if($drill->action_status !== 'not_required')<div class="warning"><strong>Follow-up:</strong> {{ ucfirst($drill->action_status) }} - Due {{ $drill->action_due_on?->format('d M Y') ?: 'not set' }}@if($drill->action_completed_at) - Resolved {{ $drill->action_completed_at->format('d M Y H:i') }} by {{ $drill->actionCompleter?->name ?? 'staff' }}@endif</div>@endif
<div class="footer">Record #{{ $drill->id }} - Printed {{ now()->format('d M Y H:i') }}</div>
</body></html>
