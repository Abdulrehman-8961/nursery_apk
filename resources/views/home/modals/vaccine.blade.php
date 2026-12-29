<div class="modal fade vaccine-modal" id="vaccineModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Vaccine') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('vaccines.store') }}" enctype="multipart/form-data"
                    data-vaccine-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-vaccine-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="vaccine_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-vaccine-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-vaccine-time>2:56 PM</button>
                            <input type="date" name="vaccine_date" class="message-picker" data-vaccine-date-input>
                            <input type="time" name="vaccine_time" class="message-picker" data-vaccine-time-input>
                        </div>

                        <div class="bottle-quantity">
                            <label class="form-label">{{ __('Vaccine') }}</label>
                            <select class="form-select form-select-sm" name="vaccine_name" data-vaccine-name>
                                <option value="">{{ __('--Please select--') }}</option>
                                <option value="DTap">{{ __('DTap') }}</option>
                                <option value="Hepatitis A">{{ __('Hepatitis A') }}</option>
                                <option value="Hepatitis B (HBV)">{{ __('Hepatitis B (HBV)') }}</option>
                                <option value="Hib">{{ __('Hib') }}</option>
                                <option value="HPV">{{ __('HPV') }}</option>
                                <option value="Influenza">{{ __('Influenza') }}</option>
                                <option value="Meningococcal">{{ __('Meningococcal') }}</option>
                                <option value="Measles-Mumps-Rubella (MMR)">{{ __('Measles-Mumps-Rubella (MMR)') }}</option>
                                <option value="Pneumococcal (PCV)">{{ __('Pneumococcal (PCV)') }}</option>
                                <option value="Polio (IPV)">{{ __('Polio (IPV)') }}</option>
                                <option value="Rotavirus (RV)">{{ __('Rotavirus (RV)') }}</option>
                                <option value="Varicella (Chicken Pox)">{{ __('Varicella (Chicken Pox)') }}</option>
                            </select>
                        </div>

                        <div class="bottle-reaction">
                            <label class="form-label">{{ __('Reaction') }}</label>
                            <div class="bottle-reaction-list">
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="vaccine_reaction" value="happy">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-happy.svg') }}" alt="Happy">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="vaccine_reaction" value="smile">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-smile.svg') }}" alt="Smile">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="vaccine_reaction" value="okay">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-neutral.svg') }}"
                                            alt="Okay">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="vaccine_reaction" value="sad">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-sad.svg') }}" alt="Sad">
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="vaccine_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-vaccine-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-vaccine-preview></div>
                            <div class="d-none" data-vaccine-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <input type="text" class="form-control form-control-sm" name="vaccine_note"
                                data-vaccine-note>
                            <button type="button" class="btn btn-link p-0" data-vaccine-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-vaccine-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="vaccine_note_extra" data-vaccine-note-extra></textarea>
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

