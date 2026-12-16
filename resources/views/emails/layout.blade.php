<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject ?? 'Craveable' }}</title>
</head>
<body style="margin:0;padding:0;background:#FFF8F0;font-family:Arial,Helvetica,sans-serif;color:#49372f;">
@hasSection('preheader')
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">@yield('preheader')</div>
@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FFF8F0;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFFFF;border-radius:14px;overflow:hidden;box-shadow:0 8px 24px rgba(90,56,37,.08);">
                <tr>
                    <td style="background:#5A3825;padding:22px 32px;">
                        <a href="{{ url('/') }}" style="color:#FFFFFF;text-decoration:none;font-family:Georgia,'Times New Roman',serif;font-size:26px;font-weight:bold;">
                            <span style="color:#E9A5A5;">&#9825;</span> Craveable
                        </a>
                        @hasSection('badge')
                            <span style="float:right;margin-top:6px;background:#E9A5A5;color:#5A3825;font-size:12px;font-weight:bold;padding:4px 10px;border-radius:20px;">@yield('badge')</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;font-size:15px;line-height:1.65;">
                        <h1 style="margin:0 0 16px;font-family:Georgia,'Times New Roman',serif;font-size:24px;line-height:1.25;color:#5A3825;">@yield('heading')</h1>
                        @yield('content')
                    </td>
                </tr>
                <tr>
                    <td style="background:#F8CACA;padding:18px 32px;font-size:12px;line-height:1.6;color:#5A3825;text-align:center;">
                        A little joy in every bite.<br>
                        <a href="{{ url('/') }}" style="color:#5A3825;">Visit Craveable</a>
                        &nbsp;&middot;&nbsp;
                        <a href="{{ route('contact') }}" style="color:#5A3825;">Contact us</a>
                        <br>
                        <span style="color:#88766e;">This email was sent by Craveable about your account or order.</span>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
