@extends('layouts.app')

@section('page_heading', 'Low Stock History')

@section('content')
<div class="row g-3">
    <div class="col-12 col-lg-3">
        @include('partials.settings_sidebar')
    </div>
    <div class="col-12 col-lg-9">
        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title mb-0">Low Stock History</h2>
                    <div class="text-muted small">Previously sent lists (you can resend any time).</div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('low-stock.index') }}" class="btn btn-outline-secondary btn-sm">Back to Draft</a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Sent</th>
                            <th>Created By</th>
                            <th>Items</th>
                            <th class="text-end" style="width: 260px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sentLists as $list)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ optional($list->sent_at)->format('M d, Y') }}</div>
                                    <div class="text-muted small">{{ optional($list->sent_at)->format('g:i A') }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $list->user?->name ?? '—' }}</div>
                                    <div class="text-muted small">{{ $list->user?->email ?? '' }}</div>
                                </td>
                                <td>
                                    <span class="badge text-bg-light">{{ $list->items?->count() ?? 0 }}</span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('low-stock.export.csv', $list) }}" class="btn btn-link btn-sm text-decoration-none">CSV</a>
                                    <a href="{{ route('low-stock.export.pdf', $list) }}" class="btn btn-link btn-sm text-decoration-none">PDF</a>
                                    <a href="{{ route('low-stock.show', $list) }}" class="btn btn-link btn-sm text-decoration-none">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No sent lists yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $sentLists->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
