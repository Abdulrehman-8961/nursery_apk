<div class="modal fade potty-modal" id="pottyModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Potty') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('potties.store') }}" enctype="multipart/form-data"
                    data-potty-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-potty-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="potty_children[]" value="{{ $child->id }}">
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

                        <div class="bottle-schedule">
                            <button type="button" class="btn btn-link p-0" data-potty-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-potty-start>7:18 PM</button>
                            <span>| Until:</span>
                            <button type="button" class="btn btn-link p-0" data-potty-end>7:18 PM</button>
                            <span>| Duration:</span>
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                value="0" data-potty-hours>h
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                max="59" value="0" data-potty-minutes>m
                            <input type="date" name="potty_date" class="message-picker" data-potty-date-input>
                            <input type="time" name="potty_start_time" class="message-picker"
                                data-potty-start-input>
                            <input type="time" name="potty_end_time" class="message-picker" data-potty-end-input>
                            <input type="hidden" name="potty_duration_hours" data-potty-hours-input>
                            <input type="hidden" name="potty_duration_minutes" data-potty-minutes-input>
                        </div>

                        <div class="potty-options">
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="potty_poo" value="1">
                                <span class="form-check-label">{{ __('Poo') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="potty_pee" value="1">
                                <span class="form-check-label">{{ __('Pee') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="potty_empty" value="1">
                                <span class="form-check-label">{{ __('Empty') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="potty_accident"
                                    value="1">
                                <span class="form-check-label">{{ __('Accident') }}</span>
                            </label>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="potty_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-potty-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-potty-preview></div>
                            <div class="d-none" data-potty-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <input type="text" class="form-control form-control-sm" name="potty_note"
                                value="<name>: Potty" data-potty-note>
                            <button type="button" class="btn btn-link p-0" data-potty-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-potty-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="potty_note_extra" data-potty-note-extra></textarea>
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

