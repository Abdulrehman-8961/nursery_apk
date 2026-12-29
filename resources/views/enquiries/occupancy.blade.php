@extends('layouts.app')

@section('page_heading', __('Occupancy forecast'))

@section('content')
<div class="container">
    @include('enquiries._nav')

    <div class="section-card">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">{{ __('Occupancy forecast') }}</h2>
                <p class="section-subtitle mb-0">{{ __('Places filled each month: children staying (by their booking dates) plus families offered a place. "Waiting" is families on the waiting list for that room who want to start by then. Set room places in Settings > Rooms.') }}</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 130px">{{ __('Room') }}</th>
                        @foreach ($forecast['months'] as $month)
                            <th class="text-center" style="min-width: 86px">{{ $month->format('M Y') }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($forecast['rooms'] as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row['room']->name }}
                                <div class="small text-muted">{{ $row['room']->capacity ? __(':n places', ['n' => $row['room']->capacity]) : __('Places not set') }}</div></td>
                            @foreach ($row['months'] as $cell)
                                @php($tone = $cell['percent'] === null ? '' : ($cell['free'] < 0 ? 'table-danger' : ($cell['percent'] >= 90 ? 'table-warning' : 'table-success')))
                                <td class="text-center small {{ $tone }}">
                                    <div class="fw-semibold">{{ $cell['staying'] + $cell['starters'] }}@if ($cell['capacity'])/{{ $cell['capacity'] }}@endif</div>
                                    @if ($cell['percent'] !== null)
                                        <div>{{ $cell['free'] >= 0 ? __(':n free', ['n' => $cell['free']]) : __(':n over', ['n' => -$cell['free']]) }}</div>
                                    @endif
                                    @if ($cell['waiting'])<div class="text-muted">{{ __(':n waiting', ['n' => $cell['waiting']]) }}</div>@endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="13" class="text-muted">{{ __('No rooms yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="small text-muted mt-2 mb-0">{{ __('Green: places free. Amber: 90% full or more. Red: more children than places.') }}</p>
    </div>
</div>
@endsection
