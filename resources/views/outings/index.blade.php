@extends('layouts.app')

@section('page_heading', 'Outings')

@section('content')
<div class="container">
    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Outings</h2>
                <p class="section-subtitle mb-0">Open an outing to fill in its register, cards, risk assessment and checklist.</p>
            </div>
            <a class="btn btn-primary" href="{{ route('outings.create') }}">Create outing</a>
        </div>

        @if ($outings->isEmpty())
            <div class="placeholder-box">No outings saved yet. Create the first outing to prepare its register, cards, risk assessment and checklist.</div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Date</th><th>Outing</th><th>Staff in charge</th><th>Children</th><th>Cards</th><th>Checklist</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    @foreach ($outings as $outing)
                        @php
                            $completed = collect($outing->checklist ?? [])->filter()->count();
                            $readyCards = $outing->children->filter(fn ($child) => $child->outingCardIsReady())->count();
                        @endphp
                        <tr>
                            <td>{{ $outing->outing_date->format('d/m/Y') }}</td>
                            <td><strong>{{ $outing->title }}</strong><br><small class="text-muted">{{ $outing->location ?: 'Location not set' }}</small></td>
                            <td>{{ $outing->staffInCharge?->name ?? 'Not assigned' }}</td>
                            <td>{{ $outing->children->count() }}</td>
                            <td><span class="badge {{ $readyCards === $outing->children->count() && $readyCards > 0 ? 'bg-success' : 'bg-warning text-dark' }}">{{ $readyCards }}/{{ $outing->children->count() }} ready</span></td>
                            <td><span class="badge {{ $completed === count($checklistLabels) ? 'bg-success' : 'bg-warning text-dark' }}">{{ $completed }}/{{ count($checklistLabels) }}</span></td>
                            <td><span class="badge bg-{{ $outing->status === 'completed' ? 'success' : 'primary' }}">{{ str_replace('_', ' ', ucfirst($outing->status)) }}</span></td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end flex-wrap gap-1">
                                    <a class="btn btn-outline-primary btn-sm" href="{{ route('outings.edit', $outing) }}">Open</a>
                                    <form method="POST" action="{{ route('outings.destroy', $outing) }}" onsubmit="return confirm('Remove this outing?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Remove</button></form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
