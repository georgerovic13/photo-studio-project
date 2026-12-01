<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password Notification</title>
</head>
<body style="margin:0;padding:32px 16px;background:#f3efe8;color:#242320;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
    <main style="max-width:560px;margin:0 auto;padding:32px;background:#fffdf8;border:1px solid #e4dbcd;border-radius:16px;">
        <p style="margin:0 0 18px;font-size:12px;letter-spacing:1.6px;color:#8a6a35;font-weight:700;">LUMEN STUDIO</p>
        <h1 style="margin:0 0 16px;font-size:24px;">Reset your password</h1>
        <p style="line-height:1.6;">Hi {{ $recipientName }},</p>
        <p style="line-height:1.6;">You are receiving this email because we received a password reset request for your account.</p>
        <p style="margin:26px 0;">
            <a href="{{ $resetUrl }}" style="display:inline-block;padding:12px 20px;border-radius:8px;background:#8b642c;color:#fff;text-decoration:none;font-weight:700;">Reset Password</a>
        </p>
        <p style="line-height:1.6;color:#625b50;">This password reset link will expire in {{ $expireMinutes }} minutes. If you did not request a password reset, no further action is required.</p>
    </main>
</body>
</html>
