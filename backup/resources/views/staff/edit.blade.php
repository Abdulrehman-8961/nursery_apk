@extends('layouts.app')

@section('page_heading', 'Edit Staff')

@section('content')
@php
    $selectedRooms = collect(old('rooms', $staff->rooms->pluck('id')->all()));
@endphp
<div class="container py-4">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Staff</span>
            <h1 class="display-6 fw-bold mb-2">Edit staff member</h1>
            <p class="text-muted mb-0">Update staff details and room assignments.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary btn-lg" href="{{ route('staff.index') }}">Back to staff</a>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Staff details</h2>
                <p class="section-subtitle">Keep room assignments up to date.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('staff.update', $staff) }}">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Full name</label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $staff->name) }}" required>
                    @error('name')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" value="{{ $staff->email }}" readonly>
                </div>
                <div class="col-12">
                    <label class="form-label">Rooms</label>
                    <select name="rooms[]" class="form-select room-select @error('rooms') is-invalid @enderror" multiple>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" @selected($selectedRooms->contains($room->id))>{{ $room->name }}</option>
                        @endforeach
                    </select>
                    <div class="field-hint">Select the rooms this staff member can access.</div>
                    @error('rooms')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-lg">Save changes</button>
                <a class="btn btn-outline-secondary btn-lg" href="{{ route('staff.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.jQuery && jQuery.fn.select2) {
            const $roomSelect = jQuery('.room-select');
            if ($roomSelect.length) {
                $roomSelect.select2({
                    width: '100%',
                    placeholder: 'Select rooms',
                });
            }
        }
    });
</script>
@endsection
