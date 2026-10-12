@extends('layouts.app')

@section('page_heading', 'Outings Overview')

@section('content')
<div class="container">
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">Outings Overview</h2>
                <p class="section-subtitle mb-0">Outing register, outing cards, risk assessments, and outing checklist access point.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                <a class="btn btn-primary btn-sm" href="{{ route('outings.create') }}">Create Outing</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('outings.register') }}">Outing Register</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('outings.cards') }}">Outing Cards</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('outings.checklist') }}">Outing Checklist</a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-6 col-lg-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Children</div>
                    <div class="h4 mb-0">{{ $stats['children'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Rooms</div>
                    <div class="h4 mb-0">{{ $stats['rooms'] }}</div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Outing risk items</div>
                    <div class="h4 mb-0">{{ $stats['outing_risk_items'] }}</div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="border rounded-3 p-3 h-100"><div class="text-muted small">Saved outings</div><div class="h4 mb-0">{{ $stats['outings'] }}</div></div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Outing checklist</h2>
                <p class="section-subtitle mb-0">Use these linked screens to prepare and evidence each outing.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Step</th>
                        <th>Record</th>
                        <th class="text-end">Open</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold">1. Confirm attendance</td>
                        <td>Use attendance sheet as the outing register baseline.</td>
                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('outings.register') }}">Register</a></td>
                    </tr>
                    <tr>
                        <td class="fw-semibold">2. Prepare child cards</td>
                        <td>Check child profile, contacts, medical alerts, allergies, and permissions.</td>
                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('outings.cards') }}">Child Cards</a></td>
                    </tr>
                    <tr>
                        <td class="fw-semibold">3. Complete risk assessment</td>
                        <td>Record daily, outing, or annual risk assessment actions.</td>
                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('risk-assessment.index') }}">Assessments</a></td>
                    </tr>
                    <tr>
                        <td class="fw-semibold">4. Keep evidence ready</td>
                        <td>Review risk compliance and Ofsted ready evidence.</td>
                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('ofsted-ready.evidence-folder') }}">Evidence</a></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
