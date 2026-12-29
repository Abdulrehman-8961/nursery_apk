@extends('layouts.app')

@section('page_heading', __('Enquiries'))

@section('content')
<div class="container">
    @include('enquiries._nav')

    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">{{ $status === 'waiting' ? __('Waiting list') : __('Enquiries') }}</h2>
                <p class="section-subtitle mb-0">
                    {{ $status === 'waiting'
                        ? __('In order of preferred start date, then the earliest enquiry.')
                        : __('Families asking for a place, from your enquiry form or added by staff.') }}
                </p>
            </div>
            <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#addEnquiry" aria-expanded="false" aria-controls="addEnquiry">
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>{{ __('Add enquiry') }}
            </button>
        </div>

        <div class="input-group input-group-sm mb-3">
            <span class="input-group-text">{{ __('Your enquiry form') }}</span>
            <input class="form-control" value="{{ $formUrl }}" readonly onclick="this.select()" aria-label="{{ __('Your enquiry form link') }}">
            <a class="btn btn-outline-secondary" href="{{ $formUrl }}" target="_blank" rel="noopener">{{ __('Open') }}</a>
        </div>
        <p class="small text-muted mt-n2">{{ __('Put this link on your website or social media; new enquiries arrive here and by email.') }}</p>

        <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="addEnquiry">
            <form method="POST" action="{{ route('enquiries.store') }}" class="border rounded-3 p-3 mb-3">
                @csrf
                @include('enquiries._fields', ['e' => null])
                <div class="row g-2 mt-1">
                    <div class="col-md-4">
                        <label class="form-label" for="eqStatus">{{ __('Stage') }}</label>
                        <select id="eqStatus" name="status" class="form-select">
                            @foreach (['new', 'contacted', 'visit_booked', 'waiting', 'offered'] as $key)
                                <option value="{{ $key }}">{{ __(\App\Models\Enquiry::STATUSES[$key]) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="eqSource">{{ __('How they enquired') }}</label>
                        <select id="eqSource" name="source" class="form-select">
                            @foreach (\App\Models\Enquiry::SOURCES as $key => $label)
                                <option value="{{ $key }}" @selected($key === 'staff')>{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button class="btn btn-primary w-100" type="submit">{{ __('Save enquiry') }}</button>
                    </div>
                </div>
            </form>
        </div>

        @if ($status !== 'waiting')
            <div class="d-flex flex-wrap gap-2 mb-3">
                <a class="btn btn-sm {{ !$status ? 'btn-dark' : 'btn-outline-secondary' }}" href="{{ route('enquiries.index', array_filter(['q' => $search])) }}">{{ __('Open') }}</a>
                @foreach (\App\Models\Enquiry::STATUSES as $key => $label)
                    <a class="btn btn-sm {{ $status === $key ? 'btn-dark' : 'btn-outline-secondary' }}" href="{{ route('enquiries.index', array_filter(['status' => $key, 'q' => $search])) }}">
                        {{ __($label) }} <span class="badge bg-light text-dark">{{ $counts[$key] }}</span>
                    </a>
                @endforeach
                <form method="GET" class="ms-auto d-flex gap-1">
                    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                    <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="{{ __('Search names or email') }}" aria-label="{{ __('Search enquiries') }}">
                </form>
            </div>
        @endif

        @if ($enquiries->isEmpty())
            <div class="placeholder-box">
                <p class="mb-1">{{ $status === 'waiting' ? __('No one is on the waiting list.') : __('No enquiries here yet.') }}</p>
                <span class="text-muted small">{{ __('Share your enquiry form link, or add a phone enquiry above.') }}</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            @if ($status === 'waiting')<th>#</th>@endif
                            <th>{{ __('Child') }}</th>
                            <th>{{ __('Parent') }}</th>
                            <th>{{ __('Start') }}</th>
                            <th>{{ __('Sessions') }}</th>
                            <th>{{ __('Room') }}</th>
                            <th>{{ __('Stage') }}</th>
                            <th>{{ __('Enquired') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($enquiries as $index => $enquiry)
                            <tr>
                                @if ($status === 'waiting')<td class="fw-bold">{{ $index + 1 }}</td>@endif
                                <td><a class="fw-semibold" href="{{ route('enquiries.show', $enquiry) }}">{{ $enquiry->child_name }}</a>
                                    @if ($enquiry->child_date_of_birth)<div class="small text-muted">{{ $enquiry->child_date_of_birth->format('d/m/Y') }}</div>@endif</td>
                                <td>{{ $enquiry->parent_name }}<div class="small text-muted">{{ $enquiry->parent_phone ?: $enquiry->parent_email }}</div></td>
                                <td>{{ $enquiry->preferred_start_date?->format('d/m/Y') ?? '–' }}</td>
                                <td class="small">{{ $enquiry->sessionsText() }}</td>
                                <td>{{ $enquiry->room?->name ?? '–' }}</td>
                                <td><span class="badge {{ $enquiry->statusBadge() }}">{{ __($enquiry->statusLabel()) }}</span>
                                    @if ($enquiry->status === 'visit_booked' && $enquiry->visit_at)<div class="small text-muted">{{ $enquiry->visit_at->format('d/m H:i') }}</div>@endif</td>
                                <td class="small text-muted">{{ $enquiry->created_at->format('d/m/Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if (method_exists($enquiries, 'links'))
                <div class="mt-3">{{ $enquiries->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
