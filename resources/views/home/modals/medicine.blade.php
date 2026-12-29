<div class="modal fade medicine-modal" id="medicineModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Medicine') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('medicines.store') }}" enctype="multipart/form-data"
                    data-medicine-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-medicine-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="medicine_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-medicine-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-medicine-time>2:46 PM</button>
                            <input type="date" name="medicine_date" class="message-picker"
                                data-medicine-date-input>
                            <input type="time" name="medicine_time" class="message-picker"
                                data-medicine-time-input>
                        </div>

                        <div class="bottle-quantity">
                            <label class="form-label">{{ __('Medicine') }}</label>
                            <input type="text" class="form-control form-control-sm" name="medicine_name"
                                data-medicine-name>
                        </div>

                        <div class="bottle-quantity">
                            <label class="form-label">{{ __('Quantity') }}</label>
                            <div class="bottle-quantity-input" style="max-width: 100%;">
                                <input type="text" class="form-control form-control-sm" name="medicine_quantity"
                                    data-medicine-quantity>
                                <select class="form-select form-select-sm" name="medicine_unit" data-medicine-unit>
                                    <option value="teaspoon(s)">{{ __('teaspoon(s)') }}</option>
                                    <option value="ml">{{ __('ml') }}</option>
                                    <option value="oz">{{ __('oz') }}</option>
                                    <option value="unit(s)">{{ __('unit(s)') }}</option>
                                    <option value="drop(s)">{{ __('drop(s)') }}</option>
                                    <option value="tablet(s)">{{ __('tablet(s)') }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="medicine_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-medicine-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-medicine-preview></div>
                            <div class="d-none" data-medicine-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <button type="button" class="btn btn-link p-0" data-medicine-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-medicine-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="medicine_note_extra" data-medicine-note-extra></textarea>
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

