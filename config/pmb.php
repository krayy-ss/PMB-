<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tahun Penerimaan Murid Baru (Nilai Awal)
    |--------------------------------------------------------------------------
    |
    | Nilai ini hanya dipakai sebagai nilai awal saat tabel tahun_ajarans
    | belum memiliki data. Tahun penerimaan yang berlaku sehari-hari disimpan
    | di database dan diubah oleh Super Admin melalui menu Tahun Ajaran.
    |
    | Usia calon murid dihitung dengan rumus:
    |     Usia = Tahun Penerimaan - Tahun Lahir
    | Bulan dan tanggal lahir tidak lagi memengaruhi perhitungan.
    |
    */
    'tahun_penerimaan' => (int) env('PMB_TAHUN_PENERIMAAN', 2026),

    /*
    |--------------------------------------------------------------------------
    | Verifikasi Email (OTP)
    |--------------------------------------------------------------------------
    */
    'otp' => [
        'expiry_minutes' => (int) env('PMB_OTP_EXPIRY_MINUTES', 15),
        'resend_cooldown_seconds' => (int) env('PMB_OTP_RESEND_COOLDOWN_SECONDS', 60),
        'max_verify_attempts' => (int) env('PMB_OTP_MAX_VERIFY_ATTEMPTS', 5),
        'max_resend_per_hour' => (int) env('PMB_OTP_MAX_RESEND_PER_HOUR', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Reset Kata Sandi (OTP)
    |--------------------------------------------------------------------------
    */
    'password_reset' => [
        'expiry_minutes' => (int) env('PMB_RESET_EXPIRY_MINUTES', 15),
        'resend_cooldown_seconds' => (int) env('PMB_RESET_RESEND_COOLDOWN_SECONDS', 60),
        'max_verify_attempts' => (int) env('PMB_RESET_MAX_VERIFY_ATTEMPTS', 5),
        'max_resend_per_hour' => (int) env('PMB_RESET_MAX_RESEND_PER_HOUR', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Batas Usia per Jalur Pendidikan
    |--------------------------------------------------------------------------
    |
    | null berarti jalur tersebut tidak menerapkan batasan usia.
    | Batas minimum dan maksimum dihitung dari selisih tahun penerimaan dan
    | tahun lahir, tanpa memperhatikan bulan atau tanggal lahir.
    | Usia 15 tahun memenuhi rentang MTs (12-15) sekaligus MA (15-21).
    |
    */
    'batas_usia' => [
        'MTs MIC' => [
            'min' => 12,
            'max' => 15,
        ],
        'MA MIC' => [
            'min' => 15,
            'max' => 21,
        ],
        'Tahfidz MIC' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Jenjang Pendidikan Sebelumnya yang Diperbolehkan
    |--------------------------------------------------------------------------
    |
    | Tahfidz MIC tidak dibatasi usia, tetapi calon santri tetap harus
    | mengisi jenjang pendidikan sebelumnya dan memenuhi persyaratan
    | administrasi sekolah.
    |
    */
    'jenjang_pendidikan_sebelumnya' => [
        'MTs MIC' => ['SD/MI'],
        'MA MIC' => ['SMP/MTs'],
        'Tahfidz MIC' => ['SD/MI', 'SMP/MTs', 'SMA/MA/SMK', 'Lainnya'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Syarat Ijazah per Jalur Pendidikan
    |--------------------------------------------------------------------------
    */
    'syarat_ijazah' => [
        'MTs MIC' => 'Ijazah SD/MI atau sederajat',
        'MA MIC' => 'Ijazah SMP/MTs atau sederajat',
        'Tahfidz MIC' => 'Mengikuti persyaratan administrasi sekolah',
    ],

];
