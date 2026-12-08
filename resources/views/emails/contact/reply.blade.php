<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>WearDay Support Reply</title>
</head>
<body style="font-family: Arial, sans-serif; color: #111827; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 24px;">
    <h2 style="margin-bottom: 8px;">WearDay Customer Care</h2>
    <p style="font-size: 13px; color: #6b7280; margin-top: 0;">Ticket Reference: <strong>{{ $ticketNumber }}</strong></p>

    <p>Hello {{ $customerName }},</p>

    <div style="white-space: pre-wrap; margin: 16px 0;">{{ $replyBody }}</div>

    <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 24px 0;">
    <p style="font-size: 12px; color: #6b7280; margin-bottom: 6px;"><strong>Your Original Message:</strong></p>
    <blockquote style="margin: 0; padding: 12px; background-color: #f9fafb; border-left: 3px solid #d1d5db; font-size: 12px; color: #4b5563; white-space: pre-wrap;">{{ $originalMessage }}</blockquote>
</body>
</html>
