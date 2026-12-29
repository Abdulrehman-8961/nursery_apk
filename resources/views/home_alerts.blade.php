@extends('layouts.app')

@section('page_heading', 'Urgent Alerts')

@push('styles')
    <style>
        .alerts-page {
            max-width: 980px;
            margin: 0 auto;
        }

        .alerts-page .section-card {
            border-radius: 14px;
        }

        .alerts-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 10px;
        }

        .alerts-toolbar .form-select,
        .alerts-toolbar .form-control {
            min-width: 180px;
        }

        .alerts-list {
            display: grid;
            gap: 9px;
        }

        .alerts-list .home-reminders-card,
        .alerts-list .home-reminders-list {
            display: grid;
            gap: 9px;
        }

        .alerts-list .home-reminders-sound-row,
        .alerts-list .home-feed-actions {
            display: none;
        }

        .alerts-list .home-reminder-item,
        .alerts-list .home-reminders-empty {
            display: grid;
            grid-template-columns: 34px minmax(0, 1fr);
            align-items: center;
            gap: 10px;
            padding: 12px;
            border: 1px solid #edf1f5;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.035);
        }

        .alerts-list .home-reminder-icon {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            display: inline-grid;
            place-items: center;
            justify-self: center;
            font-size: 13px;
        }

        .alerts-list .home-reminder-icon.is-pink {
            color: #e63f66;
            background: #ffe9ef;
        }

        .alerts-list .home-reminder-icon.is-red {
            color: #ef3f5f;
            background: #ffe9ee;
        }

        .alerts-list .home-reminder-icon.is-orange {
            color: #ff8a00;
            background: #fff1df;
        }

        .alerts-list .home-reminder-icon.is-blue {
            color: #2f7df6;
            background: #eaf2ff;
        }

        .alerts-list .home-reminder-icon.is-purple {
            color: #7c3aed;
            background: #f1ecff;
        }

        .alerts-list .home-reminder-icon.is-green {
            color: #17a769;
            background: #e9f8f0;
        }

        .alerts-list .home-feed-title,
        .alerts-list .home-feed-link {
            color: #111827;
            font-size: 14px;
            font-weight: 800;
            line-height: 1.25;
            text-decoration: none;
        }

        .alerts-list .home-feed-meta {
            margin-top: 3px;
            color: #667085;
            font-size: 12px;
            font-weight: 600;
        }

        .alerts-list .home-reminder-item.has-alert-link {
            position: relative;
            cursor: pointer;
        }

        .alerts-list .home-reminder-link-overlay {
            position: absolute;
            inset: 0;
            z-index: 1;
            border-radius: inherit;
        }

        .alerts-list .home-reminder-item.has-alert-link .home-reminder-icon,
        .alerts-list .home-reminder-item.has-alert-link .home-reminder-body {
            position: relative;
            z-index: 2;
            pointer-events: none;
        }
    </style>
@endpush

@section('content')
    <div class="container alerts-page">
        <div class="section-card mb-3">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __('Urgent Alerts') }}</h2>
                    <p class="section-subtitle mb-0">
                        {{ $selectedRoomName }} alerts for {{ \Illuminate\Support\Carbon::parse($selectedDate)->format('d/m/Y') }}.
                    </p>
                </div>
                <a class="btn btn-outline-secondary btn-sm"
                    href="{{ route('home', array_filter(['room_id' => $selectedRoomId, 'date' => $selectedDate])) }}">
                    {{ __('Back to dashboard') }}
                </a>
            </div>

            <form class="alerts-toolbar" method="GET" action="{{ route('home.alerts') }}">
                <div>
                    <label class="form-label">{{ __('Room') }}</label>
                    <select class="form-select" name="room_id">
                        <option value="">{{ __('All rooms') }}</option>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" @selected((string) $selectedRoomId === (string) $room->id)>
                                {{ $room->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">{{ __('Date') }}</label>
                    <input type="date" class="form-control" name="date" value="{{ $selectedDate }}">
                </div>
                <button type="submit" class="btn btn-primary">{{ __('Apply') }}</button>
            </form>
        </div>

        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __('All Alerts') }}</h2>
                    <p class="section-subtitle mb-0">{{ $alertItems->count() }} alert{{ $alertItems->count() === 1 ? '' : 's' }} found.</p>
                </div>
            </div>

            <div class="alerts-list">
                @include('partials.home_reminders', [
                    'reminderItems' => $alertItems,
                    'selectedDate' => $selectedDate,
                ])
            </div>
        </div>
    </div>
@endsection
