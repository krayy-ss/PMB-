@extends('layouts.dashboard')

@section('title', 'Verifikasi Dokumen PMB')
@section('page_title', 'Verifikasi Dokumen Persyaratan')
@section('page_subtitle', 'Antrean berkas pendaftaran calon murid yang perlu ditinjau oleh Admin')

@section('content')
<div class="card card-modern p-4 mb-4">
    <!-- Filter Jalur Pendidikan -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pb-3 border-bottom mb-4">
        <div>
            <h5 class="fw-bold text-dark font-display mb-1">
                <i class="fa-solid fa-file-circle-check text-warning me-2"></i> Antrean Verifikasi Dokumen
            </h5>
            <p class="text-muted small mb-0">Tinjau kelengkapan berkas fisik digital yang diunggah oleh pendaftar.</p>
        </div>

        <form action="{{ route('admin.verifikasi.index') }}" method="GET" class="d-flex gap-2">
            <select name="jalur_pendidikan" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="Semua" {{ request('jalur_pendidikan') === 'Semua' ? 'selected' : '' }}>Semua Jalur Pendidikan</option>
                <option value="MTs MIC" {{ request('jalur_pendidikan') === 'MTs MIC' ? 'selected' : '' }}>MTs MIC</option>
                <option value="MA MIC" {{ request('jalur_pendidikan') === 'MA MIC' ? 'selected' : '' }}>MA MIC</option>
                <option value="Tahfidz MIC" {{ request('jalur_pendidikan') === 'Tahfidz MIC' ? 'selected' : '' }}>Tahfidz MIC</option>
            </select>
        </form>
    </div>

    <!-- Antrean Table -->
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>No. Pendaftaran</th>
                    <th>Nama Calon Murid</th>
                    <th>Jalur Pendidikan</th>
                    <th>Berkas Diunggah</th>
                    <th>Status Berkas</th>
                    <th>Status Pendaftaran</th>
                    <th style="width: 140px;" class="text-center">Aksi Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pendaftarans as $index => $p)
                    @php
                        $docsCount = $p->dokumenPersyaratans->count();
                        $approvedCount = $p->dokumenPersyaratans->where('status_dokumen', 'Disetujui')->count();
                        $rejectedCount = $p->dokumenPersyaratans->where('status_dokumen', 'Ditolak')->count();
                    @endphp
                    <tr>
                        <td class="fw-bold text-center">{{ $pendaftarans->firstItem() + $index }}</td>
                        <td>
                            <strong class="text-green-mic">{{ $p->nomor_pendaftaran }}</strong>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $p->tanggal_pendaftaran ? $p->tanggal_pendaftaran->format('d/m/Y') : '-' }}</div>
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $p->calonMurid->nama_lengkap }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">NISN: {{ $p->calonMurid->nisn ?? '-' }}</div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $p->jalur_pendidikan }}</span>
                        </td>
                        <td>
                            <span class="fw-semibold">{{ $docsCount }} / 5 Dokumen</span>
                            <div class="text-muted" style="font-size: 0.7rem;">
                                <span class="text-success"><i class="fa-solid fa-check"></i> {{ $approvedCount }} Disetujui</span>
                                @if($rejectedCount > 0)
                                    | <span class="text-danger"><i class="fa-solid fa-xmark"></i> {{ $rejectedCount }} Ditolak</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $p->getStatusKelengkapanBadgeClass() }}">{{ $p->status_kelengkapan }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $p->getStatusPendaftaranBadgeClass() }}">{{ $p->status_pendaftaran }}</span>
                        </td>
                        <td class="text-center">
                            <a href="{{ route('admin.verifikasi.show', $p->id) }}" class="btn btn-warning btn-sm text-dark fw-semibold">
                                <i class="fa-solid fa-clipboard-check me-1"></i> Periksa Berkas
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            Tidak ada berkas pendaftaran yang sedang menunggu verifikasi.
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
