<div class="modal fade sleep-modal" id="sleepModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Sleep') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('sleeps.store') }}" data-sleep-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-sleep-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <input type="hidden" name="sleep_action" value="start" data-sleep-action>
                    <input type="hidden" name="sleep_context_date" value="{{ $selectedDate ?? $nurseryTodayDate }}"
                        data-sleep-context-date>

                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                    $activeSleep = $activeSleepsByChildId[$child->id] ?? null;
                                    $activeSleepStartedAt = $activeSleep['started_at'] ?? null;
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="sleep_children[]" value="{{ $child->id }}"
                                        data-child-name="{{ $child->name }}"
                                        data-sleep-active-id="{{ $activeSleep['id'] ?? '' }}"
                                        data-sleep-active-start-date="{{ optional($activeSleepStartedAt)->format('Y-m-d') }}"
                                        data-sleep-active-start-time="{{ optional($activeSleepStartedAt)->format('H:i') }}"
                                        data-sleep-active-note="{{ $activeSleep['note'] ?? '' }}">
                                    <span class="message-child-avatar">
                                        @if ($childPhoto)
                                            <img src="{{ $childPhoto }}" alt="{{ $child->name }}">
                                        @else
                                            {{ $childInitial }}
                                        @endif
                                    </span>
                                    <span class="message-child-name">{{ $child->name }}</span>
                                    @include('partials.child_medical_alert', ['child' => $child, 'compact' => true])
                                </label>
                            @empty
                                <div class="text-muted small">{{ __('No children available.') }}</div>
                            @endforelse
                        </div>

                        <div class="bottle-schedule">
                            <button type="button" class="btn btn-link p-0" data-sleep-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-sleep-start>9:10 PM</button>
                            <span class="bottle-divider">|</span>
                            <span>{{ __('Until:') }}</span>
                            <button type="button" class="btn btn-link p-0" data-sleep-end>9:10 PM</button>
                            <span class="bottle-divider">|</span>
                            <span>{{ __('Duration:') }}</span>
                            <div class="bottle-duration">
                                <select class="form-select form-select-sm" name="sleep_duration_hours" data-sleep-hours>
                                    @for ($h = 0; $h <= 23; $h++)
                                        <option value="{{ $h }}" @selected($h === 0)>
                                            {{ $h }}</option>
                                    @endfor
                                </select>
                                <span>h</span>
                                <select class="form-select form-select-sm" name="sleep_duration_minutes"
                                    data-sleep-minutes>
                                    @for ($m = 0; $m <= 59; $m++)
                                        <option value="{{ $m }}" @selected($m === 0)>
                                            {{ $m }}</option>
                                    @endfor
                                </select>
                                <span>m</span>
                            </div>
                            <input type="date" name="sleep_date" class="message-picker" data-sleep-date-input>
                            <input type="time" name="sleep_start_time" class="message-picker" data-sleep-start-input>
                            <input type="time" name="sleep_end_time" class="message-picker" data-sleep-end-input
                                data-skip-auto-fill="true">
                        </div>

                        <div class="sleep-status mt-2" data-sleep-status>
                            {{ __('Select at least one child.') }}
                        </div>

                        <div class="bottle-note">
                            <button type="button" class="btn btn-link p-0" data-sleep-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-sleep-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="sleep_note" data-sleep-note></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary" data-sleep-submit>{{ __('Start Sleeping') }}</button>
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

