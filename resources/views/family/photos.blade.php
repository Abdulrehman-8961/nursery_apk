@extends('layouts.family')

@section('title', __('Photos'))

@section('content')
    <div class="fam-section-head">
        <div>
            <h2 class="fam-title">{{ __('Photos') }}</h2>
            <p class="fam-subtitle">{{ $photos ? trans_choice(':count photo of :name|:count photos of :name', count($photos), ['count' => count($photos), 'name' => $child->name]) : __('Photos the team shares of :name', ['name' => $child->name]) }}</p>
        </div>
    </div>

    @if (!$photos)
        <div class="fam-card fam-empty">
            <div class="fam-empty-icon"><i class="fa-regular fa-images" aria-hidden="true"></i></div>
            <strong>{{ __('No photos yet') }}</strong>
            {{ __('When the nursery shares a photo of :name, it appears here.', ['name' => $child->name]) }}
        </div>
    @else
        <div class="fam-card">
            @foreach (collect($photos)->groupBy('date') as $day => $dayPhotos)
                <div class="fam-day-label">{{ \Carbon\Carbon::parse($day)->isToday() ? __('Today') : \Carbon\Carbon::parse($day)->format('l j F Y') }}</div>
                <div class="fam-thumbs fam-gallery">
                    @foreach ($dayPhotos as $photo)
                        <a href="{{ $photo['url'] }}" data-lightbox="photos" data-title="{{ $photo['title'] }} · {{ $photo['time'] }}">
                            <img src="{{ $photo['url'] }}" alt="{{ $photo['title'] }}" loading="lazy">
                        </a>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif
@endsection
