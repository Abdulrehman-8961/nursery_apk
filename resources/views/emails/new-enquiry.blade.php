<!doctype html>
<html lang="en-GB">
<head><meta charset="utf-8"><title>New enquiry</title></head>
<body style="font-family: Arial, sans-serif; line-height: 1.5; color: #1f2a37;">
    <p>A family has sent an enquiry to <strong>{{ $enquiry->nursery?->name }}</strong>.</p>
    <p>
        <strong>Child:</strong> {{ $enquiry->child_name }}@if ($enquiry->child_date_of_birth) (born {{ $enquiry->child_date_of_birth->format('d/m/Y') }})@endif<br>
        <strong>Parent:</strong> {{ $enquiry->parent_name }}<br>
        @if ($enquiry->parent_email)<strong>Email:</strong> {{ $enquiry->parent_email }}<br>@endif
        @if ($enquiry->parent_phone)<strong>Phone:</strong> {{ $enquiry->parent_phone }}<br>@endif
        @if ($enquiry->preferred_start_date)<strong>Would like to start:</strong> {{ $enquiry->preferred_start_date->format('d/m/Y') }}<br>@endif
        <strong>Sessions:</strong> {{ $enquiry->sessionsText() }}
    </p>
    @if ($enquiry->message)
        <p style="white-space: pre-line">{{ $enquiry->message }}</p>
    @endif
    <p><a href="{{ route('enquiries.show', $enquiry) }}">Open the enquiry in NurseryFlow</a></p>
</body>
</html>
