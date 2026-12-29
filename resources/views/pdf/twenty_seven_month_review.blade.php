<!doctype html>
<html><head><meta charset="utf-8"><style>
@page{margin:30px}body{font-family:DejaVu Sans,sans-serif;color:#2d3833;font-size:9px}h1{font-size:21px;margin:0;color:#365f50}h2{font-size:12px;margin:0}.subtitle{color:#68756f;margin:3px 0 12px}.profile{width:100%;border-collapse:separate;border-spacing:5px;margin-left:-5px}.profile td{background:#f1f8f4;border:1px solid #dce9e2;border-radius:6px;padding:7px;vertical-align:top}.photo{width:96px;height:96px;object-fit:cover;border-radius:8px}.label{display:block;color:#6d7974;font-size:7px;text-transform:uppercase;margin-bottom:2px}.section{border:1px solid #d8e2dd;border-radius:7px;margin:0 0 9px;page-break-inside:avoid}.section-head{background:#eaf6f0;padding:8px}.section-body{padding:9px;line-height:1.45}.parent{background:#fff9e9;border-top:1px solid #efe1b9;padding:8px}.actions{width:100%;border-collapse:collapse;page-break-inside:avoid}.actions th,.actions td{border:1px solid #d8e2dd;padding:8px;vertical-align:top;width:50%}.actions th{background:#eaf6f0}.signoff{margin-top:10px;border-top:1px solid #ccd6d1;padding-top:8px}.footer{margin-top:10px;font-size:7px;color:#7a8580}.notice{background:#f7faf8;border:1px solid #dce6e1;padding:8px;margin-bottom:10px}
</style></head><body>
<h1>27-Month Progress Review</h1><div class="subtitle">All About Me &amp; My Family · {{ $nursery->name }}</div>
<div class="notice">This progress review is normally completed at around 27 months and no later than 35 months, together with the child's parent or carer.</div>
@php
    $photo = $review->photo_path ?: $review->child->photo_path;
    $photoFile = $photo ? \App\Support\Uploads::path($photo) : null;
    $photoExtension = $photoFile ? strtolower(pathinfo($photoFile, PATHINFO_EXTENSION)) : null;
@endphp
<table class="profile"><tr>
<td><span class="label">Child</span><strong>{{ $review->child->name }}</strong><br><br><span class="label">Date of birth</span>{{ optional($review->child->date_of_birth)->format('d/m/Y') ?: 'Not recorded' }}<br><br><span class="label">Age at review</span>{{ $review->child->date_of_birth ? (int)$review->child->date_of_birth->diffInMonths($review->review_date).' months' : 'Unknown' }}</td>
<td><span class="label">Review date</span>{{ $review->review_date->format('d/m/Y') }}<br><br><span class="label">Key person / childminder</span>{{ $review->keyPerson?->name ?? 'Not assigned' }}<br><br><span class="label">Parent/carer contributor</span>{{ data_get($review->review_data,'metadata.parent_carer_name') ?: 'Not recorded' }}</td>
<td style="width:105px;text-align:center">@if($photoFile && is_file($photoFile) && in_array($photoExtension,['jpg','jpeg','png','webp']))<img class="photo" src="{{ $photoFile }}" alt="Child photo">@else<div style="padding:35px 4px;background:#f8faf9;border:1px dashed #c9d5cf">My portrait at two</div>@endif</td>
</tr></table>
@foreach($twentySevenSections as $sectionKey => $section)
<div class="section"><div class="section-head"><h2>{{ $section['number'] }}. {{ $section['label'] }}</h2><span style="color:#69756f">{{ $section['hint'] }}</span></div><div class="section-body">{!! nl2br(e(data_get($review->review_data,"$sectionKey.practitioner") ?: '—')) !!}</div>@if($section['parent_voice'])<div class="parent"><strong>Parent voice</strong><br>{!! nl2br(e(data_get($review->review_data,"$sectionKey.parent_voice") ?: '—')) !!}</div>@endif</div>
@endforeach
<h2 style="margin:12px 0 6px">7. Agreed Actions</h2><table class="actions"><tr><th>Setting</th><th>Parent / Carer</th></tr><tr><td>{!! nl2br(e(data_get($review->review_data,'metadata.setting_actions') ?: '—')) !!}</td><td>{!! nl2br(e(data_get($review->review_data,'metadata.parent_actions') ?: '—')) !!}</td></tr></table>
@if($review->parent_comments)<div class="section" style="margin-top:10px"><div class="section-head"><h2>Parent/carer comments</h2></div><div class="section-body">{!! nl2br(e($review->parent_comments)) !!}</div></div>@endif
<div class="signoff"><strong>Practitioner:</strong> {{ $review->reviewer?->name ?? '—' }} &nbsp; | &nbsp; <strong>Review date:</strong> {{ $review->review_date->format('d/m/Y') }} &nbsp; | &nbsp; <strong>Provided to parent:</strong> {{ optional($review->provided_to_parent_on)->format('d/m/Y') ?: '—' }} &nbsp; | &nbsp; <strong>Status:</strong> {{ ucfirst(str_replace('_',' ',$review->status)) }}</div>
<div class="footer">Generated {{ now()->format('d/m/Y H:i') }} · This document should be stored and shared in line with the nursery's safeguarding and data-protection procedures.</div>
</body></html>
