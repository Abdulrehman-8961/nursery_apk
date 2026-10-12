@extends('layouts.app')
@section('page_heading','Fire Plan')
@section('content')
<div class="container">
    <div class="page-hero"><div><span class="hero-tag">Compliance / Fire Safety</span><h1 class="display-6 fw-bold mb-2">Fire and evacuation plan</h1><p class="text-muted mb-0">Editable emergency procedure, responsibilities, risk controls and linked site map.</p></div><div class="d-flex gap-2"><a class="btn btn-primary" href="{{ route('fire-safety.plan.download') }}">Print plan</a><a class="btn btn-outline-primary" href="{{ route('fire-safety.maps.index') }}">Evacuation map</a></div></div>
    @include('fire_safety._nav')
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="row g-3 mb-3">
        <div class="col-lg-8"><div class="section-card h-100"><form method="POST" action="{{ route('fire-safety.plan.update') }}">@csrf @method('PUT')<div class="row g-3"><div class="col-md-6"><label class="form-label">Plan title</label><input class="form-control" name="title" value="{{ old('title',$plan->title) }}" required></div><div class="col-md-3"><label class="form-label">Assembly point</label><input class="form-control" name="assembly_point" value="{{ old('assembly_point',$plan->assembly_point) }}"></div><div class="col-md-3"><label class="form-label">Emergency contact</label><input class="form-control" name="emergency_contact" value="{{ old('emergency_contact',$plan->emergency_contact) }}"></div><div class="col-12"><label class="form-label">Evacuation instructions</label><textarea class="form-control" rows="7" name="instructions">{{ old('instructions',$plan->instructions) }}</textarea></div><div class="col-md-6"><label class="form-label">Staff responsibilities</label><textarea class="form-control" rows="7" name="staff_responsibilities">{{ old('staff_responsibilities',$plan->staff_responsibilities) }}</textarea></div><div class="col-md-6"><label class="form-label">Fire reduction and risk controls</label><textarea class="form-control" rows="7" name="risk_notes">{{ old('risk_notes',$plan->risk_notes) }}</textarea></div></div><button class="btn btn-primary mt-3">Save fire plan</button></form></div></div>
        <div class="col-lg-4"><div class="section-card h-100"><h2 class="section-title">Linked evidence</h2><div class="mb-3"><div class="text-muted small">Current evacuation map</div>@if($currentMap)<strong>Version {{ $currentMap->version }}</strong><br><a href="{{ route('fire-safety.maps.show',$currentMap) }}">View current map</a>@else<strong class="text-danger">Not saved</strong><br><a href="{{ route('fire-safety.maps.index') }}">Create or upload map</a>@endif</div><div class="mb-3"><div class="text-muted small">Fire risk assessment</div><a href="{{ route('fire-safety.risk-assessments.index') }}">Open structured assessments</a></div><div><div class="text-muted small">Fire drill evidence</div><a href="{{ route('fire-safety.drills.index') }}">Open drill log</a></div></div></div>
    </div>

    <div class="section-card">
        <div class="section-header"><div><h2 class="section-title">Supplied fire evacuation procedure reference</h2><p class="section-subtitle">Integrated as a reference for the editable procedure above. Always adapt the live plan and map to the actual premises.</p></div></div>
        <div class="text-center"><img src="{{ asset($referenceImage) }}" alt="Supplied Fire Evacuation Procedure reference" style="max-width:100%;max-height:900px"></div>
    </div>
</div>
@endsection
