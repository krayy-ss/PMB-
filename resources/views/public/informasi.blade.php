@extends('layouts.app')

@section('title', 'Informasi PSB & Jalur Pendidikan')

@section('content')
<div class="bg-green-gradient text-white py-5">
    <div class="container text-center">
        <h1 class="fw-bold font-display mb-2">Informasi PSB & Jalur Pendidikan</h1>
        <p class="text-white-50 lead mb-0">Pondok Pesantren Muslimin Indonesia Center (MIC)</p>
    </div>
</div>

<div class="container py-5">
    <!-- Profil Sekolah Section -->
    <div class="card card-modern p-4 p-md-5 mb-5 border-0 shadow-sm">
        <div class="row align-items-center g-4">
            <div class="col-md-3 text-center">
                <div class="d-inline-flex p-3 rounded-4 bg-light border border-2 shadow-sm" style="border-color: var(--mic-gold-500) !important;">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Resmi Pondok Pesantren MIC" class="img-fluid" style="max-height: 160px; object-fit: contain;">
                </div>
                <div class="mt-2">
                    <span class="badge bg-success-subtle text-success border px-3 py-1 rounded-pill small fw-semibold">Logo Resmi Lembaga</span>
                </div>
            </div>
            <div class="col-md-9">
                <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-green-mic bg-opacity-10 text-green-mic small fw-bold mb-2">
                    <i class="fa-solid fa-graduation-cap"></i> Profil Lembaga Pendidikan
                </div>
                <h3 class="fw-bold text-dark font-display mb-2">Pondok Pesantren Muslimin Indonesia Center (MIC)</h3>
                <p class="text-muted leading-relaxed mb-3">
                    Pondok Pesantren Muslimin Indonesia Center (MIC) merupakan lembaga pendidikan Islam terpadu berasrama (boarding school) yang memadukan kurikulum Kementerian Agama, tradisi keilmuan pesantren salaf, tahfidz Al-Qur'an mutqin, serta penguasaan sains dan teknologi global modern.
                </p>
                <div class="row g-2 pt-2 border-top">
                    <div class="col-sm-4">
                        <small class="text-muted d-block">NPSN / Izin Operasional</small>
                        <strong class="text-dark">69987123 / Kemenag RI</strong>
                    </div>
                    <div class="col-sm-4">
                        <small class="text-muted d-block">Status Akreditasi</small>
                        <strong class="text-success"><i class="fa-solid fa-certificate me-1"></i> Terakreditasi "A" (Unggul)</strong>
                    </div>
                    <div class="col-sm-4">
                        <small class="text-muted d-block">Jenjang Pendidikan</small>
                        <strong class="text-dark">MTs, MA, & Tahfidz</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Notice box explaining Jalur Pendidikan -->
    <div class="alert alert-info card-modern border-0 border-start border-primary border-4 p-4 mb-5">
        <h5 class="fw-bold text-dark"><i class="fa-solid fa-circle-info text-primary me-2"></i> Ketentuan Jalur Pendidikan PSB MIC</h5>
        <p class="text-muted mb-0">
            Sistem PSB MIC menerapkan 3 pilihan <strong>Jalur Pendidikan</strong>: <strong>MTs MIC</strong>, <strong>MA MIC</strong>, dan <strong>Tahfidz MIC</strong>. Setiap calon Santri diwajibkan memilih salah satu jalur pendidikan sesuai jenjang yang ingin ditempuh.
        </p>
    </div>

    <!-- 3 Jalur Cards -->
    <div class="row g-4 mb-5">
        <!-- MTs MIC -->
        <div class="col-lg-4">
            <div class="card card-modern h-100 p-4 border-top border-4 border-success">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="badge bg-success-subtle text-success border px-3 py-2 rounded-pill fw-bold">Jenjang MTs</span>
                    <span class="badge bg-light text-dark border">Akreditasi A</span>
                </div>
                <h3 class="fw-bold text-dark font-display">MTs MIC</h3>
                <h6 class="text-muted mb-3">Madrasah Tsanawiyah Terpadu</h6>
                <p class="text-muted small">
                    Pendidikan setingkat SMP dengan penguatan tahfidz Al-Qur'an 5 Juz, penguasaan dwi-bahasa (Arab & Inggris), serta kurikulum sains modern.
                </p>
                <hr>
                <h6 class="fw-bold small text-uppercase text-green-mic">Fasilitas & Keunggulan:</h6>
                <ul class="small text-muted ps-3 mb-4">
                    <li>Asrama santri ber-AC & sarana olahraga lengkap</li>
                    <li>Laboratorium Komputer & IPA standar nasional</li>
                    <li>Bimbingan olimpiade sains & tahfidz intensif</li>
                    <li>Program pembiasaan ibadah & akhlakul karimah</li>
                </ul>
                <div class="mt-auto">
                    <a href="{{ route('register') }}" class="btn btn-mic-primary w-100">Daftar MTs MIC</a>
                </div>
            </div>
        </div>

        <!-- MA MIC -->
        <div class="col-lg-4">
            <div class="card card-modern h-100 p-4 border-top border-4 border-warning">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="badge bg-warning-subtle text-warning border px-3 py-2 rounded-pill fw-bold">Jenjang MA</span>
                    <span class="badge bg-light text-dark border">Akreditasi A Unggul</span>
                </div>
                <h3 class="fw-bold text-dark font-display">MA MIC</h3>
                <h6 class="text-muted mb-3">Madrasah Aliyah Unggulan</h6>
                <p class="text-muted small">
                    Pendidikan setingkat SMA dengan peminatan MIPA & Keagamaan. Mempersiapkan santri tembus PTN favorit (UI, ITB, UGM) dan Universitas Timur Tengah (Al-Azhar Mesir, Madinah).
                </p>
                <hr>
                <h6 class="fw-bold small text-uppercase text-green-mic">Fasilitas & Keunggulan:</h6>
                <ul class="small text-muted ps-3 mb-4">
                    <li>Bimbingan UTBK & Seleksi Timur Tengah terprogram</li>
                    <li>Kajian Kitab Kuning mu'tabarah & Dirasah Islamiyah</li>
                    <li>Tahfidz bersanad hingga 30 Juz bagi santri peminatan</li>
                    <li>Pengembangan riset sains dan inovasi teknologi</li>
                </ul>
                <div class="mt-auto">
                    <a href="{{ route('register') }}" class="btn btn-mic-gold w-100">Daftar MA MIC</a>
                </div>
            </div>
        </div>

        <!-- Tahfidz MIC -->
        <div class="col-lg-4">
            <div class="card card-modern h-100 p-4 border-top border-4 border-success">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="badge bg-success-subtle text-success border px-3 py-2 rounded-pill fw-bold">Program Tahfidz</span>
                    <span class="badge bg-light text-dark border">Salaf-Modern</span>
                </div>
                <h3 class="fw-bold text-dark font-display">Tahfidz MIC</h3>
                <h6 class="text-muted mb-3">Tahfidz Al-Qur'an & Kajian Kitab</h6>
                <p class="text-muted small">
                    Jalur khusus bagi santri yang ingin mendalami keilmuan turots Islam (Fiqih, Nahwu-Shorof, Tafsir, Hadits) serta tahfidz Al-Qur'an 30 Juz secara mutqin.
                </p>
                <hr>
                <h6 class="fw-bold small text-uppercase text-green-mic">Fasilitas & Keunggulan:</h6>
                <ul class="small text-muted ps-3 mb-4">
                    <li>Halaqah Al-Qur'an bersama masyaikh dan huffadz bersanad</li>
                    <li>Khataman kitab-kitab induk ulama mu'tabar</li>
                    <li>Metode pembelajaran sorogan, bandongan & muhawarah</li>
                    <li>Kaderisasi ulama dan da'i berintegritas tinggi</li>
                </ul>
                <div class="mt-auto">
                    <a href="{{ route('register') }}" class="btn btn-mic-primary w-100">Daftar Tahfidz MIC</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
