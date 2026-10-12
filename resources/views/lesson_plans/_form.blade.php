@php
    $isEdit = isset($plan) && $plan;
    $selectedRoomIds = $selectedRoomIds ?? [];
    $selectedLearningAreas = collect(old('learning_areas', $plan->learning_areas ?? []));
    $uploadedFiles = collect($plan->uploaded_files ?? []);
    $currentFramework = old('learning_framework', $plan->learning_framework ?? '');
@endphp

<div class="alert alert-secondary small">
    Curriculum folders can be used as standalone uploaded curriculum records or linked to a learning framework. Subfolders help organise courses, topics, or evidence inside each folder.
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
                    <input class="form-check-input" type="checkbox" id="frameworkToggle" @checked($currentFramework !== '')>
                    <label class="form-check-label small" for="frameworkToggle">Link to Learning Framework:</label>
                </div>
            </div>
            <div class="col-12 col-md-7">
                <select name="learning_framework" class="form-select" data-framework-select>
                    <option value="">-- Select framework --</option>
                    @foreach ($frameworks as $framework)
                        <option value="{{ $framework }}" @selected($currentFramework === $framework)>{{ $framework }}</option>
                    @endforeach
                </select>
                @error('learning_framework')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-md-2 text-end">
                <button type="submit" class="btn btn-primary">Save</button>
            </div>

            <div class="col-12 col-md-3">
                <label class="form-label">7 areas:</label>
            </div>
            <div class="col-12 col-md-9">
                <select name="learning_areas[]" class="form-select js-lesson-area-select" multiple>
                    @foreach ($learningAreas as $area)
                        <option value="{{ $area }}" @selected($selectedLearningAreas->contains($area))>{{ $area }}</option>
                    @endforeach
                </select>
                @error('learning_areas')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-3">
                <label class="form-label">Upload files:</label>
            </div>
            <div class="col-12 col-md-9">
                <input type="file" name="curriculum_files[]" class="form-control" multiple accept="image/*,.heic,.heif,application/pdf,.doc,.docx,.xls,.xlsx">
                <div class="field-hint">Upload PDFs, images, Word or spreadsheet files. Files are downloadable from this folder.</div>
                @if ($uploadedFiles->isNotEmpty() && $isEdit)
                    <div class="list-group mt-2">
                        @foreach ($uploadedFiles as $index => $file)
                            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                                href="{{ route('lesson-plans.attachments.download', ['lessonPlan' => $plan->id, 'index' => $index]) }}">
                                <span>{{ $file['original_name'] ?? basename($file['path'] ?? '') }}</span>
                                <span class="text-muted small">Download</span>
                            </a>
                        @endforeach
                    </div>
                @endif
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
                <a href="#" class="small text-decoration-none">Duplicate folder</a>
            </div>
        @else
            <div class="d-flex justify-content-end">
                <a href="#" class="small text-decoration-none">Duplicate folder</a>
            </div>
        @endif
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggle = document.getElementById('frameworkToggle');
        const select = document.querySelector('[data-framework-select]');
        if (toggle && select) {
            const sync = () => {
                select.disabled = !toggle.checked;
                if (!toggle.checked) {
                    select.value = '';
                }
            };
            toggle.addEventListener('change', sync);
            sync();
        }
        if (window.jQuery && jQuery.fn.select2) {
            jQuery('.js-lesson-area-select').select2({
                width: '100%',
                placeholder: 'Select areas',
            });
        }
    });
</script>
