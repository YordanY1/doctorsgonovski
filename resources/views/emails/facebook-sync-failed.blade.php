<!DOCTYPE html>
<html lang="bg">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Синхронизацията с Facebook спря</title>
</head>

<body style="margin:0; padding:0; background-color:#f1f5f9;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
        style="background-color:#f1f5f9; padding:32px 16px; font-family:'Segoe UI',Arial,sans-serif;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0"
                    style="max-width:600px; width:100%; background:#ffffff; border-radius:20px; overflow:hidden; box-shadow:0 12px 40px rgba(15,23,42,0.10);">
                    <tr>
                        <td style="background:linear-gradient(135deg,#f97316,#c2410c); padding:36px 32px; text-align:center;">
                            <p style="margin:0 0 6px; color:#ffedd5; font-size:12px; letter-spacing:2px; text-transform:uppercase; font-weight:700;">
                                Doctors Gonovski
                            </p>
                            <h1 style="margin:0; color:#ffffff; font-size:24px; font-weight:800;">Синхронизацията с Facebook спря</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px; font-size:15px; line-height:1.6; color:#334155;">
                            <p style="margin:0 0 16px;">Новите постове от Facebook страницата не се прехвърлят в блога. Грешката е:</p>
                            <p style="margin:0 0 24px; padding:14px 16px; background:#fef2f2; border-radius:10px; color:#991b1b; font-family:Menlo,Consolas,monospace; font-size:13px;">
                                {{ $reason }}
                            </p>
                            <p style="margin:0 0 8px;"><strong style="color:#0f172a;">Най-честа причина:</strong> токенът е невалиден — сменена парола във Facebook или отнет достъп до страницата.</p>
                            <p style="margin:0;">Генерирайте нов Page token, сложете го във <code>FACEBOOK_PAGE_TOKEN</code> в .env на сървъра и изпълнете <code>php artisan config:clear</code>. Следващото известие ще дойде най-рано след 24 часа.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
