<div class="modal fade observation-modal" id="observationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Observation') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('observations.store') }}" enctype="multipart/form-data"
                    data-observation-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-observation-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="observation_children[]"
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

                        <hr class="teething-divider">

                        <div class="bottle-schedule">
                            <button type="button" class="btn btn-link p-0" data-observation-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-observation-time>9:07 PM</button>
                            <span class="ms-2"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
                            <input type="date" name="observation_date" class="message-picker"
                                data-observation-date-input>
                            <input type="time" name="observation_time" class="message-picker"
                                data-observation-time-input>
                        </div>

                        <hr class="teething-divider">

                        <div class="mb-2">
                            <a href="#" class="btn btn-link p-0">{{ __('Select from Lesson plans') }}</a>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">{{ __('Description') }}</label>
                            <input type="text" class="form-control form-control-sm" name="observation_description"
                                data-observation-description>
                        </div>

                        <div class="mb-2">
                            <label class="form-check d-flex align-items-center gap-2">
                                <input class="form-check-input" type="checkbox" name="observation_add_to_portfolio"
                                    value="1" data-observation-portfolio>
                                <span class="form-check-label">{{ __('Add to portfolio') }}</span>
                                <i class="fa-regular fa-circle-info text-muted" aria-hidden="true"></i>
                            </label>
                        </div>

                        <div class="teething-upload">
                            <label class="teething-upload-box">
                                <input type="file" class="d-none" multiple accept="image/*,.heic,.heif"
                                    name="observation_images[]" data-observation-images>
                                <span class="teething-upload-plus">+</span>
                                <span class="teething-upload-label">{{ __('Add Photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-observation-preview></div>
                            <div class="d-none" data-observation-remove-inputs></div>
                        </div>

                        <div class="observation-topic-head mt-2">
                            <label class="form-label mb-0">{{ __('Topic') }}</label>
                            <a href="#" class="small">{{ __('Add') }}</a>
                        </div>
                        <div class="observation-topic-grid">
                            <label class="observation-topic-chip">
                                <input type="checkbox" name="observation_topics[]" value="Not Assessed">
                                <span>{{ __('Not Assessed') }}</span>
                            </label>
                            <label class="observation-topic-chip">
                                <input type="checkbox" name="observation_topics[]" value="Not Observed">
                                <span>{{ __('Not Observed') }}</span>
                            </label>
                            <label class="observation-topic-chip">
                                <input type="checkbox" name="observation_topics[]" value="Developing">
                                <span>{{ __('Developing') }}</span>
                            </label>
                            <label class="observation-topic-chip">
                                <input type="checkbox" name="observation_topics[]" value="Not Mastered">
                                <span>{{ __('Not Mastered') }}</span>
                            </label>
                            <label class="observation-topic-chip">
                                <input type="checkbox" name="observation_topics[]" value="Proficient">
                                <span>{{ __('Proficient') }}</span>
                            </label>
                            <label class="observation-topic-chip">
                                <input type="checkbox" name="observation_topics[]" value="Advanced">
                                <span>{{ __('Advanced') }}</span>
                            </label>
                        </div>

                        <div class="mb-2 mt-2">
                            <label class="form-label">{{ __('Notes:') }}</label>
                            <textarea class="form-control form-control-sm" rows="3" name="observation_notes" data-observation-notes></textarea>
                        </div>

                        <div class="mb-2">
                            <a href="#" class="btn btn-link p-0">{{ __('AI Assistant') }}</a>
                        </div>

                        <div class="mb-2">
                            <label class="form-check d-flex align-items-center gap-2">
                                <input class="form-check-input" type="checkbox" name="observation_staff_only"
                                    value="1" data-observation-staff-only>
                                <span class="form-check-label">{{ __('Only visible to Staff (private)') }}</span>
                            </label>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">{{ __('Notes (private):') }}</label>
                            <textarea class="form-control form-control-sm" rows="3" name="observation_private_notes"
                                data-observation-private-notes></textarea>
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

