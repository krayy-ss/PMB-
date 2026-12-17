@extends('layouts.dashboard')

@section('title', 'Dokumen Persyaratan')
@section('page_title', 'Dokumen Persyaratan')
@section('page_subtitle', 'Unggah berkas pendaftaran sesuai dengan format yang telah ditentukan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <!-- Notice Card -->
        <div class="alert alert-info card-modern border-0 border-start border-primary border-4 p-4 mb-4">
            <h5 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-circle-info text-primary me-2"></i> Ketentuan Upload Berkas
            </h5>
            <p class="text-muted small mb-0">
                Calon Santri wajib mengunggah 5 dokumen resmi di bawah ini. Format file yang diperbolehkan adalah <strong>JPG, JPEG, PNG, atau PDF</strong> dengan ukuran file maksimal <strong>3 MB</strong> per dokumen.
                Setelah berhasil diunggah, dokumen akan <strong>terkunci otomatis</strong> dan tidak dapat diubah/dihapus langsung. Jika terdapat kesalahan, Admin PSB dapat memberikan catatan dan membuka akses unggah ulang khusus untuk dokumen tersebut.
            </p>
        </div>

        <div class="row g-4">
            @foreach(\App\Models\Pendaftaran::DOKUMEN_WAJIB as $doc)
                @php
                    $d = \App\Models\Pendaftaran::cariDokumen($dokumenList, $doc);
                @endphp
                <div class="col-md-6 col-12">
                    <div class="card card-modern h-100 p-4 {{ $d && $d->status_dokumen === 'Ditolak' ? 'border-danger border-2' : '' }}">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-green-mic bg-opacity-10 text-green-mic d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                                    <i class="fa-solid {{ $doc === 'Pas Foto' ? 'fa-image' : 'fa-file-shield' }} fs-5"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold text-dark font-display mb-0">{{ $doc }}</h6>
                                    <small class="text-muted">Dokumen Wajib</small>
                                </div>
                            </div>
                            <div>
                                @if($d)
                                    <span class="badge {{ $d->getStatusBadgeClass() }} px-3 py-2">
                                        {{ $d->status_dokumen }}
                                    </span>
                                @else
                                    <span class="badge bg-secondary px-3 py-2">Belum Upload</span>
                                @endif
                            </div>
                        </div>

                        <!-- Current File Information -->
                        @if($d)
                            <div class="p-3 rounded bg-light mb-3 border small">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <span class="text-muted"><i class="fa-solid fa-paperclip me-1"></i> Nama File:</span>
                                    <strong class="text-truncate text-dark" style="max-width: 180px;">{{ $d->nama_file }}</strong>
                                </div>
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="text-muted"><i class="fa-regular fa-clock me-1"></i> Tanggal Upload:</span>
                                    <span>{{ $d->tanggal_upload ? $d->tanggal_upload->format('d/m/Y H:i') : '-' }}</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mt-1">
                                    <span class="text-muted"><i class="fa-solid fa-tag me-1"></i> Jenis Dokumen:</span>
                                    <span class="fw-semibold text-dark">{{ $d->getLabelTampilan() }}</span>
                                </div>
                                <div class="mt-2 pt-2 border-top text-end">
                                    <a href="{{ $d->getFileUrl() }}" target="_blank" class="btn btn-outline-secondary btn-sm py-1 px-3">
                                        <i class="fa-solid fa-eye me-1"></i> Preview / Lihat File
                                    </a>
                                </div>
                            </div>

                            @if($d->status_dokumen === 'Ditolak')
                                <div class="alert alert-danger p-3 mb-3 small border-0 border-start border-danger border-4">
                                    <strong class="d-block mb-1"><i class="fa-solid fa-circle-exclamation me-1"></i> Alasan Penolakan dari Admin PSB:</strong>
                                    <div>{{ $d->alasan_penolakan }}</div>
                                </div>
                            @endif
                        @else
                            <div class="p-3 rounded bg-light text-center text-muted mb-3 small border">
                                <i class="fa-solid fa-cloud-arrow-up fs-4 d-block mb-1 text-secondary"></i>
                                Berkas belum diunggah ke sistem.
                            </div>
                        @endif

                        <!-- Informasi Penguncian Dokumen -->
                        @if($d)
                            <div class="mb-3">
                                <span class="badge {{ $d->getLockBadgeClass() }} px-2 py-1">
                                    <i class="fa-solid {{ $d->isLocked() ? 'fa-lock' : 'fa-lock-open' }} me-1"></i>
                                    {{ $d->getLockLabel() }}
                                </span>
                                @if($d->isLocked())
                                    <div class="form-text text-muted mt-1" style="font-size: 0.75rem;">
                                        Dokumen yang sudah diunggah tidak dapat diubah atau dihapus langsung oleh siswa.
                                    </div>
                                @endif
                            </div>

                            @if($d->catatan_admin)
                                <div class="alert alert-warning p-3 mb-3 small border-0 border-start border-warning border-4">
                                    <strong class="d-block mb-1"><i class="fa-solid fa-note-sticky me-1"></i> Catatan Admin PSB:</strong>
                                    <div>{{ $d->catatan_admin }}</div>
                                </div>
                            @endif

                            @if($d->histories()->exists())
                                <div class="mb-3">
                                    <button class="btn btn-link btn-sm p-0 text-decoration-none" type="button" data-bs-toggle="collapse" data-bs-target="#riwayat{{ $d->id }}">
                                        <i class="fa-solid fa-clock-rotate-left me-1"></i> Lihat Riwayat Perubahan Dokumen
                                    </button>
                                    <div class="collapse mt-2" id="riwayat{{ $d->id }}">
                                        <ul class="list-group list-group-flush small">
                                            @foreach($d->histories as $riwayat)
                                                <li class="list-group-item px-0 py-2">
                                                    <span class="badge bg-light text-dark border me-1">{{ str_replace('_', ' ', $riwayat->aksi) }}</span>
                                                    {{ $riwayat->catatan }}
                                                    <div class="text-muted" style="font-size: 0.72rem;">
                                                        {{ $riwayat->created_at ? $riwayat->created_at->format('d/m/Y H:i') : '-' }}
                                                        @if($riwayat->changedBy)
                                                            &middot; oleh {{ $riwayat->changedBy->name }}
                                                        @endif
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            @endif
                        @endif

                        <!-- Upload / Re-upload Form -->
                        <div class="mt-auto pt-2 border-top">
                            @if($d && $d->isLocked())
                                <div class="alert alert-secondary border p-3 mb-0 small text-center">
                                    <i class="fa-solid fa-lock text-secondary me-1"></i>
                                    Dokumen ini <strong>terkunci</strong>. Jika terdapat kekeliruan, Admin PSB dapat memberikan catatan dan membuka akses unggah ulang khusus untuk dokumen ini.
                                </div>
                            @else
                                @if($d)
                                    <div class="alert alert-warning p-2 mb-2 small border-0">
                                        <i class="fa-solid fa-lock-open me-1"></i>
                                        Admin telah membuka akses unggah ulang khusus untuk dokumen ini. Setelah diunggah ulang, dokumen akan <strong>dikunci kembali</strong>.
                                    </div>
                                @endif

                                <form action="{{ route('calon-murid.upload-dokumen') }}" method="POST" enctype="multipart/form-data" class="form-upload-dokumen" novalidate
                                      data-confirm="Dokumen akan langsung dikunci setelah diunggah dan tidak dapat diubah. Pastikan file sudah benar."
                                      data-confirm-title="Unggah Dokumen"
                                      data-confirm-yes="Ya, unggah dan kunci">
                                    @csrf
                                    <input type="hidden" name="jenis_dokumen" value="{{ $doc }}">

                                    <div class="file-feedback alert alert-danger d-none p-2 mb-2 small" role="alert"></div>

                                    @if($doc === 'Ijazah/SKL')
                                        @php
                                            $jenisIjazahTerpilih = old('jenis_ijazah_skl', $d->jenis_ijazah_skl ?? '');
                                        @endphp
                                        <div class="mb-2">
                                            <label class="form-label small fw-semibold text-muted mb-1" for="jenis_ijazah_{{ $d ? $d->id : 'baru' }}">
                                                Jenis Dokumen Ijazah/SKL <span class="text-danger">*</span>
                                            </label>
                                            <select name="jenis_ijazah_skl" id="jenis_ijazah_{{ $d ? $d->id : 'baru' }}" class="form-select form-select-sm jenis-ijazah-select @error('jenis_ijazah_skl') is-invalid @enderror" required>
                                                <option value="">-- Pilih Ijazah atau SKL --</option>
                                                <option value="Ijazah" {{ $jenisIjazahTerpilih === 'Ijazah' ? 'selected' : '' }}>Ijazah</option>
                                                <option value="SKL" {{ $jenisIjazahTerpilih === 'SKL' ? 'selected' : '' }}>Surat Keterangan Lulus (SKL)</option>
                                            </select>
                                            <div class="form-text" style="font-size: 0.72rem;">Cukup unggah salah satu: Ijazah atau Surat Keterangan Lulus (SKL).</div>
                                        </div>
                                    @endif

                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold text-muted mb-1">
                                            {{ $d ? 'Unggah Ulang Dokumen Perbaikan:' : 'Pilih File Dokumen:' }}
                                        </label>
                                        <input type="file" name="file_dokumen" class="form-control form-control-sm file-input" accept=".jpg,.jpeg,.png,.pdf" required>
                                        <div class="form-text" style="font-size: 0.72rem;">Format: JPG, JPEG, PNG, atau PDF. Maksimal 3 MB.</div>
                                    </div>

                                    <button type="submit" class="btn {{ $d ? 'btn-warning text-dark' : 'btn-mic-primary' }} btn-sm w-100">
                                        <i class="fa-solid fa-upload me-1"></i>
                                        {{ $d ? 'Upload Ulang & Kunci Dokumen' : 'Unggah ' . $doc }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-between">
            <a href="{{ route('calon-murid.dashboard') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard
            </a>
            <a href="{{ route('calon-murid.pendaftaran') }}" class="btn btn-mic-gold">
                Lanjut ke Halaman Submit Pendaftaran <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.form-upload-dokumen').forEach(function (form) {
        const fileInput = form.querySelector('.file-input');
        const feedback = form.querySelector('.file-feedback');
        const jenisIjazahSelect = form.querySelector('.jenis-ijazah-select');

        form.addEventListener('submit', function (event) {
            const file = fileInput.files[0];
            const errors = [];

            if (jenisIjazahSelect && jenisIjazahSelect.value === '') {
                errors.push('Jenis dokumen Ijazah/SKL wajib dipilih (Ijazah atau SKL).');
            }

            if (!file) {
                errors.push('Silakan pilih file dokumen terlebih dahulu.');
            } else {
                const allowed = ['jpg', 'jpeg', 'png', 'pdf'];
                const extension = file.name.split('.').pop().toLowerCase();

                if (!allowed.includes(extension)) {
                    errors.push('Format file tidak valid. Gunakan JPG, JPEG, PNG, atau PDF.');
                }

                if (file.size > 3 * 1024 * 1024) {
                    errors.push('Ukuran file melebihi 3 MB. Silakan kompres atau pilih file lain.');
                }
            }

            if (errors.length > 0) {
                event.preventDefault();
                feedback.innerHTML = '<strong>Dokumen belum dapat diunggah:</strong><ul class="mb-0 ps-4">' +
                    errors.map(function (error) { return '<li>' + error + '</li>'; }).join('') + '</ul>';
                feedback.classList.remove('d-none');
            }
        });

        fileInput.addEventListener('change', function () {
            feedback.classList.add('d-none');
        });
        if (jenisIjazahSelect) {
            jenisIjazahSelect.addEventListener('change', function () {
                feedback.classList.add('d-none');
            });
        }
    });
</script>
@endpush
