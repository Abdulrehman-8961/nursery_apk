<div class="modal fade temp-modal" id="tempModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Temperature') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('temperatures.store') }}" enctype="multipart/form-data"
                    data-temperature-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-temperature-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="temperature_children[]"
                                        value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-temp-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-temp-time>8:09 PM</button>
                            <input type="date" name="temperature_date" class="message-picker" data-temp-date-input>
                            <input type="time" name="temperature_time" class="message-picker" data-temp-time-input>
                        </div>

                        <div class="temp-inputs mb-3">
                            <select class="form-select form-select-sm" data-temp-main></select>
                            <span class="temp-dot">.</span>
                            <select class="form-select form-select-sm" data-temp-decimal></select>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="temperature_unit"
                                    value="c">
                                <span class="form-check-label">C</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="temperature_unit"
                                    value="f" checked>
                                <span class="form-check-label">F</span>
                            </label>
                            <input type="hidden" name="temperature_value" data-temp-value>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" class="d-none" multiple accept="image/*,.heic,.heif"
                                    name="temperature_images[]" data-temp-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-temp-preview></div>
                            <div class="d-none" data-temp-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <input type="text" class="form-control form-control-sm" name="temperature_note"
                                value="Temperature: 95.0 F" data-temp-note>
                            <button type="button" class="btn btn-link p-0" data-temp-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-temp-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="temperature_note_extra" data-temp-note-extra></textarea>
                            </div>
                        </div>

                        <label class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="temperature_staff_only"
                                value="1">
                            <span class="form-check-label">{{ __('Only visible to Staff (private)') }}</span>
                        </label>
                        <div class="mt-2">
                            <label class="form-label">{{ __('Notes (private):') }}</label>
                            <textarea class="form-control form-control-sm" rows="3" name="temperature_private_notes"
                                data-temp-private-notes></textarea>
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

