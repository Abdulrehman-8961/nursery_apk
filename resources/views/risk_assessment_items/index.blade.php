@extends('layouts.app')

@section('page_heading', 'Customise Risk Assessment')

@section('content')
<div class="row g-3">
    <div class="col-12 col-lg-3">
        @include('partials.settings_sidebar')
    </div>
    <div class="col-12 col-lg-9">
        @include('risk_assessments._nav')
        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title mb-0">Customise Risk Assessment</h2>
                    <div class="text-muted small">Add the checklist items (e.g. “Fire Exit Clear”, “Room Temperature”).</div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('risk-assessment-items.create') }}" class="btn btn-primary btn-sm">Add Item</a>
                </div>
            </div>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Item</th>
                            <th style="width: 110px;">Status</th>
                            <th class="text-end" style="width: 140px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr>
                                <td class="fw-semibold">{{ $item->title }}</td>
                                <td>
                                    @if ($item->is_active)
                                        <span class="badge text-bg-success">Active</span>
                                    @else
                                        <span class="badge text-bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end align-items-center gap-1 flex-nowrap">
                                        <a href="{{ route('risk-assessment-items.edit', $item) }}" class="btn btn-link btn-sm text-decoration-none" aria-label="Edit" title="Edit">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </a>
                                        <form method="POST" action="{{ route('risk-assessment-items.destroy', $item) }}" class="m-0" onsubmit="return confirm('Delete this item?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-link btn-sm text-danger text-decoration-none" aria-label="Delete" title="Delete">
                                                <i class="fa-regular fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">No items yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
