<div class="modal fade milestone-modal" id="milestoneModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Milestone') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('milestones.store') }}" enctype="multipart/form-data"
                    data-milestone-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-milestone-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children" data-milestone-children>
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="milestone_children[]" value="{{ $child->id }}"
                                        data-child-gender="{{ $child->gender }}">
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
                            <button type="button" class="btn btn-link p-0" data-milestone-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-milestone-time>7:28 PM</button>
                            <span>| Duration:</span>
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                value="0" data-milestone-hours>h
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                max="59" value="0" data-milestone-minutes>m
                            <input type="date" name="milestone_date" class="message-picker"
                                data-milestone-date-input>
                            <input type="time" name="milestone_time" class="message-picker"
                                data-milestone-time-input>
                            <input type="hidden" name="milestone_duration_hours" data-milestone-hours-input>
                            <input type="hidden" name="milestone_duration_minutes" data-milestone-minutes-input>
                        </div>

                        <div class="mood-grid">
                            @php
                                $milestones = [
                                    'born' => 'Born',
                                    'rolls_over' => 'Rolls over',
                                    'plays_peekaboo' => 'Plays peekaboo',
                                    'crawls' => 'Crawls',
                                    'first_word' => 'First word',
                                    'waves_bye_bye' => 'Waves Bye-Bye',
                                    'smiles' => 'Smiles',
                                    'grabs' => 'Grabs',
                                    'sits_up' => 'Sits up',
                                    'first_tooth' => 'First tooth',
                                    'claps_his_hands' => 'claps his hands',
                                ];
                            @endphp
                            @foreach ($milestones as $value => $label)
                                <label class="form-check">
                                    <input class="form-check-input" type="radio" name="milestone_type"
                                        value="{{ $value }}" {{ $loop->first ? 'checked' : '' }}>
                                    <span class="form-check-label">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>

                        <hr class="teething-divider">

                        <div class="teething-upload">
                            <label class="teething-upload-box">
                                <input type="file" class="d-none" multiple accept="image/*,.heic,.heif"
                                    name="milestone_images[]" data-milestone-images>
                                <span class="teething-upload-plus">+</span>
                                <span class="teething-upload-label">{{ __('Add Photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-milestone-preview></div>
                            <div class="d-none" data-milestone-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <input type="text" class="form-control form-control-sm" name="milestone_note"
                                data-milestone-note readonly>
                            <button type="button" class="btn btn-link p-0" data-milestone-add-note>{{ __('Add Note') }}</button>
                            <div class="teething-note-textarea d-none" data-milestone-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="milestone_note_extra"
                                    data-milestone-note-extra></textarea>
                            </div>
                        </div>

                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" id="milestonePortfolio"
                                name="milestone_add_to_portfolio" value="1" data-milestone-portfolio>
                            <label class="form-check-label" for="milestonePortfolio">{{ __('Add to portfolio') }}</label>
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

