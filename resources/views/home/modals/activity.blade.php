<div class="modal fade activity-modal" id="activityModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Activity') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('activities.store') }}" enctype="multipart/form-data"
                    data-activity-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-activity-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="activity_children[]" value="{{ $child->id }}">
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
                            <button type="button" class="btn btn-link p-0" data-activity-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-activity-start>2:44 PM</button>
                            <span class="bottle-divider">|</span>
                            <span>{{ __('Until:') }}</span>
                            <button type="button" class="btn btn-link p-0" data-activity-end>2:44 PM</button>
                            <span class="bottle-divider">|</span>
                            <span>{{ __('Duration:') }}</span>
                            <div class="bottle-duration">
                                <select class="form-select form-select-sm" name="activity_duration_hours"
                                    data-activity-hours>
                                    @for ($h = 0; $h <= 23; $h++)
                                        <option value="{{ $h }}" @selected($h === 0)>
                                            {{ $h }}</option>
                                    @endfor
                                </select>
                                <span>h</span>
                                <select class="form-select form-select-sm" name="activity_duration_minutes"
                                    data-activity-minutes>
                                    @for ($m = 0; $m <= 59; $m++)
                                        <option value="{{ $m }}" @selected($m === 0)>
                                            {{ $m }}</option>
                                    @endfor
                                </select>
                                <span>m</span>
                            </div>
                            <input type="date" name="activity_date" class="message-picker" data-activity-date-input>
                            <input type="time" name="activity_start_time" class="message-picker"
                                data-activity-start-input>
                            <input type="time" name="activity_end_time" class="message-picker"
                                data-activity-end-input>
                        </div>

                        <div class="activity-options">
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type"
                                    value="playing_alone" checked>
                                <span class="form-check-label">{{ __('Playing Alone') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type"
                                    value="playing_with_others">
                                <span class="form-check-label">{{ __('Playing with Others') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type" value="tummy_time">
                                <span class="form-check-label">{{ __('Tummy time') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type" value="crawling">
                                <span class="form-check-label">{{ __('Crawling') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type" value="walking">
                                <span class="form-check-label">{{ __('Walking') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type"
                                    value="rolling_over">
                                <span class="form-check-label">{{ __('Rolling over') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type" value="sitting">
                                <span class="form-check-label">{{ __('Sitting') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type" value="standing">
                                <span class="form-check-label">{{ __('Standing') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type" value="at_the_park">
                                <span class="form-check-label">{{ __('At the park') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type"
                                    value="walk_in_the_stroller">
                                <span class="form-check-label">{{ __('Walk in the stroller') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type"
                                    value="playing_in_sandbox">
                                <span class="form-check-label">{{ __('Playing in the sandbox') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type"
                                    value="watching_a_movie">
                                <span class="form-check-label">{{ __('Watching a movie') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type" value="watching_tv">
                                <span class="form-check-label">{{ __('Watching TV') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type"
                                    value="listening_to_music">
                                <span class="form-check-label">{{ __('Listening to music') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type"
                                    value="listening_to_story">
                                <span class="form-check-label">{{ __('Listening to a story') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type"
                                    value="having_a_bath">
                                <span class="form-check-label">{{ __('Having a bath') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="activity_type"
                                    value="brushing_teeth">
                                <span class="form-check-label">{{ __('Brushing teeth') }}</span>
                            </label>
                        </div>

                        <div class="bottle-reaction">
                            <label class="form-label">{{ __('Reaction') }}</label>
                            <div class="bottle-reaction-list">
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="activity_reaction" value="happy">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-happy.svg') }}" alt="Happy">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="activity_reaction" value="smile">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-smile.svg') }}" alt="Smile">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="activity_reaction" value="okay">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-neutral.svg') }}" alt="Okay">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="activity_reaction" value="sad">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-sad.svg') }}" alt="Sad">
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="activity_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-activity-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-activity-preview></div>
                            <div class="d-none" data-activity-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <input type="text" class="form-control form-control-sm" name="activity_note"
                                value="<name> is playing alone" data-activity-note>
                            <button type="button" class="btn btn-link p-0" data-activity-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-activity-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="activity_note_extra" data-activity-note-extra></textarea>
                            </div>
                        </div>

                        <label class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="activity_portfolio" value="1">
                            <span class="form-check-label">{{ __('Add to portfolio') }}</span>
                        </label>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary" data-activity-save>{{ __('Save') }}</button>
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

