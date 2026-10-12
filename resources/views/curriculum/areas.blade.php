@extends('layouts.app')

@section('page_heading', 'Curriculum')

@section('content')
<div class="container">
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">7 areas of learning</h2>
                <p class="section-subtitle mb-0">EYFS area map connected to weekly planning, curriculum folders, and weekly child photo workflows.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                <a class="btn btn-primary btn-sm" href="{{ route('weekly-plans.index') }}">Weekly Planning</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('lesson-plans.index') }}">Curriculum Folders</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('photo-pdfs.index') }}">Weekly Child Photo</a>
            </div>
        </div>

        <div class="row g-3">
            @foreach ($areas as $group => $items)
                <div class="col-12 col-lg-6">
                    <div class="border rounded-3 p-3 h-100">
                        <h3 class="h6 mb-3">{{ $group }}</h3>
                        <div class="d-grid gap-2">
                            @foreach ($items as $area)
                                <div class="border rounded-3 px-3 py-2">
                                    <div class="d-flex justify-content-between gap-3">
                                        <span class="fw-semibold">{{ $area }}</span>
                                        <a class="small" href="{{ route('lesson-plans.index') }}">Folders</a>
                                    </div>
                                    <p class="small text-muted mb-2">{{ $areaGuidance[$area] ?? 'Link observations, planning, and folder evidence.' }}</p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('weekly-plans.index') }}">Plan</a>
                                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('curriculum.folders') }}">Subfolders</a>
                                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('tracking.learning-evidence') }}">Evidence</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="section-card h-100">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Curriculum folders</h2>
                        <p class="section-subtitle mb-0">Lesson plan folders and their subfolder/course counts.</p>
                    </div>
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('lesson-plans.create') }}">Add Folder</a>
                </div>

                @if ($lessonPlans->isEmpty())
                    <div class="placeholder-box">
                        <p class="mb-2">No curriculum folders yet.</p>
                        <span class="text-muted small">Create curriculum folders to organise folders and subfolders.</span>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Folder</th>
                                    <th>Rooms</th>
                                    <th>Subfolders</th>
                                    <th>Files</th>
                                    <th>7 Areas</th>
                                    <th class="text-end">Open</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lessonPlans as $plan)
                                    <tr>
                                        <td class="fw-semibold">{{ $plan->name }}</td>
                                        <td>{{ $plan->rooms->pluck('name')->join(', ') ?: 'All rooms' }}</td>
                                        <td>{{ $plan->courses->count() }}</td>
                                        <td>{{ count($plan->uploaded_files ?? []) }}</td>
                                        <td>{{ implode(', ', $plan->learning_areas ?? []) ?: 'Not set' }}</td>
                                        <td class="text-end">
                                            <a class="btn btn-outline-primary btn-sm" href="{{ route('lesson-plans.show', $plan) }}">View</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="section-card h-100">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Planning links</h2>
                        <p class="section-subtitle mb-0">Quick access for the workflow described in the docs.</p>
                    </div>
                </div>
                <div class="list-group">
                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="{{ route('weekly-plans.index') }}">
                        Weekly plan
                        <span class="text-muted small">Export CSV/PDF</span>
                    </a>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="{{ route('photo-pdfs.index') }}">
                        Weekly child photo
                        <span class="text-muted small">PDF history</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
