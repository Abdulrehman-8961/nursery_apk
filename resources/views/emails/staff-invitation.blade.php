<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Staff invitation</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.5; color: #1f2a37;">
    @php
        $logoUrl = !empty($invitation?->nursery?->logo_path) ? \App\Support\Uploads::url($invitation->nursery->logo_path) : null;
    @endphp

    @if ($logoUrl)
        <p style="margin:0 0 12px 0;">
            <img src="{{ $logoUrl }}" alt="Nursery logo" style="max-height:44px; max-width:180px; object-fit:contain; display:block;">
        </p>
    @endif
    <p>Hello,</p>
    <p>You have been invited to join <strong>{{ $invitation->nursery->name }}</strong> as staff.</p>
    <p>
        Click the link below to complete your registration:
        <br>
        <a href="{{ $inviteUrl }}">{{ $inviteUrl }}</a>
    </p>
    <p>If you did not expect this invite, you can ignore this email.</p>
</body>
</html>
