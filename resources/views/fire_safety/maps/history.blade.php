@extends('layouts.app')
@section('page_heading','Evacuation Map History')
@section('content')
<div class="container">
    <div class="page-hero"><div><span class="hero-tag">Fire Safety</span><h1 class="display-6 fw-bold mb-2">Evacuation map version history</h1><p class="text-muted mb-0">Current and replaced site-map versions remain available for fire-safety evidence.</p></div><a class="btn btn-outline-secondary" href="{{ route('fire-safety.maps.index') }}">Map manager</a></div>
    @include('fire_safety._nav')
    <div class="section-card">@if($versions->isEmpty())<div class="placeholder-box">No map versions saved.</div>@else<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Version</th><th>Uploaded / updated</th><th>Uploaded by</th><th>Review</th><th>File</th><th class="text-end">Actions</th></tr></thead><tbody>@foreach($versions as $map)<tr><td><strong>v{{ $map->version }}</strong> @if($map->is_current)<span class="badge bg-success">Current</span>@endif</td><td>{{ $map->uploaded_at->format('d M Y H:i') }}</td><td>{{ $map->uploader?->name ?? '—' }}</td><td>{{ $map->review_date?->format('d M Y') ?: '—' }}<br><small>Next: {{ $map->next_review_date?->format('d M Y') ?: '—' }}</small></td><td>{{ $map->original_filename ?: 'Structured map' }}</td><td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('fire-safety.maps.show',$map) }}">View</a> <a class="btn btn-outline-secondary btn-sm" href="{{ route('fire-safety.maps.print',$map) }}">PDF</a></td></tr>@endforeach</tbody></table></div><div class="mt-3">{{ $versions->links() }}</div>@endif</div>
</div>
@endsection
