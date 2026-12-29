{{-- Enquiry fields, shared by "Add enquiry", the enquiry page and the public form. $e is the enquiry or null. --}}
<div class="row g-2">
    <div class="col-md-6">
        <label class="form-label" for="eqChild">{{ __('Child\'s name') }}</label>
        <input id="eqChild" name="child_name" class="form-control" required maxlength="120" value="{{ old('child_name', $e?->child_name) }}">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="eqDob">{{ __('Date of birth (or due date)') }}</label>
        <input id="eqDob" type="date" name="child_date_of_birth" class="form-control" value="{{ old('child_date_of_birth', $e?->child_date_of_birth?->toDateString()) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="eqParent">{{ __('Parent / carer name') }}</label>
        <input id="eqParent" name="parent_name" class="form-control" required maxlength="120" value="{{ old('parent_name', $e?->parent_name) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="eqEmail">{{ __('Email') }}</label>
        <input id="eqEmail" type="email" name="parent_email" class="form-control" maxlength="191" value="{{ old('parent_email', $e?->parent_email) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="eqPhone">{{ __('Phone') }}</label>
        <input id="eqPhone" name="parent_phone" class="form-control" maxlength="40" value="{{ old('parent_phone', $e?->parent_phone) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="eqStart">{{ __('Would like to start') }}</label>
        <input id="eqStart" type="date" name="preferred_start_date" class="form-control" value="{{ old('preferred_start_date', $e?->preferred_start_date?->toDateString()) }}">
    </div>
    @unless ($public ?? false)
        <div class="col-md-4">
            <label class="form-label" for="eqRoom">{{ __('Room') }}</label>
            <select id="eqRoom" name="room_id" class="form-select">
                <option value="">{{ __('Not decided') }}</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected((string) old('room_id', $e?->room_id) === (string) $room->id)>{{ $room->name }}</option>
                @endforeach
            </select>
        </div>
    @endunless
    <div class="col-md-4">
        <label class="form-label" for="eqFunding">{{ __('Funding (if any)') }}</label>
        <input id="eqFunding" name="funding" class="form-control" maxlength="120" value="{{ old('funding', $e?->funding) }}" placeholder="{{ __('e.g. 15 or 30 funded hours') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="eqSession">{{ __('Sessions') }}</label>
        <select id="eqSession" name="session_type" class="form-select">
            @foreach (\App\Models\Enquiry::SESSIONS as $key => $label)
                <option value="{{ $key }}" @selected(old('session_type', $e?->session_type ?? 'full_day') === $key)>{{ __($label) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-8">
        <span class="form-label d-block">{{ __('Days') }}</span>
        @foreach (\App\Models\Enquiry::DAYS as $key => $label)
            <label class="form-check form-check-inline mt-1">
                <input class="form-check-input" type="checkbox" name="days[]" value="{{ $key }}" @checked(in_array($key, (array) old('days', $e?->days ?? []), true))>
                <span class="form-check-label">{{ __($label) }}</span>
            </label>
        @endforeach
    </div>
    <div class="col-12">
        <label class="form-label" for="eqMessage">{{ ($public ?? false) ? __('Anything you would like to tell us') : __('Message from the family') }}</label>
        <textarea id="eqMessage" name="message" rows="3" maxlength="2000" class="form-control">{{ old('message', $e?->message) }}</textarea>
    </div>
</div>
