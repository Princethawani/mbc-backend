<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }}</title>
</head>
<body style="margin:0; padding:0; background:#f5f5f9; font-family:Arial, Helvetica, sans-serif; color:#384551;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f9; padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border-radius:12px; overflow:hidden; border-top:4px solid #941e25;">
                <tr>
                    <td style="padding:28px 28px 8px;">
                        <div style="font-size:12px; letter-spacing:.08em; text-transform:uppercase; color:#941e25; font-weight:bold;">MBC App CMS · {{ $kicker ?? 'Approvals' }}</div>
                        <h1 style="margin:8px 0 0; font-size:20px; line-height:1.3; color:#2b2c40;">{{ $heading }}</h1>
                    </td>
                </tr>
                <tr>
                    <td style="padding:8px 28px 4px; font-size:15px; line-height:1.6;">
                        @foreach($lines as $line)
                            <p style="margin:0 0 12px;">{{ $line }}</p>
                        @endforeach
                    </td>
                </tr>
                <tr>
                    <td style="padding:8px 28px 28px;">
                        <a href="{{ $actionUrl }}" style="display:inline-block; background:#941e25; color:#ffffff; text-decoration:none; font-weight:bold; font-size:14px; padding:12px 20px; border-radius:8px;">{{ $actionText }}</a>
                        @if(!empty($footnote))
                            <p style="margin:16px 0 0; font-size:13px; line-height:1.5; color:#8592a3;">{{ $footnote }}</p>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:16px 28px; background:#fafafa; font-size:12px; color:#8592a3;">
                        You're receiving this because of your role in the MBC App CMS. Malawi Broadcasting Corporation · mbc…inspiring the nation
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
