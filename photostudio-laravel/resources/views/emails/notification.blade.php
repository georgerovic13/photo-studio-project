<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $headline }}</title>
</head>
<body style="margin:0;padding:0;background:#f3efe8;color:#242320;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3efe8;padding:32px 16px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fffdf8;border-radius:18px;overflow:hidden;border:1px solid #e4dbcd;">
                <tr>
                    <td style="background:#242320;padding:24px 32px;">
                        <span style="font-size:20px;letter-spacing:2px;color:#f4e8d4;font-weight:700;">LUMEN STUDIO</span>
                        <span style="float:right;font-size:11px;letter-spacing:1.5px;color:#c9a86a;text-transform:uppercase;padding-top:6px;">Photo sessions</span>
                    </td>
                </tr>
                <tr>
                    <td style="padding:36px 32px 8px;">
                        <p style="margin:0 0 10px;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#a8844a;">{{ $booking->booking_reference }}</p>
                        <h1 style="margin:0 0 16px;font-size:26px;line-height:1.25;color:#242320;">{{ $headline }}</h1>
                        <p style="margin:0 0 10px;font-size:15px;line-height:1.65;color:#514d45;">Hi {{ $recipientName }},</p>
                        <p style="margin:0 0 24px;font-size:15px;line-height:1.65;color:#514d45;">{{ $intro }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:0 32px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e9e1d5;border-radius:12px;overflow:hidden;">
                            @foreach ($details as $label => $value)
                                <tr>
                                    <td style="padding:11px 16px;font-size:13px;color:#857f73;border-bottom:1px solid #f0e9de;width:42%;">{{ $label }}</td>
                                    <td style="padding:11px 16px;font-size:13px;font-weight:600;color:#242320;border-bottom:1px solid #f0e9de;text-align:right;">{{ $value }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:26px 32px 36px;">
                        <a href="{{ $ctaUrl }}" style="display:inline-block;background:#b08a45;color:#fffdf8;text-decoration:none;font-size:14px;font-weight:700;padding:13px 24px;border-radius:8px;">{{ $ctaLabel }}</a>
                        <p style="margin:22px 0 0;font-size:12px;line-height:1.7;color:#8a8478;">
                            Need a hand? Reply to this email or call {{ $studioPhone }}.<br>
                            Lumen Studio · {{ \App\Models\StudioSetting::get('studio_address') }}
                        </p>
                    </td>
                </tr>
            </table>
            <p style="max-width:600px;margin:18px auto 0;font-size:11px;color:#9a9488;line-height:1.6;text-align:center;">
                This is an automated message about {{ $booking->booking_reference }}. Please do not send payment details by email.
            </p>
        </td>
    </tr>
</table>
</body>
</html>
