@php
    $alerts = isset($alerts) ? (array) $alerts : (method_exists($child, 'medicalAlertSummary') ? $child->medicalAlertSummary() : []);
    $compact = $compact ?? false;
@endphp

@if (!empty($alerts))
    <span class="child-medical-alert" title="{{ implode(' | ', $alerts) }}">
        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
        <span>{{ $compact ? 'Medical alert' : implode(' | ', array_slice($alerts, 0, 3)) }}</span>
    </span>
@endif
