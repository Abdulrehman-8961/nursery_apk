<!doctype html>
<html lang="en-GB">
<head><meta charset="utf-8"><title>New nursery sign-up</title></head>
<body style="font-family: Arial, sans-serif; line-height: 1.5; color: #1f2a37;">
    <p>A new nursery has signed up on NurseryFlow.</p>
    <p>
        <strong>Nursery:</strong> {{ \Illuminate\Support\Str::limit((string) $nursery->name, 80) }}<br>
        @if ($owner)
            <strong>Owner:</strong> {{ \Illuminate\Support\Str::limit((string) $owner->name, 80) }}<br>
            <strong>Email:</strong> {{ $owner->email }}<br>
            <strong>Email verified:</strong> {{ $owner->email_verified_at ? 'Yes' : 'Not yet' }}<br>
        @endif
        <strong>Signed up:</strong> {{ optional($nursery->created_at)->format('d/m/Y H:i') }}
    </p>
    @if ($owner)
        <p><a href="{{ route('super_admin.users.show', ['user' => $owner->id]) }}">Open this account in Super Admin</a></p>
    @endif
    <p style="color: #6b7280; font-size: 12px;">If this looks like spam, you can delete the account from Super Admin &rarr; Users.</p>
</body>
</html>
