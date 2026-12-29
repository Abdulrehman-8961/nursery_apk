<div class="modal fade solid-modal" id="solidModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Solid') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('solids.store') }}" enctype="multipart/form-data"
                    data-solid-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-solid-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <div class="modal-body">
                        <div class="message-children">
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="solid_children[]" value="{{ $child->id }}"
                                        data-child-gender="{{ $child->gender }}">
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
                            <button type="button" class="btn btn-link p-0" data-solid-date>{{ __('Today') }}</button>
                            <span>{{ __('at') }}</span>
                            <button type="button" class="btn btn-link p-0" data-solid-start>5:09 PM</button>
                            <span>| Until:</span>
                            <button type="button" class="btn btn-link p-0" data-solid-end>5:09 PM</button>
                            <span>| Duration:</span>
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                value="0" data-solid-hours>h
                            <input type="number" class="form-control form-control-sm duration-input" min="0"
                                max="59" value="0" data-solid-minutes>m
                            <input type="date" name="solid_date" class="message-picker" data-solid-date-input>
                            <input type="time" name="solid_start_time" class="message-picker"
                                data-solid-start-input>
                            <input type="time" name="solid_end_time" class="message-picker" data-solid-end-input>
                            <input type="hidden" name="solid_duration_hours" data-solid-hours-input>
                            <input type="hidden" name="solid_duration_minutes" data-solid-minutes-input>
                        </div>

                        <div class="solid-options">
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="solid_type" value="ate_food"
                                    checked>
                                <span class="form-check-label">{{ __('Ate Food') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="solid_type" value="ate_snack">
                                <span class="form-check-label">{{ __('Ate Snack') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="solid_type"
                                    value="refused_food">
                                <span class="form-check-label">{{ __('Refused food') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="solid_type" value="cereal">
                                <span class="form-check-label">{{ __('Cereal') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="solid_type" value="fruit">
                                <span class="form-check-label">{{ __('Fruit') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="solid_type" value="dessert">
                                <span class="form-check-label">{{ __('Dessert') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="solid_type" value="veggie">
                                <span class="form-check-label">{{ __('Veggie') }}</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="solid_type" value="meat">
                                <span class="form-check-label">{{ __('Meat') }}</span>
                            </label>
                        </div>

                        <div class="bottle-quantity solid-food-menu-field">
                            <label class="form-label">{{ __('Food / menu item') }}</label>
                            <input type="text" class="form-control form-control-sm" name="solid_food_item"
                                data-solid-food-item list="solidFoodMenuOptions"
                                placeholder="Select or enter the food eaten">
                            <datalist id="solidFoodMenuOptions">
                                @foreach ($dashboardMealMenuOptions ?? [] as $menuOption)
                                    <option value="{{ $menuOption }}"></option>
                                @endforeach
                            </datalist>
                            <div class="form-text">{{ __('Choose from saved menu plans or enter the food the child ate.') }}</div>
                        </div>

                        <div class="bottle-quantity">
                            <label class="form-label">{{ __('Quantity') }}</label>
                            <div class="bottle-quantity-input" style="max-width: 100%;">
                                {{-- <select class="form-select form-select-sm" name="solid_quantity_amount"
                                    data-solid-qty-amount>
                                    <option value="">Select one...</option>
                                    <option value="little">Little</option>
                                    <option value="some">Some</option>
                                    <option value="most">Most</option>
                                    <option value="all">All</option>
                                </select> --}}
                                <input type="text" name="solid_quantity_amount"
                                    class="form-control form-control-sm" data-solid-qty-amount
                                    placeholder="Enter quantity">
                                <select class="form-select form-select-sm" name="solid_quantity_unit"
                                    data-solid-qty-unit>
                                    <option value="">{{ __('Select one...') }}</option>
                                    <option value="teaspoon(s)">{{ __('teaspoon(s)') }}</option>
                                    <option value="g">g</option>
                                    <option value="oz">{{ __('oz') }}</option>
                                    <option value="piece(s)">{{ __('piece(s)') }}</option>
                                    <option value="tbsp">{{ __('tbsp') }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="bottle-quantity">
                            <label class="form-label">{{ __('Menu Type') }}</label>
                            <select class="form-select form-select-sm" name="solid_menu_type" data-solid-menu-type>
                                <option value="">{{ __('Select one...') }}</option>
                                <option value="breakfast">{{ __('Breakfast') }}</option>
                                <option value="am_snack">{{ __('AM Snack') }}</option>
                                <option value="lunch">{{ __('Lunch') }}</option>
                                <option value="pm_snack">{{ __('PM Snack') }}</option>
                                <option value="dinner">{{ __('Dinner') }}</option>
                            </select>
                        </div>

                        <div class="bottle-reaction">
                            <label class="form-label">{{ __('Reaction') }}</label>
                            <div class="bottle-reaction-list">
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="solid_reaction" value="happy">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-happy.svg') }}" alt="Happy">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="solid_reaction" value="smile">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-smile.svg') }}" alt="Smile">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="solid_reaction" value="okay">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-neutral.svg') }}"
                                            alt="Okay">
                                    </span>
                                </label>
                                <label class="bottle-reaction-item">
                                    <input type="radio" name="solid_reaction" value="sad">
                                    <span class="bottle-reaction-icon">
                                        <img src="{{ asset('public/icons/behave/smiley-sad.svg') }}" alt="Sad">
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div class="message-uploads">
                            <label class="message-upload">
                                <input type="file" name="solid_images[]" class="d-none" multiple
                                    accept="image/*,.heic,.heif" data-solid-images>
                                <span class="message-upload-plus">+</span>
                                <span class="message-upload-label">{{ __('Add photo') }}</span>
                            </label>
                            <div class="message-upload-preview" data-solid-preview></div>
                            <div class="d-none" data-solid-remove-inputs></div>
                        </div>

                        <div class="bottle-note">
                            <input type="text" class="form-control form-control-sm" name="solid_note"
                                value="<name> ate Food" data-solid-note>
                            <button type="button" class="btn btn-link p-0" data-solid-add-note>{{ __('Add Note') }}</button>
                            <div class="bottle-note-textarea d-none" data-solid-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="solid_note_extra" data-solid-note-extra></textarea>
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

