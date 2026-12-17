<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Kata Sandi PSB MIC</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f8; font-family:Arial, Helvetica, sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6f8; padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px; background-color:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background-color:#0f5c38; padding:24px; text-align:center;">
                            <h1 style="margin:0; color:#ffffff; font-size:22px;">PSB MIC</h1>
                            <p style="margin:6px 0 0; color:#d1fae5; font-size:13px;">Pondok Pesantren Muslimin Indonesia Center</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 24px;">
                            <p style="margin:0 0 12px;">Assalamu'alaikum, <strong>{{ $user->name }}</strong>.</p>
                            <p style="margin:0 0 18px; line-height:1.6;">
                                Kami menerima permintaan untuk mereset kata sandi akun PSB MIC Anda.
                                Gunakan kode OTP berikut untuk membuat kata sandi baru:
                            </p>

                            <div style="text-align:center; margin:24px 0;">
                                <span style="display:inline-block; padding:14px 28px; background-color:#f0fdf4; border:2px dashed #0f5c38; border-radius:10px; font-size:30px; font-weight:bold; letter-spacing:8px; color:#0f5c38;">
                                    {{ $code }}
                                </span>
                            </div>

                            <p style="margin:0 0 18px; line-height:1.6;">
                                Kode OTP berlaku selama <strong>{{ $expiryMinutes }} menit</strong> dan hanya dapat digunakan satu kali.
                            </p>

                            <p style="margin:0; font-size:12px; color:#6b7280; line-height:1.6;">
                                Jika Anda tidak meminta reset kata sandi, abaikan email ini. Kata sandi Anda tidak akan berubah.
                                Jangan bagikan kode OTP kepada siapa pun.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 24px; background-color:#f9fafb; border-top:1px solid #e5e7eb; font-size:12px; color:#6b7280; text-align:center;">
                            Email ini dikirim otomatis oleh sistem PSB MIC.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
