@extends('layouts.app')
@section('page_heading','Evacuation Map')
@section('content')
<div class="container">
    <div class="page-hero"><div><span class="hero-tag">Fire Safety</span><h1 class="display-6 fw-bold mb-2">Evacuation map</h1><p class="text-muted mb-0">Create or upload the current site-specific map, review it and retain every previous version.</p></div><div class="d-flex gap-2"><a class="btn btn-outline-primary" href="{{ route('fire-safety.maps.history') }}">Version history ({{ $historyCount }})</a>@if($currentMap)<a class="btn btn-outline-secondary" href="{{ route('fire-safety.maps.print',$currentMap) }}">Print / PDF</a>@endif</div></div>
    @include('fire_safety._nav')
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="alert alert-warning"><strong>Site-specific document:</strong> update the map whenever rooms, exits, furniture, alarm points or the assembly point change.</div>

    @if($currentMap)
        <div class="section-card mb-3">
            <div class="section-header"><div><h2 class="section-title">Current map — version {{ $currentMap->version }}</h2><p class="section-subtitle">Uploaded {{ $currentMap->uploaded_at->format('d M Y H:i') }} by {{ $currentMap->uploader?->name ?? 'staff' }} · Next review {{ $currentMap->next_review_date?->format('d M Y') ?: 'not set' }}</p></div><div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-primary btn-sm" href="{{ route('fire-safety.maps.show',$currentMap) }}">View / Update</a>@if($currentMap->map_path)<a class="btn btn-outline-secondary btn-sm" href="{{ route('fire-safety.maps.file',$currentMap) }}" target="_blank">Open map file</a><a class="btn btn-outline-secondary btn-sm" href="{{ route('fire-safety.maps.download',$currentMap) }}">Download original</a>@endif</div></div>
        </div>
    @else
        <div class="placeholder-box mb-3">No evacuation map has been saved yet. Use the form below to upload a map or create a structured site-map record.</div>
    @endif

    <div class="section-card">
        <div class="section-header"><div><h2 class="section-title">{{ $currentMap ? 'Replace with a new version' : 'Create evacuation map' }}</h2><p class="section-subtitle">Upload a PDF/image, complete the structured map details, or use both. Replacing never removes the previous version.</p></div></div>
        <form method="POST" action="{{ route('fire-safety.maps.store') }}" enctype="multipart/form-data">@csrf
            <div class="mb-3"><label class="form-label">Map file (PDF, JPG or PNG)</label><input class="form-control" type="file" name="map" accept=".pdf,.jpg,.jpeg,.png"><div class="field-hint">Maximum 10 MB. Images are embedded in the generated display PDF; uploaded PDFs remain directly printable.</div></div>
            @include('fire_safety.maps._fields', ['map' => $currentMap])
            <button class="btn btn-primary mt-3">{{ $currentMap ? 'Save new map version' : 'Save evacuation map' }}</button>
        </form>
    </div>
</div>
@endsection
