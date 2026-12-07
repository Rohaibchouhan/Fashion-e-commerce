<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Verify Your WearDay Account</title>
</head>
<body style="font-family: Arial, sans-serif; color: #111827; line-height: 1.5;">
    <h2>Verify Your WearDay Email</h2>
    <p>Hello {{ $user->name }},</p>
    <p>Use the following 6-digit verification code to activate your WearDay account:</p>
    <p style="font-size: 28px; font-weight: bold; letter-spacing: 6px; margin: 20px 0;">{{ $otp }}</p>
    <p>This code expires in <strong>{{ $expiryMinutes }} minutes</strong> and can only be used once.</p>
    <p>If you did not create a WearDay account, you can safely ignore this email.</p>
</body>
</html>
