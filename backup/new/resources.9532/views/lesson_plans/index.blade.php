@extends('layouts.app')

@section('page_heading', 'All Lesson Plans')

@section('content')
<div class="row g-3">
    <div class="col-12 col-lg-3">
        @include('partials.settings_sidebar')
    </div>
    <div class="col-12 col-lg-9">
        <div class="section-card">
            <div class="section-header align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('lesson-plans.create') }}" class="btn btn-primary btn-sm">Create Lesson Plan</a>
                </div>
                <div class="flex-grow-1 text-center">
                    <h2 class="section-title mb-0">All Lesson Plans</h2>
                </div>
                <div class="text-end" style="min-width: 140px;">
                    <a href="#" class="small text-decoration-none">View Calendar</a>
                </div>
            </div>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 32px;"></th>
                            <th>Title</th>
                            <th>Location</th>
                            <th>Learning Framework</th>
                            <th class="text-end" style="width: 120px;"></th>
                        </tr>
                    </thead>
                    <tbody data-lesson-plans-body>
                        @forelse ($plans as $plan)
                            @php
                                $roomNames = $plan->rooms->pluck('name')->filter()->values();
                            @endphp
                            <tr data-plan-id="{{ $plan->id }}">
                                <td class="text-muted" title="Drag to reorder" style="cursor: grab;">::</td>
                                <td>
                                    <a href="{{ route('lesson-plans.edit', $plan) }}" class="text-decoration-none">
                                        {{ $plan->name }}
                                    </a>
                                </td>
                                <td>
                                    @if ($roomNames->isNotEmpty())
                                        <span class="text-primary">{{ $roomNames->join(', ') }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>{{ $plan->learning_framework ?: '—' }}</td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end align-items-center gap-1 flex-nowrap">
                                        <a href="{{ route('lesson-plans.show', $plan) }}" class="btn btn-link btn-sm text-decoration-none" title="View" aria-label="View">
                                            <i class="fa-regular fa-eye"></i>
                                        </a>
                                        <a href="{{ route('lesson-plans.edit', $plan) }}" class="btn btn-link btn-sm text-decoration-none" title="Edit" aria-label="Edit">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </a>
                                        <form action="{{ route('lesson-plans.destroy', $plan) }}" method="POST" class="m-0" onsubmit="return confirm('Delete this lesson plan?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-link btn-sm text-danger text-decoration-none" title="Delete" aria-label="Delete">
                                                <i class="fa-regular fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No lesson plans yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    .lp-dragging {
        opacity: 0.65;
    }
    .lp-drop-target {
        outline: 2px dashed #93c5fd;
        outline-offset: -2px;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tbody = document.querySelector('[data-lesson-plans-body]');
        if (!tbody) return;

        let dragging = null;
        const getRow = (el) => el?.closest?.('tr[data-plan-id]');

        const persistOrder = async () => {
            const ids = Array.from(tbody.querySelectorAll('tr[data-plan-id]'))
                .map((tr) => tr.getAttribute('data-plan-id'))
                .filter(Boolean)
                .map((id) => parseInt(id, 10))
                .filter((n) => Number.isFinite(n));
            if (ids.length === 0) return;

            const fd = new FormData();
            fd.append('_token', document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
            ids.forEach((id) => fd.append('ordered_ids[]', String(id)));

            try {
                await fetch(@json(route('lesson-plans.reorder')), {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd,
                });
            } catch (e) {
                // ignore
            }
        };

        tbody.querySelectorAll('tr[data-plan-id]').forEach((tr) => {
            tr.setAttribute('draggable', 'true');
        });

        tbody.addEventListener('dragstart', (e) => {
            const row = getRow(e.target);
            if (!row) return;
            dragging = row;
            row.classList.add('lp-dragging');
            e.dataTransfer.effectAllowed = 'move';
            try { e.dataTransfer.setData('text/plain', ''); } catch (err) {}
        });

        tbody.addEventListener('dragend', () => {
            if (dragging) dragging.classList.remove('lp-dragging');
            tbody.querySelectorAll('tr.lp-drop-target').forEach((r) => r.classList.remove('lp-drop-target'));
            dragging = null;
        });

        tbody.addEventListener('dragover', (e) => {
            if (!dragging) return;
            e.preventDefault();
            const overRow = getRow(e.target);
            tbody.querySelectorAll('tr.lp-drop-target').forEach((r) => r.classList.remove('lp-drop-target'));
            if (!overRow || overRow === dragging) return;
            overRow.classList.add('lp-drop-target');
        });

        tbody.addEventListener('drop', async (e) => {
            if (!dragging) return;
            e.preventDefault();
            const overRow = getRow(e.target);
            tbody.querySelectorAll('tr.lp-drop-target').forEach((r) => r.classList.remove('lp-drop-target'));
            if (!overRow || overRow === dragging) return;
            const rect = overRow.getBoundingClientRect();
            const after = (e.clientY - rect.top) > rect.height / 2;
            if (after) {
                overRow.insertAdjacentElement('afterend', dragging);
            } else {
                overRow.insertAdjacentElement('beforebegin', dragging);
            }
            await persistOrder();
        });
    });
</script>
@endsection
