@extends('layouts.dashboard')

@section('title', 'Dashboard Admin PSB')
@section('page_title', 'Dashboard Admin PSB')
@section('page_subtitle', 'Panel monitoring, verifikasi pendaftaran, dan laporan PSB MIC')

@section('content')
<!-- Header Stats Overview -->
<div class="row g-3 mb-4">
    <!-- Total Pendaftar -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100 border-start border-4 border-success">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">Total Seluruh Pendaftar</span>
                <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <i class="fa-solid fa-users fs-5"></i>
                </div>
            </div>
            <h3 class="fw-bold text-dark font-display mb-0">{{ $totalPendaftar }}</h3>
            <small class="text-muted">Santri terdaftar di sistem</small>
        </div>
    </div>

    <!-- Total MTs MIC -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100 border-start border-4 border-primary">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">Jalur MTs MIC</span>
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <i class="fa-solid fa-graduation-cap fs-5"></i>
                </div>
            </div>
            <h3 class="fw-bold text-primary font-display mb-0">{{ $totalMts }}</h3>
            <small class="text-muted">Pendaftar Madrasah Tsanawiyah</small>
        </div>
    </div>

    <!-- Total MA MIC -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100 border-start border-4 border-warning">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">Jalur MA MIC</span>
                <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <i class="fa-solid fa-award fs-5"></i>
                </div>
            </div>
            <h3 class="fw-bold text-warning font-display mb-0">{{ $totalMa }}</h3>
            <small class="text-muted">Pendaftar Madrasah Aliyah</small>
        </div>
    </div>

    <!-- Total Tahfidz MIC -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100 border-start border-4 border-success">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">Jalur Tahfidz MIC</span>
                <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <i class="fa-solid fa-book-quran fs-5"></i>
                </div>
            </div>
            <h3 class="fw-bold text-success font-display mb-0">{{ $totalMadin }}</h3>
            <small class="text-muted">Pendaftar Tahfidz MIC</small>
        </div>
    </div>
</div>

<!-- Secondary Status Row -->
<div class="row g-3 mb-4">
    <!-- Dokumen Menunggu Verifikasi -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100 bg-warning-subtle border-0">
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="text-dark small fw-bold">Menunggu Verifikasi</span>
                <i class="fa-solid fa-file-circle-exclamation text-warning fs-4"></i>
            </div>
            <h3 class="fw-bold text-dark font-display mb-1">{{ $menungguVerifikasi }}</h3>
            <small class="text-muted">{{ $dokumenPendingCount }} berkas perlu ditinjau</small>
            <div class="mt-2">
                <a href="{{ route('admin.verifikasi.index') }}" class="btn btn-warning btn-sm w-100 fw-semibold text-dark">
                    Verifikasi Dokumen &raquo;
                </a>
            </div>
        </div>
    </div>

    <!-- Dalam Proses Seleksi -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100 bg-info-subtle border-0">
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="text-dark small fw-bold">Dalam Proses Seleksi</span>
                <i class="fa-solid fa-spinner text-info fs-4"></i>
            </div>
            <h3 class="fw-bold text-dark font-display mb-1">{{ $dalamSeleksi }}</h3>
            <small class="text-muted">Sedang mengikuti tahapan ujian</small>
            <div class="mt-2">
                <a href="{{ route('admin.seleksi.index') }}" class="btn btn-info btn-sm w-100 fw-semibold text-dark">
                    Kelola Seleksi &raquo;
                </a>
            </div>
        </div>
    </div>

    <!-- Total Diterima -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100 bg-success-subtle border-0">
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="text-dark small fw-bold">Total Diterima</span>
                <i class="fa-solid fa-circle-check text-success fs-4"></i>
            </div>
            <h3 class="fw-bold text-success font-display mb-1">{{ $diterima }}</h3>
            <small class="text-muted">Santri baru dinyatakan lulus</small>
            <div class="mt-2">
                <a href="{{ route('admin.laporan.index', ['jenis' => 'hasil_seleksi']) }}" class="btn btn-success btn-sm w-100 fw-semibold">
                    Hasil Kelulusan &raquo;
                </a>
            </div>
        </div>
    </div>

    <!-- Total Ditolak -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100 bg-danger-subtle border-0">
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="text-dark small fw-bold">Total Ditolak</span>
                <i class="fa-solid fa-circle-xmark text-danger fs-4"></i>
            </div>
            <h3 class="fw-bold text-danger font-display mb-1">{{ $totalDitolak }}</h3>
            <small class="text-muted">Belum memenuhi kuota seleksi</small>
            <div class="mt-2">
                <a href="{{ route('admin.seleksi.index', ['status_kelulusan' => 'Ditolak']) }}" class="btn btn-danger btn-sm w-100 fw-semibold">
                    Daftar Ditolak &raquo;
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Breakdown Jalur Pendidikan & Pendaftar Terbaru -->
<div class="row g-4">
    <!-- Diagram / Rekap Bar Jalur Pendidikan -->
    <div class="col-lg-5">
        <div class="card card-modern p-4 h-100">
            <h5 class="fw-bold text-dark font-display mb-3">
                <i class="fa-solid fa-chart-pie text-green-mic me-2"></i> Proporsi Jalur Pendidikan
            </h5>
            <p class="text-muted small mb-4">
                Distribusi peminat santri baru pada masing-masing <strong>Jalur Pendidikan</strong> PSB MIC:
            </p>

            @php
                $pMts = $totalPendaftar > 0 ? round(($totalMts / $totalPendaftar) * 100, 1) : 0;
                $pMa = $totalPendaftar > 0 ? round(($totalMa / $totalPendaftar) * 100, 1) : 0;
                $pMadin = $totalPendaftar > 0 ? round(($totalMadin / $totalPendaftar) * 100, 1) : 0;
            @endphp

            <div class="mb-4">
                <div class="d-flex justify-content-between small fw-bold mb-1">
                    <span><i class="fa-solid fa-graduation-cap text-primary me-1"></i> MTs MIC</span>
                    <span>{{ $totalMts }} Santri ({{ $pMts }}%)</span>
                </div>
                <div class="progress" style="height: 12px;">
                    <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $pMts }}%"></div>
                </div>
            </div>

            <div class="mb-4">
                <div class="d-flex justify-content-between small fw-bold mb-1">
                    <span><i class="fa-solid fa-award text-warning me-1"></i> MA MIC</span>
                    <span>{{ $totalMa }} Santri ({{ $pMa }}%)</span>
                </div>
                <div class="progress" style="height: 12px;">
                    <div class="progress-bar bg-warning" role="progressbar" style="width: {{ $pMa }}%"></div>
                </div>
            </div>

            <div class="mb-4">
                <div class="d-flex justify-content-between small fw-bold mb-1">
                    <span><i class="fa-solid fa-book-quran text-success me-1"></i> Tahfidz MIC</span>
                    <span>{{ $totalMadin }} Santri ({{ $pMadin }}%)</span>
                </div>
                <div class="progress" style="height: 12px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: {{ $pMadin }}%"></div>
                </div>
            </div>

            <div class="p-3 rounded bg-light border mt-auto small">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-muted">Total Keseluruhan Pendaftar:</span>
                    <strong class="text-dark fs-6">{{ $totalPendaftar }} Orang</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- 5 Pendaftar Terbaru -->
    <div class="col-lg-7">
        <div class="card card-modern p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="fw-bold text-dark font-display mb-0">
                    <i class="fa-solid fa-clock-rotate-left text-gold-mic me-2"></i> Pendaftar Terbaru
                </h5>
                <a href="{{ route('admin.pendaftaran.index') }}" class="btn btn-sm btn-outline-secondary">
                    Lihat Semua &raquo;
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Pendaftaran</th>
                            <th>Nama Calon Murid</th>
                            <th>Jalur Pendidikan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendaftarTerbaru as $p)
                            <tr>
                                <td class="fw-bold text-green-mic">{{ $p->nomor_pendaftaran }}</td>
                                <td>{{ $p->calonMurid->nama_lengkap }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $p->jalur_pendidikan }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ $p->getStatusPendaftaranBadgeClass() }}">{{ $p->status_pendaftaran }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('admin.pendaftaran.show', $p->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Belum ada data pendaftar masuk.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
