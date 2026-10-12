@extends('layouts.app')

@section('page_heading', 'Edit Risk Item')

@section('content')
<div class="row g-3">
    <div class="col-12 col-lg-3">
        @include('partials.settings_sidebar')
    </div>
    <div class="col-12 col-lg-9">
        <div class="section-card">
            <div class="section-header">
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('risk-assessment-items.index') }}" class="btn btn-link btn-sm text-decoration-none">
                        <i class="fa-solid fa-chevron-left"></i> Back
                    </a>
                </div>
                <div class="flex-grow-1 text-center">
                    <h2 class="section-title mb-0">Edit Item</h2>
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

            <form method="POST" action="{{ route('risk-assessment-items.update', $item) }}">
                @csrf
                @method('PUT')
                @include('risk_assessment_items._form', ['item' => $item])
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('risk-assessment-items.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

