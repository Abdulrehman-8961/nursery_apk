<div class="modal fade health-modal" id="healthModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Health') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('healths.store') }}" enctype="multipart/form-data"
                    data-health-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-health-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="health_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-health-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-health-time>8:00 PM</button>
                            <input type="date" name="health_date" class="message-picker" data-health-date-input>
                            <input type="time" name="health_time" class="message-picker" data-health-time-input>
                        </div>

                        <div class="health-options">
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]" value="coughing">
                                <span class="form-check-label">{{ __('Coughing') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]"
                                    value="runny_nose">
                                <span class="form-check-label">{{ __('Runny nose') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]"
                                    value="stuffy_nose">
                                <span class="form-check-label">{{ __('Stuffy nose') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]" value="vomit">
                                <span class="form-check-label">{{ __('Vomit') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]" value="pink_eye">
                                <span class="form-check-label">{{ __('Pink eye') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]" value="fever">
                                <span class="form-check-label">{{ __('Fever') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]" value="wheezing">
                                <span class="form-check-label">{{ __('Wheezing') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]" value="itching">
                                <span class="form-check-label">{{ __('Itching') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]" value="drooling">
                                <span class="form-check-label">{{ __('Drooling') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]" value="diarrhea">
                                <span class="form-check-label">{{ __('Diarrhea') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]" value="skin_rash">
                                <span class="form-check-label">{{ __('Skin rash') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]"
                                    value="scratching">
                                <span class="form-check-label">{{ __('Scratching') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]" value="teething">
                                <span class="form-check-label">{{ __('Teething') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="health_type[]"
                                    value="congestion">
                                <span class="form-check-label">{{ __('Congestion') }}</span>
                            </label>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" class="d-none" multiple accept="image/*,.heic,.heif"
                                    name="health_images[]" data-health-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-health-preview></div>
                            <div class="d-none" data-health-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <input type="text" class="form-control form-control-sm" name="health_note"
                                value="<name> is coughing" data-health-note>
                            <button type="button" class="btn btn-link p-0" data-health-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-health-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="health_note_extra" data-health-note-extra></textarea>
                            </div>
                        </div>

                        <label class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="health_staff_only" value="1">
                            <span class="form-check-label">{{ __('Only visible to Staff (private)') }}</span>
                        </label>
                        <div class="mt-2">
                            <label class="form-label">{{ __('Notes (private):') }}</label>
                            <textarea class="form-control form-control-sm" rows="3" name="health_private_notes"
                                data-health-private-notes></textarea>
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

