<div class="modal fade photo-modal" id="photoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Upload Photo') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('photos.store') }}" enctype="multipart/form-data"
                    data-photo-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-photo-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="photo_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-photo-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-photo-time>4:04 PM</button>
                            <input type="date" name="photo_date" class="message-picker" data-photo-date-input>
                            <input type="time" name="photo_time" class="message-picker" data-photo-time-input>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="photo_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-photo-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-photo-preview></div>
                            <div class="d-none" data-photo-remove-inputs></div>
                        </div>

                        <div class="mt-3">
                            <label class="form-label">{{ __('Title') }}</label>
                            <input type="text" class="form-control form-control-sm" name="photo_title"
                                data-photo-title>
                        </div>

                        <label class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="photo_portfolio" value="1"
                                data-photo-portfolio>
                            <span class="form-check-label">{{ __('Add to portfolio') }}</span>
                        </label>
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

