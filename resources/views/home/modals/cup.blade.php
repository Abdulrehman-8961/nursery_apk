<div class="modal fade cup-modal" id="cupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Cup') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('cups.store') }}" enctype="multipart/form-data" data-cup-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-cup-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="cup_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-cup-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-cup-start>7:46 PM</button>
                            <span>| Until:</span>
                            <button type="button" class="btn btn-link p-0" data-cup-end>7:46 PM</button>
                            <span>| Duration:</span>
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                value="0" data-cup-hours>h
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                max="59" value="0" data-cup-minutes>m
                            <input type="date" name="cup_date" class="message-picker" data-cup-date-input>
                            <input type="time" name="cup_start_time" class="message-picker" data-cup-start-input>
                            <input type="time" name="cup_end_time" class="message-picker" data-cup-end-input>
                            <input type="hidden" name="cup_duration_hours" data-cup-hours-input>
                            <input type="hidden" name="cup_duration_minutes" data-cup-minutes-input>
                        </div>

                        <div class="cup-options">
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="cup_type" value="milk"
                                    checked>
                                <span class="form-check-label">{{ __('Milk') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="cup_type" value="water">
                                <span class="form-check-label">{{ __('Water') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="cup_type" value="juice">
                                <span class="form-check-label">{{ __('Juice') }}</span>
                            </label>
                        </div>

                        <div class="bottle-quantity">
                            <label class="form-label">{{ __('Quantity') }}</label>
                            <div class="bottle-quantity-input" style="max-width: 100%;">
                                <input type="number" class="form-control form-control-sm" name="cup_quantity"
                                    value="10" min="0" data-cup-quantity>
                                <select class="form-select form-select-sm" name="cup_unit" data-cup-unit>
                                    <option value="oz">{{ __('oz') }}</option>
                                    <option value="ml">{{ __('ml') }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="bottle-reaction">
                            <label class="form-label">{{ __('Reaction') }}</label>
                            <div class="bottle-reaction-list">
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="cup_reaction" value="happy">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-happy.svg') }}" alt="Happy">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="cup_reaction" value="smile">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-smile.svg') }}" alt="Smile">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="cup_reaction" value="okay">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-neutral.svg') }}"
                                            alt="Okay">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="cup_reaction" value="sad">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-sad.svg') }}" alt="Sad">
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="cup_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-cup-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-cup-preview></div>
                            <div class="d-none" data-cup-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <input type="text" class="form-control form-control-sm" name="cup_note"
                                value="<name> drank 10 oz of milk" data-cup-note>
                            <button type="button" class="btn btn-link p-0" data-cup-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-cup-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="cup_note_extra" data-cup-note-extra></textarea>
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

