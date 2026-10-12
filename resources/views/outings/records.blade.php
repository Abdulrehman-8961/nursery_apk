@extends('layouts.app')
@section('page_heading', $section === 'register' ? 'Outing Register' : ($section === 'cards' ? 'Outing Cards' : 'Outing Checklist'))
@section('content')
@php
    $titles = [
        'register' => ['Outing register', 'Persistent date, attendees, staff, contacts and printable register.'],
        'cards' => ['Outing cards', 'Reference-aligned emergency cards with address, DOB, GP, contacts and signed medical permission.'],
        'checklist' => ['Outing checklist', 'Saved preparation checks for every outing.'],
    ];
@endphp
<div class="container">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Outings</span>
            <h1 class="display-6 fw-bold mb-2">{{ $titles[$section][0] }}</h1>
            <p class="text-muted mb-0">{{ $titles[$section][1] }}</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-primary" href="{{ route('outings.create') }}">Create outing</a>
            <a class="btn btn-outline-secondary" href="{{ route('outings.index') }}">Overview</a>
        </div>
    </div>

    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

    @if($section === 'cards')
        <div class="alert alert-info">
            Please use the emergency records/contact details when taking children off the premises. A card is ready when the child's address, telephone, DOB, GP and signed emergency-treatment permission are recorded.
        </div>
    @endif

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Saved outings</h2>
                <p class="section-subtitle">{{ $outings->count() }} persistent record(s).</p>
            </div>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('outings.register') }}">Register</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('outings.cards') }}">Cards</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('outings.checklist') }}">Checklist</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('outings.risk-assessments') }}">Risk</a>
            </div>
        </div>

        @if($outings->isEmpty())
            <div class="placeholder-box">No outings saved yet. Create the first outing to prepare its register, card and checklist.</div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Date</th><th>Outing</th><th>Staff in charge</th><th>Children</th><th>{{ $section === 'checklist' ? 'Checks' : ($section === 'cards' ? 'Card readiness' : 'Status') }}</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    @foreach($outings as $outing)
                        @php
                            $completed = collect($outing->checklist ?? [])->filter()->count();
                            $readyCards = $outing->children->filter(fn($child) => $child->outingCardIsReady())->count();
                        @endphp
                        <tr>
                            <td>{{ $outing->outing_date->format('d M Y') }}</td>
                            <td><strong>{{ $outing->title }}</strong><br><small class="text-muted">{{ $outing->location ?: 'Location not set' }}</small></td>
                            <td>{{ $outing->staffInCharge?->name ?? 'Not assigned' }}</td>
                            <td>{{ $outing->children->count() }}</td>
                            <td>
                                @if($section === 'checklist')
                                    <span class="badge {{ $completed === count($checklistLabels) ? 'bg-success' : 'bg-warning text-dark' }}">{{ $completed }}/{{ count($checklistLabels) }}</span>
                                @elseif($section === 'cards')
                                    <span class="badge {{ $readyCards === $outing->children->count() && $readyCards > 0 ? 'bg-success' : 'bg-warning text-dark' }}">{{ $readyCards }}/{{ $outing->children->count() }} ready</span>
                                @else
                                    <span class="badge bg-{{ $outing->status === 'completed' ? 'success' : 'primary' }}">{{ str_replace('_',' ',ucfirst($outing->status)) }}</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end flex-wrap gap-1">
                                    <a class="btn btn-outline-primary btn-sm" href="{{ route('outings.edit',$outing) }}">Edit</a>
                                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('outings.register.download',$outing) }}">Print register</a>
                                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('outings.card.download',$outing) }}">Print cards</a>
                                    <form method="POST" action="{{ route('outings.destroy',$outing) }}">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Remove</button></form>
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
