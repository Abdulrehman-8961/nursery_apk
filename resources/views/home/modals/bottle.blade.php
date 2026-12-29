<div class="modal fade bottle-modal" id="bottleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Bottle') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('bottles.store') }}" enctype="multipart/form-data"
                    data-bottle-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-bottle-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="bottle_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-bottle-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-bottle-time>7:28 PM</button>
                            <span class="bottle-divider">|</span>
                            <span>{{ __('Duration:') }}</span>
                            <div class="bottle-duration">
                                <select class="form-select form-select-sm" name="duration_hours" data-bottle-hours>
                                    @for ($h = 0; $h <= 23; $h++)
                                        <option value="{{ $h }}" @selected($h === 0)>
                                            {{ $h }}</option>
                                    @endfor
                                </select>
                                <span>h</span>
                                <select class="form-select form-select-sm" name="duration_minutes" data-bottle-minutes>
                                    @for ($m = 0; $m <= 59; $m++)
                                        <option value="{{ $m }}" @selected($m === 0)>
                                            {{ $m }}</option>
                                    @endfor
                                </select>
                                <span>m</span>
                            </div>
                            <input type="date" name="bottle_date" class="message-picker" data-bottle-date-input>
                            <input type="time" name="bottle_time" class="message-picker" data-bottle-time-input>
                        </div>

                        <hr class="bottle-divider-line">

                        <div class="bottle-options">
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="bottle_type" value="milk"
                                    checked>
                                <span class="form-check-label">{{ __('Milk') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="bottle_type" value="formula">
                                <span class="form-check-label">{{ __('Formula') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="bottle_type" value="water">
                                <span class="form-check-label">{{ __('Water') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="bottle_type" value="juice">
                                <span class="form-check-label">{{ __('Juice') }}</span>
                            </label>
                        </div>

                        <div class="bottle-quantity">
                            <label class="form-label">{{ __('Quantity') }}</label>
                            <div class="bottle-quantity-input" style="max-width: 100%;">
                                <input type="number" class="form-control form-control-sm" name="bottle_quantity"
                                    value="10" min="0" data-bottle-quantity>
                                <select class="form-select form-select-sm" name="bottle_unit" data-bottle-unit>
                                    <option value="oz">{{ __('oz') }}</option>
                                    <option value="ml">{{ __('ml') }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="bottle-reaction">
                            <label class="form-label">{{ __('Reaction') }}</label>
                            <div class="bottle-reaction-list">
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="bottle_reaction" value="happy">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-happy.svg') }}" alt="Happy">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="bottle_reaction" value="smile">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-smile.svg') }}" alt="Smile">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="bottle_reaction" value="okay">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-neutral.svg') }}" alt="Okay">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="bottle_reaction" value="sad">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-sad.svg') }}" alt="Sad">
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="bottle_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-bottle-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-bottle-preview></div>
                            <div class="d-none" data-bottle-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <div class="d-flex align-items-center justify-content-between">
                                <label class="form-label mb-0">{{ __('Note') }}</label>
                                <button type="button" class="btn btn-link p-0" data-bottle-note-edit>{{ __('Edit') }}</button>
                            </div>
                            <input type="text" class="form-control form-control-sm" name="bottle_note"
                                value="<name> drank 10 oz of milk" data-bottle-note-input disabled>
                            <button type="button" class="btn btn-link p-0" data-bottle-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-bottle-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="bottle_note_extra" data-bottle-note-extra></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary" data-bottle-save>{{ __('Save') }}</button>
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

