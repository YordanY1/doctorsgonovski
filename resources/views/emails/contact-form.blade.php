<!DOCTYPE html>
<html lang="bg">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ново съобщение от сайта</title>
</head>

<body style="margin:0; padding:0; background-color:#f1f5f9;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
        style="background-color:#f1f5f9; padding:32px 16px; font-family:'Segoe UI',Arial,sans-serif;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0"
                    style="max-width:600px; width:100%; background:#ffffff; border-radius:20px; overflow:hidden; box-shadow:0 12px 40px rgba(15,23,42,0.10);">

                    {{-- Header --}}
                    <tr>
                        <td style="background:linear-gradient(135deg,#f97316,#c2410c); padding:36px 32px; text-align:center;">
                            <p style="margin:0 0 6px; color:#ffedd5; font-size:12px; letter-spacing:2px; text-transform:uppercase; font-weight:700;">
                                Doctors Gonovski
                            </p>
                            <h1 style="margin:0; color:#ffffff; font-size:26px; font-weight:800;">Ново съобщение от сайта</h1>
                        </td>
                    </tr>

                    {{-- Details --}}
                    <tr>
                        <td style="padding:32px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px; color:#334155;">
                                <tr>
                                    <td style="padding:12px 16px; background:#f8fafc; border-radius:10px 10px 0 0; border-bottom:1px solid #eef2f7;">
                                        <strong style="color:#0f172a;">Име:</strong>&nbsp; {{ $data['fullName'] }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px; background:#f8fafc; border-bottom:1px solid #eef2f7;">
                                        <strong style="color:#0f172a;">Имейл:</strong>&nbsp;
                                        <a href="mailto:{{ $data['emailAddress'] }}" style="color:#ea580c; text-decoration:none;">{{ $data['emailAddress'] }}</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px; background:#f8fafc; border-radius:0 0 10px 10px;">
                                        <strong style="color:#0f172a;">Тема:</strong>&nbsp; {{ $data['subject'] }}
                                    </td>
                                </tr>
                            </table>

                            <h2 style="margin:28px 0 10px; font-size:16px; color:#ea580c;">Съобщение</h2>
                            <div style="background:#ffffff; border:1px solid #e2e8f0; border-left:3px solid #f97316; padding:16px 18px; border-radius:0 12px 12px 0; color:#334155; font-size:15px; line-height:1.7;">
                                {!! nl2br(e($data['message'])) !!}
                            </div>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="padding:20px 32px 32px; text-align:center; font-size:13px; color:#94a3b8; border-top:1px solid #eef2f7;">
                            © {{ date('Y') }} Doctors Gonovski · Кардиология &amp; Ортопедия · Пловдив
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
