@extends('layouts.dashboard')

@section('title', 'Verifikasi Dokumen - ' . $pendaftaran->nomor_pendaftaran)
@section('page_title', 'Verifikasi Dokumen Calon Murid')
@section('page_subtitle', 'Pemeriksaan keabsahan berkas pendaftaran calon santri')

@section('content')
<div class="mb-3 d-flex justify-content-between align-items-center">
    <a href="{{ route('admin.verifikasi.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Antrean Verifikasi
    </a>
    <a href="{{ route('admin.pendaftaran.show', $pendaftaran->id) }}" class="btn btn-outline-primary btn-sm">
        <i class="fa-solid fa-id-card me-1"></i> Lihat Detail Pendaftar
    </a>
</div>

<!-- Header Card Pendaftar -->
<div class="card card-modern p-4 mb-4 border-start border-4 border-warning">
    <div class="row align-items-center">
        <div class="col-md-8">
            <span class="badge bg-green-mic px-3 py-1 rounded-pill small mb-2">JALUR PENDIDIKAN: {{ $pendaftaran->jalur_pendidikan }}</span>
            <h4 class="fw-bold text-dark font-display mb-1">{{ $pendaftaran->calonMurid->nama_lengkap }}</h4>
            <p class="text-muted small mb-0">
                Nomor Pendaftaran: <strong>{{ $pendaftaran->nomor_pendaftaran }}</strong> |
                NISN: <strong>{{ $pendaftaran->calonMurid->nisn ?? '-' }}</strong> |
                Asal Sekolah: <strong>{{ $pendaftaran->calonMurid->asal_sekolah ?? '-' }}</strong> |
                NPSN: <strong>{{ $pendaftaran->calonMurid->npsn ?? '-' }}</strong>
            </p>
            <p class="text-muted small mb-0 mt-1">
                Bantuan Pendidikan: <strong>{{ $pendaftaran->calonMurid->getBantuanPendidikanDisplay() }}</strong>
            </p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <small class="text-muted d-block">Status Kelengkapan Saat Ini:</small>
            <span class="badge {{ $pendaftaran->getStatusKelengkapanBadgeClass() }} px-3 py-2 fs-6">
                {{ $pendaftaran->status_kelengkapan }}
            </span>
        </div>
    </div>
</div>

<!-- Dokumen Items -->
<div class="row g-4">
    @foreach(\App\Models\Pendaftaran::DOKUMEN_WAJIB as $index => $docName)
        @php
            $doc = \App\Models\Pendaftaran::cariDokumen($dokumens, $docName);
            $labelDokumen = $doc ? $doc->getLabelTampilan() : $docName;
        @endphp
        <div class="col-lg-6 col-12">
            <div class="card card-modern h-100 p-4 {{ $doc && $doc->status_dokumen === 'Disetujui' ? 'border-success' : ($doc && $doc->status_dokumen === 'Ditolak' ? 'border-danger' : '') }}">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center fw-bold text-green-mic" style="width: 38px; height: 38px;">
                            {{ $index + 1 }}
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark font-display mb-0">{{ $docName }}</h6>
                            <small class="text-muted">{{ $doc && $doc->jenis_dokumen === 'Ijazah/SKL' && $doc->jenis_ijazah_skl ? 'Dokumen Wajib - '.$doc->jenis_ijazah_skl : 'Dokumen Wajib' }}</small>
                        </div>
                    </div>
                    <div>
                        @if($doc)
                            <span class="badge {{ $doc->getStatusBadgeClass() }} px-3 py-2">
                                {{ $doc->status_dokumen }}
                            </span>
                            <span class="badge {{ $doc->getLockBadgeClass() }} px-2 py-2 mt-1">
                                <i class="fa-solid {{ $doc->isLocked() ? 'fa-lock' : 'fa-lock-open' }} me-1"></i>
                                {{ $doc->getLockLabel() }}
                            </span>
                        @else
                            <span class="badge bg-secondary px-3 py-2">Belum Diunggah</span>
                        @endif
                    </div>
                </div>

                @if($doc)
                    <div class="p-3 rounded bg-light mb-3 border small">
                        <div class="mb-1"><span class="text-muted">Jenis Dokumen:</span> <strong>{{ $doc->getLabelTampilan() }}</strong></div>
                        <div class="mb-1"><span class="text-muted">Nama File:</span> <strong>{{ $doc->nama_file }}</strong></div>
                        <div class="mb-2"><span class="text-muted">Waktu Upload:</span> {{ $doc->tanggal_upload ? $doc->tanggal_upload->translatedFormat('d F Y H:i') : '-' }}</div>

                        <!-- Tombol Melihat, Preview, Download (Section 19 Prompt) -->
                        <div class="d-flex gap-2">
                            <a href="{{ $doc->getFileUrl() }}" target="_blank" class="btn btn-outline-primary btn-sm py-1 px-3">
                                <i class="fa-solid fa-eye me-1"></i> Preview / Lihat File
                            </a>
                            <a href="{{ $doc->getDownloadUrl() }}" class="btn btn-outline-secondary btn-sm py-1 px-3">
                                <i class="fa-solid fa-download me-1"></i> Unduh
                            </a>
                        </div>
                    </div>

                    @if($doc->status_dokumen === 'Ditolak')
                        <div class="alert alert-danger p-2 mb-3 small">
                            <strong>Alasan Penolakan:</strong> {{ $doc->alasan_penolakan }}
                        </div>
                    @endif

                    @if($doc->catatan_admin)
                        <div class="alert alert-warning p-2 mb-3 small">
                            <strong><i class="fa-solid fa-note-sticky me-1"></i> Catatan Admin:</strong> {{ $doc->catatan_admin }}
                        </div>
                    @endif

                    @if(!$doc->isLocked())
                        <div class="alert alert-info p-2 mb-3 small">
                            <i class="fa-solid fa-lock-open me-1"></i>
                            Akses unggah ulang untuk dokumen ini sedang <strong>terbuka</strong>. Dokumen akan terkunci kembali setelah siswa mengunggah ulang.
                        </div>
                    @endif

                    <!-- Aksi Setujui / Tolak (Section 19) -->
                    <div class="pt-3 border-top d-flex gap-2">
                        <!-- Tombol Setujui -->
                        <form action="{{ route('admin.dokumen.setujui', $doc->id) }}" method="POST" class="flex-grow-1"
                              data-confirm="Setujui dokumen {{ $labelDokumen }} milik {{ $pendaftaran->calonMurid->nama_lengkap }}?"
                              data-confirm-title="Setujui Dokumen"
                              data-confirm-yes="Ya, setujui">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm w-100 {{ $doc->status_dokumen === 'Disetujui' ? 'disabled' : '' }}">
                                <i class="fa-solid fa-check me-1"></i> Setujui Dokumen
                            </button>
                        </form>

                        <!-- Tombol Tolak (membuka modal alasan) -->
                        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalTolak{{ $doc->id }}">
                            <i class="fa-solid fa-xmark me-1"></i> Tolak
                        </button>

                        <!-- Tombol Buka Akses Unggah Ulang dengan Catatan -->
                        <button type="button" class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalBukaAkses{{ $doc->id }}" {{ $doc->isLocked() ? '' : 'disabled' }}>
                            <i class="fa-solid fa-lock-open me-1"></i> Buka Akses
                        </button>
                    </div>

                    <!-- Modal Tolak Dokumen dengan Alasan Penolakan Wajib -->
                    <div class="modal fade" id="modalTolak{{ $doc->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form action="{{ route('admin.dokumen.tolak', $doc->id) }}" method="POST"
                                      data-confirm="Dokumen akan ditolak dan calon murid diberi akses unggah ulang. Pastikan alasan penolakan sudah jelas."
                                      data-confirm-title="Tolak Dokumen"
                                      data-confirm-icon="warning"
                                      data-confirm-yes="Ya, tolak dokumen"
                                      data-confirm-color="#b02a37">
                                    @csrf
                                    <div class="modal-header bg-danger text-white">
                                        <h5 class="modal-title font-display"><i class="fa-solid fa-triangle-exclamation me-2"></i> Tolak Dokumen {{ $labelDokumen }}</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p class="small text-muted mb-3">
                                            Admin <strong>wajib mengisi alasan penolakan</strong> secara jelas agar calon murid dapat melakukan perbaikan dan unggah ulang berkas.
                                        </p>
                                        <div class="mb-3">
                                            <label for="alasan{{ $doc->id }}" class="form-label fw-semibold small text-dark">Alasan Penolakan <span class="text-danger">*</span></label>
                                            <textarea class="form-control" id="alasan{{ $doc->id }}" name="alasan_penolakan" rows="3" placeholder="Contoh: Dokumen ditolak karena foto tidak jelas. Silakan upload ulang dengan resolusi tajam." required></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="fa-solid fa-paper-plane me-1"></i> Kirim Penolakan Dokumen
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Buka Akses Unggah Ulang dengan Catatan Admin -->
                    <div class="modal fade" id="modalBukaAkses{{ $doc->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form action="{{ route('admin.dokumen.buka-akses', $doc->id) }}" method="POST"
                                      data-confirm="Buka akses unggah ulang untuk dokumen ini? Dokumen akan terkunci kembali setelah siswa mengunggah ulang."
                                      data-confirm-title="Buka Akses Unggah Ulang"
                                      data-confirm-yes="Ya, buka akses">
                                    @csrf
                                    <div class="modal-header bg-warning text-dark">
                                        <h5 class="modal-title font-display"><i class="fa-solid fa-lock-open me-2"></i> Buka Akses Unggah Ulang: {{ $labelDokumen }}</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p class="small text-muted mb-3">
                                            Berikan catatan yang jelas tentang bagian dokumen yang salah. Akses unggah ulang hanya dibuka untuk dokumen ini,
                                            dan akan <strong>terkunci kembali</strong> setelah siswa mengunggah ulang.
                                        </p>
                                        <div class="mb-3">
                                            <label for="catatan{{ $doc->id }}" class="form-label fw-semibold small text-dark">Catatan Admin <span class="text-danger">*</span></label>
                                            <textarea class="form-control" id="catatan{{ $doc->id }}" name="catatan_admin" rows="3" placeholder="Contoh: Bagian nama pada ijazah tidak terbaca. Silakan unggah ulang dengan hasil pindai yang lebih jelas." required minlength="5" maxlength="500"></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-warning text-dark btn-sm">
                                            <i class="fa-solid fa-lock-open me-1"></i> Kirim Catatan & Buka Akses
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                @else
                    <div class="p-4 rounded bg-light text-center text-muted small border">
                        <i class="fa-solid fa-cloud-arrow-up fs-3 text-secondary d-block mb-2"></i>
                        Berkas ini belum diunggah oleh calon murid.
                    </div>
                @endif
            </div>
        </div>
    @endforeach
</div>

<!-- Lanjutkan ke Tahap Seleksi Box (Section 19 Prompt) -->
<div class="card card-modern p-4 mt-4 bg-light border">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
            <h5 class="fw-bold text-dark font-display mb-1">
                <i class="fa-solid fa-ranking-star text-green-mic me-2"></i> Tahapan Seleksi Masuk
            </h5>
            <p class="text-muted small mb-0">
                @if($pendaftaran->status_kelengkapan === 'Dokumen Lengkap')
                    <span class="text-success fw-bold"><i class="fa-solid fa-circle-check"></i> Seluruh 5 dokumen telah diverifikasi dan berstatus Dokumen Lengkap.</span> Pendaftaran siap dilanjutkan ke proses seleksi.
                @else
                    <span>Status kelengkapan saat ini: <strong>{{ $pendaftaran->status_kelengkapan }}</strong>. Seluruh 5 dokumen harus disetujui terlebih dahulu untuk melanjutkan ke tahap seleksi.</span>
                @endif
            </p>
        </div>

        <div>
            @if($pendaftaran->status_kelengkapan === 'Dokumen Lengkap' && $pendaftaran->status_pendaftaran !== 'Dalam Proses Seleksi' && $pendaftaran->status_pendaftaran !== 'Selesai')
                <form action="{{ route('admin.pendaftaran.lanjut-seleksi', $pendaftaran->id) }}" method="POST"
                      data-confirm="Lanjutkan status pendaftaran pendaftar ini ke Dalam Proses Seleksi?"
                      data-confirm-title="Lanjut ke Tahap Seleksi"
                      data-confirm-yes="Ya, lanjutkan">
                    @csrf
                    <button type="submit" class="btn btn-mic-primary">
                        <i class="fa-solid fa-forward me-1"></i> Lanjutkan ke "Dalam Proses Seleksi"
                    </button>
                </form>
            @elseif($pendaftaran->status_pendaftaran === 'Dalam Proses Seleksi')
                <a href="{{ route('admin.seleksi.index') }}" class="btn btn-info text-dark fw-semibold">
                    <i class="fa-solid fa-clipboard-check me-1"></i> Input Nilai & Hasil Seleksi
                </a>
            @endif
        </div>
    </div>
</div>
@endsection
