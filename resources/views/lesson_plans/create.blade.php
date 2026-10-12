@extends('layouts.app')

@section('page_heading', 'Create Curriculum Folder')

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
                    <h2 class="section-title mb-0">Create Curriculum Folder</h2>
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

            <form method="POST" action="{{ route('lesson-plans.store') }}" enctype="multipart/form-data">
                @csrf
                @include('lesson_plans._form', ['plan' => null, 'rooms' => $rooms, 'frameworks' => $frameworks, 'learningAreas' => $learningAreas, 'selectedRoomIds' => []])
            </form>
    </div>
</div>
@endsection
