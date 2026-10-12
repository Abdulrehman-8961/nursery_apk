@extends('layouts.app')

@section('page_heading', 'Edit Lesson Plan')

@section('content')
<div class="row g-3">
    <div class="col-12 col-lg-3">
        @include('partials.settings_sidebar')
    </div>
    <div class="col-12 col-lg-9">
        <div class="section-card">
            <div class="section-header">
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('lesson-plans.index') }}" class="btn btn-link btn-sm text-decoration-none">
                        <i class="fa-solid fa-chevron-left"></i> Back
                    </a>
                </div>
                <div class="flex-grow-1 text-center">
                    <h2 class="section-title mb-0">Edit Lesson Plan</h2>
                </div>
                <div style="min-width: 90px;"></div>
            </div>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('lesson-plans.update', $plan) }}">
                @csrf
                @method('PUT')
                @include('lesson_plans._form', ['plan' => $plan, 'rooms' => $rooms, 'frameworks' => $frameworks, 'selectedRoomIds' => $selectedRoomIds])
            </form>

            <hr class="my-4">

            <div class="d-flex align-items-center gap-2 mb-2">
                <button type="button" class="btn btn-danger btn-sm" data-add-course-trigger>Add Course</button>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <tbody data-course-list>
                        @forelse ($plan->courses as $course)
                            @include('lesson_plans.partials.course_row', ['course' => $course])
                        @empty
                            <tr data-course-empty>
                                <td colspan="3" class="text-muted small">No courses yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-end mt-3">
                <a href="#" class="small text-decoration-none">Duplicate lesson plan</a>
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

<div class="modal fade" id="addCourseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Course</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form data-add-course-form>
                <!-- NF-UI-018: Modal footer moved outside modal-body -->
<div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Course Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="title" required>
                        <div class="text-danger small mt-1 d-none" data-course-error-title></div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Course Description</label>
                        <textarea class="form-control" name="description" rows="4"></textarea>
                        <div class="text-danger small mt-1 d-none" data-course-error-description></div>
                    </div>
                </div>
                </div>`n<div class="modal-footer">
                    <button type="submit" class="btn btn-primary" data-course-save>Save</button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
</div>

<div class="modal fade" id="editCourseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Course</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form data-edit-course-form>
                <input type="hidden" name="course_id" value="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Course Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="title" required>
                        <div class="text-danger small mt-1 d-none" data-edit-course-error-title></div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Course Description</label>
                        <textarea class="form-control" name="description" rows="4"></textarea>
                        <div class="text-danger small mt-1 d-none" data-edit-course-error-description></div>
                    </div>
                </div>
                </div>`n<div class="modal-footer">
                    <button type="submit" class="btn btn-primary" data-edit-course-save>Save</button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const trigger = document.querySelector('[data-add-course-trigger]');
        const modalEl = document.getElementById('addCourseModal');
        const editModalEl = document.getElementById('editCourseModal');
        const form = document.querySelector('[data-add-course-form]');
        const editForm = document.querySelector('[data-edit-course-form]');
        const list = document.querySelector('[data-course-list]');
        const saveBtn = document.querySelector('[data-course-save]');
        const editSaveBtn = document.querySelector('[data-edit-course-save]');
        const errTitle = document.querySelector('[data-course-error-title]');
        const errDesc = document.querySelector('[data-course-error-description]');
        const editErrTitle = document.querySelector('[data-edit-course-error-title]');
        const editErrDesc = document.querySelector('[data-edit-course-error-description]');

        let modal = null;
        if (modalEl && window.bootstrap) {
            modal = new window.bootstrap.Modal(modalEl);
        }
        let editModal = null;
        if (editModalEl && window.bootstrap) {
            editModal = new window.bootstrap.Modal(editModalEl);
        }

        // Drag to reorder courses (HTML5 DnD) + persist with AJAX.
        let draggingRow = null;
        const getRow = (el) => el?.closest?.('tr[data-course-id]');
        const persistCourseOrder = async () => {
            if (!list) return;
            const ids = Array.from(list.querySelectorAll('tr[data-course-id]'))
                .map((tr) => tr.getAttribute('data-course-id'))
                .filter(Boolean)
                .map((id) => parseInt(id, 10))
                .filter((n) => Number.isFinite(n));
            if (ids.length === 0) return;

            const fd = new FormData();
            fd.append('_token', document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
            ids.forEach((id) => fd.append('ordered_ids[]', String(id)));

            try {
                await fetch(@json(route('lesson-plans.courses.reorder', $plan)), {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd,
                });
            } catch (e) {
                // ignore
            }
        };

        if (list) {
            list.addEventListener('dragstart', (e) => {
                const row = getRow(e.target);
                if (!row) return;
                draggingRow = row;
                row.classList.add('lp-dragging');
                e.dataTransfer.effectAllowed = 'move';
                try { e.dataTransfer.setData('text/plain', ''); } catch (err) {}
            });

            list.addEventListener('dragend', () => {
                if (draggingRow) draggingRow.classList.remove('lp-dragging');
                list.querySelectorAll('tr.lp-drop-target').forEach((r) => r.classList.remove('lp-drop-target'));
                draggingRow = null;
            });

            list.addEventListener('dragover', (e) => {
                if (!draggingRow) return;
                e.preventDefault();
                const overRow = getRow(e.target);
                list.querySelectorAll('tr.lp-drop-target').forEach((r) => r.classList.remove('lp-drop-target'));
                if (!overRow || overRow === draggingRow) return;
                overRow.classList.add('lp-drop-target');
            });

            list.addEventListener('drop', async (e) => {
                if (!draggingRow) return;
                e.preventDefault();
                const overRow = getRow(e.target);
                list.querySelectorAll('tr.lp-drop-target').forEach((r) => r.classList.remove('lp-drop-target'));
                if (!overRow || overRow === draggingRow) return;
                const rect = overRow.getBoundingClientRect();
                const after = (e.clientY - rect.top) > rect.height / 2;
                if (after) {
                    overRow.insertAdjacentElement('afterend', draggingRow);
                } else {
                    overRow.insertAdjacentElement('beforebegin', draggingRow);
                }
                await persistCourseOrder();
            });
        }

        const clearErrors = () => {
            [errTitle, errDesc].forEach((el) => {
                if (!el) return;
                el.textContent = '';
                el.classList.add('d-none');
            });
        };
        const clearEditErrors = () => {
            [editErrTitle, editErrDesc].forEach((el) => {
                if (!el) return;
                el.textContent = '';
                el.classList.add('d-none');
            });
        };

        const setLoading = (loading) => {
            if (!saveBtn) return;
            saveBtn.disabled = !!loading;
            saveBtn.textContent = loading ? 'Saving...' : 'Save';
        };
        const setEditLoading = (loading) => {
            if (!editSaveBtn) return;
            editSaveBtn.disabled = !!loading;
            editSaveBtn.textContent = loading ? 'Saving...' : 'Save';
        };

        if (trigger && modal) {
            trigger.addEventListener('click', () => {
                clearErrors();
                form?.reset?.();
                modal.show();
                setTimeout(() => form?.querySelector('input[name="title"]')?.focus?.(), 100);
            });
        }

        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearErrors();
                setLoading(true);

                const fd = new FormData(form);
                fd.append('_token', document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');

                try {
                    const res = await fetch(@json(route('lesson-plans.courses.store', $plan)), {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: fd,
                    });

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        const errors = data?.errors || {};
                        if (errors.title && errTitle) {
                            errTitle.textContent = errors.title[0] || 'Invalid title.';
                            errTitle.classList.remove('d-none');
                        }
                        if (errors.description && errDesc) {
                            errDesc.textContent = errors.description[0] || 'Invalid description.';
                            errDesc.classList.remove('d-none');
                        }
                        setLoading(false);
                        return;
                    }

                    if (list && data?.html) {
                        const empty = list.querySelector('[data-course-empty]');
                        if (empty) empty.remove();
                        list.insertAdjacentHTML('beforeend', data.html);
                        // Newly appended row is already draggable via the partial.
                        await persistCourseOrder();
                    }

                    modal?.hide?.();
                    form.reset();
                } catch (err) {
                    // ignore
                } finally {
                    setLoading(false);
                }
            });
        }

        const openEditModal = (btn) => {
            if (!editForm || !editModal) return;
            clearEditErrors();
            editForm.reset?.();
            editForm.querySelector('input[name=\"course_id\"]').value = btn.getAttribute('data-course-id') || '';
            editForm.querySelector('input[name=\"title\"]').value = btn.getAttribute('data-course-title') || '';
            editForm.querySelector('textarea[name=\"description\"]').value = btn.getAttribute('data-course-description') || '';
            editModal.show();
            setTimeout(() => editForm.querySelector('input[name=\"title\"]')?.focus?.(), 100);
        };

        if (list) {
            list.addEventListener('click', async (e) => {
                const editBtn = e.target.closest('[data-course-edit]');
                if (editBtn) {
                    e.preventDefault();
                    openEditModal(editBtn);
                    return;
                }
                const delBtn = e.target.closest('[data-course-delete]');
                if (delBtn) {
                    e.preventDefault();
                    const id = delBtn.getAttribute('data-course-id');
                    if (!id) return;
                    if (!confirm('Delete this course?')) return;

                    const fd = new FormData();
                    fd.append('_token', document.querySelector('meta[name=\"csrf-token\"]')?.getAttribute('content') || '');
                    fd.append('_method', 'DELETE');

                    try {
                    const delTemplate = @json(route('lesson-plans.courses.destroy', ['lessonPlan' => $plan->id, 'course' => '__COURSE__']));
                    const delUrl = delTemplate.replace('__COURSE__', encodeURIComponent(id));
                        const res = await fetch(delUrl, {
                            method: 'POST',
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                            body: fd,
                        });
                        if (!res.ok) return;
                        const row = list.querySelector(`tr[data-course-id=\"${id}\"]`);
                        if (row) row.remove();
                        if (list.querySelectorAll('tr[data-course-id]').length === 0) {
                            list.insertAdjacentHTML('beforeend', '<tr data-course-empty><td colspan=\"3\" class=\"text-muted small\">No courses yet.</td></tr>');
                        }
                        await persistCourseOrder();
                    } catch (err) {
                        // ignore
                    }
                }
            });
        }

        if (editForm) {
            editForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearEditErrors();
                setEditLoading(true);

                const id = editForm.querySelector('input[name=\"course_id\"]').value;
                const fd = new FormData(editForm);
                fd.append('_token', document.querySelector('meta[name=\"csrf-token\"]')?.getAttribute('content') || '');
                fd.append('_method', 'PUT');

                try {
                    const putTemplate = @json(route('lesson-plans.courses.update', ['lessonPlan' => $plan->id, 'course' => '__COURSE__']));
                    const putUrl = putTemplate.replace('__COURSE__', encodeURIComponent(id));
                    const res = await fetch(putUrl, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                        body: fd,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        const errors = data?.errors || {};
                        if (errors.title && editErrTitle) {
                            editErrTitle.textContent = errors.title[0] || 'Invalid title.';
                            editErrTitle.classList.remove('d-none');
                        }
                        if (errors.description && editErrDesc) {
                            editErrDesc.textContent = errors.description[0] || 'Invalid description.';
                            editErrDesc.classList.remove('d-none');
                        }
                        setEditLoading(false);
                        return;
                    }
                    if (list && data?.html && id) {
                        const existing = list.querySelector(`tr[data-course-id=\"${id}\"]`);
                        if (existing) {
                            existing.outerHTML = data.html;
                        }
                    }
                    editModal?.hide?.();
                } catch (err) {
                    // ignore
                } finally {
                    setEditLoading(false);
                }
            });
        }
    });
</script>
@endsection


