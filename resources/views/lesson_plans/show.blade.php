@extends('layouts.app')

@section('page_heading', 'Curriculum Folder')

@section('content')
<div class="container">
        <div class="section-card">
            <div class="section-header">
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('lesson-plans.index') }}" class="btn btn-link btn-sm text-decoration-none">
                        <i class="fa-solid fa-chevron-left"></i> Back
                    </a>
                </div>
                <div class="flex-grow-1 text-center">
                    <h2 class="section-title mb-0">{{ $plan->name }}</h2>
                </div>
                <div style="min-width: 90px;"></div>
            </div>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="small text-muted">Learning Framework</div>
                    <div class="fw-semibold">{{ $plan->learning_framework ?: '—' }}</div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="small text-muted">Location</div>
                    <div class="fw-semibold">
                        @php $rooms = $plan->rooms->pluck('name')->filter()->values(); @endphp
                        {{ $rooms->isNotEmpty() ? $rooms->join(', ') : '—' }}
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="small text-muted">7 Areas</div>
                    <div class="fw-semibold">{{ implode(', ', $plan->learning_areas ?? []) ?: '—' }}</div>
                </div>
                <div class="col-12">
                    <div class="small text-muted">Description</div>
                    <div class="mt-1">{{ $plan->description ?: '—' }}</div>
                </div>
                <div class="col-12">
                    <div class="small text-muted">Uploaded files</div>
                    @if (!empty($plan->uploaded_files))
                        <div class="list-group mt-1">
                            @foreach ($plan->uploaded_files as $index => $file)
                                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                                    href="{{ route('lesson-plans.attachments.download', ['lessonPlan' => $plan->id, 'index' => $index]) }}">
                                    <span>{{ $file['original_name'] ?? basename($file['path'] ?? '') }}</span>
                                    <span class="text-muted small">Download</span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="mt-1">—</div>
                    @endif
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <a href="{{ route('lesson-plans.edit', $plan) }}" class="btn btn-primary btn-sm">Edit</a>
                <form action="{{ route('lesson-plans.destroy', $plan) }}" method="POST" onsubmit="return confirm('Delete this curriculum folder?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                </form>
            </div>
    </div>
</div>
@endsection
