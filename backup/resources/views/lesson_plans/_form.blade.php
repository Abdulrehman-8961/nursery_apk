@php
    $isEdit = isset($plan) && $plan;
    $selectedRoomIds = $selectedRoomIds ?? [];
@endphp

<div class="alert alert-secondary small">
    A lesson plan is composed of courses, each course has lessons that can be placed on the calendar. For instance, the Lesson plan 'Mathematics' has the courses 'Number Knowledge', 'Geometry' and 'Measurement'. The 'Geometry' course might have the lessons 'Recognize 2D Shapes', '3D shapes' and 'Shapes in nature'.
</div>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="row g-3 align-items-start">
            <div class="col-12 col-md-3">
                <label class="form-label">Name:</label>
            </div>
            <div class="col-12 col-md-9">
                <input type="text" name="name" class="form-control" value="{{ old('name', $plan->name ?? '') }}" required>
                @error('name')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-3">
                <label class="form-label">Description:</label>
            </div>
            <div class="col-12 col-md-9">
                <textarea name="description" class="form-control" rows="4">{{ old('description', $plan->description ?? '') }}</textarea>
                @error('description')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-3">
                <div class="form-check mt-1">
                    <input class="form-check-input" type="checkbox" id="frameworkToggle" checked>
                    <label class="form-check-label small" for="frameworkToggle">Link to Learning Framework:</label>
                </div>
            </div>
            <div class="col-12 col-md-7">
                <select name="learning_framework" class="form-select" data-framework-select>
                    <option value="">-- Select framework --</option>
                    @foreach ($frameworks as $framework)
                        <option value="{{ $framework }}" @selected(old('learning_framework', $plan->learning_framework ?? '') === $framework)>{{ $framework }}</option>
                    @endforeach
                </select>
                @error('learning_framework')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-md-2 text-end">
                <button type="submit" class="btn btn-primary">Save</button>
            </div>

            @if ($isEdit)
                <div class="col-12 col-md-3">
                    <label class="form-label">Locations:</label>
                </div>
                <div class="col-12 col-md-9">
                    @if (count($rooms) === 0)
                        <div class="text-muted small">No rooms available.</div>
                    @else
                        <div class="d-flex flex-wrap gap-3">
                            @foreach ($rooms as $room)
                                <label class="small text-primary">
                                    <input type="checkbox" name="room_ids[]" value="{{ $room->id }}" @checked(in_array((int) $room->id, $selectedRoomIds, true))>
                                    {{ $room->name }}
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div class="col-12 col-md-3">
                    <label class="form-label">Locations:</label>
                </div>
                <div class="col-12 col-md-9">
                    @if (count($rooms) === 0)
                        <div class="text-muted small">No rooms available.</div>
                    @else
                        <div class="d-flex flex-wrap gap-3">
                            @foreach ($rooms as $room)
                                <label class="small text-primary">
                                    <input type="checkbox" name="room_ids[]" value="{{ $room->id }}" @checked(in_array((int) $room->id, old('room_ids', []), true))>
                                    {{ $room->name }}
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
    <div class="col-12 col-lg-4">
        @if ($isEdit)
            <div class="d-flex justify-content-end">
                <a href="#" class="small text-decoration-none">Duplicate lesson plan</a>
            </div>
        @else
            <div class="d-flex justify-content-end">
                <a href="#" class="small text-decoration-none">Duplicate lesson plan</a>
            </div>
        @endif
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggle = document.getElementById('frameworkToggle');
        const select = document.querySelector('[data-framework-select]');
        if (toggle && select) {
            const sync = () => { select.disabled = !toggle.checked; };
            toggle.addEventListener('change', sync);
            sync();
        }
    });
</script>

