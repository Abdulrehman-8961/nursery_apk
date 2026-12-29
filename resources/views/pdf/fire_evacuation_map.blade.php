<!doctype html>
<html><head><meta charset="utf-8"><style>
@page{margin:30px}body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#172033}h1{font-size:22px;margin:0 0 4px;color:#9b1c1c}.meta{color:#4b5563;margin-bottom:14px}.notice{background:#fff3cd;border:1px solid #e8c766;padding:8px;margin:10px 0}.map{width:100%;max-height:560px;object-fit:contain;margin:8px 0 14px}.grid{width:100%;border-collapse:collapse}.grid th,.grid td{border:1px solid #9ca3af;padding:7px;vertical-align:top}.grid th{width:29%;background:#fee2e2;text-align:left}.footer{margin-top:12px;color:#6b7280;font-size:8px}
</style></head><body>
<h1>Evacuation Map - Version {{ $map->version }}</h1>
<div class="meta"><strong>{{ $nursery->name }}</strong> - Uploaded/updated {{ $map->uploaded_at->format('d/m/Y H:i') }} by {{ $map->uploader?->name ?? 'staff' }} - Reviewed by {{ $map->reviewer?->name ?? '-' }}</div>
<div class="notice"><strong>Site-specific:</strong> display this map on the premises and update it whenever rooms, exits, furniture, alarm points or the assembly point change.</div>
@if($map->map_path && preg_match('/\.(jpe?g|png)$/i',$map->map_path) && is_file((string) \App\Support\Uploads::path($map->map_path)))<img class="map" src="{{ \App\Support\Uploads::path($map->map_path) }}">@endif
<table class="grid"><tbody>@foreach($mapFields as $key=>$label)<tr><th>{{ $label }}</th><td>{{ data_get($map->details ?? [],$key) ?: 'Not specified' }}</td></tr>@endforeach<tr><th>Review information</th><td>Review date: {{ $map->review_date?->format('d/m/Y') ?: '-' }}<br>Next review: {{ $map->next_review_date?->format('d/m/Y') ?: '-' }}<br>Notes: {{ $map->review_notes ?: '-' }}</td></tr></tbody></table>
<div class="footer">Fire-safety record generated {{ now()->format('d/m/Y H:i') }}</div>
</body></html>
