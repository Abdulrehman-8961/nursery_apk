@extends('layouts.app')

@section('page_heading', 'Weekly Plan')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <div class="text-muted small">Nursery</div>
            <div class="fw-bold">{{ $nursery->name }}</div>
            <div class="text-muted small">Week starting {{ $weekStart }}</div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <form method="GET" action="{{ route('weekly-plans.index') }}" class="d-flex align-items-center gap-2">
                <label class="small text-muted mb-0">Any date</label>
                <input type="date" name="date" value="{{ $weekStart }}" class="form-control form-control-sm" style="max-width: 170px;">
                <button class="btn btn-sm btn-outline-primary" type="submit">Go</button>
            </form>
            <button class="btn btn-sm btn-outline-dark" type="button" data-bs-toggle="collapse" data-bs-target="#weeklyPlanCategoriesPanel" aria-expanded="false" aria-controls="weeklyPlanCategoriesPanel">
                Edit headings
            </button>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('weekly-plans.export.csv', ['date' => $weekStart]) }}">Export CSV</a>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('weekly-plans.export.pdf', ['date' => $weekStart]) }}">Export PDF</a>
            <form method="POST" action="{{ route('weekly-plans.share.ensure', ['plan' => $plan->id]) }}">
                @csrf
                <button class="btn btn-sm btn-outline-success" type="submit">Create share link</button>
            </form>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-bold mb-1">Please fix the following:</div>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
@if (session('share_url'))
        <div class="alert alert-info d-flex align-items-center justify-content-between gap-2">
            <div class="small text-muted">Share link</div>
            <input class="form-control form-control-sm" value="{{ session('share_url') }}" readonly onclick="this.select()">
        </div>
    @endif

    @php
        /** @var \Illuminate\Support\Collection<int, \App\Models\WeeklyPlanCategory> $allCategories */
        $allCategories = $allCategories ?? collect();
    @endphp

    <div class="collapse mb-3" id="weeklyPlanCategoriesPanel">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex align-items-center justify-content-between">
                <div class="fw-bold">Weekly plan headings</div>
                <div class="text-muted small">Add, rename, disable, reorder</div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('weekly-plans.categories.store') }}" class="d-flex flex-wrap align-items-end gap-2 mb-3">
                    @csrf
                    <input type="hidden" name="weekly_plan_id" value="{{ $plan->id }}">
                    <div style="min-width: 260px;">
                        <label class="form-label small text-muted mb-1">New heading</label>
                        <input type="text" name="title" class="form-control form-control-sm" placeholder="e.g. Creative play" maxlength="160" required>
                    </div>
                    <button class="btn btn-sm btn-primary" type="submit">Add</button>
                </form>

                <div class="mb-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div class="fw-semibold">Reorder headings</div>
                        <div class="small text-muted" id="wpCatReorderStatus">Drag to reorder (auto-saves)</div>
                    </div>
                    <div class="list-group" id="wpCatReorderList" style="max-width: 520px;">
                        @foreach ($allCategories as $cat)
                            <div class="list-group-item d-flex align-items-center justify-content-between gap-2 wp-cat-row" draggable="true" data-cat-id="{{ $cat->id }}">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="text-muted" style="cursor: grab; user-select:none;" title="Drag to reorder" aria-hidden="true">::</span>
                                    <div class="fw-semibold">{{ $cat->title }}</div>
                                </div>
                                <div class="text-muted small">{{ $cat->is_active ? 'Active' : 'Hidden' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-2" style="min-width: 760px;">
                        <thead class="table-light">
                            <tr>
                                <th>Title</th>
                                <th style="width: 90px;">Active</th>
                                <th style="width: 230px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($allCategories as $cat)
                                <tr>
                                    <td>
                                        <form method="POST" action="{{ route('weekly-plans.categories.update', ['category' => $cat->id]) }}" class="d-flex flex-wrap align-items-center gap-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" name="title" value="{{ $cat->title }}" class="form-control form-control-sm" maxlength="160" required style="min-width: 220px;">
                                            <input type="hidden" name="is_active" value="0">
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $cat->is_active ? 'checked' : '' }}>
                                            </div>
                                            <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                        </form>
                                    </td>
                                    <td class="text-center">
                                        {!! $cat->is_active ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' !!}
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('weekly-plans.categories.destroy', ['category' => $cat->id]) }}" onsubmit="return confirm('Delete this heading? This will remove related cells too.');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex align-items-center justify-content-between">
            <div class="fw-bold">Weekly Plan (Mon-Fri)</div>
            {{-- <div class="text-muted small">Grid view (like the reference)</div> --}}
        </div>
        <div class="card-body">
            <div class="alert alert-success d-none" id="wpSaveSuccess"></div>
            <div class="alert alert-danger d-none" id="wpSaveError"></div>

            <form method="POST" action="{{ route('weekly-plans.save') }}" id="weeklyPlanSaveForm">
                @csrf
                <input type="hidden" name="weekly_plan_id" value="{{ $plan->id }}">

                <div class="table-responsive">
                    <table class="table table-bordered align-top mb-0" style="min-width: 980px;">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 110px;"></th>
                                @foreach ($categories as $cat)
                                    <th>
                                        <div class="fw-bold">{{ $cat->title }}</div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($days as $day)
                                <tr>
                                    <th class="table-light">
                                        <div class="fw-bold">{{ $day['label'] }}</div>
                                        <div class="text-muted small">{{ $day['date'] }}</div>
                                    </th>
                                    @foreach ($categories as $cat)
                                        @php
                                            $key = $day['dow'] . ':' . $cat->id;
                                            $cell = $cells->get($key);
                                            $selectedAreas = collect($cell?->learning_areas ?? []);
                                            $selectedActivity = $cell?->activity ?? '';
                                        @endphp
                                        <td>
                                            <div class="mb-2">
                                                <label class="form-label small text-muted mb-1">7 areas of learning</label>
                                                <select
                                                    class="form-select form-select-sm js-learning-area-select"
                                                    name="cells[{{ $day['dow'] }}][{{ $cat->id }}][learning_areas][]"
                                                    multiple
                                                >
                                                    @foreach ($learningAreas as $area)
                                                        <option value="{{ $area }}" @selected($selectedAreas->contains($area))>{{ $area }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small text-muted mb-1">Activity</label>
                                                <select
                                                    class="form-select form-select-sm"
                                                    name="cells[{{ $day['dow'] }}][{{ $cat->id }}][activity]"
                                                    data-activity-select
                                                >
                                                    <option value="">Select activity</option>
                                                    @foreach ($activityOptions as $value => $label)
                                                        <option value="{{ $value }}" @selected($selectedActivity === $value)>{{ $label }}</option>
                                                    @endforeach
                                                    <option value="custom" @selected($selectedActivity === 'custom')>Custom activity</option>
                                                </select>
                                                <input
                                                    type="text"
                                                    class="form-control form-control-sm mt-2 {{ $selectedActivity === 'custom' ? '' : 'd-none' }}"
                                                    name="cells[{{ $day['dow'] }}][{{ $cat->id }}][custom_activity]"
                                                    value="{{ $cell?->custom_activity }}"
                                                    placeholder="Type custom activity"
                                                    data-custom-activity
                                                >
                                            </div>
                                            <label class="form-label small text-muted mb-1">Plan</label>
                                            <textarea
                                                class="form-control form-control-sm"
                                                name="cells[{{ $day['dow'] }}][{{ $cat->id }}][content]"
                                                rows="3"
                                                placeholder="Type plan..."
                                            >{{ $cell?->content }}</textarea>
                                            <div class="mt-2">
                                                <label class="form-label small text-muted mb-1">Responsible (optional)</label>
                                                <select class="form-select form-select-sm js-staff-select" name="cells[{{ $day['dow'] }}][{{ $cat->id }}][responsible_user_id]">
                                                    <option value="">&mdash;</option>
                                                    @foreach ($staff as $member)
                                                        <option value="{{ $member->id }}" {{ (int) ($cell?->responsible_user_id ?? 0) === (int) $member->id ? 'selected' : '' }}>
                                                            {{ $member->name }} ({{ $member->role }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-primary" type="submit" id="wpSaveBtn">Save weekly plan</button>
                    <a class="btn btn-outline-secondary" href="{{ route('weekly-plans.index', ['date' => $weekStart]) }}">Reset</a>
                    <div class="small text-muted align-self-center d-none" id="wpSaveStatus">Saving...</div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.jQuery && jQuery.fn.select2) {
            jQuery('.js-staff-select').select2({
                width: '100%',
                placeholder: 'Select staff',
            });
            jQuery('.js-learning-area-select').select2({
                width: '100%',
                placeholder: 'Select areas',
            });
        }

        document.querySelectorAll('[data-activity-select]').forEach((select) => {
            const customInput = select.closest('td')?.querySelector('[data-custom-activity]');
            const syncCustom = () => {
                if (!customInput) return;
                customInput.classList.toggle('d-none', select.value !== 'custom');
                if (select.value !== 'custom') {
                    customInput.value = '';
                }
            };
            select.addEventListener('change', syncCustom);
            syncCustom();
        });

        // Drag to reorder headings (HTML5 DnD) + persist via AJAX.
        const list = document.getElementById('wpCatReorderList');
        const status = document.getElementById('wpCatReorderStatus');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (list) {
            let dragging = null;
            list.addEventListener('dragstart', (e) => {
                const row = e.target.closest('.wp-cat-row');
                if (!row) return;
                dragging = row;
                row.classList.add('opacity-50');
                e.dataTransfer.effectAllowed = 'move';
            });

            list.addEventListener('dragend', () => {
                if (dragging) dragging.classList.remove('opacity-50');
                dragging = null;
            });

            list.addEventListener('dragover', (e) => {
                if (!dragging) return;
                e.preventDefault();
                const over = e.target.closest('.wp-cat-row');
                if (!over || over === dragging) return;
                const box = over.getBoundingClientRect();
                const after = (e.clientY - box.top) > (box.height / 2);
                if (after) over.insertAdjacentElement('afterend', dragging);
                else over.insertAdjacentElement('beforebegin', dragging);
            });

            const saveOrder = async () => {
                try {
                    const ids = Array.from(list.querySelectorAll('.wp-cat-row')).map(r => parseInt(r.getAttribute('data-cat-id'), 10)).filter(Boolean);
                    if (status) status.textContent = 'Saving...';
                    const res = await fetch('{{ route('weekly-plans.categories.reorder') }}', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ weekly_plan_id: {{ (int) $plan->id }}, ids }),
                    });
                    if (res.ok) {
                        if (status) status.textContent = 'Saved';
                        setTimeout(() => { if (status) status.textContent = 'Drag to reorder (auto-saves)'; }, 1200);
                    } else {
                        if (status) status.textContent = 'Could not save order';
                    }
                } catch (e) {
                    if (status) status.textContent = 'Could not save order';
                }
            };

            list.addEventListener('drop', (e) => {
                if (!dragging) return;
                e.preventDefault();
                saveOrder();
            });
        }

        // Save weekly plan with AJAX (no full page reload)
        const saveForm = document.getElementById('weeklyPlanSaveForm');
        const saveBtn = document.getElementById('wpSaveBtn');
        const saveStatus = document.getElementById('wpSaveStatus');
        const saveSuccess = document.getElementById('wpSaveSuccess');
        const saveError = document.getElementById('wpSaveError');
        const csrf = csrfToken;

        const setMsg = (el, msg) => {
            if (!el) return;
            if (!msg) {
                el.classList.add('d-none');
                el.textContent = '';
                return;
            }
            el.textContent = msg;
            el.classList.remove('d-none');
        };

        const setErrors = (errs) => {
            if (!saveError) return;
            if (!errs || typeof errs !== 'object') {
                setMsg(saveError, 'Something went wrong. Please try again.');
                return;
            }
            const items = [];
            Object.keys(errs).forEach((k) => {
                const arr = Array.isArray(errs[k]) ? errs[k] : [String(errs[k])];
                arr.forEach((m) => items.push(m));
            });
            setMsg(saveError, items.length ? items.join(' ') : 'Please check the form and try again.');
        };

        if (saveForm) {
            saveForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                setMsg(saveSuccess, '');
                setMsg(saveError, '');

                if (saveBtn) saveBtn.disabled = true;
                if (saveStatus) saveStatus.classList.remove('d-none');

                try {
                    const body = new FormData(saveForm);
                    const res = await fetch(saveForm.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                        },
                        credentials: 'same-origin',
                        body,
                    });

                    if (res.ok) {
                        const data = await res.json().catch(() => ({}));
                        setMsg(saveSuccess, data.message || 'Weekly plan saved.');
                    } else if (res.status === 422) {
                        const data = await res.json().catch(() => ({}));
                        setErrors(data.errors || null);
                    } else {
                        setMsg(saveError, 'Could not save weekly plan.');
                    }
                } catch (err) {
                    setMsg(saveError, 'Could not save weekly plan.');
                } finally {
                    if (saveBtn) saveBtn.disabled = false;
                    if (saveStatus) saveStatus.classList.add('d-none');
                }
            });
        }
    });
</script>
@endpush
