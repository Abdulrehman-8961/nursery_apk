<div class="modal fade pumping-modal" id="pumpingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Pumping') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('pumpings.store') }}" enctype="multipart/form-data"
                    data-pumping-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-pumping-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children" data-pumping-children>
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="pumping_children[]" value="{{ $child->id }}">
                                    <span class="message-child-avatar">
                                        @if ($childPhoto)
                                            <img src="{{ $childPhoto }}" alt="{{ $child->name }}">
                                        @else
                                            {{ $childInitial }}
                                        @endif
                                    </span>
                                    <span class="message-child-name">{{ $child->name }}</span>
                                </label>
                            @empty
                                <div class="text-muted small">{{ __('No children available.') }}</div>
                            @endforelse
                        </div>

                        <hr class="teething-divider">

                        <div class="bottle-schedule">
                            <button type="button" class="btn btn-link p-0" data-pumping-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-pumping-time>7:12 PM</button>
                            <span class="ms-2"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
                            <span>| Duration:</span>
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                value="0" data-pumping-hours>h
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                max="59" value="0" data-pumping-minutes>m
                            <input type="date" name="pumping_date" class="message-picker" data-pumping-date-input>
                            <input type="time" name="pumping_time" class="message-picker" data-pumping-time-input>
                            <input type="hidden" name="pumping_duration_hours" data-pumping-hours-input>
                            <input type="hidden" name="pumping_duration_minutes" data-pumping-minutes-input>
                        </div>

                        <hr class="teething-divider">

                        <div class="mb-2">
                            <label class="form-label">{{ __('Bottle Label') }}</label>
                            <input type="text" class="form-control form-control-sm" name="pumping_bottle_label"
                                data-pumping-bottle-label>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">{{ __('Volume') }}</label>
                            <div class="d-flex align-items-center gap-2" style="max-width: 240px;">
                                <select class="form-select form-select-sm" name="pumping_volume" data-pumping-volume
                                    style="max-width: 120px;">
                                    @php
                                        $volumeOptions = array_merge(
                                            [10, 9, 8, 7, 6, 5, 4.5, 4, 3.5, 3, 2.5, 2, 1.5, 1, 0.5],
                                            [],
                                        );
                                    @endphp
                                    @foreach ($volumeOptions as $opt)
                                        <option value="{{ $opt }}"
                                            {{ (string) $opt === '10' ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                                <span class="small text-muted">{{ __('oz') }}</span>
                                <input type="hidden" name="pumping_unit" value="oz" data-pumping-unit>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">{{ __('Side') }}</label>
                            <div class="d-flex flex-wrap gap-4">
                                <label class="form-check d-flex align-items-center gap-2 mb-0">
                                    <input class="form-check-input" type="radio" name="pumping_side"
                                        value="left">
                                    <span class="form-check-label">{{ __('Left') }}</span>
                                </label>
                                <label class="form-check d-flex align-items-center gap-2 mb-0">
                                    <input class="form-check-input" type="radio" name="pumping_side"
                                        value="both" checked>
                                    <span class="form-check-label">{{ __('Both') }}</span>
                                </label>
                                <label class="form-check d-flex align-items-center gap-2 mb-0">
                                    <input class="form-check-input" type="radio" name="pumping_side"
                                        value="right">
                                    <span class="form-check-label">{{ __('Right') }}</span>
                                </label>
                            </div>
                        </div>

                        <hr class="teething-divider">

                        <div class="teething-upload">
                            <label class="teething-upload-box">
                                <input type="file" class="d-none" multiple accept="image/*,.heic,.heif"
                                    name="pumping_images[]" data-pumping-images>
                                <span class="teething-upload-plus">+</span>
                                <span class="teething-upload-label">{{ __('Add Photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-pumping-preview></div>
                            <div class="d-none" data-pumping-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <div class="d-flex align-items-center gap-2">
                                <input type="text" class="form-control form-control-sm" name="pumping_note"
                                    data-pumping-note readonly>
                                <button type="button" class="btn btn-link p-0 small"
                                    data-pumping-edit-note>{{ __('Edit') }}</button>
                            </div>
                            <button type="button" class="btn btn-link p-0" data-pumping-add-note>{{ __('Add Note') }}</button>
                            <div class="teething-note-textarea d-none" data-pumping-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="pumping_note_extra" data-pumping-note-extra></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

