{{-- Staff > Sign In / Out tabs: the register, the rota and live ratios (section 8). --}}
<div class="d-flex flex-wrap gap-2 mb-3" aria-label="{{ __('Staff attendance') }}">
    <a class="btn btn-sm {{ request()->routeIs('staff.records.sign-in-out', 'staff.records') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('staff.records.sign-in-out') }}">{{ __('Sign in / out') }}</a>
    <a class="btn btn-sm {{ request()->routeIs('staff.rota') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('staff.rota') }}">{{ __('Rota') }}</a>
    <a class="btn btn-sm {{ request()->routeIs('staff.ratios') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('staff.ratios') }}">{{ __('Live ratios') }}</a>
</div>

@if ($alerts ?? true)
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
@endif
