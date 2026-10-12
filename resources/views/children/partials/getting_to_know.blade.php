@php
    $getting = old('getting_to_know', $child->getting_to_know ?? []);
    $oldAnswers = collect($child->child_questions ?? [])->mapWithKeys(function ($item) {
        return [strtolower(trim((string) ($item['label'] ?? ''))) => $item['answer'] ?? ''];
    });
    $fieldValue = function (string $section, string $field, $fallback = '') use ($getting) {
        return data_get($getting, $section . '.' . $field, $fallback);
    };
@endphp

<div class="mb-4">
    <div class="section-header">
        <div>
            <h3 class="section-title">Getting To Know Your Child</h3>
            <p class="section-subtitle">Organised into focused sections for family, routines, development, and preferences.</p>
        </div>
    </div>

    <div class="accordion child-profile-accordion" id="gettingToKnowAccordion">
        <div class="accordion-item">
            <h4 class="accordion-header" id="gtk-childcare-heading">
                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#gtk-childcare" aria-expanded="true" aria-controls="gtk-childcare">
                    Childcare History
                </button>
            </h4>
            <div id="gtk-childcare" class="accordion-collapse collapse show" aria-labelledby="gtk-childcare-heading" data-bs-parent="#gettingToKnowAccordion">
                <div class="accordion-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Has your child attended childcare before?</label>
                            <select name="getting_to_know[childcare_history][attended_before]" class="form-select">
                                <option value="">Select</option>
                                <option value="yes" @selected($fieldValue('childcare_history', 'attended_before') === 'yes')>Yes</option>
                                <option value="no" @selected($fieldValue('childcare_history', 'attended_before') === 'no')>No</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Type of childcare</label>
                            <input type="text" name="getting_to_know[childcare_history][type]" class="form-control"
                                value="{{ $fieldValue('childcare_history', 'type') }}" placeholder="Nursery, Childminder, Playgroup, Nanny, Other">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Additional notes</label>
                            <textarea name="getting_to_know[childcare_history][notes]" class="form-control" rows="3">{{ $fieldValue('childcare_history', 'notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="gtk-family-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#gtk-family" aria-expanded="false" aria-controls="gtk-family">
                    Family &amp; Relationships
                </button>
            </h4>
            <div id="gtk-family" class="accordion-collapse collapse" aria-labelledby="gtk-family-heading" data-bs-parent="#gettingToKnowAccordion">
                <div class="accordion-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Special people in your child's life</label>
                            <input type="text" name="getting_to_know[family_relationships][special_people]" class="form-control"
                                value="{{ $fieldValue('family_relationships', 'special_people') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">People your child enjoys spending time with</label>
                            <input type="text" name="getting_to_know[family_relationships][enjoys_spending_time_with]" class="form-control"
                                value="{{ $fieldValue('family_relationships', 'enjoys_spending_time_with') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Family celebrations, festivals, and important events</label>
                            <textarea name="getting_to_know[family_relationships][celebrations]" class="form-control" rows="3">{{ $fieldValue('family_relationships', 'celebrations') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Languages spoken at home</label>
                            <textarea name="getting_to_know[family_relationships][languages_spoken_home]" class="form-control" rows="3">{{ $fieldValue('family_relationships', 'languages_spoken_home', trim(implode(', ', array_filter([$child->first_language, $child->second_language])))) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="gtk-interests-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#gtk-interests" aria-expanded="false" aria-controls="gtk-interests">
                    Interests &amp; Preferences
                </button>
            </h4>
            <div id="gtk-interests" class="accordion-collapse collapse" aria-labelledby="gtk-interests-heading" data-bs-parent="#gettingToKnowAccordion">
                <div class="accordion-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Favourite activities</label>
                            <input type="text" name="getting_to_know[interests_preferences][favourite_activities]" class="form-control"
                                value="{{ $fieldValue('interests_preferences', 'favourite_activities', implode(', ', $child->child_enjoys ?? [])) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Favourite books</label>
                            <input type="text" name="getting_to_know[interests_preferences][favourite_books]" class="form-control"
                                value="{{ $fieldValue('interests_preferences', 'favourite_books', $oldAnswers->get('story book', '')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Favourite songs and nursery rhymes</label>
                            <input type="text" name="getting_to_know[interests_preferences][favourite_songs]" class="form-control"
                                value="{{ $fieldValue('interests_preferences', 'favourite_songs', trim(implode(', ', array_filter([$oldAnswers->get('song', ''), $oldAnswers->get('nursery rhyme', '')])))) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Favourite games</label>
                            <input type="text" name="getting_to_know[interests_preferences][favourite_games]" class="form-control"
                                value="{{ $fieldValue('interests_preferences', 'favourite_games', $oldAnswers->get('game', '')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Favourite foods</label>
                            <input type="text" name="getting_to_know[interests_preferences][favourite_foods]" class="form-control"
                                value="{{ $fieldValue('interests_preferences', 'favourite_foods', $oldAnswers->get('foods my child likes', '')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Foods disliked</label>
                            <input type="text" name="getting_to_know[interests_preferences][foods_disliked]" class="form-control"
                                value="{{ $fieldValue('interests_preferences', 'foods_disliked', $oldAnswers->get('foods my child dislikes/will not eat', '')) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Other interests</label>
                            <textarea name="getting_to_know[interests_preferences][other_interests]" class="form-control" rows="3">{{ $fieldValue('interests_preferences', 'other_interests') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="gtk-emotional-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#gtk-emotional" aria-expanded="false" aria-controls="gtk-emotional">
                    Emotional Wellbeing
                </button>
            </h4>
            <div id="gtk-emotional" class="accordion-collapse collapse" aria-labelledby="gtk-emotional-heading" data-bs-parent="#gettingToKnowAccordion">
                <div class="accordion-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">How does your child express emotions?</label>
                            <textarea name="getting_to_know[emotional_wellbeing][emotion_expression]" class="form-control" rows="3">{{ $fieldValue('emotional_wellbeing', 'emotion_expression') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Comfort items</label>
                            <textarea name="getting_to_know[emotional_wellbeing][comfort_items]" class="form-control" rows="3">{{ $fieldValue('emotional_wellbeing', 'comfort_items') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fears</label>
                            <textarea name="getting_to_know[emotional_wellbeing][fears]" class="form-control" rows="3">{{ $fieldValue('emotional_wellbeing', 'fears', implode(', ', $child->child_fears ?? [])) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Sensitivities</label>
                            <textarea name="getting_to_know[emotional_wellbeing][sensitivities]" class="form-control" rows="3">{{ $fieldValue('emotional_wellbeing', 'sensitivities') }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">What helps comfort your child?</label>
                            <textarea name="getting_to_know[emotional_wellbeing][comfort_support]" class="form-control" rows="3">{{ $fieldValue('emotional_wellbeing', 'comfort_support') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="gtk-toileting-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#gtk-toileting" aria-expanded="false" aria-controls="gtk-toileting">
                    Toileting
                </button>
            </h4>
            <div id="gtk-toileting" class="accordion-collapse collapse" aria-labelledby="gtk-toileting-heading" data-bs-parent="#gettingToKnowAccordion">
                <div class="accordion-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Toilet trained?</label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="child_toilet_trained" id="toiletYes" value="1" @checked(old('child_toilet_trained', $child->child_toilet_trained))>
                                    <label class="form-check-label" for="toiletYes">Yes</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="child_toilet_trained" id="toiletNo" value="0" @checked(!old('child_toilet_trained', $child->child_toilet_trained))>
                                    <label class="form-check-label" for="toiletNo">No</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nappies / Potty / Toilet</label>
                            <input type="text" name="getting_to_know[toileting][nappies_potty_toilet]" class="form-control"
                                value="{{ $fieldValue('toileting', 'nappies_potty_toilet') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Any toileting concerns</label>
                            <input type="text" name="getting_to_know[toileting][concerns]" class="form-control"
                                value="{{ $fieldValue('toileting', 'concerns') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Accidents</label>
                            <input type="text" name="getting_to_know[toileting][accidents]" class="form-control"
                                value="{{ $fieldValue('toileting', 'accidents') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Additional notes</label>
                            <input type="text" name="getting_to_know[toileting][notes]" class="form-control"
                                value="{{ $fieldValue('toileting', 'notes') }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="gtk-sleep-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#gtk-sleep" aria-expanded="false" aria-controls="gtk-sleep">
                    Sleep Routine
                </button>
            </h4>
            <div id="gtk-sleep" class="accordion-collapse collapse" aria-labelledby="gtk-sleep-heading" data-bs-parent="#gettingToKnowAccordion">
                <div class="accordion-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nap times</label>
                            <input type="text" name="getting_to_know[sleep_routine][nap_times]" class="form-control" value="{{ $fieldValue('sleep_routine', 'nap_times') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Sleep routine</label>
                            <input type="text" name="getting_to_know[sleep_routine][routine]" class="form-control" value="{{ $fieldValue('sleep_routine', 'routine') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Comfort items</label>
                            <input type="text" name="getting_to_know[sleep_routine][comfort_items]" class="form-control" value="{{ $fieldValue('sleep_routine', 'comfort_items') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mood on waking</label>
                            <input type="text" name="getting_to_know[sleep_routine][mood_on_waking]" class="form-control" value="{{ $fieldValue('sleep_routine', 'mood_on_waking') }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="gtk-physical-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#gtk-physical" aria-expanded="false" aria-controls="gtk-physical">
                    Physical Development
                </button>
            </h4>
            <div id="gtk-physical" class="accordion-collapse collapse" aria-labelledby="gtk-physical-heading" data-bs-parent="#gettingToKnowAccordion">
                <div class="accordion-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Gross motor skills</label>
                            <textarea name="getting_to_know[physical_development][gross_motor_skills]" class="form-control" rows="3">{{ $fieldValue('physical_development', 'gross_motor_skills') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fine motor skills</label>
                            <textarea name="getting_to_know[physical_development][fine_motor_skills]" class="form-control" rows="3">{{ $fieldValue('physical_development', 'fine_motor_skills') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mobility information</label>
                            <textarea name="getting_to_know[physical_development][mobility_information]" class="form-control" rows="3">{{ $fieldValue('physical_development', 'mobility_information') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Additional notes</label>
                            <textarea name="getting_to_know[physical_development][notes]" class="form-control" rows="3">{{ $fieldValue('physical_development', 'notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="gtk-communication-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#gtk-communication" aria-expanded="false" aria-controls="gtk-communication">
                    Communication &amp; Language
                </button>
            </h4>
            <div id="gtk-communication" class="accordion-collapse collapse" aria-labelledby="gtk-communication-heading" data-bs-parent="#gettingToKnowAccordion">
                <div class="accordion-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Main language spoken</label>
                            <input type="text" name="getting_to_know[communication_language][main_language]" class="form-control" value="{{ $fieldValue('communication_language', 'main_language', $child->first_language) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Additional languages</label>
                            <input type="text" name="getting_to_know[communication_language][additional_languages]" class="form-control" value="{{ $fieldValue('communication_language', 'additional_languages', $child->second_language) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Communication methods</label>
                            <textarea name="getting_to_know[communication_language][communication_methods]" class="form-control" rows="3">{{ $fieldValue('communication_language', 'communication_methods') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Favourite stories/books and songs/rhymes</label>
                            <textarea name="getting_to_know[communication_language][favourites]" class="form-control" rows="3">{{ $fieldValue('communication_language', 'favourites') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="gtk-learning-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#gtk-learning" aria-expanded="false" aria-controls="gtk-learning">
                    Learning &amp; Development
                </button>
            </h4>
            <div id="gtk-learning" class="accordion-collapse collapse" aria-labelledby="gtk-learning-heading" data-bs-parent="#gettingToKnowAccordion">
                <div class="accordion-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">2 Year / 27 Month Check completed?</label>
                            <select name="getting_to_know[learning_development][twenty_seven_month_check_completed]" class="form-select">
                                <option value="">Select</option>
                                <option value="yes" @selected($fieldValue('learning_development', 'twenty_seven_month_check_completed') === 'yes')>Yes</option>
                                <option value="no" @selected($fieldValue('learning_development', 'twenty_seven_month_check_completed') === 'no')>No</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Due date</label>
                            <input type="date" name="getting_to_know[learning_development][due_date]" class="form-control" value="{{ $fieldValue('learning_development', 'due_date') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Additional developmental information</label>
                            <textarea name="getting_to_know[learning_development][developmental_information]" class="form-control" rows="3">{{ $fieldValue('learning_development', 'developmental_information') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="gtk-additional-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#gtk-additional" aria-expanded="false" aria-controls="gtk-additional">
                    Additional Information
                </button>
            </h4>
            <div id="gtk-additional" class="accordion-collapse collapse" aria-labelledby="gtk-additional-heading" data-bs-parent="#gettingToKnowAccordion">
                <div class="accordion-body">
                    <label class="form-label">Anything else we should know about your child?</label>
                    <textarea name="child_additional_info" class="form-control" rows="4">{{ old('child_additional_info', $fieldValue('additional_information', 'anything_else', $child->child_additional_info)) }}</textarea>
                    <input type="hidden" name="getting_to_know[additional_information][anything_else]" value="{{ $fieldValue('additional_information', 'anything_else', $child->child_additional_info) }}">
                </div>
            </div>
        </div>
    </div>
</div>
