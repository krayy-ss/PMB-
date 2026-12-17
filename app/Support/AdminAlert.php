<?php

namespace App\Support;

use App\Models\Notification;
use App\Models\User;

/**
 * Pemberitahuan in-app untuk admin PSB MIC.
 *
 * Pesan sengaja tidak memuat kode OTP, kata sandi, atau kredensial SMTP.
 * Alamat email akun yang terdampak boleh ditampilkan karena admin perlu
 * mengetahui akun mana yang bermasalah.
 */
class AdminAlert
{
    public static function otpGagal(User $user, string $jenis, string $kategori): void
    {
        $label = $jenis === 'reset' ? 'reset kata sandi' : 'verifikasi email';

        Notification::sendToAdmins(
            'Pengiriman OTP Gagal',
            "Kode OTP {$label} untuk akun {$user->email} gagal dikirim (kategori: {$kategori}). "
            .'Periksa konfigurasi email pada menu Pemantauan Email.',
            route('admin.email.index')
        );
    }

    public static function pendaftarBaru(User $user): void
    {
        Notification::sendToAdmins(
            'Pendaftar Baru',
            "Akun calon santri baru dibuat: {$user->name} ({$user->email}).",
            route('admin.calon-murid.index')
        );
    }
}
