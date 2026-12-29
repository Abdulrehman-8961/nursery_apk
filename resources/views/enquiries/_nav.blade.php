{{-- Enquiries tabs: all open enquiries, the waiting list, and the occupancy forecast (section 8). --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-sm {{ request()->routeIs('enquiries.index') && request('status') !== 'waiting' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('enquiries.index') }}">{{ __('Enquiries') }}</a>
    <a class="btn btn-sm {{ request('status') === 'waiting' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('enquiries.index', ['status' => 'waiting']) }}">
        {{ __('Waiting list') }} <span class="badge bg-light text-dark">{{ $counts['waiting'] ?? 0 }}</span>
    </a>
    <a class="btn btn-sm {{ request()->routeIs('enquiries.occupancy') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('enquiries.occupancy') }}">{{ __('Occupancy') }}</a>
</div>

@if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
