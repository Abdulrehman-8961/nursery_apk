<div class="modal fade diary-modal" id="diaryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Diary') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('diaries.store') }}" enctype="multipart/form-data"
                    data-diary-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-diary-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="diary_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-diary-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-diary-time>4:31 PM</button>
                            <input type="date" name="diary_date" class="message-picker" data-diary-date-input>
                            <input type="time" name="diary_time" class="message-picker" data-diary-time-input>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="diary_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-diary-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-diary-preview></div>
                            <div class="d-none" data-diary-remove-inputs></div>
                        </div>

                        <div class="mt-3">
                            <label class="form-label">{{ __('Title') }}</label>
                            <input type="text" class="form-control form-control-sm" name="diary_title"
                                data-diary-title>
                        </div>
                        <div class="mt-3">
                            <label class="form-label">{{ __('Notes:') }}</label>
                            <textarea class="form-control form-control-sm" rows="4" name="diary_notes" data-diary-notes></textarea>
                        </div>
                        <div class="bottle-customize-row">
                            <button type="button" class="btn btn-link p-0 bottle-customize">{{ __('AI Assistant') }}</button>
                        </div>

                        <label class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="diary_portfolio" value="1"
                                data-diary-portfolio>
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

