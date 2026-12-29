{{-- Parent Fees tabs: Invoices, Fee settings, Funding codes. --}}
<div class="d-flex flex-wrap gap-2 mb-3" role="tablist" aria-label="{{ __('Parent Fees') }}">
    <a class="btn btn-sm {{ request()->routeIs('parent-fees.index', 'parent-fees.show') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('parent-fees.index') }}">{{ __('Invoices') }}</a>
    <a class="btn btn-sm {{ request()->routeIs('parent-fees.settings') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('parent-fees.settings') }}">{{ __('Fee settings') }}</a>
    <a class="btn btn-sm {{ request()->routeIs('finance.funding-codes') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('finance.funding-codes') }}">{{ __('Funding codes') }}</a>
</div>

@if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
