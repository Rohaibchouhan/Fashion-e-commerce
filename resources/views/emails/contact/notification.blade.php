<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>New Contact Inquiry</title>
</head>
<body style="font-family: Arial, sans-serif; color: #111827; line-height: 1.5;">
    <h2>New Contact Message ({{ $contactMessage->ticket_number }})</h2>
    <p><strong>From:</strong> {{ $contactMessage->name }} ({{ $contactMessage->email }})</p>
    <p><strong>Topic:</strong> {{ $contactMessage->topic }}</p>
    @if($contactMessage->order_number)
        <p><strong>Order Number:</strong> {{ $contactMessage->order_number }}</p>
    @endif
    <p><strong>Submitted At:</strong> {{ $contactMessage->created_at?->toDateTimeString() }}</p>
    <hr>
    <p style="white-space: pre-wrap;">{{ $contactMessage->message }}</p>
</body>
</html>
