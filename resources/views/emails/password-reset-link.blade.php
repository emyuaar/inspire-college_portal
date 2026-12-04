<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Reset your ICOL portal password</title>
</head>
{{-- Password reset link (4 Dec 2026): sent by "Forgot password?" on the portal login and by "Send reset link" in the
     CRM. Same look as emails/learner-account-activated. The CRM keeps an identical copy:
     resources/views/admin/emails/crm/password_reset_link.blade.php --}}
<body style="margin:0; padding:0; background:#f4f7fb; font-family:Arial, Helvetica, sans-serif; color:#1f2937;">
    <div style="display:none; max-height:0; overflow:hidden; opacity:0;">
        Choose a new password for your ICOL learner portal and Microsoft student account.
    </div>

    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f7fb; padding:30px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0"
                    style="max-width:600px; background:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 8px 30px rgba(0,0,0,0.08);">
                    <tr>
                        <td style="background:#29104A; padding:28px 32px; text-align:center;">
                            <img src="https://inspirecollegeoflearning.com/images/brand/icol-lockup-light.png" alt="Inspire College of Learning"
                                style="max-width:180px; height:auto;">
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:34px 32px 10px 32px;">
                            <h1 style="margin:0; color:#29104A; font-size:24px; line-height:1.3;">Reset your password</h1>
                            <p style="font-size:15px; line-height:1.7; color:#4b5563; margin:16px 0 0 0;">
                                Dear {{ $name }},<br>
                                We received a request to reset your password. Click the button below and choose a new one.
                                It works for both the ICOL learner portal and your Microsoft student account.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:22px 32px 8px 32px; text-align:center;">
                            <a href="{{ $url }}"
                                style="display:inline-block; background:#A81A6A; color:#ffffff; text-decoration:none; padding:14px 30px; border-radius:10px; font-size:15px; font-weight:bold;">
                                Set a new password
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:18px 32px 6px 32px;">
                            <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc; border:1px solid #e5e7eb; border-radius:12px;">
                                <tr>
                                    <td style="padding:16px 18px; font-size:14px; line-height:1.7; color:#374151;">
                                        <strong>Your login:</strong> {{ $login }}<br>
                                        <strong>Link expires:</strong> in {{ $hours }} {{ $hours === 1 ? 'hour' : 'hours' }}, and works once
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:18px 32px 30px 32px;">
                            <p style="margin:0; font-size:13px; line-height:1.6; color:#6b7280;">
                                If the button doesn't work, copy this address into your browser:<br>
                                <a href="{{ $url }}" style="color:#29104A; word-break:break-all;">{{ $url }}</a>
                            </p>
                            <p style="margin:14px 0 0 0; font-size:13px; line-height:1.6; color:#6b7280;">
                                Didn't ask for this? You can ignore this email: your password stays the same.
                                Need help? Reply to this email or write to admissions@inspirecollegeoflearning.com.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="background:#f9fafb; padding:20px 32px; text-align:center; border-top:1px solid #e5e7eb;">
                            <p style="margin:0; font-size:13px; color:#6b7280;">
                                Thank you,<br><strong style="color:#29104A;">Inspire College Team</strong>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
