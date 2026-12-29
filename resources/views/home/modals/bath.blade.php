<div class="modal fade bath-modal" id="bathModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Bath') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('baths.store') }}" enctype="multipart/form-data"
                    data-bath-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-bath-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children" data-bath-children>
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="bath_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-bath-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-bath-time>7:26 PM</button>
                            <span class="ms-2"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
                            <span>| Duration:</span>
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                value="0" data-bath-hours>h
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                max="59" value="0" data-bath-minutes>m
                            <input type="date" name="bath_date" class="message-picker" data-bath-date-input>
                            <input type="time" name="bath_time" class="message-picker" data-bath-time-input>
                            <input type="hidden" name="bath_duration_hours" data-bath-hours-input>
                            <input type="hidden" name="bath_duration_minutes" data-bath-minutes-input>
                        </div>

                        <hr class="teething-divider">

                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-check d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="checkbox" name="bath_items[]"
                                        value="hair_wash" data-bath-item>
                                    <span class="form-check-label">{{ __('Hair wash') }}</span>
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="form-check d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="checkbox" name="bath_items[]"
                                        value="ear_cleaning" data-bath-item>
                                    <span class="form-check-label">{{ __('Ear cleaning') }}</span>
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="form-check d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="checkbox" name="bath_items[]"
                                        value="cut_nails" data-bath-item>
                                    <span class="form-check-label">{{ __('Cut nails') }}</span>
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="form-check d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="checkbox" name="bath_items[]"
                                        value="tooth_brushing" data-bath-item>
                                    <span class="form-check-label">{{ __('Tooth brushing') }}</span>
                                </label>
                            </div>
                        </div>

                        <hr class="teething-divider">

                        <div class="bottle-reaction">
                            <label class="form-label">{{ __('Reaction') }}</label>
                            <div class="bottle-reaction-list">
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="bath_reaction" value="happy" checked>
                                    <span class="bottle-reaction-icon">😊</span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="bath_reaction" value="smile">
                                    <span class="bottle-reaction-icon">🙂</span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="bath_reaction" value="neutral">
                                    <span class="bottle-reaction-icon">😐</span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="bath_reaction" value="sad">
                                    <span class="bottle-reaction-icon">☹️</span>
                                </label>
                            </div>
                        </div>

                        <hr class="teething-divider">

                        <div class="teething-upload">
                            <label class="teething-upload-box">
                                <input type="file" class="d-none" multiple accept="image/*,.heic,.heif"
                                    name="bath_images[]" data-bath-images>
                                <span class="teething-upload-plus">+</span>
                                <span class="teething-upload-label">{{ __('Add Photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-bath-preview></div>
                            <div class="d-none" data-bath-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <input type="text" class="form-control form-control-sm" name="bath_note" data-bath-note
                                readonly>
                            <button type="button" class="btn btn-link p-0" data-bath-add-note>{{ __('Add Note') }}</button>
                            <div class="teething-note-textarea d-none" data-bath-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="bath_note_extra" data-bath-note-extra></textarea>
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

