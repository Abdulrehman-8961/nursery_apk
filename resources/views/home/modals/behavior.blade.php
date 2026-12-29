<div class="modal fade behavior-modal" id="behaviorModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Behaviour') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('behaviors.store') }}" enctype="multipart/form-data"
                    data-behavior-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-behavior-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children" data-behavior-children>
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="behavior_children[]" value="{{ $child->id }}">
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

                        <div class="bottle-schedule behavior-schedule">
                            <button type="button" class="btn btn-link p-0" data-behavior-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-behavior-time>8:55 PM</button>
                            <span class="ms-2"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
                            <label class="ms-auto d-flex align-items-center gap-2 small">
                                <input type="checkbox" name="behavior_all_day" value="1" data-behavior-all-day>
                                <span>{{ __('All day') }}</span>
                            </label>
                            <input type="date" name="behavior_date" class="message-picker"
                                data-behavior-date-input>
                            <input type="time" name="behavior_time" class="message-picker"
                                data-behavior-time-input>
                        </div>

                        <div class="behavior-grid" data-behavior-options>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="behavior_type" value="uh_oh"
                                    checked>
                                <span class="behavior-color behavior-color-uh-oh"></span>
                                <span class="form-check-label">{{ __('Uh-oh!') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="behavior_type" value="warning">
                                <span class="behavior-color behavior-color-warning"></span>
                                <span class="form-check-label">{{ __('Warning') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="behavior_type" value="good">
                                <span class="behavior-color behavior-color-good"></span>
                                <span class="form-check-label">{{ __('Good') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="behavior_type"
                                    value="excellent">
                                <span class="behavior-color behavior-color-excellent"></span>
                                <span class="form-check-label">{{ __('Excellent') }}</span>
                            </label>
                        </div>


                        <hr class="teething-divider">

                        <div class="teething-upload">
                            <label class="teething-upload-box">
                                <input type="file" class="d-none" multiple accept="image/*,.heic,.heif"
                                    name="behavior_images[]" data-behavior-images>
                                <span class="teething-upload-plus">+</span>
                                <span class="teething-upload-label">{{ __('Add Photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-behavior-preview></div>
                            <div class="d-none" data-behavior-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <input type="text" class="form-control form-control-sm" name="behavior_note"
                                data-behavior-note>
                            <button type="button" class="btn btn-link p-0" data-behavior-add-note>{{ __('Add Note') }}</button>
                            <div class="teething-note-textarea d-none" data-behavior-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="behavior_note_extra" data-behavior-note-extra></textarea>
                            </div>
                        </div>

                        <div class="mt-2">
                            <label class="form-check d-flex align-items-center gap-2">
                                <input class="form-check-input" type="checkbox" name="behavior_staff_only"
                                    value="1" data-behavior-staff-only>
                                <span class="form-check-label">{{ __('Only visible to Staff (private)') }}</span>
                            </label>
                        </div>

                        <div class="mt-2">
                            <label class="form-label">{{ __('Notes (private):') }}</label>
                            <textarea class="form-control form-control-sm" rows="4" name="behavior_private_notes"
                                data-behavior-private-notes></textarea>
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

