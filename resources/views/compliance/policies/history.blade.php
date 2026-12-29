@extends('layouts.app')

@section('page_heading', 'Policy version history')

@section('content')
<div class="container" style="max-width:1000px"><div class="page-hero"><div><span class="hero-tag">Version history</span><h1 class="display-6 fw-bold mb-2">{{ $policy->title }}</h1><p class="text-muted mb-0">Current version {{ $policy->version }} plus preserved earlier versions.</p></div><a class="btn btn-outline-secondary" href="{{ route('compliance.policies.show', $policy) }}">Back to policy</a></div>
<div class="section-card"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Version</th><th>Reviewed/effective</th><th>Change summary</th><th>Saved</th></tr></thead><tbody><tr class="table-success"><td><strong>{{ $policy->version }}</strong> current</td><td>{{ $policy->last_reviewed_at?->format('d/m/Y') }}</td><td>Current policy</td><td>{{ $policy->updated_at?->format('d/m/Y H:i') }}</td></tr>@forelse($versions as $version)<tr><td><strong>{{ $version->version }}</strong></td><td>{{ $version->reviewed_at?->format('d/m/Y') ?: $version->effective_date?->format('d/m/Y') }}</td><td>{{ $version->change_summary ?: 'Previous version' }}</td><td>{{ $version->created_at?->format('d/m/Y H:i') }}</td></tr><tr><td colspan="4"><details><summary>View archived content</summary><div class="mt-3 p-3 bg-light rounded">@include('compliance.policies._content', ['content' => $version->content])</div></details></td></tr>@empty<tr><td colspan="4" class="text-center text-muted py-4">No earlier versions yet.</td></tr>@endforelse</tbody></table></div></div></div>
@endsection
