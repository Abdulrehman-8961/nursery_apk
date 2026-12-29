@extends('layouts.app')

@section('page_heading', __('Live ratios'))

@section('content')
<div class="container">
    @include('staff._attendance_tabs')

    <div class="section-card">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">{{ __('Live ratios') }} <span class="small text-muted fw-normal">· {{ __('updated :time', ['time' => $live['time']]) }}</span></h2>
                <p class="section-subtitle mb-0">{{ __('Children signed in now against staff signed in now (Staff Sign In / Out), per room. Refreshes every minute.') }}</p>
            </div>
        </div>

        <div class="row g-3" data-live-ratios>
            @forelse ($live['rooms'] as $row)
                <div class="col-md-6 col-xl-4">
                    <div class="border rounded-3 p-3 h-100 {{ $row['ok'] ? '' : 'border-danger' }}">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <div class="fw-bold">{{ $row['room']->name }}</div>
                            <span class="badge ms-auto {{ $row['ok'] ? 'bg-success' : 'bg-danger' }}">{{ $row['ok'] ? __('In ratio') : __('Short :n', ['n' => $row['needed'] - $row['staff_count']]) }}</span>
                        </div>
                        <div class="d-flex gap-4 mb-2">
                            <div><div class="h4 mb-0">{{ $row['children'] }}</div><div class="small text-muted">{{ __('children in') }}</div></div>
                            <div><div class="h4 mb-0">{{ $row['staff_count'] }}</div><div class="small text-muted">{{ __('staff in') }}</div></div>
                            <div><div class="h4 mb-0">{{ $row['needed'] }}</div><div class="small text-muted">{{ __('staff needed') }}</div></div>
                        </div>
                        <div class="small text-muted">{{ __('Ratio: :ratio', ['ratio' => $row['ratio']]) }}</div>
                        @if ($row['staff'])
                            <div class="small mt-1">{{ __('Signed in: :names', ['names' => implode(', ', $row['staff'])]) }}</div>
                        @endif
                        @if ($row['rota_not_signed_in'])
                            <div class="small text-warning-emphasis mt-1"><i class="fa-solid fa-clock me-1" aria-hidden="true"></i>{{ __('On the rota but not signed in: :names', ['names' => implode(', ', $row['rota_not_signed_in'])]) }}</div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-12"><div class="placeholder-box">{{ __('No rooms yet.') }}</div></div>
            @endforelse
        </div>
    </div>
</div>
<script>
    // Keep the board current while it is open (e.g. on an office screen).
    setTimeout(() => window.location.reload(), 60000);
</script>
@endsection
