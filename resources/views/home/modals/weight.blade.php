<div class="modal fade weight-modal" id="weightModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Weight') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('weights.store') }}" enctype="multipart/form-data"
                    data-weight-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-weight-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="weight_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-weight-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-weight-time>3:39 PM</button>
                            <input type="date" name="weight_date" class="message-picker" data-weight-date-input>
                            <input type="time" name="weight_time" class="message-picker" data-weight-time-input>
                        </div>

                        <div class="bottle-reaction">
                            <div class="d-flex flex-wrap gap-3 align-items-center">
                                <label class="form-check">
                                    <input class="form-check-input" type="radio" name="weight_unit" value="lbs"
                                        data-weight-unit checked>
                                    <span class="form-check-label">{{ __('lbs') }}</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input" type="radio" name="weight_unit" value="lbs/oz"
                                        data-weight-unit>
                                    <span class="form-check-label">{{ __('lbs/oz') }}</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input" type="radio" name="weight_unit" value="kg"
                                        data-weight-unit>
                                    <span class="form-check-label">{{ __('kg') }}</span>
                                </label>
                            </div>
                        </div>

                        <div class="bottle-quantity d-flex align-items-center gap-2 flex-wrap">
                            <select class="form-select form-select-sm w-auto" data-weight-main></select>
                            <span class="small text-muted" data-weight-main-label>{{ __('lbs') }}</span>
                            <select class="form-select form-select-sm w-auto" data-weight-mid></select>
                            <span class="small text-muted" data-weight-mid-label>{{ __('oz') }}</span>
                            <select class="form-select form-select-sm w-auto" data-weight-decimal></select>
                            <span class="small text-muted" data-weight-decimal-label>{{ __('lbs') }}</span>
                            <input type="hidden" name="weight_value" data-weight-value>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="weight_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-weight-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-weight-preview></div>
                            <div class="d-none" data-weight-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <input type="text" class="form-control form-control-sm" name="weight_note"
                                    data-weight-note readonly>
                                <button type="button" class="btn btn-link p-0" data-weight-edit>{{ __('Edit') }}</button>
                            </div>
                            <button type="button" class="btn btn-link p-0" data-weight-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-weight-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="weight_note_extra" data-weight-note-extra></textarea>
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

