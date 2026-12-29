<!doctype html><html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#111827}h1{font-size:21px}h2{font-size:14px;background:#fef3c7;padding:7px}.box{border:1px solid #9ca3af;padding:9px;min-height:65px;white-space:pre-wrap}table{width:100%;border-collapse:collapse}th,td{border:1px solid #9ca3af;padding:7px;text-align:left}</style></head><body><h1>CONFIDENTIAL — Safeguarding Concern #{{ $concern->id }}</h1><p>{{ $nursery->name }} &middot; Printed {{ now()->format('d/m/Y H:i') }}</p><table><tr><th>Child</th><td>{{ $concern->child?->name ?? 'Not child-specific' }}</td><th>Occurred</th><td>{{ $concern->occurred_at->format('d/m/Y H:i') }}</td></tr><tr><th>Type</th><td>{{ str_replace('_',' ',$concern->concern_type) }}</td><th>Status</th><td>{{ $concern->status }}</td></tr><tr><th>Reported by</th><td>{{ $concern->reporter?->name ?? '—' }}</td><th>DSL / follow-up</th><td>{{ $concern->designated_lead ?: '—' }} / {{ optional($concern->follow_up_on)->format('d/m/Y') ?: '—' }}</td></tr></table>@foreach(['concern_details'=>'Factual concern details','immediate_action'=>'Immediate action','external_referral'=>'External referral / advice'] as $field=>$label)<h2>{{ $label }}</h2><div class="box">{{ $concern->{$field} ?: '—' }}</div>@endforeach
@if(!empty($concern->body_map))
@php
    $numbered = collect($concern->body_map)->values()->map(fn ($m, $i) => $m + ['n' => $i + 1]);
    $figure = fn ($side) => 'data:image/svg+xml;base64,' . base64_encode(view('partials.body_figure', ['side' => $side, 'marks' => $numbered->where('side', $side)->all()])->render());
@endphp
<h2>Body map</h2>
<table style="border:0"><tr>
    <td style="border:0;width:24%;text-align:center;vertical-align:top"><strong>Front</strong><br><img src="{{ $figure('front') }}" style="width:130px;height:273px"></td>
    <td style="border:0;width:24%;text-align:center;vertical-align:top"><strong>Back</strong><br><img src="{{ $figure('back') }}" style="width:130px;height:273px"></td>
    <td style="border:0;vertical-align:top"><table>@foreach($numbered as $mark)<tr><th style="width:28px">{{ $mark['n'] }}</th><td style="width:44px">{{ $mark['side'] === 'back' ? 'Back' : 'Front' }}</td><td>{{ $mark['note'] ?: '—' }}</td></tr>@endforeach</table></td>
</tr></table>
@endif
</body></html>
