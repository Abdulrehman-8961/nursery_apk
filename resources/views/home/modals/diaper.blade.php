<div class="modal fade diaper-modal" id="diaperModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Nappy') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('diapers.store') }}" enctype="multipart/form-data"
                    data-diaper-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-diaper-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="diaper_children[]" value="{{ $child->id }}">
                                    <span class="message-child-avatar">
                                        @if ($childPhoto)
                                            <img src="{{ $childPhoto }}" alt="{{ $child->name }}">
                                        @else
                                            {{ $childInitial }}
                                        @endif
                                    </span>
                                    <span class="message-child-name">{{ $child->name }}</span>
                                    @include('partials.child_medical_alert', ['child' => $child, 'compact' => true])
                                </label>
                            @empty
                                <div class="text-muted small">{{ __('No children available.') }}</div>
                            @endforelse
                        </div>

                        <div class="bottle-schedule">
                            <button type="button" class="btn btn-link p-0" data-diaper-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-diaper-time>5:51 PM</button>
                            <input type="date" name="diaper_date" class="message-picker" data-diaper-date-input>
                            <input type="time" name="diaper_time" class="message-picker" data-diaper-time-input>
                        </div>

                        <hr class="bottle-divider-line">

                        <div class="diaper-options">
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="diaper_type" value="bm"
                                    checked>
                                <span class="form-check-label">{{ __('BM') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="diaper_type" value="bm_wet">
                                <span class="form-check-label">{{ __('BM + Wet') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="diaper_type" value="wet">
                                <span class="form-check-label">{{ __('Wet') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="diaper_type" value="dry">
                                <span class="form-check-label">{{ __('Dry') }}</span>
                            </label>
                        </div>

                        <div class="diaper-checks">
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="open_air_accident">
                                <span class="form-check-label">{{ __('Open-Air Accident') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="diaper_cream">
                                <span class="form-check-label">{{ __('Nappy Cream') }}</span>
                            </label>
                            <label class="form-check" data-diaper-leak>
                                <input class="form-check-input" type="checkbox" name="diaper_leak">
                                <span class="form-check-label">{{ __('Nappy Leak') }}</span>
                            </label>
                        </div>

                        <div class="diaper-field" data-diaper-quantity>
                            <label class="form-label">{{ __('Quantity') }}</label>
                            <select class="form-select form-select-sm" name="diaper_quantity">
                                <option value="">{{ __('Select one...') }}</option>
                                <option value="small">{{ __('Small') }}</option>
                                <option value="medium">{{ __('Medium') }}</option>
                                <option value="large">{{ __('Large') }}</option>
                            </select>
                        </div>

                        <div class="diaper-field" data-diaper-stool-consistency>
                            <label class="form-label">{{ __('Stool Consistency') }}</label>
                            <select class="form-select form-select-sm" name="stool_consistency">
                                <option value="">{{ __('Select one...') }}</option>
                                <option value="soft">{{ __('Soft') }}</option>
                                <option value="firm">{{ __('Firm') }}</option>
                                <option value="loose">{{ __('Loose') }}</option>
                            </select>
                        </div>

                        <div class="diaper-field" data-diaper-stool-color>
                            <label class="form-label">{{ __('Stool Colour') }}</label>
                            <select class="form-select form-select-sm" name="stool_color">
                                <option value="">{{ __('Select one...') }}</option>
                                <option value="yellow">{{ __('Yellow') }}</option>
                                <option value="brown">{{ __('Brown') }}</option>
                                <option value="green">{{ __('Green') }}</option>
                            </select>
                        </div>

                        <hr class="bottle-divider-line">

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="diaper_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-diaper-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-diaper-preview></div>
                            <div class="d-none" data-diaper-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <input type="text" class="form-control form-control-sm" name="diaper_note"
                                value="<name> had a BM diaper" data-diaper-note>
                            <button type="button" class="btn btn-link p-0" data-diaper-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-diaper-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="diaper_note_extra" data-diaper-note-extra></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

