<!doctype html>
<html lang="en-GB">
<head><meta charset="utf-8"><title>Your registration</title></head>
<body style="font-family: Arial, sans-serif; line-height: 1.5; color: #1f2a37;">
    <p>Hello {{ $child->parent_name }},</p>
    <p>Thank you for registering <strong>{{ $child->name }}</strong> at <strong>{{ $child->nursery?->name }}</strong>.</p>
    <p>Please fill in the rest of the enrolment form (photo, collection, medical details and so on). You can use this link at any time to finish or change it:</p>
    <p><a href="{{ route('parent.children.edit', $child->parent_form_token) }}" style="display:inline-block;background:#106e69;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:bold">Open {{ $child->name }}'s form</a></p>
    <p style="color:#6b7280;font-size:13px">Keep this email private: anyone with the link can see and change the form.</p>
</body>
</html>
