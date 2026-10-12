@extends('layouts.app')

@section('page_heading', 'Nursery Disabled')

@section('content')
    <div class="container py-4">
        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Access paused</h2>
                    <p class="section-subtitle mb-0">This nursery has been temporarily disabled by Super Admin.</p>
                </div>
            </div>

            @if ($errors->any())
                <div class="alert alert-warning mb-0">
                    {{ $errors->first() }}
                </div>
            @else
                <div class="alert alert-warning mb-0">
                    This nursery is temporarily disabled.
                </div>
            @endif
        </div>
    </div>
@endsection

