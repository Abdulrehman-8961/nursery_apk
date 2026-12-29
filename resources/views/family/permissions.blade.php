@extends('layouts.family')

@section('title', __('Permissions'))

@section('content')
    <div class="fam-section-head">
        <div>
            <h2 class="fam-title">{{ __('Permissions') }}</h2>
            <p class="fam-subtitle">{{ __('Choose what you give permission for. You can change this at any time.') }}</p>
        </div>
        @if ($permissions['signed_by'])
            <span class="fam-pill fam-pill-paid">{{ __('Confirmed :date', ['date' => $permissions['signed_at'] ? \Carbon\Carbon::parse($permissions['signed_at'])->format('d/m/Y') : '']) }}</span>
        @endif
    </div>

    <form method="POST" action="{{ route('family.permissions.update') }}" class="fam-card">
        @csrf @method('PUT')
        <input type="hidden" name="child_id" value="{{ $child->id }}">

        @foreach ($permissions['items'] as $item)
            <label class="fam-perm" for="perm_{{ $item['key'] }}">
                <span class="fam-perm-text">{{ __($item['label']) }}</span>
                <input type="hidden" name="permissions[{{ $item['key'] }}]" value="0">
                <span class="form-check form-switch m-0 p-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="perm_{{ $item['key'] }}" name="permissions[{{ $item['key'] }}]" value="1" @checked($item['value'])>
                </span>
            </label>
        @endforeach

        @if ($permissions['signed_by'])
            <p class="small text-muted mt-3 mb-0">
                {{ __('Last confirmed by :name on :date.', ['name' => $permissions['signed_by'], 'date' => $permissions['signed_at'] ? \Carbon\Carbon::parse($permissions['signed_at'])->format('d/m/Y') : '–']) }}
            </p>
        @endif

        <div class="fam-confirm form-check mt-3 mb-3 ps-5">
            <input class="form-check-input" type="checkbox" id="permConfirm" name="confirm" value="1" required>
            <label class="form-check-label" for="permConfirm">{{ __('I am :name\'s parent or carer and I confirm these choices.', ['name' => $child->name]) }}</label>
        </div>
        <button class="btn btn-primary px-4" type="submit">{{ __('Save permissions') }}</button>
    </form>
@endsection
