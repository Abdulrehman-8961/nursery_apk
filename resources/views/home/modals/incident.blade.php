<div class="modal fade incident-modal" id="incidentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Incident Report') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('incident-reports.store') }}" enctype="multipart/form-data"
                    data-incident-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-incident-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="incident_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-incident-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-incident-time>8:32 PM</button>
                            <span>| Duration:</span>
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                value="0" data-incident-hours>h
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                max="59" value="0" data-incident-minutes>m
                            <input type="date" name="incident_date" class="message-picker"
                                data-incident-date-input>
                            <input type="time" name="incident_time" class="message-picker"
                                data-incident-time-input>
                            <input type="hidden" name="incident_duration_hours" data-incident-hours-input>
                            <input type="hidden" name="incident_duration_minutes" data-incident-minutes-input>
                        </div>

                        <hr class="teething-divider">

                        <div class="teething-upload">
                            <label class="teething-upload-box">
                                <input type="file" class="d-none" multiple accept="image/*,.heic,.heif"
                                    name="incident_images[]" data-incident-images>
                                <span class="teething-upload-plus">+</span>
                                <span class="teething-upload-label">{{ __('Add Photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-incident-preview></div>
                            <div class="d-none" data-incident-remove-inputs></div>
                        </div>

                        <div class="mt-3">
                            <label class="form-label">{{ __('Title:') }}</label>
                            <input type="text" class="form-control form-control-sm" name="incident_title"
                                data-incident-title>
                        </div>

                        <div class="mt-3">
                            <label class="form-label">{{ __('Notes:') }}</label>
                            <textarea class="form-control form-control-sm" rows="5" name="incident_notes" data-incident-notes></textarea>
                        </div>

                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" id="incidentPrivate"
                                name="incident_staff_only" value="1" data-incident-staff-only>
                            <label class="form-check-label" for="incidentPrivate">{{ __('Only visible to Staff (private)') }}</label>
                        </div>

                        <div class="mt-3">
                            <label class="form-label">{{ __('Notes (private):') }}</label>
                            <textarea class="form-control form-control-sm" rows="4" name="incident_private_notes"
                                data-incident-private-notes></textarea>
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

