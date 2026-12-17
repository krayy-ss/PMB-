@extends('layouts.dashboard')

@section('title', 'Edit Pendaftaran - ' . ($pendaftaran->nomor_pendaftaran ?? 'Draft'))
@section('page_title', 'Edit Data Pendaftaran')
@section('page_subtitle', 'Perbarui Jalur Pendidikan dan status administratif pendaftar')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-modern p-4 p-md-5 mb-4">
            <h4 class="fw-bold text-dark font-display pb-3 border-bottom mb-4">
                <i class="fa-solid fa-pen-to-square text-green-mic me-2"></i> Edit Pendaftaran PSB
            </h4>

            <form action="{{ route('admin.pendaftaran.update', $pendaftaran->id) }}" method="POST">
                @csrf

                <!-- Nama & Nomor (Read-only) -->
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-muted">Nomor Pendaftaran</label>
                        <input type="text" class="form-control bg-light" value="{{ $pendaftaran->nomor_pendaftaran ?? 'DRAFT' }}" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-muted">Nama Calon Santri</label>
                        <input type="text" class="form-control bg-light" value="{{ $pendaftaran->calonMurid->nama_lengkap }}" disabled>
                    </div>
                </div>

                <!-- Jalur Pendidikan (ATURAN: Jalur Pendidikan, BUKAN Jurusan) -->
                <div class="mb-3">
                    <label for="jalur_pendidikan" class="form-label fw-semibold small text-dark">Jalur Pendidikan <span class="text-danger">*</span></label>
                    <select class="form-select @error('jalur_pendidikan') is-invalid @enderror" id="jalur_pendidikan" name="jalur_pendidikan" required>
                        <option value="MTs MIC" {{ old('jalur_pendidikan', $pendaftaran->jalur_pendidikan) === 'MTs MIC' ? 'selected' : '' }}>MTs MIC (Madrasah Tsanawiyah)</option>
                        <option value="MA MIC" {{ old('jalur_pendidikan', $pendaftaran->jalur_pendidikan) === 'MA MIC' ? 'selected' : '' }}>MA MIC (Madrasah Aliyah)</option>
                        <option value="Tahfidz MIC" {{ old('jalur_pendidikan', $pendaftaran->jalur_pendidikan) === 'Tahfidz MIC' ? 'selected' : '' }}>Tahfidz MIC</option>
                    </select>
                    @error('jalur_pendidikan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Status Pendaftaran -->
                <div class="mb-3">
                    <label for="status_pendaftaran" class="form-label fw-semibold small text-dark">Status Pendaftaran <span class="text-danger">*</span></label>
                    <select class="form-select @error('status_pendaftaran') is-invalid @enderror" id="status_pendaftaran" name="status_pendaftaran" required>
                        <option value="Draft" {{ old('status_pendaftaran', $pendaftaran->status_pendaftaran) === 'Draft' ? 'selected' : '' }}>Draft</option>
                        <option value="Menunggu Verifikasi" {{ old('status_pendaftaran', $pendaftaran->status_pendaftaran) === 'Menunggu Verifikasi' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                        <option value="Dokumen Belum Lengkap" {{ old('status_pendaftaran', $pendaftaran->status_pendaftaran) === 'Dokumen Belum Lengkap' ? 'selected' : '' }}>Dokumen Belum Lengkap</option>
                        <option value="Dokumen Lengkap" {{ old('status_pendaftaran', $pendaftaran->status_pendaftaran) === 'Dokumen Lengkap' ? 'selected' : '' }}>Dokumen Lengkap</option>
                        <option value="Dalam Proses Seleksi" {{ old('status_pendaftaran', $pendaftaran->status_pendaftaran) === 'Dalam Proses Seleksi' ? 'selected' : '' }}>Dalam Proses Seleksi</option>
                        <option value="Selesai" {{ old('status_pendaftaran', $pendaftaran->status_pendaftaran) === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                    </select>
                    @error('status_pendaftaran')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Status Kelengkapan Dokumen -->
                <div class="mb-3">
                    <label for="status_kelengkapan" class="form-label fw-semibold small text-dark">Status Kelengkapan Dokumen <span class="text-danger">*</span></label>
                    <select class="form-select @error('status_kelengkapan') is-invalid @enderror" id="status_kelengkapan" name="status_kelengkapan" required>
                        <option value="Belum Lengkap" {{ old('status_kelengkapan', $pendaftaran->status_kelengkapan) === 'Belum Lengkap' ? 'selected' : '' }}>Belum Lengkap</option>
                        <option value="Menunggu Verifikasi" {{ old('status_kelengkapan', $pendaftaran->status_kelengkapan) === 'Menunggu Verifikasi' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                        <option value="Dokumen Lengkap" {{ old('status_kelengkapan', $pendaftaran->status_kelengkapan) === 'Dokumen Lengkap' ? 'selected' : '' }}>Dokumen Lengkap</option>
                        <option value="Perlu Perbaikan" {{ old('status_kelengkapan', $pendaftaran->status_kelengkapan) === 'Perlu Perbaikan' ? 'selected' : '' }}>Perlu Perbaikan</option>
                    </select>
                    @error('status_kelengkapan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Catatan Panitia -->
                <div class="mb-4">
                    <label for="catatan" class="form-label fw-semibold small text-dark">Catatan Panitia untuk Calon Santri</label>
                    <textarea class="form-control @error('catatan') is-invalid @enderror" id="catatan" name="catatan" rows="3" placeholder="Tambahkan catatan khusus untuk pendaftar...">{{ old('catatan', $pendaftaran->catatan) }}</textarea>
                    @error('catatan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-between pt-3 border-top">
                    <a href="{{ route('admin.pendaftaran.show', $pendaftaran->id) }}" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-mic-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Perubahan Pendaftaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
