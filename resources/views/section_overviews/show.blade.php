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
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('home') }}">Dashboard</a>
        </div>

        <div class="row g-3">
            @foreach ($stats as $stat)
                <div class="col-6 col-lg-3">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="text-muted small">{{ $stat['label'] }}</div>
                        <div class="h4 mb-0">{{ $stat['value'] }}</div>
                        <div class="text-muted small">{{ $stat['hint'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ str_replace(' overview', '', $title) }} pages</h2>
                <p class="section-subtitle mb-0">Open the page that matches the menu item.</p>
            </div>
        </div>

        @php
            $linkColumnClass = count($links) === 4 ? 'col-12 col-md-6 col-xl-3' : 'col-12 col-md-6 col-xl-4';
        @endphp
        <div class="row g-3">
            @foreach ($links as $link)
                <div class="{{ $linkColumnClass }}">
                    <a class="d-block h-100 border rounded-3 p-3 text-decoration-none text-body" href="{{ $link['url'] }}">
                        <div class="d-flex justify-content-between gap-3">
                            <div>
                                <div class="fw-semibold">{{ $link['label'] }}</div>
                                <div class="text-muted small mt-1">{{ $link['description'] }}</div>
                            </div>
                            <span class="text-primary" aria-hidden="true">&rsaquo;</span>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
