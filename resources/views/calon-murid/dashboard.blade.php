@extends('layouts.dashboard')

@section('title', 'Dashboard Calon Santri')
@section('page_title', 'Dashboard Calon Santri')
@section('page_subtitle', 'Selamat datang di Panel Pendaftaran PSB MIC')

@section('content')
<!-- Hero Status Banner -->
<div class="card card-modern p-4 mb-4 border-0 text-white bg-green-gradient shadow-md position-relative overflow-hidden">
    <div class="row align-items-center position-relative" style="z-index: 2;">
        <div class="col-lg-8">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="badge bg-gold-gradient text-white px-3 py-1 rounded-pill small fw-bold">TAHUN AJARAN 2026/2027</span>
                <span class="badge {{ $pendaftaran->getStatusPendaftaranBadgeClass() }} px-3 py-1 rounded-pill small fw-bold">
                    {{ $pendaftaran->status_pendaftaran }}
                </span>
            </div>
            <h3 class="fw-bold font-display mb-1 text-white">Assalamu'alaikum, {{ auth()->user()->name }}!</h3>
            <p class="text-white-50 mb-3 small">
                @if($pendaftaran->status_pendaftaran === 'Draft')
                    Pendaftaran Anda saat ini berstatus <strong>Draft</strong>. Silakan lengkapi biodata diri, data orang tua/wali, pilih Jalur Pendidikan, dan unggah berkas persyaratan.
                @elseif($pendaftaran->status_pendaftaran === 'Menunggu Verifikasi')
                    Pendaftaran Anda berhasil dikirim dan sedang dalam antrean verifikasi berkas oleh Admin PSB MIC.
                @elseif($pendaftaran->status_pendaftaran === 'Dokumen Belum Lengkap')
                    Terdapat berkas persyaratan yang ditolak dan memerlukan perbaikan. Silakan periksa menu Dokumen Persyaratan.
                @elseif($pendaftaran->status_pendaftaran === 'Dokumen Lengkap')
                    Alhamdulillah, seluruh berkas persyaratan telah disetujui. Pendaftaran Anda akan diproses menuju tahapan seleksi.
                @elseif($pendaftaran->status_pendaftaran === 'Dalam Proses Seleksi')
                    Pendaftaran Anda sedang dalam tahap proses seleksi tes/ujian. Cek jadwal seleksi pada menu Status Seleksi.
                @elseif($pendaftaran->status_pendaftaran === 'Selesai')
                    Proses seleksi PSB Anda telah selesai. Periksa pengumuman kelulusan Anda!
                @endif
            </p>

            <div class="d-flex flex-wrap gap-2">
                @if($pendaftaran->nomor_pendaftaran)
                    <a href="{{ route('calon-murid.cetak-bukti') }}" class="btn btn-mic-gold btn-sm px-3" target="_blank">
                        <i class="fa-solid fa-print me-1"></i> Cetak Bukti Pendaftaran
                    </a>
                    <a href="{{ route('calon-murid.ringkasan') }}" class="btn btn-light btn-sm px-3 text-green-mic fw-semibold">
                        <i class="fa-solid fa-file-invoice me-1"></i> Lihat Ringkasan
                    </a>
                @else
                    <a href="{{ route('calon-murid.pendaftaran') }}" class="btn btn-mic-gold btn-sm px-3">
                        <i class="fa-solid fa-arrow-right me-1"></i> Lanjutkan Pendaftaran
                    </a>
                @endif
            </div>
        </div>

        <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
            <div class="p-3 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-10 d-inline-block text-start" style="min-width: 250px;">
                <small class="text-white-50 text-uppercase fw-semibold d-block">Nomor Pendaftaran Resmi</small>
                <div class="h4 fw-bold text-gold-mic font-display mb-2">
                    {{ $pendaftaran->nomor_pendaftaran ?? 'BELUM SUBMIT' }}
                </div>
                <div class="small text-white-50">
                    <i class="fa-solid fa-calendar me-1"></i>
                    {{ $pendaftaran->tanggal_pendaftaran ? $pendaftaran->tanggal_pendaftaran->translatedFormat('d F Y H:i') : 'Draft Pendaftaran' }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 4 Key Status Cards -->
<div class="row g-3 mb-4">
    <!-- Nomor & Tanggal Pendaftaran -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">Nomor Pendaftaran</span>
                <div class="rounded-circle bg-green-mic bg-opacity-10 text-green-mic d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="fa-solid fa-id-badge"></i>
                </div>
            </div>
            <h5 class="fw-bold text-dark font-display mb-1">
                {{ $pendaftaran->nomor_pendaftaran ?? '-' }}
            </h5>
            <small class="text-muted">
                {{ $pendaftaran->tanggal_pendaftaran ? $pendaftaran->tanggal_pendaftaran->format('d/m/Y') : 'Otomatis saat submit' }}
            </small>
        </div>
    </div>

    <!-- Pilihan Jalur Pendidikan -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">Jalur Pendidikan</span>
                <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="fa-solid fa-school"></i>
                </div>
            </div>
            <h5 class="fw-bold text-green-mic font-display mb-1">
                {{ $pendaftaran->jalur_pendidikan ?? 'Belum Dipilih' }}
            </h5>
            <small class="text-muted">
                @if($pendaftaran->jalur_pendidikan)
                    <span class="text-success"><i class="fa-solid fa-check"></i> Sudah Dipilih</span>
                @else
                    <a href="{{ route('calon-murid.pendaftaran') }}" class="text-danger text-decoration-none">Pilih Jalur Sekarang &raquo;</a>
                @endif
            </small>
        </div>
    </div>

    <!-- Status Kelengkapan Dokumen -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">Kelengkapan Dokumen</span>
                <div class="rounded-circle bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="fa-solid fa-folder-open"></i>
                </div>
            </div>
            <h5 class="fw-bold text-dark font-display mb-1">
                <span class="badge {{ $pendaftaran->getStatusKelengkapanBadgeClass() }} fs-6">
                    {{ $pendaftaran->status_kelengkapan }}
                </span>
            </h5>
            <small class="text-muted">
                {{ $dokumenUploadedCount }} dari {{ $dokumenWajibCount }} dokumen diunggah
            </small>
        </div>
    </div>

    <!-- Status Seleksi -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">Status Seleksi</span>
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="fa-solid fa-ranking-star"></i>
                </div>
            </div>
            <h5 class="fw-bold text-dark font-display mb-1">
                @if($seleksi)
                    <span class="badge {{ $seleksi->getStatusKelulusanBadgeClass() }} fs-6">
                        {{ $seleksi->status_kelulusan }}
                    </span>
                @else
                    <span class="badge bg-secondary fs-6">Belum Seleksi</span>
                @endif
            </h5>
            <small class="text-muted">
                {{ $seleksi && $seleksi->nilai ? 'Nilai: ' . $seleksi->nilai : 'Menunggu pelaksanaan tes' }}
            </small>
        </div>
    </div>
</div>

<!-- Progress Checklist & Recent Notifications -->
<div class="row g-4">
    <!-- Left Column: Checklist Kelengkapan Pendaftaran -->
    <div class="col-lg-7">
        <div class="card card-modern p-4 mb-4">
            <h5 class="fw-bold text-dark font-display mb-3 d-flex align-items-center justify-content-between">
                <span><i class="fa-solid fa-list-check text-green-mic me-2"></i> Checklist Kelengkapan Pendaftaran</span>
                @if($pendaftaran->nomor_pendaftaran)
                    <span class="badge bg-success small"><i class="fa-solid fa-check-double me-1"></i> Berhasil Disubmit</span>
                @else
                    <span class="badge bg-warning text-dark small"><i class="fa-solid fa-clock me-1"></i> Perlu Dilengkapi</span>
                @endif
            </h5>

            <div class="list-group list-group-flush">
                <!-- 1. Data Diri -->
                <div class="list-group-item d-flex align-items-center justify-content-between px-0 py-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle {{ $dataDiriLengkap ? 'bg-success text-white' : 'bg-light text-muted border' }} d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="fa-solid {{ $dataDiriLengkap ? 'fa-check' : 'fa-user' }}"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">1. Data Diri Calon Santri</h6>
                            <small class="text-muted">NISN, NIK, Tempat/Tgl Lahir, Agama, Alamat Lengkap, NPSN &amp; Bantuan Pendidikan</small>
                        </div>
                    </div>
                    <div>
                        @if($dataDiriLengkap)
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1">Lengkap</span>
                        @else
                            <a href="{{ route('calon-murid.data-diri') }}" class="btn btn-outline-primary btn-sm">Lengkapi</a>
                        @endif
                    </div>
                </div>

                <!-- 2. Data Orang Tua / Wali -->
                <div class="list-group-item d-flex align-items-center justify-content-between px-0 py-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle {{ $orangTuaLengkap ? 'bg-success text-white' : 'bg-light text-muted border' }} d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="fa-solid {{ $orangTuaLengkap ? 'fa-check' : 'fa-users' }}"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">2. Data Orang Tua / Wali</h6>
                            <small class="text-muted">Identitas Ayah, Ibu, dan Wali Santri</small>
                        </div>
                    </div>
                    <div>
                        @if($orangTuaLengkap)
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1">Lengkap</span>
                        @else
                            <a href="{{ route('calon-murid.orang-tua') }}" class="btn btn-outline-primary btn-sm">Lengkapi</a>
                        @endif
                    </div>
                </div>

                <!-- 3. Pilihan Jalur Pendidikan -->
                <div class="list-group-item d-flex align-items-center justify-content-between px-0 py-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle {{ $jalurDipilih ? 'bg-success text-white' : 'bg-light text-muted border' }} d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="fa-solid {{ $jalurDipilih ? 'fa-check' : 'fa-school' }}"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">3. Pilihan Jalur Pendidikan</h6>
                            <small class="text-muted">Wajib memilih: MTs MIC / MA MIC / Tahfidz MIC</small>
                        </div>
                    </div>
                    <div>
                        @if($jalurDipilih)
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1">{{ $pendaftaran->jalur_pendidikan }}</span>
                        @else
                            <a href="{{ route('calon-murid.pendaftaran') }}" class="btn btn-outline-primary btn-sm">Pilih Jalur</a>
                        @endif
                    </div>
                </div>

                <!-- 4. Upload 5 Dokumen Persyaratan -->
                <div class="list-group-item d-flex align-items-center justify-content-between px-0 py-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle {{ $dokumenUploadedCount >= $dokumenWajibCount ? 'bg-success text-white' : 'bg-light text-muted border' }} d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="fa-solid {{ $dokumenUploadedCount >= $dokumenWajibCount ? 'fa-check' : 'fa-folder-open' }}"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">4. Upload 5 Dokumen Wajib</h6>
                            <small class="text-muted">Pas Foto, Akta, KK, Ijazah/SKL, Nilai Rapor Terakhir</small>
                        </div>
                    </div>
                    <div>
                        @if($dokumenUploadedCount >= $dokumenWajibCount)
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1">{{ $dokumenUploadedCount }}/{{ $dokumenWajibCount }} Diunggah</span>
                        @else
                            <a href="{{ route('calon-murid.dokumen') }}" class="btn btn-outline-primary btn-sm">{{ $dokumenUploadedCount }}/{{ $dokumenWajibCount }} Upload</a>
                        @endif
                    </div>
                </div>

                <!-- 5. Submit Formulir Pendaftaran -->
                <div class="list-group-item d-flex align-items-center justify-content-between px-0 py-3 border-0">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle {{ $pendaftaran->nomor_pendaftaran ? 'bg-success text-white' : 'bg-light text-muted border' }} d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="fa-solid {{ $pendaftaran->nomor_pendaftaran ? 'fa-check-double' : 'fa-paper-plane' }}"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">5. Submit Pendaftaran</h6>
                            <small class="text-muted">Menerbitkan nomor pendaftaran dan mengunci berkas untuk verifikasi admin</small>
                        </div>
                    </div>
                    <div>
                        @if($pendaftaran->nomor_pendaftaran)
                            <span class="badge bg-success px-3 py-1">Terkirim</span>
                        @else
                            <a href="{{ route('calon-murid.pendaftaran') }}" class="btn btn-mic-primary btn-sm">Buka Halaman Submit</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Rincian Dokumen Terkini -->
        <div class="card card-modern p-4">
            <h5 class="fw-bold text-dark font-display mb-3">
                <i class="fa-solid fa-file-shield text-green-mic me-2"></i> Status Verifikasi Dokumen
            </h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Jenis Dokumen</th>
                            <th>Status</th>
                            <th>Aksi / Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(\App\Models\Pendaftaran::DOKUMEN_WAJIB as $doc)
                            @php
                                $d = \App\Models\Pendaftaran::cariDokumen($dokumenList, $doc);
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ $d ? $d->getLabelTampilan() : $doc }}</td>
                                <td>
                                    @if($d)
                                        <span class="badge {{ $d->getStatusBadgeClass() }}">{{ $d->status_dokumen }}</span>
                                    @else
                                        <span class="badge bg-secondary">Belum Upload</span>
                                    @endif
                                </td>
                                <td>
                                    @if($d && $d->status_dokumen === 'Ditolak')
                                        <span class="text-danger d-block small mb-1">{{ $d->alasan_penolakan }}</span>
                                        <a href="{{ route('calon-murid.dokumen') }}" class="btn btn-danger btn-sm py-0 px-2 small">Upload Ulang</a>
                                    @elseif($d)
                                        <a href="{{ $d->getFileUrl() }}" target="_blank" class="btn btn-outline-secondary btn-sm py-0 px-2 small"><i class="fa-solid fa-eye"></i> Lihat</a>
                                    @else
                                        <a href="{{ route('calon-murid.dokumen') }}" class="btn btn-outline-primary btn-sm py-0 px-2 small">Upload Sekarang</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Recent Notifications & Helpdesk -->
    <div class="col-lg-5">
        <!-- Notifikasi Masuk -->
        <div class="card card-modern p-4 mb-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="fw-bold text-dark font-display mb-0">
                    <i class="fa-solid fa-bell text-gold-mic me-2"></i> Notifikasi Terbaru
                </h5>
                <a href="{{ route('calon-murid.notifikasi') }}" class="small text-green-mic text-decoration-none">Semua Notifikasi</a>
            </div>

            @forelse($recentNotifications as $notif)
                <div class="p-3 mb-2 rounded bg-light border-start border-3 {{ $notif->status_dibaca ? 'border-secondary' : 'border-success' }}">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <strong class="text-dark small">{{ $notif->judul }}</strong>
                        <small class="text-muted" style="font-size: 0.7rem;">{{ $notif->created_at->diffForHumans() }}</small>
                    </div>
                    <p class="text-muted small mb-0">{{ $notif->pesan }}</p>
                </div>
            @empty
                <div class="text-center text-muted py-4 small">
                    <i class="fa-regular fa-bell-slash fs-4 d-block mb-2 text-secondary"></i>
                    Belum ada notifikasi baru.
                </div>
            @endforelse
        </div>

        <!-- Card Bantuan Panitia PSB -->
        <div class="card card-modern p-4 bg-light border">
            <h6 class="fw-bold text-dark font-display mb-2">
                <i class="fa-solid fa-headset text-green-mic me-2"></i> Butuh Bantuan Pendaftaran?
            </h6>
            <p class="text-muted small mb-3">
                Jika Anda mengalami kesulitan dalam pengisian data atau upload dokumen, silakan hubungi tim Panitia PSB MIC:
            </p>
            <ul class="list-unstyled small text-muted mb-3">
                <li class="mb-1"><i class="fa-brands fa-whatsapp text-success me-2"></i> 0812-3456-7890 (WhatsApp Admin)</li>
                <li class="mb-1"><i class="fa-solid fa-envelope text-primary me-2"></i> psb@mic.sch.id</li>
                <li><i class="fa-solid fa-clock text-secondary me-2"></i> Jam Layanan: 08:00 - 16:00 WIB</li>
            </ul>
            <a href="https://wa.me/6281234567890" target="_blank" class="btn btn-outline-success btn-sm w-100">
                <i class="fa-brands fa-whatsapp me-1"></i> Hubungi WhatsApp Panitia
            </a>
        </div>
    </div>
</div>
@endsection
