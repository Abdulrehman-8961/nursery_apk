<div class="modal fade doctor-visit-modal" id="doctorVisitModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('GP visit') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('doctor-visits.store') }}" enctype="multipart/form-data"
                    data-doctor-visit-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-doctor-visit-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="doctor_visit_children[]"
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
                            <button type="button" class="btn btn-link p-0" data-doctor-visit-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-doctor-visit-time>3:09 PM</button>
                            <input type="date" name="doctor_visit_date" class="message-picker"
                                data-doctor-visit-date-input>
                            <input type="time" name="doctor_visit_time" class="message-picker"
                                data-doctor-visit-time-input>
                        </div>

                        <div class="bottle-reaction">
                            <label class="form-label">{{ __('Reaction') }}</label>
                            <div class="bottle-reaction-list">
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="doctor_visit_reaction" value="happy">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-happy.svg') }}" alt="Happy">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="doctor_visit_reaction" value="smile">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-smile.svg') }}" alt="Smile">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="doctor_visit_reaction" value="okay">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-neutral.svg') }}"
                                            alt="Okay">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="doctor_visit_reaction" value="sad">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-sad.svg') }}" alt="Sad">
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="doctor_visit_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-doctor-visit-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-doctor-visit-preview></div>
                            <div class="d-none" data-doctor-visit-remove-inputs></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Doctor:') }}</label>
                            <input type="text" class="form-control form-control-sm" name="doctor_visit_doctor"
                                data-doctor-visit-doctor>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">{{ __('Notes:') }}</label>
                            <textarea class="form-control form-control-sm" rows="4" name="doctor_visit_notes" data-doctor-visit-notes></textarea>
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

