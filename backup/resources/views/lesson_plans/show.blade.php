@extends('layouts.app')

@section('page_heading', 'Lesson Plan')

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
                <div class="col-12">
                    <div class="small text-muted">Description</div>
                    <div class="mt-1">{{ $plan->description ?: '—' }}</div>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <a href="{{ route('lesson-plans.edit', $plan) }}" class="btn btn-primary btn-sm">Edit</a>
                <form action="{{ route('lesson-plans.destroy', $plan) }}" method="POST" onsubmit="return confirm('Delete this lesson plan?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

