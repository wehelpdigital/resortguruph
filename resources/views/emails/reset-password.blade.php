<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reset your {{ $site }} password</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0b1b2b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:14px;padding:32px 28px;">
                <tr>
                    <td style="font-size:15px;font-weight:bold;color:#11527f;padding-bottom:18px;">{{ $site }}</td>
                </tr>
                <tr>
                    <td style="font-size:22px;font-weight:bold;line-height:1.3;padding-bottom:12px;">Reset your password</td>
                </tr>
                <tr>
                    <td style="font-size:15px;line-height:1.6;color:#334155;padding-bottom:22px;">
                        {{ $name !== '' ? 'Hi ' . $name . ',' : 'Hi,' }}<br><br>
                        Someone asked to reset the password of your {{ $site }} account. Tap the button to choose a new one. The link works once and expires in {{ $minutes }} minutes.
                    </td>
                </tr>
                <tr>
                    <td style="padding-bottom:24px;">
                        <a href="{{ $url }}" style="display:inline-block;background:#d9432a;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;padding:12px 22px;border-radius:10px;">Choose a new password</a>
                    </td>
                </tr>
                <tr>
                    <td style="font-size:13px;line-height:1.6;color:#64748b;">
                        If you did not ask for this, you can ignore this email. Your password stays the same.<br><br>
                        If the button does not work, copy this address into your browser:<br>
                        <a href="{{ $url }}" style="color:#11527f;word-break:break-all;">{{ $url }}</a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
