@extends('layouts.family')

@section('title', __('Today'))

@php
    $icons = [
        'attendance' => 'fa-solid fa-right-to-bracket', 'bottles' => 'fa-solid fa-bottle-water', 'diapers' => 'fa-solid fa-baby',
        'sleeps' => 'fa-solid fa-moon', 'activities' => 'fa-solid fa-puzzle-piece', 'solids' => 'fa-solid fa-utensils',
        'cups' => 'fa-solid fa-glass-water', 'potties' => 'fa-solid fa-toilet', 'healths' => 'fa-solid fa-heart-pulse',
        'temperatures' => 'fa-solid fa-temperature-half', 'medicines' => 'fa-solid fa-pills', 'vaccines' => 'fa-solid fa-syringe',
        'doctor-visits' => 'fa-solid fa-user-doctor', 'heights' => 'fa-solid fa-ruler-vertical', 'weights' => 'fa-solid fa-weight-scale',
        'head-sizes' => 'fa-solid fa-ruler', 'teethings' => 'fa-solid fa-tooth', 'moods' => 'fa-regular fa-face-smile',
        'milestones' => 'fa-solid fa-star', 'observations' => 'fa-solid fa-eye', 'baths' => 'fa-solid fa-bath',
        'nursings' => 'fa-solid fa-person-breastfeeding', 'photos' => 'fa-solid fa-camera', 'messages' => 'fa-solid fa-envelope',
        'incident-reports' => 'fa-solid fa-kit-medical', 'behaviors' => 'fa-solid fa-hands-holding-child', 'lessons' => 'fa-solid fa-book-open',
        'diaries' => 'fa-solid fa-book', 'needs' => 'fa-solid fa-basket-shopping',
    ];
    $toneFor = function (array $item): string {
        return match (true) {
            $item['type'] === 'messages' => 'tone-message',
            $item['type'] === 'photos' => 'tone-photo',
            $item['group'] === 'Meals' => 'tone-meals',
            $item['group'] === 'Learning' => 'tone-learning',
            $item['group'] === 'Health', $item['type'] === 'incident-reports' => 'tone-health',
            default => 'tone-care',
        };
    };
    $isToday = $date === $today;
    $heading = $isToday ? __('Today') : \Carbon\Carbon::parse($date)->format('l j F');

    // "At a glance" numbers for the day, worked out from the same feed.
    $ofType = fn (array $types) => collect($feed)->filter(fn ($i) => in_array($i['type'], $types, true));
    $arrival = $ofType(['attendance'])->filter(fn ($i) => ($i['sign_type'] ?? null) === 'sign_in')->sortBy('sort_at')->first();
    $dayPhotos = collect($feed)->pluck('images')->flatten()->filter()->values();
    $glance = [
        ['tone-care', 'fa-solid fa-right-to-bracket', $arrival['time'] ?? '–', __('Arrived')],
        ['tone-meals', 'fa-solid fa-utensils', $ofType(['solids', 'bottles', 'cups', 'nursings'])->count(), __('Meals & drinks')],
        ['tone-care', 'fa-solid fa-moon', $ofType(['sleeps'])->count(), __('Sleeps')],
        ['tone-care', 'fa-solid fa-baby', $ofType(['diapers', 'potties'])->count(), __('Nappies')],
        ['tone-photo', 'fa-solid fa-camera', $dayPhotos->count(), __('Photos')],
    ];
@endphp

@section('content')
    <div class="fam-section-head">
        <div>
            <h2 class="fam-title">{{ $heading }}</h2>
            <p class="fam-subtitle">
                {{ \Carbon\Carbon::parse($date)->format('l j F Y') }}@if (count($feed)) · {{ trans_choice(':count update|:count updates', count($feed), ['count' => count($feed)]) }}@endif
            </p>
        </div>
        <div class="fam-daybar">
            <a class="btn btn-light-outline" href="{{ route('family.home', ['child' => $child->id, 'date' => $prevDate]) }}" aria-label="{{ __('Previous day') }}" title="{{ __('Previous day') }}">
                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
            </a>
            <form method="GET" action="{{ route('family.home') }}" class="m-0">
                <input type="hidden" name="child" value="{{ $child->id }}">
                <input type="date" name="date" value="{{ $date }}" max="{{ $today }}" class="form-control" aria-label="{{ __('Choose a day') }}" onchange="this.form.submit()">
            </form>
            @if ($nextDate)
                <a class="btn btn-light-outline" href="{{ route('family.home', ['child' => $child->id, 'date' => $nextDate]) }}" aria-label="{{ __('Next day') }}" title="{{ __('Next day') }}">
                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                </a>
            @endif
        </div>
    </div>

    <div class="fam-glance fam-glance-mobile">
        @foreach ($glance as $index => [$tone, $icon, $value, $label])
            <div class="fam-glance-item {{ $tone }} {{ $index === 4 ? 'fam-glance-extra' : '' }}">
                <span class="fam-glance-icon" aria-hidden="true"><i class="{{ $icon }}"></i></span>
                <div class="min-w-0"><div class="fam-glance-value">{{ $value }}</div><div class="fam-glance-label">{{ $label }}</div></div>
            </div>
        @endforeach
    </div>

    <div class="fam-layout">
    <div class="min-w-0">
    @if ($feed)
        <ol class="fam-timeline">
            @foreach ($feed as $item)
                <li class="fam-tl-item {{ $toneFor($item) }}">
                    <span class="fam-tl-icon" aria-hidden="true"><i class="{{ $icons[$item['type']] ?? 'fa-solid fa-circle-dot' }}"></i></span>
                    <article class="fam-tl-card">
                        <div class="fam-tl-label">{{ __($item['label']) }}</div>
                        <div class="fam-tl-head">
                            <div class="fam-tl-title">{{ $item['title'] }}</div>
                            @if ($item['time'])<time class="fam-tl-time">{{ $item['time'] }}</time>@endif
                        </div>
                        @if ($item['details'])
                            <div class="fam-chips">
                                @foreach ($item['details'] as $detail)
                                    <span class="fam-chip">{{ $detail }}</span>
                                @endforeach
                            </div>
                        @endif
                        @if ($item['text'] !== '')
                            <div class="fam-tl-text">{{ $item['text'] }}</div>
                        @endif
                        @if ($item['images'])
                            <div class="fam-thumbs">
                                @foreach ($item['images'] as $url)
                                    <a href="{{ $url }}" data-lightbox="{{ $item['id'] }}"><img src="{{ $url }}" alt="{{ $item['title'] }}" loading="lazy"></a>
                                @endforeach
                            </div>
                        @endif
                    </article>
                </li>
            @endforeach
        </ol>
    @else
        <div class="fam-card fam-empty">
            <div class="fam-empty-icon"><i class="fa-regular fa-sun" aria-hidden="true"></i></div>
            <strong>{{ $isToday ? __('Nothing recorded yet today') : __('Nothing recorded on this day') }}</strong>
            {{ $isToday ? __(':name\'s meals, sleep, nappies, activities and photos appear here as the team logs them.', ['name' => $child->first_name ?? $child->name]) : __('Try another day with the arrows above.') }}
        </div>
    @endif
    </div>

    <aside class="fam-aside d-none d-lg-block" aria-label="{{ __('Day summary') }}">
        <div class="fam-panel">
            <h3 class="fam-panel-title">{{ $isToday ? __('Today at a glance') : __('Day at a glance') }}</h3>
            <div class="fam-glance">
                @foreach ($glance as [$tone, $icon, $value, $label])
                    <div class="fam-glance-item {{ $tone }}">
                        <span class="fam-glance-icon" aria-hidden="true"><i class="{{ $icon }}"></i></span>
                        <div class="fam-glance-label flex-grow-1">{{ $label }}</div>
                        <div class="fam-glance-value">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        @if ($dayPhotos->isNotEmpty())
            <div class="fam-panel">
                <h3 class="fam-panel-title d-flex justify-content-between">{{ __('Photos') }}
                    <a class="text-decoration-none text-normal" style="text-transform:none; letter-spacing:0" href="{{ route('family.photos', ['child' => $child->id]) }}">{{ __('See all') }}</a></h3>
                <div class="fam-mini-photos">
                    @foreach ($dayPhotos->take(6) as $url)
                        <a href="{{ $url }}" data-lightbox="day-panel"><img src="{{ $url }}" alt="" loading="lazy"></a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="fam-panel fam-cta">
            <div class="fw-bold"><i class="fa-regular fa-comment-dots me-1" aria-hidden="true"></i>{{ __('Need to tell us something?') }}</div>
            <p>{{ __('Pick-up changes, how :name slept last night, or anything else.', ['name' => $child->name]) }}</p>
            <a class="btn btn-primary btn-sm w-100" href="{{ route('family.messages', ['child' => $child->id]) }}">{{ __('Message the nursery') }}</a>
        </div>
    </aside>
    </div>
@endsection
