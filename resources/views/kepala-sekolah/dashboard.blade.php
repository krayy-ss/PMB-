@extends('layouts.dashboard')

@section('title', 'Dashboard Pimpinan Pondok')
@section('page_title', 'Dashboard Eksekutif Pimpinan Pondok')
@section('page_subtitle', 'Pemantauan data pendaftaran dan rekapitulasi penerimaan santri baru PSB MIC')

@section('content')
<!-- Read-Only Executive Notice -->
<div class="alert alert-info card-modern border-0 border-start border-primary border-4 p-3 mb-4">
    <div class="d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-shield-halved text-primary fs-4"></i>
            <div>
                <strong>Akses Eksekutif Read-Only:</strong> Anda memiliki wewenang untuk meninjau seluruh data statistik pendaftaran, rekapitulasi Jalur Pendidikan, dan mengunduh laporan resmi PSB MIC.
            </div>
        </div>
        <span class="badge bg-primary px-3 py-2">READ ONLY</span>
    </div>
</div>

<!-- Key Stat Cards (Section 21 of prompt) -->
<div class="row g-3 mb-4">
    <!-- Total Pendaftar -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100 border-start border-4 border-success">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">Total Seluruh Pendaftar</span>
                <i class="fa-solid fa-users text-success fs-4"></i>
            </div>
            <h3 class="fw-bold text-dark font-display mb-0">{{ $totalPendaftar }}</h3>
            <small class="text-muted">Calon santri baru terdata</small>
        </div>
    </div>

    <!-- Total MTs MIC -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100 border-start border-4 border-primary">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">Total MTs MIC</span>
                <i class="fa-solid fa-graduation-cap text-primary fs-4"></i>
            </div>
            <h3 class="fw-bold text-primary font-display mb-0">{{ $totalMts }}</h3>
            <small class="text-muted">Jenjang Madrasah Tsanawiyah</small>
        </div>
    </div>

    <!-- Total MA MIC -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100 border-start border-4 border-warning">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">Total MA MIC</span>
                <i class="fa-solid fa-award text-warning fs-4"></i>
            </div>
            <h3 class="fw-bold text-warning font-display mb-0">{{ $totalMa }}</h3>
            <small class="text-muted">Jenjang Madrasah Aliyah</small>
        </div>
    </div>

    <!-- Total Tahfidz MIC -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100 border-start border-4 border-success">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">Total Tahfidz MIC</span>
                <i class="fa-solid fa-book-quran text-success fs-4"></i>
            </div>
            <h3 class="fw-bold text-success font-display mb-0">{{ $totalMadin }}</h3>
            <small class="text-muted">Program Tahfidz & Kajian Kitab</small>
        </div>
    </div>
</div>

<!-- Secondary Statistics (Total Diterima & Total Ditolak) -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card card-modern p-4 bg-success-subtle border-0">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Hasil Seleksi: Total Diterima</span>
                    <h2 class="fw-bold text-success font-display mb-0">{{ $totalDiterima }} Santri</h2>
                    <small class="text-muted">Dinyatakan lulus seleksi masuk PMB MIC</small>
                </div>
                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                    <i class="fa-solid fa-circle-check fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card card-modern p-4 bg-danger-subtle border-0">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Hasil Seleksi: Total Ditolak</span>
                    <h2 class="fw-bold text-danger font-display mb-0">{{ $totalDitolak }} Santri</h2>
                    <small class="text-muted">Tidak memenuhi ambang batas nilai kuota</small>
                </div>
                <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                    <i class="fa-solid fa-circle-xmark fs-3"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Rekapitulasi Ringkas Jalur Pendidikan -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card card-modern p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark font-display mb-0">
                    <i class="fa-solid fa-chart-pie text-green-mic me-2"></i> Rekapitulasi Jalur Pendidikan
                </h5>
                <a href="{{ route('kepala-sekolah.rekapitulasi') }}" class="btn btn-sm btn-outline-secondary">
                    Detail Rekap &raquo;
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered align-middle small text-center mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-start">Jalur Pendidikan</th>
                            <th>Total Pendaftar</th>
                            <th>Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="text-start fw-bold text-primary">MTs MIC</td>
                            <td>{{ $totalMts }} Santri</td>
                            <td>{{ $totalPendaftar > 0 ? round(($totalMts / $totalPendaftar) * 100, 1) : 0 }}%</td>
                        </tr>
                        <tr>
                            <td class="text-start fw-bold text-warning">MA MIC</td>
                            <td>{{ $totalMa }} Santri</td>
                            <td>{{ $totalPendaftar > 0 ? round(($totalMa / $totalPendaftar) * 100, 1) : 0 }}%</td>
                        </tr>
                        <tr>
                            <td class="text-start fw-bold text-success">Tahfidz MIC</td>
                            <td>{{ $totalMadin }} Santri</td>
                            <td>{{ $totalPendaftar > 0 ? round(($totalMadin / $totalPendaftar) * 100, 1) : 0 }}%</td>
                        </tr>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td class="text-start">Total Keseluruhan:</td>
                            <td>{{ $totalPendaftar }} Santri</td>
                            <td>100%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Pendaftar Terkini -->
    <div class="col-lg-6">
        <div class="card card-modern p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark font-display mb-0">
                    <i class="fa-solid fa-clock-rotate-left text-gold-mic me-2"></i> Pendaftar Terbaru
                </h5>
                <a href="{{ route('kepala-sekolah.laporan', ['jenis' => 'pendaftaran']) }}" class="btn btn-sm btn-outline-secondary">
                    Semua Data &raquo;
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Pendaftaran</th>
                            <th>Nama Santri</th>
                            <th>Jalur Pendidikan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendaftarTerbaru as $p)
                            <tr>
                                <td class="fw-bold text-green-mic">{{ $p->nomor_pendaftaran }}</td>
                                <td>{{ $p->calonMurid->nama_lengkap }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $p->jalur_pendidikan }}</span></td>
                                <td><span class="badge {{ $p->getStatusPendaftaranBadgeClass() }}">{{ $p->status_pendaftaran }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-3 text-muted">Belum ada pendaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
