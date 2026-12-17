@extends('layouts.dashboard')

@section('title', 'Detail Calon Santri - ' . $calonMurid->nama_lengkap)
@section('page_title', 'Detail Calon Santri')
@section('page_subtitle', 'Informasi lengkap biodata diri, orang tua/wali, dan riwayat pendaftaran')

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.calon-murid.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Daftar Calon Santri
    </a>
</div>

<div class="row g-4">
    <!-- Biodata Calon Santri -->
    <div class="col-lg-6">
        <div class="card card-modern p-4 h-100">
            <h5 class="fw-bold text-dark font-display pb-2 border-bottom mb-3">
                <i class="fa-solid fa-user-graduate text-green-mic me-2"></i> Biodata Calon Santri
            </h5>
            <table class="table table-sm table-borderless small mb-0">
                <tbody>
                    <tr>
                        <th class="text-muted" style="width: 35%;">Nama Lengkap</th>
                        <td class="fw-bold text-dark">{{ $calonMurid->nama_lengkap }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">NISN</th>
                        <td><code>{{ $calonMurid->nisn ?? '-' }}</code></td>
                    </tr>
                    <tr>
                        <th class="text-muted">NIK</th>
                        <td><code>{{ $calonMurid->nik ?? '-' }}</code></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Tempat, Tgl Lahir</th>
                        <td>{{ $calonMurid->tempat_lahir ?? '-' }}, {{ $calonMurid->tanggal_lahir ? $calonMurid->tanggal_lahir->translatedFormat('d F Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Jenis Kelamin</th>
                        <td>{{ $calonMurid->jenis_kelamin ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Agama</th>
                        <td>{{ $calonMurid->agama ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Asal Sekolah</th>
                        <td>{{ $calonMurid->asal_sekolah ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">NPSN Sekolah Asal</th>
                        <td><code>{{ $calonMurid->npsn ?? '-' }}</code></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Jenjang Pendidikan Sebelumnya</th>
                        <td>{{ \App\Models\CalonMurid::JENJANG_PENDIDIKAN_SEBELUMNYA[$calonMurid->jenjang_pendidikan_sebelumnya] ?? ($calonMurid->jenjang_pendidikan_sebelumnya ?? '-') }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Bantuan Pendidikan</th>
                        <td>{{ $calonMurid->getBantuanPendidikanDisplay() }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Alamat Domisili</th>
                        <td>{{ $calonMurid->alamat ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Email Akun</th>
                        <td>{{ $calonMurid->user->email ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Nomor Handphone</th>
                        <td>{{ $calonMurid->user->phone ?? '-' }}</td>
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
            @if($calonMurid->orangTuaWali)
                <table class="table table-sm table-borderless small mb-0">
                    <tbody>
                        <tr>
                            <th colspan="2" class="text-green-mic fw-bold pt-1">A. Data Ayah</th>
                        </tr>
                        <tr>
                            <td class="text-muted" style="width: 35%;">Nama Ayah</td>
                            <td class="fw-bold">{{ $calonMurid->orangTuaWali->nama_ayah ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Pekerjaan Ayah</td>
                            <td>{{ $calonMurid->orangTuaWali->pekerjaan_ayah ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">No. HP Ayah</td>
                            <td>{{ $calonMurid->orangTuaWali->no_hp_ayah ?? '-' }}</td>
                        </tr>

                        <tr>
                            <th colspan="2" class="text-green-mic fw-bold pt-3">B. Data Ibu</th>
                        </tr>
                        <tr>
                            <td class="text-muted">Nama Ibu</td>
                            <td class="fw-bold">{{ $calonMurid->orangTuaWali->nama_ibu ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Pekerjaan Ibu</td>
                            <td>{{ $calonMurid->orangTuaWali->pekerjaan_ibu ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">No. HP Ibu</td>
                            <td>{{ $calonMurid->orangTuaWali->no_hp_ibu ?? '-' }}</td>
                        </tr>

                        @if($calonMurid->orangTuaWali->nama_wali)
                            <tr>
                                <th colspan="2" class="text-green-mic fw-bold pt-3">C. Data Wali</th>
                            </tr>
                            <tr>
                                <td class="text-muted">Nama Wali</td>
                                <td class="fw-bold">{{ $calonMurid->orangTuaWali->nama_wali }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">No. HP Wali</td>
                                <td>{{ $calonMurid->orangTuaWali->no_hp_wali ?? '-' }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            @else
                <div class="text-muted small py-3">Belum ada data orang tua yang diisi.</div>
            @endif
        </div>
    </div>

    <!-- Riwayat Pendaftaran PSB -->
    <div class="col-12">
        <div class="card card-modern p-4">
            <h5 class="fw-bold text-dark font-display pb-2 border-bottom mb-3">
                <i class="fa-solid fa-file-signature text-green-mic me-2"></i> Riwayat Pendaftaran PSB MIC
            </h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Pendaftaran</th>
                            <th>Tanggal Pendaftaran</th>
                            <th>Jalur Pendidikan</th>
                            <th>Status Pendaftaran</th>
                            <th>Status Kelengkapan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($calonMurid->pendaftarans as $p)
                            <tr>
                                <td class="fw-bold text-green-mic">{{ $p->nomor_pendaftaran ?? 'DRAFT' }}</td>
                                <td>{{ $p->tanggal_pendaftaran ? $p->tanggal_pendaftaran->translatedFormat('d/m/Y H:i') : '-' }}</td>
                                <td><span class="badge bg-green-mic">{{ $p->jalur_pendidikan ?? '-' }}</span></td>
                                <td><span class="badge {{ $p->getStatusPendaftaranBadgeClass() }}">{{ $p->status_pendaftaran }}</span></td>
                                <td><span class="badge {{ $p->getStatusKelengkapanBadgeClass() }}">{{ $p->status_kelengkapan }}</span></td>
                                <td>
                                    <a href="{{ route('admin.pendaftaran.show', $p->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2">
                                        Rincian Pendaftaran
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-3 text-muted">Belum ada riwayat pendaftaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
