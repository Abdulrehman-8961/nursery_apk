@extends('layouts.app')

@section('page_heading', $page['title'])

@section('content')
<div class="container">
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">{{ $page['title'] }}</h2>
                <p class="section-subtitle mb-0">{{ $page['subtitle'] }}</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                @foreach ($page['actions'] as $action)
                    <a class="btn {{ $action['class'] }} btn-sm" href="{{ $action['url'] }}">{{ $action['label'] }}</a>
                @endforeach
            </div>
        </div>

        <div class="row g-3">
            @foreach ($page['stats'] as $stat)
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
                <h2 class="section-title">{{ $page['table_title'] }}</h2>
                <p class="section-subtitle mb-0">{{ $page['table_subtitle'] }}</p>
            </div>
        </div>

        @if (!empty($page['filters']))
            <div class="d-flex flex-wrap gap-2 mb-3" data-todo-filters>
                @foreach ($page['filters'] as $filter)
                    <a class="btn btn-sm {{ $filter['active'] ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ $filter['url'] }}">{{ $filter['label'] }}</a>
                @endforeach
            </div>
        @endif

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Area</th>
                        <th>Evidence source</th>
                        <th>Status</th>
                        <th class="text-end">Open</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($page['rows'] as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row['item'] }}</td>
                            <td>{{ $row['detail'] }}</td>
                            <td><span class="badge {{ $row['badge'] }}">{{ $row['status'] }}</span></td>
                            <td class="text-end">
                                <a class="btn btn-outline-primary btn-sm" href="{{ $row['url'] }}">{{ $row['action'] }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">{{ $page['empty'] ?? 'Nothing to show.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
