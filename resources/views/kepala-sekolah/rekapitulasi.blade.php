@extends('layouts.dashboard')

@section('title', 'Rekapitulasi Jalur Pendidikan')
@section('page_title', 'Rekapitulasi Jalur Pendidikan PSB')
@section('page_subtitle', 'Analisis komprehensif data pendaftaran per Jalur Pendidikan PSB MIC')

@section('content')
<div class="row g-4 mb-4">
    @foreach($jalurData as $key => $data)
        @php
            $cardBorder = match($key) {
                'MTs MIC' => 'border-primary',
                'MA MIC' => 'border-warning',
                default => 'border-success',
            };
            $textColor = match($key) {
                'MTs MIC' => 'text-primary',
                'MA MIC' => 'text-warning',
                default => 'text-success',
            };
        @endphp
        <div class="col-lg-4 col-md-6">
            <div class="card card-modern p-4 h-100 border-top border-4 {{ $cardBorder }}">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark font-display mb-0">{{ $key }}</h5>
                    <span class="badge bg-light text-dark border">{{ $data['total'] }} Pendaftar</span>
                </div>
                <small class="text-muted d-block mb-3">{{ $data['nama'] }}</small>

                <div class="list-group list-group-flush small mb-3">
                    <div class="list-group-item d-flex justify-content-between px-0 py-2 border-0">
                        <span class="text-muted">Menunggu Verifikasi:</span>
                        <span class="badge bg-warning text-dark">{{ $data['menunggu'] }}</span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between px-0 py-2 border-0">
                        <span class="text-muted">Dalam Proses Seleksi:</span>
                        <span class="badge bg-info text-dark">{{ $data['proses'] }}</span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between px-0 py-2 border-0">
                        <span class="text-muted">Diterima (Lulus):</span>
                        <span class="badge bg-success">{{ $data['diterima'] }}</span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between px-0 py-2 border-0">
                        <span class="text-muted">Ditolak (Tidak Lulus):</span>
                        <span class="badge bg-danger">{{ $data['ditolak'] }}</span>
                    </div>
                </div>

                <div class="p-2 rounded bg-light border text-center small mt-auto">
                    <span class="text-muted">Tingkat Kelulusan:</span>
                    <strong class="{{ $textColor }} ms-1">
                        {{ $data['total'] > 0 ? round(($data['diterima'] / $data['total']) * 100, 1) : 0 }}%
                    </strong>
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- Grand Total Summary Card -->
<div class="card card-modern p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pb-3 border-bottom mb-4">
        <div>
            <h5 class="fw-bold text-dark font-display mb-1">
                <i class="fa-solid fa-chart-pie text-green-mic me-2"></i> Rekapitulasi Agregat Seluruh PSB
            </h5>
            <p class="text-muted small mb-0">Total akumulasi dari seluruh pilihan Jalur Pendidikan: <strong>MTs MIC, MA MIC, dan Tahfidz MIC</strong>.</p>
        </div>
        <a href="{{ route('admin.laporan.cetak', ['jenis' => 'rekapitulasi', 'jalur_pendidikan' => 'Semua']) }}" target="_blank" class="btn btn-mic-gold btn-sm">
            <i class="fa-solid fa-print me-1"></i> Cetak Rekapitulasi Resmi
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle text-center small mb-0">
            <thead class="table-light">
                <tr>
                    <th class="text-start">Jalur Pendidikan</th>
                    <th>Total Pendaftar</th>
                    <th>Menunggu Verifikasi</th>
                    <th>Dalam Seleksi</th>
                    <th>Diterima</th>
                    <th>Ditolak</th>
                    <th>Persentase Peminat</th>
                </tr>
            </thead>
            <tbody>
                @foreach($jalurData as $key => $data)
                    <tr>
                        <td class="text-start fw-bold">{{ $data['nama'] }}</td>
                        <td class="fw-bold">{{ $data['total'] }}</td>
                        <td>{{ $data['menunggu'] }}</td>
                        <td>{{ $data['proses'] }}</td>
                        <td><span class="badge bg-success">{{ $data['diterima'] }}</span></td>
                        <td><span class="badge bg-danger">{{ $data['ditolak'] }}</span></td>
                        <td>{{ $grandTotal['total'] > 0 ? round(($data['total'] / $grandTotal['total']) * 100, 1) : 0 }}%</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="table-light fw-bold fs-6">
                <tr>
                    <td class="text-start">TOTAL KESELURUHAN:</td>
                    <td class="text-green-mic">{{ $grandTotal['total'] }} Orang</td>
                    <td>{{ $grandTotal['menunggu'] }} Orang</td>
                    <td>{{ $grandTotal['proses'] }} Orang</td>
                    <td class="text-success">{{ $grandTotal['diterima'] }} Orang</td>
                    <td class="text-danger">{{ $grandTotal['ditolak'] }} Orang</td>
                    <td>100%</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
