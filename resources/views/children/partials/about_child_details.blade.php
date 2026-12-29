@php
    $aboutChild = old('about_child_details', $child->about_child_details ?? []);
@endphp

<div class="mt-4">
    <div class="section-header">
        <div>
            <h3 class="section-title">About Child</h3>
            <p class="section-subtitle">Additional identity and collection details for the child profile.</p>
        </div>
    </div>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Home number</label>
            <input type="text" name="about_child_details[home_number]" class="form-control"
                value="{{ data_get($aboutChild, 'home_number') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label">Child funding code</label>
            <input type="text" name="about_child_details[funding_code]" class="form-control"
                value="{{ data_get($aboutChild, 'funding_code') }}">
            <div class="field-hint">Use this for 15/30 hour code reminders.</div>
        </div>
        <div class="col-md-6">
            <label class="form-label">Funding code expiry / reconfirmation date</label>
            <input type="date" name="about_child_details[funding_expiry_date]" class="form-control" value="{{ data_get($aboutChild, 'funding_expiry_date') }}">
            <div class="field-hint">This date appears automatically in Finance and Calendar.</div>
        </div>
        <div class="col-md-6">
            <label class="form-label">Funding information</label>
            <input type="text" name="about_child_details[funding_information]" class="form-control" value="{{ data_get($aboutChild, 'funding_information') }}" placeholder="e.g. 30 hours / term reference">
        </div>
        <div class="col-md-6">
            <label class="form-label">Funded hours per week</label>
            <input type="number" step="0.5" min="0" max="60" name="about_child_details[funded_hours_per_week]" class="form-control" value="{{ data_get($aboutChild, 'funded_hours_per_week') }}" placeholder="e.g. 15 or 30">
            <div class="field-hint">Taken off this child's invoices (Parent Fees).</div>
        </div>
        <div class="col-md-6">
            <label class="form-label">Who will usually collect the child?</label>
            <input type="text" name="about_child_details[usual_collector]" class="form-control"
                value="{{ data_get($aboutChild, 'usual_collector') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label">Who may sometimes fetch the child?</label>
            <input type="text" name="about_child_details[occasional_collector]" class="form-control"
                value="{{ data_get($aboutChild, 'occasional_collector') }}">
        </div>
    </div>
</div>
