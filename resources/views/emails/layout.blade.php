<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }}</title>
</head>
<body style="margin:0;padding:0;background:#FFF8F0;font-family:Arial,Helvetica,sans-serif;color:#49372f;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FFF8F0;padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FFFFFF;border-radius:14px;overflow:hidden;box-shadow:0 12px 35px rgba(90,56,37,.09);">
                    <tr>
                        <td style="background:#5A3825;padding:22px 32px;text-align:center;">
                            <span style="font-family:Georgia,'Times New Roman',serif;font-size:26px;font-weight:bold;color:#FFF8F0;">{{ config('app.name') }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;font-size:15px;line-height:1.7;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#F8CACA;padding:16px 32px;text-align:center;font-size:12px;color:#5A3825;">
                            &copy; {{ date('Y') }} {{ config('app.name') }} &middot; Freshly baked with love
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
