<div class="modal fade lesson-modal" id="lessonModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Lesson') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('lessons.store') }}" enctype="multipart/form-data"
                    data-lesson-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-lesson-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="lesson_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-lesson-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-lesson-time>9:07 PM</button>
                            <span>| Until:</span>
                            <button type="button" class="btn btn-link p-0" data-lesson-until-time>9:07 PM</button>
                            <span>| Duration:</span>
                            <select class="form-select form-select-sm duration-input" name="lesson_duration_hours"
                                data-lesson-hours>
                                @for ($h = 0; $h <= 23; $h++)
                                    <option value="{{ $h }}" @selected($h === 0)>
                                        {{ $h }}</option>
                                @endfor
                            </select>h
                            <select class="form-select form-select-sm duration-input" name="lesson_duration_minutes"
                                data-lesson-minutes>
                                @for ($m = 0; $m <= 59; $m++)
                                    <option value="{{ $m }}" @selected($m === 0)>
                                        {{ $m }}</option>
                                @endfor
                            </select>m
                            <input type="date" name="lesson_date" class="message-picker" data-lesson-date-input>
                            <input type="time" name="lesson_time" class="message-picker" data-lesson-time-input>
                            <input type="time" name="lesson_until_time" class="message-picker"
                                data-lesson-until-time-input>
                        </div>

                        <hr class="teething-divider">

                        <div class="mb-2">
                            <a href="#" class="btn btn-link p-0">{{ __('Select from Lesson plans') }}</a>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">{{ __('Title') }}</label>
                            <input type="text" class="form-control form-control-sm" name="lesson_title"
                                data-lesson-title>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">{{ __('Notes:') }}</label>
                            <textarea class="form-control form-control-sm" rows="5" name="lesson_notes" data-lesson-notes></textarea>
                        </div>

                        <div class="mb-2">
                            <label class="form-check d-flex align-items-center gap-2">
                                <input class="form-check-input" type="checkbox" name="lesson_staff_only"
                                    value="1" data-lesson-staff-only>
                                <span class="form-check-label">{{ __('Only visible to Staff (private)') }}</span>
                            </label>
                        </div>

                        <div class="mb-2">
                            <label class="btn btn-link p-0">{{ __('Select File') }}
                                <input type="file" class="d-none" name="lesson_file" data-lesson-file>
                            </label>
                            <div class="small text-muted">{{ __('Maximum size: 10MB') }}</div>
                            <div class="small text-muted mt-1" data-lesson-file-name></div>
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

