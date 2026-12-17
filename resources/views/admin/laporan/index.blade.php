@extends('layouts.dashboard')

@section('title', 'Laporan PSB MIC')
@section('page_title', 'Laporan PSB MIC')
@section('page_subtitle', 'Laporan resmi data pendaftaran, calon santri, dokumen, dan hasil seleksi')

@section('content')
@php
    $filterAktif = [
        'jenis' => $jenisLaporan,
        'jalur_pendidikan' => $jalur,
        'status' => $status,
        'hasil_seleksi' => $hasilSeleksi,
        'tahun_penerimaan' => $tahunPenerimaan,
    ];
@endphp

<div class="card card-modern p-4 mb-4">
    <!-- Header & Action -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pb-3 border-bottom mb-4">
        <div>
            <h4 class="fw-bold text-dark font-display mb-1">
                <i class="fa-solid fa-chart-pie text-green-mic me-2"></i> Pusat Laporan PSB MIC
            </h4>
            <p class="text-muted small mb-0">Semua laporan menggunakan klasifikasi resmi <strong>Jalur Pendidikan</strong> dan diambil langsung dari database.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.laporan.pdf', $filterAktif) }}" class="btn btn-mic-primary">
                <i class="fa-solid fa-file-pdf me-1"></i> Unduh PDF
            </a>
            <a href="{{ route('admin.laporan.cetak', $filterAktif) }}" target="_blank" class="btn btn-mic-gold">
                <i class="fa-solid fa-print me-1"></i> Cetak Dokumen Laporan Resmi
            </a>
        </div>
    </div>

    <!-- Navigation Tabs for 5 Types of Reports (Section 22) -->
    <ul class="nav nav-pills mb-4 gap-2 flex-wrap">
        <li class="nav-item">
            <a class="nav-link {{ $jenisLaporan === 'rekapitulasi' ? 'active bg-green-mic' : 'btn-outline-secondary' }}" href="{{ route('admin.laporan.index', array_merge($filterAktif, ['jenis' => 'rekapitulasi'])) }}">
                <i class="fa-solid fa-table-cells me-1"></i> 5. Rekapitulasi PSB
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $jenisLaporan === 'pendaftaran' ? 'active bg-green-mic' : 'btn-outline-secondary' }}" href="{{ route('admin.laporan.index', array_merge($filterAktif, ['jenis' => 'pendaftaran'])) }}">
                <i class="fa-solid fa-file-invoice me-1"></i> 2. Laporan Pendaftaran
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $jenisLaporan === 'calon_murid' ? 'active bg-green-mic' : 'btn-outline-secondary' }}" href="{{ route('admin.laporan.index', array_merge($filterAktif, ['jenis' => 'calon_murid'])) }}">
                <i class="fa-solid fa-user-graduate me-1"></i> 1. Laporan Calon Santri
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $jenisLaporan === 'dokumen' ? 'active bg-green-mic' : 'btn-outline-secondary' }}" href="{{ route('admin.laporan.index', array_merge($filterAktif, ['jenis' => 'dokumen'])) }}">
                <i class="fa-solid fa-folder-open me-1"></i> 3. Laporan Dokumen
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $jenisLaporan === 'hasil_seleksi' ? 'active bg-green-mic' : 'btn-outline-secondary' }}" href="{{ route('admin.laporan.index', array_merge($filterAktif, ['jenis' => 'hasil_seleksi'])) }}">
                <i class="fa-solid fa-ranking-star me-1"></i> 4. Laporan Hasil Seleksi
            </a>
        </li>
    </ul>

    <!-- Filter Laporan -->
    <form action="{{ route('admin.laporan.index') }}" method="GET" class="p-3 rounded bg-light mb-4 border">
        <input type="hidden" name="jenis" value="{{ $jenisLaporan }}">
        <div class="row g-2 align-items-end">
            <div class="col-md-2">
                <label for="tahun_penerimaan" class="form-label small fw-semibold text-muted mb-1">Tahun Penerimaan</label>
                <select name="tahun_penerimaan" id="tahun_penerimaan" class="form-select form-select-sm">
                    <option value="Semua" {{ $tahunPenerimaan === 'Semua' ? 'selected' : '' }}>Semua Tahun</option>
                    @foreach($tahunOptions as $opsiTahun)
                        <option value="{{ $opsiTahun }}" {{ (string) $tahunPenerimaan === (string) $opsiTahun ? 'selected' : '' }}>
                            {{ $opsiTahun }}{{ (int) $opsiTahun === (int) $tahunAktif ? ' (aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="jalur_pendidikan" class="form-label small fw-semibold text-muted mb-1">Jalur Pendidikan</label>
                <select name="jalur_pendidikan" id="jalur_pendidikan" class="form-select form-select-sm">
                    <option value="Semua" {{ $jalur === 'Semua' ? 'selected' : '' }}>Semua Jalur</option>
                    <option value="MTs MIC" {{ $jalur === 'MTs MIC' ? 'selected' : '' }}>MTs MIC</option>
                    <option value="MA MIC" {{ $jalur === 'MA MIC' ? 'selected' : '' }}>MA MIC</option>
                    <option value="Tahfidz MIC" {{ $jalur === 'Tahfidz MIC' ? 'selected' : '' }}>Tahfidz MIC</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="status" class="form-label small fw-semibold text-muted mb-1">Status Pendaftaran</label>
                <select name="status" id="status" class="form-select form-select-sm">
                    @foreach($statusOptions as $opsiStatus)
                        <option value="{{ $opsiStatus }}" {{ $status === $opsiStatus ? 'selected' : '' }}>{{ $opsiStatus }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="hasil_seleksi" class="form-label small fw-semibold text-muted mb-1">Hasil Seleksi</label>
                <select name="hasil_seleksi" id="hasil_seleksi" class="form-select form-select-sm">
                    @foreach($hasilOptions as $opsiHasil)
                        <option value="{{ $opsiHasil }}" {{ $hasilSeleksi === $opsiHasil ? 'selected' : '' }}>{{ $opsiHasil }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-mic-primary btn-sm flex-grow-1">
                    <i class="fa-solid fa-filter me-1"></i> Terapkan Filter
                </button>
                <a href="{{ route('admin.laporan.index', ['jenis' => $jenisLaporan]) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </div>
    </form>

    <!-- Content Sesuai Jenis Laporan -->
    @if($jenisLaporan === 'rekapitulasi')
        <!-- 5. Laporan Rekapitulasi PSB (Section 22) -->
        <div class="mb-4">
            <h5 class="fw-bold text-dark font-display mb-3">Tabel Rekapitulasi Penerimaan Santri Baru (PSB) MIC</h5>
            <div class="table-responsive">
                <table class="table table-bordered align-middle text-center">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th class="text-start">Jalur Pendidikan</th>
                            <th>Total Pendaftar</th>
                            <th>Diterima (Lulus)</th>
                            <th>Ditolak</th>
                            <th>Persentase Peminat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $daftarJalur = [
                                'MTs MIC' => ['label' => 'MTs MIC (Madrasah Tsanawiyah)', 'class' => 'text-primary', 'icon' => 'fa-graduation-cap'],
                                'MA MIC' => ['label' => 'MA MIC (Madrasah Aliyah)', 'class' => 'text-warning', 'icon' => 'fa-award'],
                                'Tahfidz MIC' => ['label' => 'Tahfidz MIC', 'class' => 'text-success', 'icon' => 'fa-book-quran'],
                            ];
                        @endphp
                        @foreach($daftarJalur as $namaJalur => $meta)
                            @php $stat = $rekapPerJalur[$namaJalur] ?? ['total' => 0, 'diterima' => 0, 'ditolak' => 0]; @endphp
                            <tr>
                                <td class="fw-bold">{{ $loop->iteration }}</td>
                                <td class="text-start fw-bold {{ $meta['class'] }}"><i class="fa-solid {{ $meta['icon'] }} me-2"></i> {{ $meta['label'] }}</td>
                                <td class="fw-bold fs-6">{{ $stat['total'] }} Orang</td>
                                <td><span class="badge bg-success">{{ $stat['diterima'] }} Orang</span></td>
                                <td><span class="badge bg-danger">{{ $stat['ditolak'] }} Orang</span></td>
                                <td>{{ $totalPendaftar > 0 ? round(($stat['total'] / $totalPendaftar) * 100, 1) : 0 }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold fs-6">
                        <tr>
                            <td colspan="2" class="text-end">TOTAL KESELURUHAN:</td>
                            <td class="text-green-mic">{{ $totalPendaftar }} Orang</td>
                            <td class="text-success">{{ $rekapDiterima }} Orang</td>
                            <td class="text-danger">{{ $rekapDitolak }} Orang</td>
                            <td>100%</td>
                        </tr>
                        <tr>
                            <td colspan="6" class="text-end small fw-normal text-muted">
                                Sedang dalam proses seleksi: <strong>{{ $rekapDalamProses }} Orang</strong>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    @elseif($jenisLaporan === 'pendaftaran')
        <!-- 2. Laporan Data Pendaftaran (Section 22) -->
        <h5 class="fw-bold text-dark font-display mb-3">Laporan Data Pendaftaran</h5>
        <div class="table-responsive">
            <table class="table table-bordered align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Nomor Pendaftaran</th>
                        <th>Tanggal Pendaftaran</th>
                        <th>Nama Calon Santri</th>
                        <th>Jalur Pendidikan</th>
                        <th>Status Pendaftaran</th>
                        <th>Hasil Seleksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dataPendaftaran as $index => $p)
                        <tr>
                            <td class="fw-bold text-center">{{ $index + 1 }}</td>
                            <td class="fw-bold text-green-mic">{{ $p->nomor_pendaftaran ?? 'DRAFT' }}</td>
                            <td>{{ $p->tanggal_pendaftaran ? $p->tanggal_pendaftaran->translatedFormat('d F Y') : '-' }}</td>
                            <td class="fw-semibold text-dark">{{ $p->calonMurid?->nama_lengkap ?? '-' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $p->jalur_pendidikan ?? '-' }}</span></td>
                            <td><span class="badge {{ $p->getStatusPendaftaranBadgeClass() }}">{{ $p->status_pendaftaran }}</span></td>
                            <td>{{ $p->seleksi?->status_kelulusan ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada data pendaftaran sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    @elseif($jenisLaporan === 'calon_murid')
        <!-- 1. Laporan Data Calon Santri (Section 22) -->
        <h5 class="fw-bold text-dark font-display mb-3">Laporan Calon Santri</h5>
        <div class="table-responsive">
            <table class="table table-bordered align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Nama Calon Santri</th>
                        <th>NISN / NIK</th>
                        <th>Tempat, Tanggal Lahir</th>
                        <th>Jenis Kelamin</th>
                        <th>Agama</th>
                        <th>Asal Sekolah / NPSN</th>
                        <th>Jenjang Sebelumnya</th>
                        <th>Bantuan Pendidikan</th>
                        <th>Alamat</th>
                        <th>Data Orang Tua / Wali</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dataCalonMurid as $index => $cm)
                        <tr>
                            <td class="fw-bold text-center">{{ $index + 1 }}</td>
                            <td class="fw-bold text-dark">{{ $cm->nama_lengkap }}</td>
                            <td>
                                <div>{{ $cm->nisn ?? '-' }}</div>
                                <small class="text-muted">{{ $cm->nik ?? '-' }}</small>
                            </td>
                            <td>{{ $cm->tempat_lahir ?? '-' }}, {{ $cm->tanggal_lahir ? $cm->tanggal_lahir->format('d/m/Y') : '-' }}</td>
                            <td>{{ $cm->jenis_kelamin ?? '-' }}</td>
                            <td>{{ $cm->agama ?? '-' }}</td>
                            <td>
                                <div>{{ $cm->asal_sekolah ?? '-' }}</div>
                                <small class="text-muted">NPSN: {{ $cm->npsn ?? '-' }}</small>
                            </td>
                            <td>{{ $cm->jenjang_pendidikan_sebelumnya ?? '-' }}</td>
                            <td>{{ $cm->getBantuanPendidikanDisplay() }}</td>
                            <td>{{ $cm->alamat ?? '-' }}</td>
                            <td>
                                @if($cm->orangTuaWali)
                                    <div>Ayah: {{ $cm->orangTuaWali->nama_ayah ?? '-' }}</div>
                                    <div>Ibu: {{ $cm->orangTuaWali->nama_ibu ?? '-' }}</div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-4 text-muted">Belum ada data calon Santri sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    @elseif($jenisLaporan === 'dokumen')
        <!-- 3. Laporan Dokumen (Section 22) -->
        <h5 class="fw-bold text-dark font-display mb-3">Laporan Dokumen</h5>
        <div class="table-responsive">
            <table class="table table-bordered align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Nama Calon Santri</th>
                        <th>Jenis Dokumen</th>
                        <th>Status Dokumen</th>
                        <th>Keterangan / Alasan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dataDokumen as $index => $d)
                        <tr>
                            <td class="fw-bold text-center">{{ $index + 1 }}</td>
                            <td class="fw-bold text-dark">{{ $d->pendaftaran?->calonMurid?->nama_lengkap ?? '-' }}</td>
                            <td>{{ $d->getLabelTampilan() }}</td>
                            <td><span class="badge {{ $d->getStatusBadgeClass() }}">{{ $d->status_dokumen }}</span></td>
                            <td>{{ $d->alasan_penolakan ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Belum ada dokumen sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    @elseif($jenisLaporan === 'hasil_seleksi')
        <!-- 4. Laporan Hasil Seleksi (Section 22) -->
        <h5 class="fw-bold text-dark font-display mb-3">Laporan Hasil Seleksi</h5>
        <div class="table-responsive">
            <table class="table table-bordered align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Nama Calon Santri</th>
                        <th>Jalur Pendidikan</th>
                        <th>Nilai Seleksi</th>
                        <th>Status Kelulusan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dataSeleksi as $index => $s)
                        <tr>
                            <td class="fw-bold text-center">{{ $index + 1 }}</td>
                            <td class="fw-bold text-dark">{{ $s->pendaftaran?->calonMurid?->nama_lengkap ?? '-' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $s->pendaftaran?->jalur_pendidikan ?? '-' }}</span></td>
                            <td class="fw-bold">{{ $s->nilai !== null ? number_format($s->nilai, 2) : '-' }}</td>
                            <td><span class="badge {{ $s->getStatusKelulusanBadgeClass() }}">{{ $s->status_kelulusan }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Belum ada data seleksi sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
