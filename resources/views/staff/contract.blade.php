@extends('layouts.app')

@section('page_heading', 'Employment Agreement')

@push('styles')
<style>
    .employment-shell{max-width:1100px}.agreement-hero{background:linear-gradient(135deg,#f5f9ff,#f1f8f4);border:1px solid #dfe8e3;border-radius:20px;padding:24px}.agreement-section{background:#fff;border:1px solid #e1e6e3;border-radius:16px;padding:22px}.agreement-section h2{font-size:1.08rem;font-weight:700}.terms-box{background:#f8faf9;border:1px solid #e0e7e3;border-radius:12px;padding:16px}.terms-box li+li{margin-top:7px}.sensitive-box{background:#fff9ed;border:1px solid #f0dcae}.agreement-actions{position:sticky;bottom:0;background:rgba(255,255,255,.97);border-top:1px solid #dfe5e2;padding:14px 0;z-index:5}.required-dot{color:#b42318}.agreement-status{display:inline-flex;align-items:center;padding:6px 11px;border-radius:999px;font-size:.85rem;font-weight:600}.agreement-status.draft{background:#fff1c2;color:#75520b}.agreement-status.completed{background:#dff5e8;color:#22613f}
</style>
@endpush

@section('content')
@php
    $hours = old('working_hours', $contract->working_hours ?? []);
    $status = old('status', $contract->status ?? 'draft');
    // $selfService: the staff member on their own agreement. They fill in their details, bank
    // details, agreements and signature; the owner's part is shown read-only. A completed
    // agreement is read-only for them.
    $selfService = $selfService ?? false;
    $staffLocked = $selfService && ($contract->status ?? 'draft') === 'completed';
    $ownerPart = $selfService;
@endphp
<div class="container employment-shell">
    @include('staff.partials.tabs', ['active' => 'contract'])
    <div class="agreement-hero mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div><span class="hero-tag">Staff / Employment</span><h1 class="h2 fw-bold mb-1">Employment Agreement</h1><p class="text-muted mb-2">{{ $staff->name }} · {{ $nursery->name }}</p><span class="agreement-status {{ $status }}">{{ ucfirst($status) }}</span></div>
            <div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-secondary" href="{{ route('staff.contract.download', $staff) }}"><i class="fa-solid fa-print me-1"></i> Print PDF</a><a class="btn btn-outline-primary" href="{{ route('staff.documents.index', $staff) }}">Staff file</a><a class="btn btn-outline-dark" href="{{ $selfService ? route('staff.my-profile') : route('staff.edit', $staff) }}">Back</a></div>
        </div>
    </div>

    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if($selfService)<div class="alert alert-info">{{ $staffLocked ? 'Your agreement is completed. Ask your manager if something needs to change.' : 'Fill in your details, bank details, the agreements and your signature, then save. Your manager fills in the hours, pay and employer part and completes the agreement.' }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><strong>Please check the agreement.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <form method="POST" action="{{ route('staff.contract.update', $staff) }}">
        @csrf @method('PUT')
        <fieldset @disabled($staffLocked)>
        <div class="d-grid gap-4">
            <section class="agreement-section">
                <h2>1. Employee details</h2>
                <div class="row g-3 mt-1">
                    <div class="col-md-6"><label class="form-label">Employee name</label><input class="form-control" value="{{ $staff->name }}" readonly></div>
                    <div class="col-md-6"><label class="form-label">Mobile number <span class="required-dot">*</span></label><input class="form-control" name="mobile_number" value="{{ old('mobile_number', $contract->mobile_number) }}"></div>
                    <div class="col-12"><label class="form-label">Address <span class="required-dot">*</span></label><textarea class="form-control" name="employee_address" rows="2">{{ old('employee_address', $contract->employee_address) }}</textarea></div>
                    <div class="col-md-6"><label class="form-label">Emergency contact name <span class="required-dot">*</span></label><input class="form-control" name="emergency_contact_name" value="{{ old('emergency_contact_name', $contract->emergency_contact_name) }}"></div>
                    <div class="col-md-6"><label class="form-label">Emergency contact number <span class="required-dot">*</span></label><input class="form-control" name="emergency_contact_number" value="{{ old('emergency_contact_number', $contract->emergency_contact_number) }}"></div>
                    <div class="col-md-6"><label class="form-label">National Insurance number <span class="required-dot">*</span></label><input class="form-control" name="national_insurance_number" value="{{ old('national_insurance_number', $contract->national_insurance_number) }}" autocomplete="off"></div>
                    <div class="col-md-6"><label class="form-label">DBS number <span class="required-dot">*</span></label><input class="form-control" name="dbs_number" value="{{ old('dbs_number', $contract->dbs_number) }}"></div>
                </div>
            </section>

            <section class="agreement-section">
                <h2>2. Employment details</h2>
                <div class="row g-3 mt-1">
                    <div class="col-md-6"><label class="form-label">Employment start date <span class="required-dot">*</span></label><input class="form-control" type="date" name="employment_start_date" @disabled($ownerPart) value="{{ old('employment_start_date', optional($contract->employment_start_date)->format('Y-m-d')) }}"></div>
                    <div class="col-md-6"><label class="form-label">Job title <span class="required-dot">*</span></label><input class="form-control" name="job_title" @disabled($ownerPart) value="{{ old('job_title', $contract->job_title) }}"></div>
                </div>
            </section>

            <section class="agreement-section">
                <h2>3. Working days and hours</h2>
                <p class="text-muted small">Enter the normal working times or write “Not working”. At least one day is required to complete the agreement.</p>
                <div class="table-responsive"><table class="table table-bordered align-middle mb-3"><thead class="table-light"><tr><th style="width:28%">Day</th><th>Working hours</th></tr></thead><tbody>@foreach($workingDays as $dayKey => $dayLabel)<tr><th>{{ $dayLabel }}</th><td><input class="form-control" name="working_hours[{{ $dayKey }}]" @disabled($ownerPart) value="{{ data_get($hours, $dayKey) }}" placeholder="e.g. 08:00–17:00 or Not working"></td></tr>@endforeach</tbody></table></div>
                <div class="row g-3">
                    <div class="col-sm-6 col-lg-3"><label class="form-label">Total hours/week <span class="required-dot">*</span></label><input class="form-control" type="number" step="0.01" min="0" id="contract-total-hours" name="total_hours_per_week" @disabled($ownerPart) value="{{ old('total_hours_per_week', $contract->total_hours_per_week) }}"></div>
                    <div class="col-sm-6 col-lg-3"><label class="form-label">Payment/hour (£) <span class="required-dot">*</span></label><input class="form-control" type="number" step="0.01" min="0" id="contract-hourly-pay" name="payment_per_hour" @disabled($ownerPart) value="{{ old('payment_per_hour', $contract->payment_per_hour) }}"></div>
                    <div class="col-sm-6 col-lg-3"><label class="form-label">Weekly total (£) <span class="required-dot">*</span></label><input class="form-control" type="number" step="0.01" min="0" id="contract-weekly-total" name="weekly_total" @disabled($ownerPart) value="{{ old('weekly_total', $contract->weekly_total) }}"></div>
                    <div class="col-sm-6 col-lg-3"><label class="form-label">Monthly wage (£) <span class="required-dot">*</span></label><input class="form-control" type="number" step="0.01" min="0" name="monthly_wage" @disabled($ownerPart) value="{{ old('monthly_wage', $contract->monthly_wage) }}"></div>
                </div>
            </section>

            <section class="agreement-section sensitive-box">
                <h2><i class="fa-solid fa-lock me-1"></i> 4. Bank account details</h2>
                <p class="small mb-3">National Insurance, account number and sort code are encrypted in the database. Access is restricted to the nursery owner{{ $selfService ? ' and you' : '' }}.</p>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Account holder’s name <span class="required-dot">*</span></label><input class="form-control" name="bank_account_holder" value="{{ old('bank_account_holder', $contract->bank_account_holder) }}" autocomplete="off"></div>
                    <div class="col-md-3"><label class="form-label">Account number <span class="required-dot">*</span></label><input class="form-control" name="bank_account_number" value="{{ old('bank_account_number', $contract->bank_account_number) }}" autocomplete="off"></div>
                    <div class="col-md-3"><label class="form-label">Sort code <span class="required-dot">*</span></label><input class="form-control" name="bank_sort_code" value="{{ old('bank_sort_code', $contract->bank_sort_code) }}" autocomplete="off"></div>
                    <div class="col-12"><label class="form-label">Address <span class="required-dot">*</span></label><textarea class="form-control" name="bank_address" rows="2">{{ old('bank_address', $contract->bank_address) }}</textarea></div>
                </div>
            </section>

            <section class="agreement-section">
                <h2>5. Payment and holiday agreement</h2>
                <div class="terms-box"><ol class="mb-0">@foreach($paymentTerms as $term)<li>{{ $term }}</li>@endforeach</ol></div>
                <div class="mt-3 d-grid gap-2">
                    <input type="hidden" name="payment_consent" value="0"><label class="form-check"><input class="form-check-input" type="checkbox" name="payment_consent" value="1" @checked(old('payment_consent', $contract->payment_consent))> <span class="form-check-label">I confirm consent for wages to be paid on the last day of each month.</span></label>
                    <input type="hidden" name="holiday_terms_accepted" value="0"><label class="form-check"><input class="form-check-input" type="checkbox" name="holiday_terms_accepted" value="1" @checked(old('holiday_terms_accepted', $contract->holiday_terms_accepted))> <span class="form-check-label">The holiday-pay terms have been read and agreed.</span></label>
                </div>
            </section>

            <section class="agreement-section">
                <h2>6. Key worker responsibilities</h2>
                <div class="terms-box"><ul class="mb-0">@foreach($keyWorkerResponsibilities as $term)<li>{{ $term }}</li>@endforeach</ul></div>
                <h2 class="mt-4">At the setting</h2>
                <div class="terms-box"><ul class="mb-0">@foreach($settingResponsibilities as $term)<li>{{ $term }}</li>@endforeach</ul></div>
                <h2 class="mt-4">Attendance and absence</h2>
                <div class="terms-box"><ul class="mb-0">@foreach($attendanceTerms as $term)<li>{{ $term }}</li>@endforeach</ul></div>
                <input type="hidden" name="key_worker_terms_accepted" value="0"><label class="form-check mt-3"><input class="form-check-input" type="checkbox" name="key_worker_terms_accepted" value="1" @checked(old('key_worker_terms_accepted', $contract->key_worker_terms_accepted))> <span class="form-check-label fw-semibold">All responsibilities, policies, safeguarding duties and attendance terms have been read and agreed.</span></label>
            </section>

            <section class="agreement-section">
                <h2>7. If applicable</h2>
                <div class="terms-box">{{ $ownChildTerm }}</div>
                <input type="hidden" name="own_child_clause_applies" value="0" @disabled($ownerPart)><label class="form-check mt-3"><input class="form-check-input" type="checkbox" name="own_child_clause_applies" value="1" @disabled($ownerPart) @checked(old('own_child_clause_applies', $contract->own_child_clause_applies))> <span class="form-check-label">This own-child-on-premises clause applies to this employee.</span></label>
                <label class="form-label mt-3">Additional agreed terms</label><textarea class="form-control" name="custom_terms" rows="3" @disabled($ownerPart)>{{ old('custom_terms', $contract->custom_terms) }}</textarea>
            </section>

            <section class="agreement-section">
                <h2>8. Employee agreement</h2>
                <p>By signing below, both parties confirm that they have read, understood and agree to the terms, responsibilities and conditions in this employment agreement.</p>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Employee name/signature <span class="required-dot">*</span></label><input class="form-control" name="employee_signature" value="{{ old('employee_signature', $contract->employee_signature) }}"></div>
                    <div class="col-md-6"><label class="form-label">Employee date <span class="required-dot">*</span></label><input class="form-control" type="date" name="employee_signed_on" value="{{ old('employee_signed_on', optional($contract->employee_signed_on)->format('Y-m-d')) }}"></div>
                    <div class="col-md-4"><label class="form-label">Employer / childminder name <span class="required-dot">*</span></label><input class="form-control" name="employer_name" @disabled($ownerPart) value="{{ old('employer_name', $contract->employer_name) }}"></div>
                    <div class="col-md-4"><label class="form-label">Employer signature <span class="required-dot">*</span></label><input class="form-control" name="employer_signature" @disabled($ownerPart) value="{{ old('employer_signature', $contract->employer_signature) }}"></div>
                    <div class="col-md-4"><label class="form-label">Employer date <span class="required-dot">*</span></label><input class="form-control" type="date" name="employer_signed_on" @disabled($ownerPart) value="{{ old('employer_signed_on', optional($contract->employer_signed_on)->format('Y-m-d')) }}"></div>
                </div>
            </section>
        </div>
        </fieldset>

        @if($selfService)
            @unless($staffLocked)
                <div class="agreement-actions mt-4"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><span class="small text-muted">Your manager completes the agreement after checking it.</span><div class="d-flex gap-2"><button class="btn btn-primary" type="submit" name="status" value="draft">Save my details</button></div></div></div>
            @endunless
        @else
        <div class="agreement-actions mt-4"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><span class="small text-muted">Drafts may be incomplete. Completing requires every starred field and agreement checkbox.</span><div class="d-flex gap-2"><button class="btn btn-outline-primary" type="submit" name="status" value="draft">Save Draft</button><button class="btn btn-primary" type="submit" name="status" value="completed">Complete Agreement</button></div></div></div>
        @endif
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const hours = document.getElementById('contract-total-hours');
    const hourly = document.getElementById('contract-hourly-pay');
    const weekly = document.getElementById('contract-weekly-total');
    function updateWeekly() {
        if (!hours || !hourly || !weekly || weekly.dataset.edited === '1') return;
        const value = Number(hours.value) * Number(hourly.value);
        if (Number.isFinite(value) && hours.value !== '' && hourly.value !== '') weekly.value = value.toFixed(2);
    }
    weekly?.addEventListener('input', () => weekly.dataset.edited = '1');
    hours?.addEventListener('input', updateWeekly);
    hourly?.addEventListener('input', updateWeekly);
});
</script>
@endpush
