@extends('layouts.dashboard')

@section('title', 'Data Pendaftaran PSB')
@section('page_title', 'Data Pendaftaran PSB')
@section('page_subtitle', 'Kelola formulir masuk, status kelengkapan, dan verifikasi santri')

@section('content')
<div class="card card-modern p-4 mb-4">
    <!-- Filter Bar (Section 18: Jalur Pendidikan & Status) -->
    <div class="p-3 rounded bg-light mb-4 border">
        <form action="{{ route('admin.pendaftaran.index') }}" method="GET">
            <div class="row g-3 align-items-end">
                <!-- Search -->
                <div class="col-lg-4 col-md-6">
                    <label class="form-label small fw-semibold text-muted mb-1">Pencarian Data</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Nomor pendaftaran, nama calon Santri, NISN..." value="{{ request('search') }}">
                    </div>
                </div>

                <!-- Filter Jalur Pendidikan (ATURAN 18: BUKAN JURUSAN) -->
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-muted mb-1">Filter Jalur Pendidikan</label>
                    <select name="jalur_pendidikan" class="form-select">
                        <option value="Semua" {{ request('jalur_pendidikan') === 'Semua' ? 'selected' : '' }}>Semua Jalur</option>
                        <option value="MTs MIC" {{ request('jalur_pendidikan') === 'MTs MIC' ? 'selected' : '' }}>MTs MIC</option>
                        <option value="MA MIC" {{ request('jalur_pendidikan') === 'MA MIC' ? 'selected' : '' }}>MA MIC</option>
                        <option value="Tahfidz MIC" {{ request('jalur_pendidikan') === 'Tahfidz MIC' ? 'selected' : '' }}>Tahfidz MIC</option>
                    </select>
                </div>

                <!-- Filter Status Pendaftaran -->
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-muted mb-1">Filter Status</label>
                    <select name="status" class="form-select">
                        <option value="Semua" {{ request('status') === 'Semua' ? 'selected' : '' }}>Semua Status</option>
                        <option value="Draft" {{ request('status') === 'Draft' ? 'selected' : '' }}>Draft</option>
                        <option value="Menunggu Verifikasi" {{ request('status') === 'Menunggu Verifikasi' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                        <option value="Dokumen Belum Lengkap" {{ request('status') === 'Dokumen Belum Lengkap' ? 'selected' : '' }}>Dokumen Belum Lengkap</option>
                        <option value="Dokumen Lengkap" {{ request('status') === 'Dokumen Lengkap' ? 'selected' : '' }}>Dokumen Lengkap</option>
                        <option value="Dalam Proses Seleksi" {{ request('status') === 'Dalam Proses Seleksi' ? 'selected' : '' }}>Dalam Proses Seleksi</option>
                        <option value="Selesai" {{ request('status') === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                    </select>
                </div>

                <!-- Filter Actions -->
                <div class="col-lg-2 col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-mic-primary w-100">
                        <i class="fa-solid fa-filter me-1"></i> Filter
                    </button>
                    @if(request()->hasAny(['search', 'jalur_pendidikan', 'status']))
                        <a href="{{ route('admin.pendaftaran.index') }}" class="btn btn-outline-secondary" title="Reset Filter">
                            <i class="fa-solid fa-arrow-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- Toolbar Cetak & Export -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold text-dark font-display mb-0">
            <i class="fa-solid fa-table-list text-green-mic me-2"></i> Tabel Data Pendaftaran
        </h5>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.laporan.cetak', ['jenis' => 'pendaftaran', 'jalur_pendidikan' => request('jalur_pendidikan', 'Semua')]) }}" target="_blank" class="btn btn-outline-success btn-sm">
                <i class="fa-solid fa-print me-1"></i> Cetak Data Pendaftaran
            </a>
        </div>
    </div>

    <!-- Tabel Data Pendaftaran (Section 17) -->
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>No. Pendaftaran</th>
                    <th>Nama Calon Santri</th>
                    <th>Jalur Pendidikan</th>
                    <th>Status</th>
                    <th>Kelengkapan</th>
                    <th style="width: 190px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pendaftarans as $index => $p)
                    <tr>
                        <td class="fw-bold text-center">{{ $pendaftarans->firstItem() + $index }}</td>
                        <td>
                            <strong class="text-green-mic">{{ $p->nomor_pendaftaran ?? 'DRAFT' }}</strong>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $p->tanggal_pendaftaran ? $p->tanggal_pendaftaran->format('d/m/Y') : '-' }}</div>
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $p->calonMurid->nama_lengkap }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">NISN: {{ $p->calonMurid->nisn ?? '-' }}</div>
                        </td>
                        <!-- Kolom Jalur Pendidikan menggantikan kolom Jurusan -->
                        <td>
                            @if($p->jalur_pendidikan === 'MTs MIC')
                                <span class="badge bg-primary">{{ $p->jalur_pendidikan }}</span>
                            @elseif($p->jalur_pendidikan === 'MA MIC')
                                <span class="badge bg-warning text-dark">{{ $p->jalur_pendidikan }}</span>
                            @elseif($p->jalur_pendidikan === 'Tahfidz MIC')
                                <span class="badge bg-success">{{ $p->jalur_pendidikan }}</span>
                            @else
                                <span class="badge bg-secondary">Belum Pilih</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $p->getStatusPendaftaranBadgeClass() }}">
                                {{ $p->status_pendaftaran }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $p->getStatusKelengkapanBadgeClass() }}">
                                {{ $p->status_kelengkapan }}
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('admin.pendaftaran.show', $p->id) }}" class="btn btn-outline-primary" title="Lihat Detail">
                                    <i class="fa-solid fa-eye"></i> Detail
                                </a>
                                <a href="{{ route('admin.verifikasi.show', $p->id) }}" class="btn btn-outline-warning text-dark" title="Verifikasi Dokumen">
                                    <i class="fa-solid fa-file-circle-check"></i> Verif
                                </a>
                                <a href="{{ route('admin.pendaftaran.edit', $p->id) }}" class="btn btn-outline-secondary" title="Edit Data">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            Tidak ditemukan data pendaftaran yang sesuai kriteria filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4">
        {{ $pendaftarans->links() }}
    </div>
</div>
@endsection
