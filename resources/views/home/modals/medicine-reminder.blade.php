<div class="modal fade medicine-modal" id="medicineReminderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Reminder') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('medicine-reminders.store') }}" data-medicine-reminder-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-medicine-reminder-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <input type="hidden" name="medicine_reminder_date"
                        value="{{ $selectedDate ?? $nurseryTodayDate }}" data-medicine-reminder-date-input>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="medicineReminderTimeInput">{{ __('Reminder time') }}</label>
                            <input type="time" id="medicineReminderTimeInput" name="medicine_reminder_time"
                                class="form-control form-control-sm" data-medicine-reminder-time-input
                                data-skip-auto-fill="true" step="60" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="medicineReminderRepeatInput">{{ __('Repeat') }}</label>
                            <select class="form-select form-select-sm" id="medicineReminderRepeatInput"
                                name="medicine_reminder_repeat" data-medicine-reminder-repeat>
                                <option value="once">{{ __('One time') }}</option>
                                <option value="daily">{{ __('Daily') }}</option>
                                <option value="hourly">{{ __('Every hour') }}</option>
                                <option value="every_3_hours">{{ __('Every 3 hours') }}</option>
                            </select>
                        </div>

                        <div class="bottle-quantity">
                            <label class="form-label">{{ __('Reminder') }}</label>
                            <input type="text" class="form-control form-control-sm" name="medicine_reminder_name"
                                data-medicine-reminder-name maxlength="255"
                                placeholder="What should we remind you about?">
                        </div>

                        <div class="small text-muted">
                            {{ __('This reminder will appear on the dashboard for the currently selected day.') }}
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

