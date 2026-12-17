@extends('layouts.dashboard')

@section('title', 'Pengaturan Tahun Ajaran')
@section('page_title', 'Pengaturan Tahun Ajaran')
@section('page_subtitle', 'Menu khusus Super Admin untuk menentukan tahun penerimaan yang berlaku')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-11">
        <div class="alert alert-danger border-0 border-start border-danger border-4 mb-4" role="note">
            <div class="d-flex align-items-start gap-2">
                <i class="fa-solid fa-shield-halved text-danger fs-4 mt-1"></i>
                <div class="small">
                    <strong>Area Terbatas Super Admin.</strong>
                    Tahun ajaran menentukan tahun penerimaan pada nomor pendaftaran baru dan acuan
                    perhitungan usia (<em>Usia = Tahun Penerimaan - Tahun Lahir</em>).
                    Perubahan tahun aktif <strong>tidak mengubah</strong> data pendaftaran lama karena setiap
                    pendaftaran menyimpan tahun penerimaannya sendiri.
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-5">
                <div class="card card-modern p-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h5 class="fw-bold text-dark font-display mb-0">
                            <i class="fa-solid fa-calendar-check text-green-mic me-2"></i> Tahun Ajaran Aktif
                        </h5>
                        <span class="badge bg-success">AKTIF</span>
                    </div>

                    <div class="display-6 fw-bold text-green-mic font-display mb-1">
                        {{ $tahunAjaranAktif?->label ?? ($tahunAktif . '/' . ($tahunAktif + 1)) }}
                    </div>
                    <p class="text-muted small mb-3">
                        Tahun penerimaan: <strong>{{ $tahunAktif }}</strong>.
                        Nomor pendaftaran baru akan memakai format
                        <code>PSB-{{ $tahunAktif }}-XXX</code>.
                    </p>

                    <div class="row g-2 text-center">
                        <div class="col-6">
                            <div class="border rounded p-3 bg-light h-100">
                                <div class="fs-4 fw-bold text-dark">{{ $pendaftaranTahunAktif }}</div>
                                <div class="small text-muted">Pendaftaran tahun aktif</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border rounded p-3 bg-light h-100">
                                <div class="fs-4 fw-bold text-dark">{{ $totalPendaftaran }}</div>
                                <div class="small text-muted">Total pendaftaran tersimpan</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <div class="card card-modern p-4 h-100">
                    <h5 class="fw-bold text-dark font-display mb-1">
                        <i class="fa-solid fa-plus text-green-mic me-2"></i> Tambah Tahun Ajaran
                    </h5>
                    <p class="text-muted small mb-3">
                        Tambahkan tahun penerimaan baru terlebih dahulu, lalu aktifkan saat periode PSB dimulai.
                    </p>

                    <form action="{{ route('admin.super-admin.tahun-ajaran.store') }}" method="POST" id="formTahunAjaran" novalidate>
                        @csrf

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="tahun" class="form-label fw-semibold small text-dark">Tahun Penerimaan <span class="text-danger">*</span></label>
                                <input type="number" class="form-control @error('tahun') is-invalid @enderror" id="tahun" name="tahun" value="{{ old('tahun', $tahunAktif + 1) }}" min="2000" max="2100" step="1" required>
                                @error('tahun')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-8">
                                <label for="nama" class="form-label fw-semibold small text-dark">Nama Tahun Ajaran</label>
                                <input type="text" class="form-control @error('nama') is-invalid @enderror" id="nama" name="nama" value="{{ old('nama') }}" placeholder="Otomatis: {{ $tahunAktif + 1 }}/{{ $tahunAktif + 2 }}">
                                @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label for="keterangan" class="form-label fw-semibold small text-dark">Keterangan</label>
                                <textarea class="form-control @error('keterangan') is-invalid @enderror" id="keterangan" name="keterangan" rows="2" maxlength="500" placeholder="Contoh: Gelombang PSB tahun 2027">{{ old('keterangan') }}</textarea>
                                @error('keterangan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <button type="submit" class="btn btn-mic-primary mt-3">
                            <i class="fa-solid fa-calendar-plus me-1"></i> Simpan Tahun Ajaran
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="card card-modern p-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-3 border-bottom mb-3">
                <div>
                    <h5 class="fw-bold text-dark font-display mb-1">
                        <i class="fa-solid fa-list-check text-green-mic me-2"></i> Daftar Tahun Ajaran
                    </h5>
                    <p class="text-muted small mb-0">Hanya satu tahun ajaran yang dapat aktif pada satu waktu.</p>
                </div>
                <span class="badge bg-light text-dark border">Total: {{ $tahunAjarans->count() }} tahun</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Tahun Ajaran</th>
                            <th>Tahun Penerimaan</th>
                            <th>Pendaftaran</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tahunAjarans as $item)
                            <tr>
                                <td class="text-center">{{ $loop->iteration }}</td>
                                <td class="fw-bold text-dark">{{ $item->label }}</td>
                                <td>{{ $item->tahun }}</td>
                                <td>{{ $item->pendaftarans_count }} data</td>
                                <td>
                                    @if($item->is_active)
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary">Tidak Aktif</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $item->keterangan ?? '-' }}</td>
                                <td class="text-end">
                                    @if($item->is_active)
                                        <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" disabled>
                                            <i class="fa-solid fa-check me-1"></i> Sedang Aktif
                                        </button>
                                    @else
                                        <form action="{{ route('admin.super-admin.tahun-ajaran.aktifkan', $item->id) }}" method="POST" class="d-inline"
                                              data-confirm="Aktifkan tahun ajaran {{ $item->label }}? Pendaftaran baru akan memakai tahun ini dan data lama tidak berubah."
                                              data-confirm-title="Aktifkan Tahun Ajaran"
                                              data-confirm-yes="Ya, aktifkan">
                                            @csrf

                                            @if($totalPendaftaran > 0)
                                                <div class="form-check text-start mb-2" style="min-width: 240px;">
                                                    <input class="form-check-input" type="checkbox" name="konfirmasi" value="1" id="konfirmasi{{ $item->id }}" required>
                                                    <label class="form-check-label small text-danger" for="konfirmasi{{ $item->id }}">
                                                        Saya memahami data pendaftaran lama tidak akan diubah.
                                                    </label>
                                                </div>
                                            @else
                                                <input type="hidden" name="konfirmasi" value="1">
                                            @endif

                                            <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-2">
                                                <i class="fa-solid fa-toggle-on me-1"></i> Aktifkan
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Belum ada tahun ajaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($totalPendaftaran > 0)
                <div class="alert alert-warning border-0 border-start border-warning border-4 mt-4 mb-0 small">
                    <i class="fa-solid fa-triangle-exclamation me-2 text-warning"></i>
                    <strong>Perhatian:</strong> sudah ada {{ $totalPendaftaran }} data pendaftaran.
                    Mengubah tahun ajaran aktif tidak akan mengubah tahun penerimaan, usia, nomor pendaftaran,
                    atau laporan data lama. Data tersebut tetap memakai snapshot tahun penerimaannya.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
