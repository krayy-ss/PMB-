<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalonMuridController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\KepalaSekolahController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (Halaman Publik)
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicController::class, 'index'])->name('home');
Route::get('/informasi', [PublicController::class, 'informasi'])->name('public.informasi');
Route::get('/persyaratan', [PublicController::class, 'persyaratan'])->name('public.persyaratan');
Route::get('/alur-pendaftaran', [PublicController::class, 'alur'])->name('public.alur');
Route::get('/jadwal', [PublicController::class, 'jadwal'])->name('public.jadwal');
Route::get('/faq', [PublicController::class, 'faq'])->name('public.faq');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
Route::post('/daftar', [AuthController::class, 'register'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Reset Kata Sandi (OTP via Email)
|--------------------------------------------------------------------------
*/
Route::get('/lupa-password', [PasswordResetController::class, 'showRequest'])->name('password.request');
Route::post('/lupa-password', [PasswordResetController::class, 'sendOtp'])->name('password.email');
Route::get('/reset-password', [PasswordResetController::class, 'showReset'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');

/*
|--------------------------------------------------------------------------
| Email Verification Routes
|--------------------------------------------------------------------------
*/
Route::get('/email/verifikasi', [AuthController::class, 'showVerificationNotice'])->name('verification.notice');
Route::post('/email/verifikasi', [AuthController::class, 'verifyCode'])->name('verification.verify-code');
Route::post('/email/verifikasi/kirim-ulang', [AuthController::class, 'resendVerificationCode'])->name('verification.resend');
Route::get('/email/verifikasi/{id}/{hash}', [AuthController::class, 'verifyLink'])
    ->middleware('signed')
    ->name('verification.verify');

/*
|--------------------------------------------------------------------------
| Dokumen Privat (terproteksi)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->prefix('dokumen')->as('dokumen.')->group(function () {
    Route::get('/{dokumen}/lihat', [DokumenController::class, 'lihat'])->name('lihat');
    Route::get('/{dokumen}/unduh', [DokumenController::class, 'unduh'])->name('unduh');
});

/*
|--------------------------------------------------------------------------
| Calon santri Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified.email', 'role:calon_murid'])->prefix('calon-murid')->as('calon-murid.')->group(function () {
    Route::get('/dashboard', [CalonMuridController::class, 'dashboard'])->name('dashboard');
    Route::get('/data-diri', [CalonMuridController::class, 'dataDiri'])->name('data-diri');
    Route::post('/data-diri', [CalonMuridController::class, 'updateDataDiri'])->name('data-diri.update');

    Route::get('/orang-tua', [CalonMuridController::class, 'orangTua'])->name('orang-tua');
    Route::post('/orang-tua', [CalonMuridController::class, 'updateOrangTua'])->name('orang-tua.update');

    Route::get('/pendaftaran', [CalonMuridController::class, 'pendaftaran'])->name('pendaftaran');
    Route::post('/pendaftaran/simpan-jalur', [CalonMuridController::class, 'simpanJalur'])->name('simpan-jalur');
    Route::post('/pendaftaran/submit', [CalonMuridController::class, 'submitPendaftaran'])->name('submit-pendaftaran');

    Route::get('/ringkasan', [CalonMuridController::class, 'ringkasan'])->name('ringkasan');
    Route::get('/cetak-bukti', [CalonMuridController::class, 'cetakBukti'])->name('cetak-bukti');

    Route::get('/dokumen', [CalonMuridController::class, 'dokumen'])->name('dokumen');
    Route::post('/dokumen/upload', [CalonMuridController::class, 'uploadDokumen'])->name('upload-dokumen');

    Route::get('/status-seleksi', [CalonMuridController::class, 'statusSeleksi'])->name('status-seleksi');
    Route::get('/notifikasi', [CalonMuridController::class, 'notifikasi'])->name('notifikasi');

    Route::get('/profil', [CalonMuridController::class, 'profil'])->name('profil');
    Route::post('/profil', [CalonMuridController::class, 'updateProfil'])->name('profil.update');
});

/*
|--------------------------------------------------------------------------
| Admin PMB Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->as('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/calon-murid', [AdminController::class, 'calonMuridIndex'])->name('calon-murid.index');
    Route::get('/calon-murid/{id}', [AdminController::class, 'calonMuridDetail'])->name('calon-murid.show');

    Route::get('/pendaftaran', [AdminController::class, 'pendaftaranIndex'])->name('pendaftaran.index');
    Route::get('/pendaftaran/{id}', [AdminController::class, 'pendaftaranDetail'])->name('pendaftaran.show');
    Route::get('/pendaftaran/{id}/edit', [AdminController::class, 'pendaftaranEdit'])->name('pendaftaran.edit');
    Route::post('/pendaftaran/{id}/update', [AdminController::class, 'pendaftaranUpdate'])->name('pendaftaran.update');

    Route::get('/verifikasi-dokumen', [AdminController::class, 'verifikasiDokumenIndex'])->name('verifikasi.index');
    Route::get('/verifikasi-dokumen/{pendaftaranId}', [AdminController::class, 'verifikasiDokumenDetail'])->name('verifikasi.show');
    Route::post('/dokumen/{dokumenId}/setujui', [AdminController::class, 'setujuiDokumen'])->name('dokumen.setujui');
    Route::post('/dokumen/{dokumenId}/tolak', [AdminController::class, 'tolakDokumen'])->name('dokumen.tolak');
    Route::post('/dokumen/{dokumenId}/buka-akses', [AdminController::class, 'bukaAksesUnggahUlang'])->name('dokumen.buka-akses');
    Route::post('/pendaftaran/{pendaftaranId}/lanjut-seleksi', [AdminController::class, 'lanjutkanKeSeleksi'])->name('pendaftaran.lanjut-seleksi');

    Route::get('/seleksi', [AdminController::class, 'seleksiIndex'])->name('seleksi.index');
    Route::post('/seleksi/{id}/update', [AdminController::class, 'seleksiUpdate'])->name('seleksi.update');

    Route::get('/laporan', [AdminController::class, 'laporanIndex'])->name('laporan.index');
    Route::get('/laporan/cetak', [AdminController::class, 'laporanCetak'])->name('laporan.cetak');
    Route::get('/laporan/pdf', [AdminController::class, 'laporanPdf'])->name('laporan.pdf');

    Route::get('/notifikasi', [AdminController::class, 'notifikasiIndex'])->name('notifikasi');
    Route::get('/email', [AdminController::class, 'emailIndex'])->name('email.index');
    Route::get('/aktivitas', [AdminController::class, 'aktivitasIndex'])->name('aktivitas.index');
    Route::get('/profil', [AdminController::class, 'profil'])->name('profil');
    Route::post('/profil', [AdminController::class, 'updateProfil'])->name('profil.update');

    /*
    |--------------------------------------------------------------------------
    | Super Admin Only (Hak Akses Khusus)
    |--------------------------------------------------------------------------
    */
    Route::middleware('super_admin')->prefix('super-admin')->as('super-admin.')->group(function () {
        Route::get('/tahun-ajaran', [AdminController::class, 'tahunAjaranIndex'])->name('tahun-ajaran.index');
        Route::post('/tahun-ajaran', [AdminController::class, 'tahunAjaranStore'])->name('tahun-ajaran.store');
        Route::post('/tahun-ajaran/{id}/aktifkan', [AdminController::class, 'tahunAjaranAktifkan'])->name('tahun-ajaran.aktifkan');

        Route::get('/akun-admin', [AdminController::class, 'akunAdminIndex'])->name('akun-admin.index');
        Route::post('/akun-admin', [AdminController::class, 'akunAdminStore'])->name('akun-admin.store');
        Route::post('/akun-admin/{id}/toggle-aktif', [AdminController::class, 'akunAdminToggle'])->name('akun-admin.toggle');
        Route::post('/akun-admin/{id}/reset-password', [AdminController::class, 'akunAdminResetPassword'])->name('akun-admin.reset-password');
    });
});

/*
|--------------------------------------------------------------------------
| Kepala Sekolah Routes (Read-only)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:kepala_sekolah'])->prefix('kepala-sekolah')->as('kepala-sekolah.')->group(function () {
    Route::get('/dashboard', [KepalaSekolahController::class, 'dashboard'])->name('dashboard');
    Route::get('/laporan', [KepalaSekolahController::class, 'laporan'])->name('laporan');
    Route::get('/laporan/cetak', [KepalaSekolahController::class, 'laporanCetak'])->name('laporan.cetak');
    Route::get('/laporan/pdf', [KepalaSekolahController::class, 'laporanPdf'])->name('laporan.pdf');
    Route::get('/rekapitulasi', [KepalaSekolahController::class, 'rekapitulasi'])->name('rekapitulasi');
});
