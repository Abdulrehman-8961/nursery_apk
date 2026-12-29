<div class="modal fade nursing-modal" id="nursingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Nursing') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('nursings.store') }}" enctype="multipart/form-data"
                    data-nursing-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-nursing-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children" data-nursing-children>
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="nursing_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-nursing-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-nursing-time>6:54 PM</button>
                            <span class="ms-2"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
                            <span>| Duration:</span>
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                value="0" data-nursing-hours>h
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                max="59" value="0" data-nursing-minutes>m
                            <input type="date" name="nursing_date" class="message-picker" data-nursing-date-input>
                            <input type="time" name="nursing_time" class="message-picker" data-nursing-time-input>
                            <input type="hidden" name="nursing_duration_hours" data-nursing-hours-input>
                            <input type="hidden" name="nursing_duration_minutes" data-nursing-minutes-input>
                        </div>

                        <hr class="teething-divider">

                        <div class="row g-3 align-items-end">
                            <div class="col-12">
                                <div class="row g-2 align-items-center">
                                    <div class="col-6">
                                        <label class="form-label mb-1">{{ __('Left:') }}</label>
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="number" class="form-control form-control-sm"
                                                name="nursing_left_minutes" min="0" value="0"
                                                data-nursing-left>
                                            <span class="small text-muted">m</span>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label mb-1 d-block">&nbsp;</label>
                                        <label class="form-check d-flex align-items-center gap-2 mb-0">
                                            <input class="form-check-input" type="radio" name="nursing_last_side"
                                                value="left">
                                            <span class="form-check-label">{{ __('Last Side') }}</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="row g-2 align-items-center">
                                    <div class="col-6">
                                        <label class="form-label mb-1">{{ __('Right:') }}</label>
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="number" class="form-control form-control-sm"
                                                name="nursing_right_minutes" min="0" value="0"
                                                data-nursing-right>
                                            <span class="small text-muted">m</span>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label mb-1 d-block">&nbsp;</label>
                                        <label class="form-check d-flex align-items-center gap-2 mb-0">
                                            <input class="form-check-input" type="radio" name="nursing_last_side"
                                                value="right">
                                            <span class="form-check-label">{{ __('Last Side') }}</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="teething-divider">

                        <div class="bottle-reaction">
                            <label class="form-label">{{ __('Reaction') }}</label>
                            <div class="bottle-reaction-list">
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="nursing_reaction" value="happy" checked>
                                    <span class="bottle-reaction-icon">😊</span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="nursing_reaction" value="smile">
                                    <span class="bottle-reaction-icon">🙂</span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="nursing_reaction" value="neutral">
                                    <span class="bottle-reaction-icon">😐</span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="nursing_reaction" value="sad">
                                    <span class="bottle-reaction-icon">☹️</span>
                                </label>
                            </div>
                        </div>

                        <hr class="teething-divider">

                        <div class="teething-upload">
                            <label class="teething-upload-box">
                                <input type="file" class="d-none" multiple accept="image/*,.heic,.heif"
                                    name="nursing_images[]" data-nursing-images>
                                <span class="teething-upload-plus">+</span>
                                <span class="teething-upload-label">{{ __('Add Photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-nursing-preview></div>
                            <div class="d-none" data-nursing-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <input type="text" class="form-control form-control-sm" name="nursing_note"
                                data-nursing-note readonly>
                            <button type="button" class="btn btn-link p-0" data-nursing-add-note>{{ __('Add Note') }}</button>
                            <div class="teething-note-textarea d-none" data-nursing-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="nursing_note_extra" data-nursing-note-extra></textarea>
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

