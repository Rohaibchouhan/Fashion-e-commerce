<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Welcome to WearDay</title>
</head>
<body style="font-family: Arial, sans-serif; color: #111827; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 24px;">
    <h2 style="margin-bottom: 12px;">Welcome to the WearDay Newsletter</h2>
    <p>Thank you for subscribing with <strong>{{ $subscriberEmail }}</strong>.</p>
    <p>You will now receive updates on new arrivals, seasonal edits, and exclusive releases from WearDay.</p>
    <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 24px 0;">
    <p style="font-size: 13px; color: #6b7280;">
        If you ever wish to stop receiving these emails, you can
        <a href="{{ $unsubscribeUrl }}" style="color: #111827; text-decoration: underline;">unsubscribe here</a>.
    </p>
    <p style="font-size: 12px; color: #9ca3af; word-break: break-all;">
        Or copy and paste this link into your browser: {{ $unsubscribeUrl }}
    </p>
</body>
</html>
