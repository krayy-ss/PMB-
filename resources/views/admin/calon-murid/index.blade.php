@extends('layouts.dashboard')

@section('title', 'Data Calon Santri')
@section('page_title', 'Data Calon Santri')
@section('page_subtitle', 'Daftar biodata calon santri baru yang terdaftar di sistem')

@section('content')
<div class="card card-modern p-4 mb-4">
    <!-- Filter & Search Toolbar -->
    <div class="row g-3 align-items-center mb-4">
        <div class="col-md-6">
            <h5 class="fw-bold text-dark font-display mb-0">
                <i class="fa-solid fa-user-graduate text-green-mic me-2"></i> Master Data Calon Santri
            </h5>
        </div>
        <div class="col-md-6">
            <form action="{{ route('admin.calon-murid.index') }}" method="GET" class="d-flex gap-2">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Cari nama, NISN, NIK, asal sekolah..." value="{{ request('search') }}">
                </div>
                <button type="submit" class="btn btn-mic-primary">Cari</button>
                @if(request('search'))
                    <a href="{{ route('admin.calon-murid.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Data Table -->
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Nama Lengkap</th>
                    <th>NISN / NIK</th>
                    <th>Jenis Kelamin</th>
                    <th>Asal Sekolah</th>
                    <th>Jalur Pendidikan</th>
                    <th>Status Akun</th>
                    <th style="width: 100px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($calonMurids as $index => $cm)
                    @php
                        $p = $cm->latestPendaftaran;
                    @endphp
                    <tr>
                        <td class="fw-bold text-center">{{ $calonMurids->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $cm->nama_lengkap }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $cm->user->email ?? '-' }} | {{ $cm->user->phone ?? '-' }}</div>
                        </td>
                        <td>
                            <div>NISN: <code>{{ $cm->nisn ?? '-' }}</code></div>
                            <div class="text-muted" style="font-size: 0.75rem;">NIK: {{ $cm->nik ?? '-' }}</div>
                        </td>
                        <td>
                            @if($cm->jenis_kelamin === 'Laki-laki')
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Santri Putra</span>
                            @elseif($cm->jenis_kelamin === 'Perempuan')
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Santri Putri</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>{{ $cm->asal_sekolah ?? '-' }}</td>
                        <td>
                            @if($p && $p->jalur_pendidikan)
                                <span class="badge bg-green-mic">{{ $p->jalur_pendidikan }}</span>
                            @else
                                <span class="badge bg-secondary">Belum Pilih</span>
                            @endif
                        </td>
                        <td>
                            @if($cm->isDataLengkap())
                                <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="fa-solid fa-check me-1"></i> Data Lengkap</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Belum Lengkap</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.calon-murid.show', $cm->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2">
                                <i class="fa-solid fa-eye me-1"></i> Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            Tidak ditemukan data calon Santri yang cocok.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4">
        {{ $calonMurids->links() }}
    </div>
</div>
@endsection
