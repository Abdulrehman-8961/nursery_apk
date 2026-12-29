<!doctype html>
<html lang="en-GB">
<head><meta charset="utf-8"><title>New child registration</title></head>
<body style="font-family: Arial, sans-serif; line-height: 1.5; color: #1f2a37;">
    <p>A parent has registered a new child at <strong>{{ $child->nursery?->name }}</strong>. It is waiting for your approval.</p>
    <p>
        <strong>Child:</strong> {{ $child->name }}@if ($child->date_of_birth) (born {{ $child->date_of_birth->format('d/m/Y') }})@endif<br>
        <strong>Parent:</strong> {{ $child->parent_name }}<br>
        @if ($child->parent_email)<strong>Email:</strong> {{ $child->parent_email }}<br>@endif
        @if ($child->parent_phone)<strong>Phone:</strong> {{ $child->parent_phone }}<br>@endif
    </p>
    <p>The parent can now fill in the full enrolment form. Approve the registration and choose a room once you have checked it.</p>
    <p><a href="{{ route('child-registrations.index') }}">Open New child registrations in NurseryFlow</a></p>
</body>
</html>
