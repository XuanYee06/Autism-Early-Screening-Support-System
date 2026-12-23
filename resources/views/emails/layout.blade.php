<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;background:#F3F5F8;font-family:Arial,Helvetica,sans-serif;color:#1F2A37">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F3F5F8;padding:24px 0">
    <tr><td align="center">
        <table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#fff;border-radius:10px;overflow:hidden;border:1px solid #E3E8EF">
            <tr><td style="background:#1E4E9C;color:#fff;padding:18px 24px;font-size:18px;font-weight:bold">AESSS <span style="font-weight:normal;font-size:13px;opacity:.85">&middot; {{ __('Autism Early Screening Support System') }}</span></td></tr>
            <tr><td style="padding:24px">@yield('body')</td></tr>
            <tr><td style="padding:14px 24px;background:#F8FAFC;color:#6B7785;font-size:12px;line-height:1.5">
                {{ __('This is a screening tool and not a medical diagnosis.') }}<br>
                @yield('footer')
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
