<div class="modal fade head-size-modal" id="headSizeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Head Size') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('head-sizes.store') }}" enctype="multipart/form-data"
                    data-head-size-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-head-size-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="head_size_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-head-size-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-head-size-time>4:11 PM</button>
                            <input type="date" name="head_size_date" class="message-picker"
                                data-head-size-date-input>
                            <input type="time" name="head_size_time" class="message-picker"
                                data-head-size-time-input>
                        </div>

                        <div class="bottle-reaction">
                            <div class="d-flex flex-wrap gap-3 align-items-center">
                                <label class="form-check">
                                    <input class="form-check-input" type="radio" name="head_size_unit"
                                        value="inch" data-head-size-unit checked>
                                    <span class="form-check-label">{{ __('inch') }}</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input" type="radio" name="head_size_unit"
                                        value="cm" data-head-size-unit>
                                    <span class="form-check-label">{{ __('cm') }}</span>
                                </label>
                            </div>
                        </div>

                        <div class="bottle-quantity d-flex align-items-center gap-2 flex-wrap">
                            <select class="form-select form-select-sm w-auto" data-head-size-main></select>
                            <span class="small text-muted" data-head-size-main-label>{{ __('inch') }}</span>
                            <select class="form-select form-select-sm w-auto" data-head-size-mid></select>
                            <select class="form-select form-select-sm w-auto" data-head-size-decimal></select>
                            <span class="small text-muted" data-head-size-decimal-label>{{ __('inch') }}</span>
                            <input type="hidden" name="head_size_value" data-head-size-value>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="head_size_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-head-size-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-head-size-preview></div>
                            <div class="d-none" data-head-size-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <input type="text" class="form-control form-control-sm" name="head_size_note"
                                    data-head-size-note readonly>
                                <button type="button" class="btn btn-link p-0" data-head-size-edit>{{ __('Edit') }}</button>
                            </div>
                            <button type="button" class="btn btn-link p-0" data-head-size-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-head-size-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="head_size_note_extra"
                                    data-head-size-note-extra></textarea>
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

