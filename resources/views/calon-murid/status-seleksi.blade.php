@extends('layouts.dashboard')

@section('title', 'Status Seleksi PSB')
@section('page_title', 'Status Seleksi PSB')
@section('page_subtitle', 'Informasi jadwal tes seleksi, nilai, dan pengumuman hasil kelulusan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <!-- Main Result Announcement Banner -->
        @if($seleksi && $seleksi->status_kelulusan === 'Diterima')
            <div class="card card-modern border-0 text-white bg-green-gradient p-4 p-md-5 mb-4 shadow-lg text-center">
                <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 72px; height: 72px;">
                    <i class="fa-solid fa-trophy fa-2x text-warning"></i>
                </div>
                <h3 class="fw-bold font-display text-white mb-2">ALHAMDULILLAH, ANDA DINYATAKAN DITERIMA!</h3>
                <p class="lead text-white-50 mb-4" style="max-width: 650px; margin: 0 auto;">
                    Selamat kepada Ananda <strong>{{ $calonMurid->nama_lengkap }}</strong>, Anda dinyatakan resmi <strong>LULUS SELEKSI</strong> sebagai santri baru pada Jalur Pendidikan <strong>{{ $pendaftaran->jalur_pendidikan }}</strong> Pondok Pesantren Muslimin Indonesia Center (MIC).
                </p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="{{ route('calon-murid.cetak-bukti') }}" target="_blank" class="btn btn-mic-gold btn-lg px-4">
                        <i class="fa-solid fa-print me-2"></i> Cetak Bukti Kelulusan
                    </a>
                </div>
            </div>
        @elseif($seleksi && $seleksi->status_kelulusan === 'Ditolak')
            <div class="card card-modern border-0 bg-danger text-white p-4 p-md-5 mb-4 shadow-lg text-center">
                <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 72px; height: 72px;">
                    <i class="fa-solid fa-heart-crack fa-2x text-danger"></i>
                </div>
                <h3 class="fw-bold font-display text-white mb-2">MOHON MAAF, BELUM BERHASIL</h3>
                <p class="lead text-white-50 mb-0" style="max-width: 650px; margin: 0 auto;">
                    Berdasarkan hasil rapat panitia seleksi, Anda belum memenuhi kuota penerimaan pada periode ini. Tetap semangat dalam menuntut ilmu!
                </p>
            </div>
        @else
            <div class="card card-modern p-4 mb-4 border-start border-4 border-primary">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <span class="badge bg-primary px-3 py-2 rounded-pill small fw-bold mb-2">TAHAPAN SELEKSI</span>
                        <h4 class="fw-bold text-dark font-display mb-1">Tahap Seleksi PSB MIC</h4>
                        <p class="text-muted small mb-0">Seleksi meliputi tes potensi akademik, kemampuan membaca Al-Qur'an, dan wawancara santri & wali santri.</p>
                    </div>
                    <span class="badge {{ $seleksi ? $seleksi->getStatusKelulusanBadgeClass() : 'bg-secondary' }} px-3 py-2 fs-6">
                        {{ $seleksi ? $seleksi->status_kelulusan : 'Belum Seleksi' }}
                    </span>
                </div>
            </div>
        @endif

        <!-- Rincian Data Seleksi Card -->
        <div class="card card-modern p-4 p-md-5 mb-4">
            <h5 class="fw-bold text-dark font-display pb-3 border-bottom mb-4">
                <i class="fa-solid fa-clipboard-list text-green-mic me-2"></i> Rincian Jadwal & Penilaian Seleksi
            </h5>

            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <tbody>
                        <tr>
                            <th class="bg-light text-muted small" style="width: 35%;">Nomor Pendaftaran</th>
                            <td class="fw-bold text-green-mic">{{ $pendaftaran->nomor_pendaftaran ?? 'Belum Terbit' }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">Jalur Pendidikan</th>
                            <td class="fw-semibold text-dark">{{ $pendaftaran->jalur_pendidikan ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">Status Kelulusan</th>
                            <td>
                                @if($seleksi)
                                    <span class="badge {{ $seleksi->getStatusKelulusanBadgeClass() }} px-3 py-2 fs-6">
                                        {{ $seleksi->status_kelulusan }}
                                    </span>
                                @else
                                    <span class="badge bg-secondary px-3 py-2">Belum Seleksi</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">Jadwal Pelaksanaan Tes</th>
                            <td>
                                @if($seleksi && $seleksi->jadwal_seleksi)
                                    <span class="fw-bold text-dark"><i class="fa-regular fa-calendar-check text-success me-1"></i> {{ $seleksi->jadwal_seleksi->translatedFormat('l, d F Y - H:i') }} WIB</span>
                                @else
                                    <span class="text-muted">Akan diumumkan panitia setelah verifikasi berkas selesai</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">Ruang / Lokasi Ujian</th>
                            <td>
                                {{ $seleksi && $seleksi->lokasi_ruang ? $seleksi->lokasi_ruang : 'Gedung Seleksi Kampus MIC' }}
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">Nilai Rata-rata Seleksi</th>
                            <td>
                                @if($seleksi && $seleksi->nilai)
                                    <span class="h4 fw-bold text-success font-display mb-0">{{ number_format($seleksi->nilai, 2) }}</span> / 100
                                @else
                                    <span class="text-muted">Nilai belum diinput oleh penguji</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">Catatan Penguji</th>
                            <td>
                                {{ $seleksi && $seleksi->catatan_seleksi ? $seleksi->catatan_seleksi : 'Belum ada catatan evaluasi khusus.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 pt-3 border-top text-end">
                <a href="{{ route('calon-murid.dashboard') }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
