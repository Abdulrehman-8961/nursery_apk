@extends('layouts.app')

@section('page_heading', 'Create Lesson Plan')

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
                    <h2 class="section-title mb-0">Create Lesson Plan</h2>
                </div>
                <div style="min-width: 90px;"></div>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('lesson-plans.store') }}">
                @csrf
                @include('lesson_plans._form', ['plan' => null, 'rooms' => $rooms, 'frameworks' => $frameworks, 'selectedRoomIds' => []])
            </form>
        </div>
    </div>
</div>
@endsection

