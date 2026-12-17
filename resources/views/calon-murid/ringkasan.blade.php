@extends('layouts.dashboard')

@section('title', 'Ringkasan Pendaftaran')
@section('page_title', 'Ringkasan Pendaftaran')
@section('page_subtitle', 'Data dan rincian pendaftaran resmi calon Santri PSB MIC')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card card-modern p-4 p-md-5 mb-4 shadow-sm">
            <!-- Header Ringkasan -->
            <div class="d-flex align-items-center justify-content-between pb-3 border-bottom mb-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-green-gradient text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                        <i class="fa-solid fa-file-invoice fs-4 text-gold-mic"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold text-dark font-display mb-0">Ringkasan Pendaftaran PSB</h4>
                        <small class="text-muted">Pondok Pesantren Muslimin Indonesia Center (MIC)</small>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('calon-murid.cetak-bukti') }}" target="_blank" class="btn btn-mic-gold btn-sm px-3">
                        <i class="fa-solid fa-print me-1"></i> Cetak Bukti Pendaftaran
                    </a>
                    <a href="{{ route('calon-murid.cetak-bukti') }}" download="Bukti_PMB_{{ $pendaftaran->nomor_pendaftaran }}.html" class="btn btn-outline-secondary btn-sm px-3">
                        <i class="fa-solid fa-download me-1"></i> Download Bukti
                    </a>
                </div>
            </div>

            <!-- Tabel Ringkasan Sesuai Format Spesifikasi Prompt (Section 12) -->
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle">
                    <tbody>
                        <tr>
                            <th class="bg-light text-muted small" style="width: 30%;">Nomor Pendaftaran</th>
                            <td class="fw-bold text-green-mic fs-5">{{ $pendaftaran->nomor_pendaftaran ?? 'DRAFT (Belum Submit)' }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">Tanggal Pendaftaran</th>
                            <td class="fw-semibold text-dark">{{ $pendaftaran->tanggal_pendaftaran ? $pendaftaran->tanggal_pendaftaran->translatedFormat('d F Y') : '-' }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">Nama Calon Santri</th>
                            <td class="fw-bold text-dark">{{ $calonMurid->nama_lengkap }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">NISN</th>
                            <td>{{ $calonMurid->nisn ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">NIK</th>
                            <td>{{ $calonMurid->nik ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">Asal Sekolah / NPSN</th>
                            <td>{{ $calonMurid->asal_sekolah ?? '-' }} / <span class="fw-semibold">{{ $calonMurid->npsn ?? '-' }}</span></td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">Status Penerima Bantuan Pendidikan</th>
                            <td>{{ $calonMurid->getBantuanPendidikanDisplay() }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">Jalur Pendidikan</th>
                            <td>
                                <span class="badge bg-green-mic px-3 py-2 fs-6">
                                    <i class="fa-solid fa-school me-1"></i> {{ $pendaftaran->jalur_pendidikan ?? 'Belum Dipilih' }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">Status Pendaftaran</th>
                            <td>
                                <span class="badge {{ $pendaftaran->getStatusPendaftaranBadgeClass() }} px-3 py-2 fs-6">
                                    {{ $pendaftaran->status_pendaftaran }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-light text-muted small">Status Kelengkapan Dokumen</th>
                            <td>
                                <span class="badge {{ $pendaftaran->getStatusKelengkapanBadgeClass() }} px-3 py-2 fs-6">
                                    {{ $pendaftaran->status_kelengkapan }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Catatan Panitia PSB -->
            @if($pendaftaran->catatan)
                <div class="alert alert-info card-modern border-0 border-start border-info border-4 p-3 mb-4">
                    <strong class="d-block mb-1"><i class="fa-solid fa-circle-info me-1"></i> Catatan Panitia PSB:</strong>
                    <div class="small">{{ $pendaftaran->catatan }}</div>
                </div>
            @endif

            <!-- Next Step Guide -->
            <div class="p-3 rounded bg-light border mb-4">
                <h6 class="fw-bold text-dark font-display mb-2"><i class="fa-solid fa-circle-arrow-right text-green-mic me-1"></i> Langkah Selanjutnya:</h6>
                <ol class="small text-muted mb-0 ps-3">
                    <li>Simpan atau cetak lembar <strong>Bukti Pendaftaran</strong> di atas sebagai tanda bukti resmi keikutsertaan PSB MIC.</li>
                    <li>Panitia Admin PSB akan memverifikasi berkas yang telah Anda unggah dalam kurun waktu 1-3 hari kerja.</li>
                    <li>Pantau berkala menu <strong>Dokumen Persyaratan</strong> untuk memastikan berkas berstatus Disetujui.</li>
                    <li>Setelah verifikasi selesai, ikuti tahapan seleksi sesuai jadwal yang tertera pada menu <strong>Status Seleksi</strong>.</li>
                </ol>
            </div>

            <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                <a href="{{ route('calon-murid.dashboard') }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard
                </a>
                <a href="{{ route('calon-murid.cetak-bukti') }}" target="_blank" class="btn btn-mic-gold">
                    <i class="fa-solid fa-print me-1"></i> Cetak Bukti Pendaftaran
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
