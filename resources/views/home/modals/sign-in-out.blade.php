@php
        $signModalConfigs = [
            [
                'id' => 'signInModal',
                'kind' => 'sign_in',
                'title' => 'Sign In',
            ],
            [
                'id' => 'signOutModal',
                'kind' => 'sign_out',
                'title' => 'Sign Out',
            ],
        ];
    @endphp
    {{-- @foreach ($signModalConfigs as $signModalConfig)
        <div class="modal fade sign-modal" id="{{ $signModalConfig['id'] }}" tabindex="-1" aria-hidden="true"
            data-sign-modal="{{ $signModalConfig['kind'] }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $signModalConfig['title'] }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="{{ route('signs.store') }}" data-sign-form
                        data-sign-kind="{{ $signModalConfig['kind'] }}">
                        @csrf
                        <input type="hidden" name="_method" value="POST" data-sign-method>
                        <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                        <input type="hidden" name="sign_type" value="{{ $signModalConfig['kind'] }}">
                        <div class="modal-body">
                            <div class="message-children">
                                @forelse ($children as $child)
                                    @php
                                        $childInitial = $child->initials;
                                        $childPhoto = $child->photoUrl();
                                    @endphp
                                    <label class="message-child">
                                        <!-- REMOVED: @checked($loop->first) -->
                                        <input type="checkbox" name="sign_children[]" value="{{ $child->id }}">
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
                                    <div class="text-muted small">No children available.</div>
                                @endforelse
                            </div>
                            <!-- Rest of the modal content remains exactly the same -->
                            <div class="bottle-schedule">
                                <button type="button" class="btn btn-link p-0" data-sign-date>Today</button>
                                <span>at</span>
                                <button type="button" class="btn btn-link p-0" data-sign-time>3:43 PM</button>
                                <input type="date" name="sign_date" class="message-picker" data-sign-date-input>
                                <input type="time" name="sign_time" class="message-picker" data-sign-time-input>
                            </div>


                            <div class="bottle-note">
                                <input type="text" class="form-control form-control-sm" name="sign_note"
                                    value="<name>: {{ $signModalConfig['title'] }}" data-sign-note>
                                <button type="button" class="btn btn-link p-0" data-sign-add-note>Add Note</button>
                                <div class="bottle-note-textarea d-none" data-sign-note-textarea>
                                    <label class="form-label">Note:</label>
                                    <textarea class="form-control form-control-sm" rows="3" name="sign_note_extra" data-sign-note-extra></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" class="btn btn-primary">{{ $signModalConfig['title'] }}</button>
                            <button type="button" class="btn btn-outline-secondary"
                                data-bs-dismiss="modal">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach --}}

    @foreach ($signModalConfigs as $signModalConfig)
    <div class="modal fade sign-modal" id="{{ $signModalConfig['id'] }}" tabindex="-1" aria-hidden="true"
        data-sign-modal="{{ $signModalConfig['kind'] }}">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ $signModalConfig['title'] }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('signs.store') }}" data-sign-form
                    data-sign-kind="{{ $signModalConfig['kind'] }}">
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-sign-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <input type="hidden" name="sign_type" value="{{ $signModalConfig['kind'] }}">
                    <div class="modal-body">
                        {{-- Section 5: a live line ("Choose a child" / "Signing in: Moishi") and "Select all". --}}
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <p class="sign-status mb-0" data-sign-status aria-live="polite">{{ __('Choose a child') }}</p>
                            <button type="button" class="btn btn-outline-primary btn-sm" data-sign-select-all>{{ __('Select all') }}</button>
                        </div>
                        <div class="message-children">
                            @forelse ($allChildren as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="sign_children[]" value="{{ $child->id }}">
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
                        <!-- Rest of the modal content remains exactly the same -->
                        <div class="bottle-schedule">
                            <button type="button" class="btn btn-link p-0" data-sign-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-sign-time>3:43 PM</button>
                            <input type="date" name="sign_date" class="message-picker" data-sign-date-input>
                            <input type="time" name="sign_time" class="message-picker" data-sign-time-input>
                        </div>


                        <div class="bottle-note">
                            <input type="hidden" name="sign_note"
                                value="<name>: {{ $signModalConfig['title'] }}" data-sign-note>
                            <button type="button" class="btn btn-link p-0" data-sign-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-sign-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="sign_note_extra" data-sign-note-extra></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">{{ $signModalConfig['title'] }}</button>
                        <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

