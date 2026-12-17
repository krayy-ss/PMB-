@extends('layouts.app')

@section('title', 'Alur Pendaftaran PSB MIC')

@section('content')
<div class="bg-green-gradient text-white py-5">
    <div class="container text-center">
        <h1 class="fw-bold font-display mb-2">Alur Pendaftaran PSB MIC</h1>
        <p class="text-white-50 lead mb-0">10 Langkah Mudah Pendaftaran Online Pondok Pesantren MIC</p>
    </div>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card card-modern p-4 p-md-5">
                <div class="step-timeline">
                    <div class="step-item">
                        <div class="step-icon">1</div>
                        <h5 class="fw-bold text-dark font-display mb-1">Registrasi Akun</h5>
                        <p class="text-muted small">Calon santri membuat akun PSB baru dengan mengisi nama lengkap, email/username, nomor handphone aktif, dan password.</p>
                    </div>

                    <div class="step-item">
                        <div class="step-icon">2</div>
                        <h5 class="fw-bold text-dark font-display mb-1">Login ke Sistem PSB</h5>
                        <p class="text-muted small">Masuk menggunakan email/nomor handphone dan password yang telah didaftarkan untuk mengakses Dashboard Calon Santri.</p>
                    </div>

                    <div class="step-item">
                        <div class="step-icon">3</div>
                        <h5 class="fw-bold text-dark font-display mb-1">Isi Data Calon Santri</h5>
                        <p class="text-muted small">Lengkapi formulir identitas diri meliputi NISN, NIK, tempat tanggal lahir, jenis kelamin, agama, alamat domisili lengkap, NPSN sekolah asal, dan status penerima bantuan pendidikan.</p>
                    </div>

                    <div class="step-item">
                        <div class="step-icon">4</div>
                        <h5 class="fw-bold text-dark font-display mb-1">Isi Data Orang Tua / Wali</h5>
                        <p class="text-muted small">Isi rincian biodata ayah kandung, ibu kandung, serta data wali (wali bersifat opsional jika calon santri bersama orang tua).</p>
                    </div>

                    <div class="step-item">
                        <div class="step-icon">5</div>
                        <h5 class="fw-bold text-dark font-display mb-1">Pilih Jalur Pendidikan</h5>
                        <p class="text-muted small">Calon santri wajib memilih salah satu dari 3 pilihan Jalur Pendidikan: <strong>MTs MIC</strong>, <strong>MA MIC</strong>, atau <strong>Tahfidz MIC</strong>.</p>
                    </div>

                    <div class="step-item">
                        <div class="step-icon">6</div>
                        <h5 class="fw-bold text-dark font-display mb-1">Upload Dokumen Persyaratan</h5>
                        <p class="text-muted small">Unggah seluruh berkas wajib: Pas Foto, Akta Kelahiran, KK, Ijazah/SKL (cukup salah satu), dan Nilai Rapor Terakhir (format JPG, PNG, atau PDF).</p>
                    </div>

                    <div class="step-item">
                        <div class="step-icon">7</div>
                        <h5 class="fw-bold text-dark font-display mb-1">Submit Pendaftaran</h5>
                        <p class="text-muted small">Setelah seluruh data dan berkas lengkap, klik Submit. Sistem akan menerbitkan <strong>Nomor Pendaftaran Otomatis</strong> (contoh: <code>PSB-2026-001</code>) dan tanggal pendaftaran resmi.</p>
                    </div>

                    <div class="step-item">
                        <div class="step-icon">8</div>
                        <h5 class="fw-bold text-dark font-display mb-1">Verifikasi Dokumen oleh Admin PSB</h5>
                        <p class="text-muted small">Panitia Admin PSB memeriksa dokumen yang diunggah. Jika disetujui, berkas dinyatakan lengkap. Jika ada berkas ditolak, calon santri dapat melihat alasan penolakan dan mengunggah ulang.</p>
                    </div>

                    <div class="step-item">
                        <div class="step-icon">9</div>
                        <h5 class="fw-bold text-dark font-display mb-1">Proses Seleksi & Tes</h5>
                        <p class="text-muted small">Calon santri yang berkasnya lengkap melanjutkan ke tahapan seleksi (tes potensi akademik, membaca Al-Qur'an, dan wawancara santri & wali santri).</p>
                    </div>

                    <div class="step-item mb-0">
                        <div class="step-icon bg-gold-gradient text-white"><i class="fa-solid fa-flag-checkered"></i></div>
                        <h5 class="fw-bold text-dark font-display mb-1">Pengumuman Kelulusan & Bukti Pendaftaran</h5>
                        <p class="text-muted small mb-0">Hasil kelulusan diumumkan langsung melalui dashboard calon santri. Calon santri yang diterima dapat mencetak Bukti Pendaftaran dan Kelulusan resmi.</p>
                    </div>
                </div>

                <div class="text-center mt-5 pt-3 border-top">
                    <a href="{{ route('register') }}" class="btn btn-mic-primary btn-lg px-4">
                        <i class="fa-solid fa-file-pen me-2"></i> Mulai Pendaftaran Sekarang
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
