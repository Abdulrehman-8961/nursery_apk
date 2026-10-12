@php
    $item = $item ?? null;
@endphp

<div class="row g-3">
    <div class="col-12 col-md-8">
        <label class="form-label">Item</label>
        <input type="text" class="form-control" name="title" value="{{ old('title', $item->title ?? '') }}" required>
        @error('title')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label class="form-check d-flex align-items-center gap-2">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))>
            <span class="form-check-label">Active</span>
        </label>
        @error('is_active')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>
</div>
