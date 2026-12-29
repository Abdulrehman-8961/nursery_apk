@extends('layouts.app')

@section('page_heading', __('New child registrations'))

@section('content')
<div class="container">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('children.index') }}"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>{{ __('Children') }}</a>
    </div>

    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">{{ __('Registration link for new families') }}</h2>
                <p class="section-subtitle mb-0">{{ __('Send this link to new parents (email, WhatsApp or text). They register their child and fill in the full enrolment form. Each child waits here until you approve it.') }}</p>
            </div>
        </div>
        <div class="input-group">
            <input class="form-control" id="registrationLink" value="{{ $formUrl }}" readonly onclick="this.select()" aria-label="{{ __('Registration link') }}">
            <button class="btn btn-primary" type="button" data-copy-link="#registrationLink"><i class="fa-regular fa-copy me-1" aria-hidden="true"></i><span>{{ __('Copy link') }}</span></button>
            <a class="btn btn-outline-secondary" href="{{ $formUrl }}" target="_blank" rel="noopener">{{ __('Open') }}</a>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ __('Waiting for approval') }} <span class="badge bg-warning text-dark align-middle">{{ $pending->count() }}</span></h2>
                <p class="section-subtitle mb-0">{{ __('These children are not on your registers, ratios or invoices yet. Check the details, then approve and choose a room.') }}</p>
            </div>
        </div>

        @if ($pending->isEmpty())
            <div class="placeholder-box">
                <p class="mb-1">{{ __('No registrations waiting.') }}</p>
                <span class="text-muted small">{{ __('When a parent uses the link above, their child appears here.') }}</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Child') }}</th>
                            <th>{{ __('Date of birth') }}</th>
                            <th>{{ __('Parent') }}</th>
                            <th>{{ __('Full form') }}</th>
                            <th>{{ __('Registered') }}</th>
                            <th class="text-end"><span class="visually-hidden">{{ __('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pending as $child)
                            <tr>
                                <td class="fw-semibold">{{ $child->name }}</td>
                                <td>{{ $child->date_of_birth?->format('d/m/Y') ?? '–' }}</td>
                                <td>
                                    <div>{{ $child->parent_name }}</div>
                                    <div class="small text-muted">{{ $child->parent_email }}@if ($child->parent_phone) · {{ $child->parent_phone }}@endif</div>
                                </td>
                                <td>
                                    @if ($child->parent_form_submitted_at)
                                        <span class="badge bg-success">{{ __('Filled in') }}</span>
                                    @else
                                        <span class="badge bg-secondary">{{ __('Not yet') }}</span>
                                    @endif
                                </td>
                                <td class="small text-muted">{{ $child->registered_at?->format('d/m/Y') }}</td>
                                <td class="text-end"><a class="btn btn-primary btn-sm" href="{{ route('child-registrations.show', $child->id) }}">{{ __('Review') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
<script>
    document.querySelectorAll('[data-copy-link]').forEach((button) => {
        button.addEventListener('click', async () => {
            const input = document.querySelector(button.dataset.copyLink);
            const label = button.querySelector('span');
            try {
                await navigator.clipboard.writeText(input.value);
            } catch (e) {
                input.select();
                document.execCommand('copy');
            }
            label.textContent = @json(__('Copied'));
            setTimeout(() => { label.textContent = @json(__('Copy link')); }, 2000);
        });
    });
</script>
@endsection
