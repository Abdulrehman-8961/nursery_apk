@extends('layouts.app')

@section('page_heading', 'Learning Evidence')

@php
    $evidenceDate = fn ($record) => optional($record->recorded_at ?? $record->created_at)->format('d M Y, H:i');
    $childNames = fn ($record) => $record->children->pluck('name')->implode(', ') ?: '—';
    $milestoneLabel = fn ($type) => $milestoneTypes[$type] ?? ($type ? ucwords(str_replace('_', ' ', $type)) : 'Milestone');
    $today = now()->toDateString();
@endphp

@section('content')
<div class="container">
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">Learning Evidence</h2>
                <p class="section-subtitle mb-0">Observations, milestones and documents for each child, ready to open, download and print.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#evidenceObservationModal">Add observation</button>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#evidenceMilestoneModal">Add milestone</button>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#evidenceDocumentModal">Add document</button>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('reports.child-logs.index') }}">Child Reports</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('curriculum.folders') }}">Curriculum Folders</a>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Children</div>
                    <div class="h4 mb-0">{{ $stats['children'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Observations</div>
                    <div class="h4 mb-0">{{ $stats['observations'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Milestones</div>
                    <div class="h4 mb-0">{{ $stats['milestones'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Documents</div>
                    <div class="h4 mb-0">{{ $stats['documents'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#evidence-observations" data-evidence-tab="observations" type="button" role="tab">Observations ({{ $stats['observations'] }})</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#evidence-milestones" data-evidence-tab="milestones" type="button" role="tab">Milestones ({{ $stats['milestones'] }})</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#evidence-documents" data-evidence-tab="documents" type="button" role="tab">Documents ({{ $stats['documents'] }})</button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="evidence-observations" role="tabpanel">
                @if ($recentObservations->isEmpty())
                    <div class="placeholder-box"><p class="mb-0">No observations recorded yet. Use “Add observation” above.</p></div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Date</th><th>Children</th><th>Observation</th><th>Recorded by</th><th>Portfolio</th><th></th></tr>
                            </thead>
                            <tbody>
                                @foreach ($recentObservations as $observation)
                                    <tr>
                                        <td class="text-nowrap">{{ $evidenceDate($observation) }}</td>
                                        <td>{{ $childNames($observation) }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($observation->description ?: $observation->notes ?: 'Observation recorded', 90) }}</td>
                                        <td>{{ $observation->user?->name ?? 'Unknown' }}</td>
                                        <td>
                                            @if ($observation->add_to_portfolio)
                                                <span class="badge bg-success">Yes</span>
                                            @else
                                                <span class="badge bg-secondary">No</span>
                                            @endif
                                        </td>
                                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('observations.show', $observation) }}">Open</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="tab-pane fade" id="evidence-milestones" role="tabpanel">
                @if ($recentMilestones->isEmpty())
                    <div class="placeholder-box"><p class="mb-0">No milestones recorded yet. Use “Add milestone” above.</p></div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Date</th><th>Children</th><th>Milestone</th><th>Note</th><th>Recorded by</th><th></th></tr>
                            </thead>
                            <tbody>
                                @foreach ($recentMilestones as $milestone)
                                    <tr>
                                        <td class="text-nowrap">{{ $evidenceDate($milestone) }}</td>
                                        <td>{{ $childNames($milestone) }}</td>
                                        <td>{{ $milestoneLabel($milestone->milestone_type) }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($milestone->note ?: '—', 80) }}</td>
                                        <td>{{ $milestone->user?->name ?? 'Unknown' }}</td>
                                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('milestones.show', $milestone) }}">Open</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="tab-pane fade" id="evidence-documents" role="tabpanel">
                @if ($recentDocuments->isEmpty())
                    <div class="placeholder-box"><p class="mb-0">No documents uploaded yet. Use “Add document” above.</p></div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Date</th><th>Children</th><th>Document</th><th>Uploaded by</th><th></th></tr>
                            </thead>
                            <tbody>
                                @foreach ($recentDocuments as $document)
                                    <tr>
                                        <td class="text-nowrap">{{ $evidenceDate($document) }}</td>
                                        <td>{{ $childNames($document) }}</td>
                                        <td>{{ $document->title ?: ($document->original_name ?: 'Document') }}</td>
                                        <td>{{ $document->user?->name ?? 'Unknown' }}</td>
                                        <td class="text-end text-nowrap">
                                            <a class="btn btn-outline-primary btn-sm" href="{{ route('documents.show', $document) }}">Open</a>
                                            @if ($document->file_path)
                                                <a class="btn btn-outline-secondary btn-sm" href="{{ route('documents.download', $document) }}">Download</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Observation --}}
<div class="modal fade" id="evidenceObservationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ route('observations.store') }}" enctype="multipart/form-data" data-evidence-form="observations">
            <div class="modal-header"><h5 class="modal-title">Add observation</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" data-evidence-error></div>
                @include('tracking.partials.evidence_children', ['field' => 'observation_children'])
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label">Date</label><input type="date" class="form-control" name="observation_date" value="{{ $today }}"></div>
                    <div class="col-6"><label class="form-label">Time</label><input type="time" class="form-control" name="observation_time"></div>
                </div>
                <div class="mb-3"><label class="form-label">Description</label><input type="text" class="form-control" name="observation_description" maxlength="255"></div>
                <div class="mb-3">
                    <label class="form-label d-block">Assessment</label>
                    @foreach (['Not Assessed', 'Not Observed', 'Developing', 'Not Mastered', 'Proficient', 'Advanced'] as $topic)
                        <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="observation_topics[]" value="{{ $topic }}"><span class="form-check-label">{{ $topic }}</span></label>
                    @endforeach
                </div>
                <div class="mb-3"><label class="form-label">Notes</label><textarea class="form-control" rows="3" name="observation_notes"></textarea></div>
                <div class="mb-3"><label class="form-label">Photos</label><input type="file" class="form-control" name="observation_images[]" accept="image/*,.heic,.heif" multiple></div>
                <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="observation_add_to_portfolio" value="1"><span class="form-check-label">Add to portfolio</span></label>
                <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="observation_staff_only" value="1"><span class="form-check-label">Staff only</span></label>
                <div class="mb-0"><label class="form-label">Private notes (staff only)</label><textarea class="form-control" rows="2" name="observation_private_notes"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save observation</button></div>
        </form>
    </div>
</div>

{{-- Milestone --}}
<div class="modal fade" id="evidenceMilestoneModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ route('milestones.store') }}" enctype="multipart/form-data" data-evidence-form="milestones">
            <div class="modal-header"><h5 class="modal-title">Add milestone</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" data-evidence-error></div>
                @include('tracking.partials.evidence_children', ['field' => 'milestone_children'])
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label">Date</label><input type="date" class="form-control" name="milestone_date" value="{{ $today }}"></div>
                    <div class="col-6"><label class="form-label">Time</label><input type="time" class="form-control" name="milestone_time"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Milestone</label>
                    <select class="form-select" name="milestone_type">
                        @foreach ($milestoneTypes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3"><label class="form-label">Note</label><input type="text" class="form-control" name="milestone_note"></div>
                <div class="mb-3"><label class="form-label">Extra note</label><textarea class="form-control" rows="3" name="milestone_note_extra"></textarea></div>
                <div class="mb-3"><label class="form-label">Photos</label><input type="file" class="form-control" name="milestone_images[]" accept="image/*,.heic,.heif" multiple></div>
                <label class="form-check mb-0"><input class="form-check-input" type="checkbox" name="milestone_add_to_portfolio" value="1"><span class="form-check-label">Add to portfolio</span></label>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save milestone</button></div>
        </form>
    </div>
</div>

{{-- Document --}}
<div class="modal fade" id="evidenceDocumentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" data-evidence-form="documents">
            <div class="modal-header"><h5 class="modal-title">Add document</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" data-evidence-error></div>
                @include('tracking.partials.evidence_children', ['field' => 'document_children'])
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label">Date</label><input type="date" class="form-control" name="document_date" value="{{ $today }}"></div>
                    <div class="col-6"><label class="form-label">Time</label><input type="time" class="form-control" name="document_time"></div>
                </div>
                <div class="mb-3"><label class="form-label">Title</label><input type="text" class="form-control" name="document_title" maxlength="255"></div>
                <div class="mb-3"><label class="form-label">File</label><input type="file" class="form-control" name="document_file" accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.heic,.heif,.doc,.docx,.xls,.xlsx" required><div class="form-text">PDF, image, Word or Excel, up to 10 MB.</div></div>
                <div class="mb-0"><label class="form-label">Notes</label><textarea class="form-control" rows="3" name="document_notes"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save document</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

        // Re-open the tab the user was on after saving.
        const params = new URLSearchParams(window.location.search);
        const initialTab = document.querySelector(`[data-evidence-tab="${params.get('tab')}"]`);
        if (initialTab && window.bootstrap) {
            window.bootstrap.Tab.getOrCreateInstance(initialTab).show();
        }

        document.querySelectorAll('[data-evidence-form]').forEach((form) => {
            const errorBox = form.querySelector('[data-evidence-error]');
            const submitButton = form.querySelector('[type="submit"]');

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                errorBox.classList.add('d-none');

                const childField = form.querySelector('[data-evidence-children]')?.dataset.evidenceChildren;
                if (childField && !form.querySelector(`input[name="${childField}[]"]:checked`)) {
                    errorBox.textContent = 'Select at least one child.';
                    errorBox.classList.remove('d-none');
                    return;
                }

                submitButton.disabled = true;
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: new FormData(form),
                    });
                    const data = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        const messages = data.errors ? Object.values(data.errors).flat() : [data.message || 'Unable to save. Please try again.'];
                        errorBox.textContent = messages.join(' ');
                        errorBox.classList.remove('d-none');
                        return;
                    }

                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', form.dataset.evidenceForm);
                    window.location.href = url.toString();
                } catch (error) {
                    errorBox.textContent = 'Unable to save. Please check your connection and try again.';
                    errorBox.classList.remove('d-none');
                } finally {
                    submitButton.disabled = false;
                }
            });
        });
    });
</script>
@endpush
