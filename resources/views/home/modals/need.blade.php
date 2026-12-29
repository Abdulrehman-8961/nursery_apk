<div class="modal fade need-modal" id="needModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Need') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('needs.store') }}" data-need-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-need-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="need_children[]" value="{{ $child->id }}">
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

                        <div class="need-grid">
                            @php
                                $needOptions = [
                                    'milk' => 'Milk',
                                    'diapers' => 'Nappies',
                                    'bib' => 'Bib',
                                    'diaper_cream' => 'Nappy Cream',
                                    'blankie' => 'Blankie',
                                    'hat' => 'Hat',
                                    'formula' => 'Formula',
                                    'blanket' => 'Blanket',
                                    'clothes' => 'Clothes',
                                    'pacifier' => 'Pacifier',
                                    'sunblock' => 'Sunblock',
                                ];
                            @endphp
                            @foreach ($needOptions as $value => $label)
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="need_items[]"
                                        value="{{ $value }}">
                                    <span class="form-check-label">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>


                        <hr class="teething-divider">

                        <div class="bottle-note">
                            <label class="form-label">{{ __('Need:') }}</label>
                            <input type="text" class="form-control form-control-sm" name="need_note"
                                data-need-note>
                            <button type="button" class="btn btn-link p-0" data-need-add-note>{{ __('Add Note') }}</button>
                            <div class="teething-note-textarea d-none" data-need-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="need_note_extra" data-need-note-extra></textarea>
                            </div>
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

