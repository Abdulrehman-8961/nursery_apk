@extends('layouts.app')

@section('page_heading', 'Edit Room')

@section('content')
<div class="container">
    <div class="page-hero">
        <div class="page-hero-main">
            <span class="hero-tag">Rooms</span>
            <h1 class="page-title">Edit room</h1>
            <p class="page-subtitle">Update details for {{ $room->name }}.</p>
        </div>
    </div>

    <div class="onboarding-shell card border-0">
        <div class="card-body p-4 p-lg-5">
            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            <div class="section-card">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Basic info</h2>
                        <p class="section-subtitle">Update the room details used on registers and reports.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('rooms.update', $room) }}">
                    @csrf
                    @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Name of room</label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $room->name) }}" required minlength="2" maxlength="60">
                            @error('name')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Add capacity</label>
                            <div class="input-group">
                                <input type="number" name="capacity" class="form-control @error('capacity') is-invalid @enderror" value="{{ old('capacity', $room->capacity) }}" min="1">
                                <span class="input-group-text">children</span>
                                @error('capacity')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Short description</label>
                            <input type="text" name="short_description" class="form-control @error('short_description') is-invalid @enderror" value="{{ old('short_description', $room->short_description) }}">
                            @error('short_description')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="col-12">
                            <input type="hidden" name="is_visible" value="0">
                            <label class="form-check"><input class="form-check-input" type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $room->is_visible))><span class="form-check-label">Visible across nursery records and selectors</span></label>
                            <div class="field-hint">Turn this off to hide the room everywhere without deleting its historical records.</div>
                        </div>
                    </div>
            </div>

            <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                <button class="btn btn-primary btn-lg" type="submit">Update room</button>
                <a class="btn btn-outline-secondary btn-lg" href="{{ route('rooms.create') }}">Back to rooms</a>
            </div>
                </form>
        </div>
    </div>
</div>
@endsection
