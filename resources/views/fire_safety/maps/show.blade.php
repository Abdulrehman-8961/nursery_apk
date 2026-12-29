@extends('layouts.app')
@section('page_heading','Evacuation Map')
@section('content')
<div class="container">
    <div class="page-hero"><div><span class="hero-tag">Fire Safety / Evacuation Map</span><h1 class="display-6 fw-bold mb-2">Map version {{ $map->version }}</h1><p class="text-muted mb-0">{{ $map->is_current ? 'Current site-specific version' : 'Previous retained version' }} · Uploaded {{ $map->uploaded_at->format('d/m/Y H:i') }}</p></div><div class="d-flex flex-wrap gap-2"><a class="btn btn-primary" href="{{ route('fire-safety.maps.print',$map) }}">Print / Download PDF</a>@if($map->map_path)<a class="btn btn-outline-primary" href="{{ route('fire-safety.maps.file',$map) }}" target="_blank">View file</a><a class="btn btn-outline-secondary" href="{{ route('fire-safety.maps.download',$map) }}">Download original</a>@endif</div></div>
    @include('fire_safety._nav')
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

    <div class="section-card mb-3">
        <div class="row g-3 mb-3"><div class="col-md-3"><div class="text-muted small">Uploaded / updated</div><strong>{{ $map->uploaded_at->format('d/m/Y H:i') }}</strong></div><div class="col-md-3"><div class="text-muted small">Uploaded by</div><strong>{{ $map->uploader?->name ?? '—' }}</strong></div><div class="col-md-3"><div class="text-muted small">Reviewed by</div><strong>{{ $map->reviewer?->name ?? '—' }}</strong></div><div class="col-md-3"><div class="text-muted small">Review / next review</div><strong>{{ $map->review_date?->format('d/m/Y') ?: '—' }} / {{ $map->next_review_date?->format('d/m/Y') ?: '—' }}</strong></div></div>
        @if($map->map_path && preg_match('/\.(jpe?g|png)$/i',$map->map_path))
            <div class="text-center border rounded p-2 mb-3"><img src="{{ route('fire-safety.maps.file',$map) }}" alt="Evacuation map version {{ $map->version }}" style="max-width:100%;max-height:720px"></div>
        @elseif($map->map_path)
            <div class="alert alert-info">The uploaded evacuation map is a PDF. Use <strong>View file</strong> or <strong>Print / Download PDF</strong> to open it.</div>
        @endif
        <div class="row g-3">@foreach($mapFields as $key=>$label)<div class="col-md-6"><div class="border rounded p-3 h-100"><div class="text-muted small">{{ $label }}</div><div style="white-space:pre-wrap">{{ data_get($map->details ?? [],$key) ?: '—' }}</div></div></div>@endforeach</div>
    </div>

    @if($map->is_current)
        <div class="section-card mb-3"><div class="section-header"><div><h2 class="section-title">Update current map details and review</h2><p class="section-subtitle">Use the main evacuation-map page when the file or physical layout changes; that creates a retained new version.</p></div></div><form method="POST" action="{{ route('fire-safety.maps.update',$map) }}">@csrf @method('PUT')@include('fire_safety.maps._fields', ['map'=>$map])<button class="btn btn-primary mt-3">Save review update</button></form></div>
    @endif
    <div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="{{ route('fire-safety.maps.index') }}">Map manager</a><a class="btn btn-outline-secondary" href="{{ route('fire-safety.maps.history') }}">Version history</a></div>
</div>
@endsection
