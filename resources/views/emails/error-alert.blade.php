<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>MBC CMS error</title></head>
<body style="margin:0; padding:24px 12px; background:#f5f5f9; font-family:Arial, Helvetica, sans-serif; color:#384551;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:680px; margin:0 auto; background:#fff; border-radius:12px; border-top:4px solid #dc3545;">
    <tr>
        <td style="padding:24px 24px 8px;">
            <div style="font-size:12px; letter-spacing:.08em; text-transform:uppercase; color:#dc3545; font-weight:bold;">MBC App CMS · Error alert</div>
            <h1 style="margin:8px 0 0; font-size:18px; line-height:1.4; color:#2b2c40;">{{ $details['Message'] ?: $details['Error'] }}</h1>
        </td>
    </tr>
    <tr>
        <td style="padding:8px 24px;">
            <table role="presentation" width="100%" cellpadding="6" cellspacing="0" style="font-size:14px; border-collapse:collapse;">
                @foreach($details as $label => $value)
                    <tr style="border-bottom:1px solid #eee;">
                        <td style="width:120px; color:#8592a3; vertical-align:top;">{{ $label }}</td>
                        <td style="word-break:break-word;">{{ $value }}</td>
                    </tr>
                @endforeach
            </table>
        </td>
    </tr>
    <tr>
        <td style="padding:8px 24px 16px;">
            <div style="font-size:13px; color:#8592a3; margin-bottom:6px;">Stack trace (first lines)</div>
            <pre style="margin:0; padding:12px; background:#f6f6f8; border-radius:8px; font-size:12px; line-height:1.5; white-space:pre-wrap; word-break:break-all;">{{ $trace }}</pre>
        </td>
    </tr>
    <tr>
        <td style="padding:12px 24px 20px; font-size:12px; color:#8592a3;">
            The same error won't be emailed again for {{ $minutes }} minutes. Full details are in storage/logs on the server.
        </td>
    </tr>
</table>
</body>
</html>
