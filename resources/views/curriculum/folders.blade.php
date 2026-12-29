@extends('layouts.app')

@section('page_heading', 'Curriculum Folders')

@section('content')
<div class="container">
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">Curriculum Folders</h2>
                <p class="section-subtitle mb-0">Folder and subfolder structure for curriculum planning at {{ $nursery->name }}.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                <a class="btn btn-primary btn-sm" href="{{ route('lesson-plans.create') }}">Add Folder</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('curriculum.areas') }}">7 Areas</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('curriculum.areas') }}">7 Areas of Learning</a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Folders</div>
                    <div class="h4 mb-0">{{ $stats['folders'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Subfolders</div>
                    <div class="h4 mb-0">{{ $stats['subfolders'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Uploaded files</div>
                    <div class="h4 mb-0">{{ $stats['files'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Room links</div>
                    <div class="h4 mb-0">{{ $stats['room_links'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Folder list</h2>
                <p class="section-subtitle mb-0">Open a folder to manage its courses/subfolders.</p>
            </div>
            <a class="btn btn-outline-primary btn-sm" href="{{ route('lesson-plans.index') }}">Manage Folders</a>
        </div>

        @if ($folders->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No curriculum folders yet.</p>
                <span class="text-muted small">Create a curriculum folder to start organising curriculum evidence.</span>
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
                            <th>Framework</th>
                            <th class="text-end">Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($folders as $folder)
                            <tr>
                                <td class="fw-semibold">{{ $folder->name }}</td>
                                <td>{{ $folder->rooms->pluck('name')->join(', ') ?: 'All rooms' }}</td>
                                <td>{{ $folder->courses->count() }}</td>
                                <td>{{ count($folder->uploaded_files ?? []) }}</td>
                                <td>{{ implode(', ', $folder->learning_areas ?? []) ?: 'Not set' }}</td>
                                <td>{{ $folder->learning_framework ?: 'Not set' }}</td>
                                <td class="text-end">
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('lesson-plans.show', $folder) }}">View</a>
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('lesson-plans.edit', $folder) }}">Edit</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
