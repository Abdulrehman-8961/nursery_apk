@extends('layouts.app')

@section('page_heading', $title)

@section('content')
<div class="container">
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">{{ $title }}</h2>
                <p class="section-subtitle mb-0">{{ $subtitle }}</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                @foreach ($actions as $action)
                    <a class="btn {{ $action['class'] }} btn-sm" href="{{ $action['url'] }}">{{ $action['label'] }}</a>
                @endforeach
            </div>
        </div>

        <div class="row g-3">
            @foreach ($stats as $stat)
                <div class="col-6 col-lg-3">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="text-muted small">{{ $stat['label'] }}</div>
                        <div class="h4 mb-0">{{ $stat['value'] }}</div>
                        <div class="text-muted small mt-1">{{ $stat['hint'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Funding code finance checks</h2>
                <p class="section-subtitle mb-0">{{ $endingSoon }} funding code{{ $endingSoon === 1 ? '' : 's' }} expiring in the next 45 days; reminders are linked to Calendar.</p>
            </div>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('finance.index') }}">Overview</a>
        </div>

        @if ($rows->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No child funding records yet.</p>
                <span class="text-muted small">Add children before reviewing finance funding codes.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Child</th>
                            <th>Finance detail</th>
                            <th>Status</th>
                            <th class="text-end">Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row['item'] }}</td>
                                <td>{{ $row['detail'] }}</td>
                                <td><span class="badge {{ $row['badge'] }}">{{ $row['status'] }}</span></td>
                                <td class="text-end">
                                    <a class="btn btn-outline-primary btn-sm" href="{{ $row['url'] }}">{{ $row['action'] }}</a>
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
