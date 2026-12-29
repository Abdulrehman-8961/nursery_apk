<div class="modal fade height-modal" id="heightModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Height') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('heights.store') }}" enctype="multipart/form-data"
                    data-height-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-height-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="height_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-height-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-height-time>3:25 PM</button>
                            <input type="date" name="height_date" class="message-picker" data-height-date-input>
                            <input type="time" name="height_time" class="message-picker" data-height-time-input>
                        </div>

                        <div class="bottle-reaction">
                            <div class="d-flex flex-wrap gap-3 align-items-center">
                                <label class="form-check">
                                    <input class="form-check-input" type="radio" name="height_unit" value="ft/in"
                                        data-height-unit checked>
                                    <span class="form-check-label">{{ __('ft/in') }}</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input" type="radio" name="height_unit" value="inch"
                                        data-height-unit>
                                    <span class="form-check-label">{{ __('inch') }}</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input" type="radio" name="height_unit" value="cm"
                                        data-height-unit>
                                    <span class="form-check-label">{{ __('cm') }}</span>
                                </label>
                            </div>
                        </div>

                        <div class="bottle-quantity d-flex align-items-center gap-2 flex-wrap">
                            <select class="form-select form-select-sm w-auto" data-height-main></select>
                            <span class="small text-muted" data-height-main-label>{{ __('ft') }}</span>
                            <select class="form-select form-select-sm w-auto" data-height-mid></select>
                            <span class="small text-muted" data-height-mid-label>{{ __('in') }}</span>
                            <select class="form-select form-select-sm w-auto" data-height-decimal></select>
                            <span class="small text-muted" data-height-decimal-label>{{ __('inch') }}</span>
                            <input type="hidden" name="height_value" data-height-value>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="height_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-height-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-height-preview></div>
                            <div class="d-none" data-height-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <input type="text" class="form-control form-control-sm" name="height_note"
                                    data-height-note readonly>
                                <button type="button" class="btn btn-link p-0" data-height-edit>{{ __('Edit') }}</button>
                            </div>
                            <button type="button" class="btn btn-link p-0" data-height-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-height-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="height_note_extra" data-height-note-extra></textarea>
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

