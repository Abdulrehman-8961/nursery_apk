@extends('layouts.app')

@section('page_heading', 'Door kiosk')

@section('content')
<div class="container">
    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ __('Door kiosk') }}</h2>
                <p class="section-subtitle">{{ __('Choose the room for this tablet. The kiosk shows only that room\'s children, with Arrive and Leave.') }}</p>
            </div>
        </div>

        @if ($rooms->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">{{ __('No rooms yet.') }}</p>
                <a class="btn btn-primary btn-sm" href="{{ route('rooms.create') }}">{{ __('Add a room') }}</a>
            </div>
        @else
            <div class="row g-3">
                @foreach ($rooms as $room)
                    <div class="col-12 col-sm-6 col-lg-4">
                        <a class="kiosk-room-choice" href="{{ route('kiosk.show', $room) }}">
                            <span class="kiosk-room-name">{{ $room->name }}</span>
                            <span class="kiosk-room-count">{{ trans_choice(':count child|:count children', $room->children_count) }}</span>
                            <span class="btn btn-primary btn-sm mt-2">{{ __('Open kiosk') }}</span>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<style>
    .kiosk-room-choice {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.25rem;
        padding: 1.25rem;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        background: #fff;
        color: inherit;
        text-decoration: none;
    }
    .kiosk-room-choice:hover { border-color: var(--nursery-primary); }
    .kiosk-room-name { font-size: 1.15rem; font-weight: 700; }
    .kiosk-room-count { color: var(--nursery-muted); }
</style>
@endpush
