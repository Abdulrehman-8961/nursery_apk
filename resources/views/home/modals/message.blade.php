<div class="modal fade message-modal" id="messageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Message') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('messages.store') }}" enctype="multipart/form-data"
                    data-message-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-message-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="message_children[]" value="{{ $child->id }}">
                                    {{-- @checked($loop->first)> --}}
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

                        <div class="message-schedule">
                            <button type="button" class="btn btn-link p-0" data-message-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-message-time>6:00 PM</button>
                            <input type="date" name="message_date" class="message-picker" data-message-date-input>
                            <input type="time" name="message_time" class="message-picker" data-message-time-input>
                        </div>

                        <div class="mb-3">
                            <textarea class="form-control message-text" name="message_body" rows="4" placeholder="Type a message"
                                required></textarea>
                        </div>

                        <div class="message-error d-none" data-message-error>{{ __('Please select at least one child and write a message.') }}</div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="message_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-message-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-message-preview></div>
                            <div class="d-none" data-message-remove-inputs></div>
                        </div>

                        <div class="form-check mt-3">
                            <input type="hidden" name="staff_only" value="0">
                            <input class="form-check-input" type="checkbox" id="messagePrivate" name="staff_only"
                                value="1">
                            <label class="form-check-label" for="messagePrivate">{{ __('Only visible to staff (private)') }}</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary" data-message-save>{{ __('Save') }}</button>
                        <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


