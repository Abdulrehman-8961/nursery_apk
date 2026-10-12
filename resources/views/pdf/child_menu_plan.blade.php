<!doctype html>
<html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;color:#1f2937;font-size:10px}h1{font-size:20px;margin:0 0 4px}.meta{margin-bottom:14px;color:#4b5563}table{width:100%;border-collapse:collapse;table-layout:fixed}th,td{border:1px solid #6b7280;padding:7px;vertical-align:top;word-wrap:break-word}th{background:#eef2ff}.day{width:10%}.notes{margin-top:14px;padding:10px;border:1px solid #d1d5db}.footer{margin-top:16px;color:#6b7280;font-size:8px}
</style></head><body>
<h1>{{ $plan->title }}</h1>
<div class="meta"><strong>{{ $nursery->name }}</strong> &middot; Child: {{ $plan->child->name }} &middot; Room: {{ $plan->child->room?->name ?? 'Not assigned' }} &middot; Week starting: {{ optional($plan->week_start)->format('d M Y') ?: 'Reusable template' }}</div>
@php $labels=['breakfast'=>'Breakfast','morning_snack'=>'Morning snack','lunch'=>'Lunch','afternoon_snack'=>'Afternoon snack','tea'=>'Tea']; @endphp
<table><thead><tr><th class="day">Day</th>@foreach($mealTypes as $type)<th>{{ $labels[$type] }}</th>@endforeach</tr></thead><tbody>
@foreach($days as $day)<tr><th>{{ $day }}</th>@foreach($mealTypes as $type)<td>{{ data_get($plan->meals, "$day.$type") ?: '—' }}</td>@endforeach</tr>@endforeach
</tbody></table>
@if($plan->notes)<div class="notes"><strong>Comments or changes</strong><br>{!! nl2br(e($plan->notes)) !!}</div>@endif
<div class="footer">Generated {{ now()->format('d M Y H:i') }}</div>
</body></html>
