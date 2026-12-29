<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <title>{{ $nurseryName }}</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.5; color: #1f2a37;">
    @php
        $logoUrl = !empty($invitation->nursery?->logo_path) ? \App\Support\Uploads::url($invitation->nursery->logo_path) : null;
    @endphp
    @if ($logoUrl)
        <p style="margin:0 0 12px 0;">
            <img src="{{ $logoUrl }}" alt="{{ $nurseryName }}" style="max-height:44px; max-width:180px; object-fit:contain; display:block;">
        </p>
    @endif
    <p>Hello,</p>
    @if ($alreadyHasAccount)
        <p><strong>{{ $nurseryName }}</strong> has added <strong>{{ $invitation->child?->name }}</strong> to your parent account.</p>
        <p>Sign in to see their day, photos, messages and invoices:<br><a href="{{ $link }}">{{ $link }}</a></p>
    @else
        <p><strong>{{ $nurseryName }}</strong> has invited you to follow <strong>{{ $invitation->child?->name }}</strong>'s day: meals, sleep, nappies, activities, photos, messages to the nursery, permissions and invoices.</p>
        <p>Open this link to set your password (it works for {{ \App\Models\ParentInvitation::VALID_DAYS }} days):<br><a href="{{ $link }}">{{ $link }}</a></p>
        <p>You can then use the website or the NurseryFlow app with the same email and password.</p>
    @endif
    <p>If you did not expect this email, you can ignore it.</p>
</body>
</html>
