<div class="modal fade name-to-face-modal" id="nameToFaceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Name to Face') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('name-to-faces.store') }}" data-name-to-face-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-name-to-face-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <input type="hidden" name="name_to_face_scope" value="all" data-name-to-face-scope>
                    <div class="modal-body">
                        <div class="bottle-schedule">
                            <button type="button" class="btn btn-link p-0" data-name-to-face-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-name-to-face-time>9:08 PM</button>
                            <span class="ms-2"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
                            <input type="date" name="name_to_face_date" class="message-picker"
                                data-name-to-face-date-input>
                            <input type="time" name="name_to_face_time" class="message-picker"
                                data-name-to-face-time-input>
                        </div>

                        <hr class="teething-divider">

                        <div class="d-flex flex-wrap gap-4">
                            <label class="form-check d-flex align-items-center gap-2">
                                <input class="form-check-input" type="checkbox" name="name_to_face_target_room"
                                    value="1" checked data-name-to-face-target-room>
                                <span class="form-check-label">{{ __('Room') }}</span>
                            </label>
                            <label class="form-check d-flex align-items-center gap-2">
                                <input class="form-check-input" type="checkbox" name="name_to_face_target_playground"
                                    value="1" data-name-to-face-target-playground>
                                <span class="form-check-label">{{ __('Playground') }}</span>
                            </label>
                        </div>

                        <hr class="teething-divider">

                        <div class="name-to-face-tabs">
                            <button type="button" class="btn btn-outline-primary btn-sm active"
                                data-name-to-face-tab="in">
                                {{ __('In (') }}<span data-name-to-face-in-count>{{ count($nameToFaceInChildIds ?? []) }}</span>)
                            </button>
                            <button type="button" class="btn btn-outline-primary btn-sm"
                                data-name-to-face-tab="all">{{ __('All') }}</button>
                            <span class="small text-muted" data-name-to-face-selected-count>{{ __('0 selected') }}</span>
                            <button type="button" class="btn btn-link btn-sm ms-auto p-0"
                                data-name-to-face-select-all>{{ __('Select All') }}</button>
                        </div>

                        <div class="name-to-face-children" data-name-to-face-children>
                            {{-- @forelse ($children as $child)  --}}
                            @forelse ($childrenForNameToFace ?? $children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                    $isIn = in_array($child->id, $nameToFaceInChildIds ?? [], true);
                                @endphp
                                <label class="name-to-face-child" data-name-to-face-child
                                    data-scope-in="{{ $isIn ? 1 : 0 }}">
                                    <input type="radio" name="name_to_face_children[]" value="{{ $child->id }}"
                                        data-name-to-face-child-input>
                                    <span class="name-to-face-child-name">{{ $child->name }}</span>
                                    <span class="name-to-face-child-avatar">
                                        @if ($childPhoto)
                                            <img src="{{ $childPhoto }}" alt="{{ $child->name }}">
                                        @else
                                            <span>{{ $childInitial }}</span>
                                        @endif
                                    </span>
                                </label>
                            @empty
                                <div class="text-muted small">{{ __('No children available.') }}</div>
                            @endforelse
                        </div>

                        <div class="mt-3">
                            <label class="form-label">{{ __('Notes:') }}</label>
                            <textarea class="form-control form-control-sm" rows="3" name="name_to_face_note" data-name-to-face-note></textarea>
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

