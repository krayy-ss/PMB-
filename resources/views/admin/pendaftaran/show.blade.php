@extends('layouts.dashboard')

@section('title', 'Detail Pendaftaran - ' . ($pendaftaran->nomor_pendaftaran ?? 'Draft'))
@section('page_title', 'Detail Pendaftaran')
@section('page_subtitle', 'Rincian berkas, jalur pendidikan, dan status seleksi pendaftar')

@section('content')
<div class="mb-3 d-flex justify-content-between align-items-center">
    <a href="{{ route('admin.pendaftaran.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Data Pendaftaran
    </a>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.verifikasi.show', $pendaftaran->id) }}" class="btn btn-warning btn-sm text-dark fw-semibold">
            <i class="fa-solid fa-file-circle-check me-1"></i> Verifikasi Dokumen
        </a>
        <a href="{{ route('admin.pendaftaran.edit', $pendaftaran->id) }}" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-pen-to-square me-1"></i> Edit Pendaftaran
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Main Info Header Card -->
    <div class="col-12">
        <div class="card card-modern p-4 border-start border-4 border-success">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="badge bg-green-mic px-3 py-1 rounded-pill small mb-2">JALUR PENDIDIKAN: {{ $pendaftaran->jalur_pendidikan ?? 'Belum Dipilih' }}</span>
                    <h3 class="fw-bold font-display text-dark mb-1">{{ $pendaftaran->calonMurid->nama_lengkap }}</h3>
                    <p class="text-muted small mb-0">
                        Nomor Pendaftaran: <strong>{{ $pendaftaran->nomor_pendaftaran ?? 'DRAFT' }}</strong> |
                        Tanggal Pendaftaran: <strong>{{ $pendaftaran->tanggal_pendaftaran ? $pendaftaran->tanggal_pendaftaran->translatedFormat('d F Y - H:i') : 'Draft' }}</strong>
                    </p>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <div>
                        <small class="text-muted d-block text-end">Status Pendaftaran:</small>
                        <span class="badge {{ $pendaftaran->getStatusPendaftaranBadgeClass() }} px-3 py-2 fs-6">
                            {{ $pendaftaran->status_pendaftaran }}
                        </span>
                    </div>
                    <div>
                        <small class="text-muted d-block text-end">Kelengkapan Berkas:</small>
                        <span class="badge {{ $pendaftaran->getStatusKelengkapanBadgeClass() }} px-3 py-2 fs-6">
                            {{ $pendaftaran->status_kelengkapan }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Biodata Calon Santri -->
    <div class="col-lg-6">
        <div class="card card-modern p-4 h-100">
            <h5 class="fw-bold text-dark font-display pb-2 border-bottom mb-3">
                <i class="fa-solid fa-id-card text-green-mic me-2"></i> Identitas Calon Santri
            </h5>
            <table class="table table-sm table-borderless small mb-0">
                <tbody>
                    <tr>
                        <th class="text-muted" style="width: 35%;">Nama Lengkap</th>
                        <td class="fw-bold text-dark">{{ $pendaftaran->calonMurid->nama_lengkap }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">NISN</th>
                        <td><code>{{ $pendaftaran->calonMurid->nisn ?? '-' }}</code></td>
                    </tr>
                    <tr>
                        <th class="text-muted">NIK</th>
                        <td><code>{{ $pendaftaran->calonMurid->nik ?? '-' }}</code></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Tempat, Tgl Lahir</th>
                        <td>{{ $pendaftaran->calonMurid->tempat_lahir ?? '-' }}, {{ $pendaftaran->calonMurid->tanggal_lahir ? $pendaftaran->calonMurid->tanggal_lahir->translatedFormat('d F Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Jenis Kelamin</th>
                        <td>{{ $pendaftaran->calonMurid->jenis_kelamin ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Agama</th>
                        <td>{{ $pendaftaran->calonMurid->agama ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Asal Sekolah</th>
                        <td>{{ $pendaftaran->calonMurid->asal_sekolah ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">NPSN Sekolah Asal</th>
                        <td><code>{{ $pendaftaran->calonMurid->npsn ?? '-' }}</code></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Jenjang Pendidikan Sebelumnya</th>
                        <td>{{ \App\Models\CalonMurid::JENJANG_PENDIDIKAN_SEBELUMNYA[$pendaftaran->calonMurid->jenjang_pendidikan_sebelumnya] ?? ($pendaftaran->calonMurid->jenjang_pendidikan_sebelumnya ?? '-') }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Bantuan Pendidikan</th>
                        <td>{{ $pendaftaran->calonMurid->getBantuanPendidikanDisplay() }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Alamat</th>
                        <td>{{ $pendaftaran->calonMurid->alamat ?? '-' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Data Orang Tua / Wali -->
    <div class="col-lg-6">
        <div class="card card-modern p-4 h-100">
            <h5 class="fw-bold text-dark font-display pb-2 border-bottom mb-3">
                <i class="fa-solid fa-users text-green-mic me-2"></i> Data Orang Tua / Wali
            </h5>
            @if($pendaftaran->calonMurid->orangTuaWali)
                <table class="table table-sm table-borderless small mb-0">
                    <tbody>
                        <tr>
                            <th class="text-muted" style="width: 35%;">Nama Ayah</th>
                            <td class="fw-bold">{{ $pendaftaran->calonMurid->orangTuaWali->nama_ayah ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Pekerjaan Ayah</th>
                            <td>{{ $pendaftaran->calonMurid->orangTuaWali->pekerjaan_ayah ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">No. HP Ayah</th>
                            <td>{{ $pendaftaran->calonMurid->orangTuaWali->no_hp_ayah ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Nama Ibu</th>
                            <td class="fw-bold">{{ $pendaftaran->calonMurid->orangTuaWali->nama_ibu ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Pekerjaan Ibu</th>
                            <td>{{ $pendaftaran->calonMurid->orangTuaWali->pekerjaan_ibu ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">No. HP Ibu</th>
                            <td>{{ $pendaftaran->calonMurid->orangTuaWali->no_hp_ibu ?? '-' }}</td>
                        </tr>
                        @if($pendaftaran->calonMurid->orangTuaWali->nama_wali)
                            <tr>
                                <th class="text-muted">Nama Wali</th>
                                <td>{{ $pendaftaran->calonMurid->orangTuaWali->nama_wali }} (HP: {{ $pendaftaran->calonMurid->orangTuaWali->no_hp_wali ?? '-' }})</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            @else
                <div class="text-muted small py-3">Belum ada data orang tua yang diisi.</div>
            @endif
        </div>
    </div>

    <!-- Status Dokumen Persyaratan -->
    <div class="col-12">
        <div class="card card-modern p-4">
            <div class="d-flex justify-content-between align-items-center pb-2 border-bottom mb-3">
                <h5 class="fw-bold text-dark font-display mb-0">
                    <i class="fa-solid fa-file-shield text-green-mic me-2"></i> Dokumen Persyaratan Pendaftaran
                </h5>
                <a href="{{ route('admin.verifikasi.show', $pendaftaran->id) }}" class="btn btn-warning btn-sm text-dark fw-semibold">
                    <i class="fa-solid fa-file-circle-check me-1"></i> Buka Layar Verifikasi Berkas
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Jenis Dokumen</th>
                            <th>Nama File</th>
                            <th>Tanggal Upload</th>
                            <th>Status Dokumen</th>
                            <th>Keterangan / Alasan Penolakan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(\App\Models\Pendaftaran::DOKUMEN_WAJIB as $index => $docName)
                            @php
                                $doc = \App\Models\Pendaftaran::cariDokumen($pendaftaran->dokumenPersyaratans, $docName);
                            @endphp
                            <tr>
                                <td class="fw-bold text-center">{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $doc ? $doc->getLabelTampilan() : $docName }}</td>
                                <td>
                                    @if($doc)
                                        <span class="text-dark">{{ $doc->nama_file }}</span>
                                    @else
                                        <span class="text-muted italic">Belum diunggah</span>
                                    @endif
                                </td>
                                <td>{{ $doc && $doc->tanggal_upload ? $doc->tanggal_upload->format('d/m/Y H:i') : '-' }}</td>
                                <td>
                                    @if($doc)
                                        <span class="badge {{ $doc->getStatusBadgeClass() }}">{{ $doc->status_dokumen }}</span>
                                    @else
                                        <span class="badge bg-secondary">Belum Upload</span>
                                    @endif
                                </td>
                                <td>
                                    @if($doc && $doc->alasan_penolakan)
                                        <span class="text-danger small">{{ $doc->alasan_penolakan }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($doc)
                                        <a href="{{ $doc->getFileUrl() }}" target="_blank" class="btn btn-outline-secondary btn-sm py-0 px-2">
                                            <i class="fa-solid fa-eye me-1"></i> Lihat
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Tombol Lanjut ke Seleksi jika Dokumen Lengkap -->
            @if($pendaftaran->status_kelengkapan === 'Dokumen Lengkap' && $pendaftaran->status_pendaftaran !== 'Dalam Proses Seleksi' && $pendaftaran->status_pendaftaran !== 'Selesai')
                <div class="mt-4 pt-3 border-top text-end">
                    <form action="{{ route('admin.pendaftaran.lanjut-seleksi', $pendaftaran->id) }}" method="POST" class="d-inline"
                      data-confirm="Lanjutkan status pendaftaran ini ke tahap Proses Seleksi?"
                      data-confirm-title="Lanjut ke Tahap Seleksi"
                      data-confirm-yes="Ya, lanjutkan">
                        @csrf
                        <button type="submit" class="btn btn-mic-primary">
                            <i class="fa-solid fa-arrow-right me-1"></i> Lanjutkan ke Tahap Seleksi
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <!-- Riwayat Dokumen & Aktivitas -->
    <div class="col-lg-6">
        <div class="card card-modern p-4 h-100">
            <h5 class="fw-bold text-dark font-display pb-2 border-bottom mb-3">
                <i class="fa-solid fa-clock-rotate-left text-green-mic me-2"></i> Riwayat Perubahan Dokumen
            </h5>
            @forelse($riwayatDokumen as $riwayat)
                <div class="border-start border-3 border-success ps-3 mb-3">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <span class="badge bg-light text-dark border me-1">{{ str_replace('_', ' ', $riwayat->aksi) }}</span>
                            <strong class="small">{{ $riwayat->dokumenPersyaratan?->getLabelTampilan() ?? $riwayat->jenis_dokumen ?? '-' }}</strong>
                            <div class="small text-muted">{{ $riwayat->catatan ?? '-' }}</div>
                        </div>
                        <small class="text-muted text-nowrap">{{ $riwayat->created_at ? $riwayat->created_at->format('d/m/Y H:i') : '-' }}</small>
                    </div>
                    <small class="text-muted">oleh {{ $riwayat->changedBy?->name ?? 'Sistem' }}</small>
                </div>
            @empty
                <p class="text-muted small mb-0">Belum ada riwayat perubahan dokumen.</p>
            @endforelse
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-modern p-4 h-100">
            <h5 class="fw-bold text-dark font-display pb-2 border-bottom mb-3">
                <i class="fa-solid fa-list-check text-green-mic me-2"></i> Log Aktivitas Pendaftaran
            </h5>
            @forelse($activityLogs as $log)
                <div class="border-start border-3 border-primary ps-3 mb-3">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <span class="badge bg-light text-dark border me-1">{{ $log->action_label }}</span>
                            <div class="small">{{ $log->description }}</div>
                        </div>
                        <small class="text-muted text-nowrap">{{ $log->created_at ? $log->created_at->format('d/m/Y H:i') : '-' }}</small>
                    </div>
                    <small class="text-muted">oleh {{ $log->user?->name ?? 'Sistem' }}</small>
                </div>
            @empty
                <p class="text-muted small mb-0">Belum ada aktivitas tercatat.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
