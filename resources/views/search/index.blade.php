@extends('layouts.app')

@section('page_heading', 'Search')

@section('content')
<div class="container">
    <div class="section-card mb-3">
        <form method="GET" action="{{ route('search') }}" class="d-flex gap-2">
            <input class="form-control" type="search" name="q" value="{{ $query }}" placeholder="Search children, staff or records..." autofocus>
            <button class="btn btn-primary">{{ __('Search') }}</button>
        </form>
    </div>

    @if (mb_strlen($query) < 2)
        <div class="section-card text-muted">{{ __('Type at least 2 letters to search children, staff and records.') }}</div>
    @elseif ($groups === [])
        <div class="section-card text-muted">Nothing found for "{{ $query }}".</div>
    @else
        @foreach ($groups as $group)
            <div class="section-card mb-3" data-search-group="{{ $group['key'] }}">
                <h2 class="section-title">{{ $group['label'] }}</h2>
                <div class="list-group list-group-flush">
                    @foreach ($group['items'] as $item)
                        <a class="list-group-item list-group-item-action d-flex justify-content-between gap-2" href="{{ $item['url'] }}">
                            <span class="fw-semibold">{{ $item['title'] }}</span>
                            <span class="text-muted small">{{ $item['detail'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    @endif
</div>
@endsection
