<div class="modal fade document-modal" id="documentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Document') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data"
                    data-document-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-document-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="alert alert-danger d-none" data-document-error role="alert"></div>

                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="document_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-document-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-document-time>8:21 PM</button>
                            <input type="date" name="document_date" class="message-picker"
                                data-document-date-input>
                            <input type="time" name="document_time" class="message-picker"
                                data-document-time-input>
                        </div>

                        <hr class="teething-divider">

                        <div class="document-file">
                            <label class="btn btn-link p-0 document-file-link">
                                <input type="file" name="document_file" class="d-none" data-document-file>
                                {{ __('Select File') }}
                            </label>
                            <div class="text-muted small mt-1">{{ __('Maximum size: 10MB') }}</div>
                            <div class="small mt-2" data-document-file-name></div>
                        </div>

                        <div class="mt-3">
                            <label class="form-label">{{ __('Title') }}</label>
                            <input type="text" class="form-control form-control-sm" name="document_title"
                                data-document-title>
                        </div>

                        <div class="mt-3">
                            <label class="form-label">{{ __('Notes:') }}</label>
                            <textarea class="form-control form-control-sm" rows="5" name="document_notes" data-document-notes></textarea>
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

