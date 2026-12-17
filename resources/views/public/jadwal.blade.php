@extends('layouts.app')

@section('title', 'Jadwal PSB MIC 2026/2027')

@section('content')
<div class="bg-green-gradient text-white py-5">
    <div class="container text-center">
        <h1 class="fw-bold font-display mb-2">Jadwal & Agenda PSB MIC</h1>
        <p class="text-white-50 lead mb-0">Kalender Penerimaan Santri Baru Tahun Ajaran 2026/2027</p>
    </div>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- Gelombang 1 -->
            <div class="card card-modern p-4 p-md-5 mb-4 border-start border-5 border-success">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <div>
                        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fw-bold mb-2">SEDANG DIBUKA</span>
                        <h3 class="fw-bold text-dark font-display mb-0">Gelombang 1 (Jalur Prestasi & Reguler Awal)</h3>
                    </div>
                    <a href="{{ route('register') }}" class="btn btn-mic-gold mt-2 mt-md-0">Daftar Gelombang 1</a>
                </div>
                <p class="text-muted small">
                    Pendaftaran gelombang pertama diperuntukkan bagi calon santri berprestasi akademik, tahfidz Al-Qur'an, maupun reguler yang ingin mengamankan kuota lebih awal dengan benefit prioritas asrama.
                </p>
                <div class="table-responsive">
                    <table class="table table-bordered small">
                        <thead class="table-light">
                            <tr>
                                <th>Kegiatan</th>
                                <th>Jadwal Pelaksanaan</th>
                                <th>Tempat / Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-semibold">Pendaftaran & Unggah Berkas</td>
                                <td class="text-success fw-bold">01 Oktober 2026 - 31 Desember 2026</td>
                                <td>Online via Website PSB MIC</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Verifikasi Berkas oleh Panitia</td>
                                <td>01 November 2026 - 05 Januari 2027</td>
                                <td>Pemeriksaan Berkas Digital</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Tes Seleksi & Wawancara</td>
                                <td>10 Januari 2027 (08.00 - 15.00 WIB)</td>
                                <td>Kampus Pesantren MIC / Online (Bagi luar pulau)</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Pengumuman Kelulusan</td>
                                <td class="text-primary fw-bold">15 Januari 2027</td>
                                <td>Dashboard Calon Santri</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Gelombang 2 -->
            <div class="card card-modern p-4 p-md-5 mb-4 border-start border-5 border-secondary">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <div>
                        <span class="badge bg-secondary-subtle text-secondary px-3 py-2 rounded-pill fw-bold mb-2">SEGERA HADIR</span>
                        <h3 class="fw-bold text-dark font-display mb-0">Gelombang 2 (Jalur Reguler Umum)</h3>
                    </div>
                    <button class="btn btn-outline-secondary mt-2 mt-md-0" disabled>Dibuka Februari 2027</button>
                </div>
                <p class="text-muted small">
                    Pendaftaran dibuka jika kuota pada gelombang pertama belum terpenuhi.
                </p>
                <div class="table-responsive">
                    <table class="table table-bordered small">
                        <thead class="table-light">
                            <tr>
                                <th>Kegiatan</th>
                                <th>Jadwal Pelaksanaan</th>
                                <th>Tempat / Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-semibold">Pendaftaran & Unggah Berkas</td>
                                <td>01 Februari 2027 - 30 April 2027</td>
                                <td>Online via Website PSB MIC</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Tes Seleksi & Wawancara</td>
                                <td>10 Mei 2027</td>
                                <td>Kampus Pesantren MIC</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Pengumuman Hasil</td>
                                <td>15 Mei 2027</td>
                                <td>Dashboard Calon Santri</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
