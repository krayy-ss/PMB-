<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email PSB MIC</title>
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
                                Terima kasih telah mendaftar di sistem Penerimaan Murid Baru (PMB) MIC.
                                Gunakan kode OTP berikut untuk memverifikasi alamat email Anda:
                            </p>

                            <div style="text-align:center; margin:24px 0;">
                                <span style="display:inline-block; padding:14px 28px; background-color:#f0fdf4; border:2px dashed #0f5c38; border-radius:10px; font-size:30px; font-weight:bold; letter-spacing:8px; color:#0f5c38;">
                                    {{ $code }}
                                </span>
                            </div>

                            <p style="margin:0 0 18px; line-height:1.6;">
                                Kode OTP berlaku selama <strong>{{ $expiryMinutes }} menit</strong>. Anda juga dapat mengklik tautan verifikasi berikut:
                            </p>

                            <p style="text-align:center; margin:0 0 22px;">
                                <a href="{{ $verificationUrl }}" style="display:inline-block; background-color:#0f5c38; color:#ffffff; text-decoration:none; padding:12px 24px; border-radius:8px; font-weight:bold;">
                                    Verifikasi Email Sekarang
                                </a>
                            </p>

                            <p style="margin:0; font-size:12px; color:#6b7280; line-height:1.6;">
                                Jika tombol di atas tidak berfungsi, salin tautan berikut ke browser Anda:<br>
                                <span style="word-break:break-all;">{{ $verificationUrl }}</span>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 24px; background-color:#f9fafb; border-top:1px solid #e5e7eb; font-size:12px; color:#6b7280; text-align:center;">
                            Jika Anda tidak merasa mendaftar di PSB MIC, abaikan email ini.
                            Jangan bagikan kode OTP kepada siapa pun.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
