@extends('layouts.dashboard')

@section('title', 'Laporan PSB - Pimpinan Pondok')
@section('page_title', 'Laporan PSB MIC')
@section('page_subtitle', 'Peninjauan laporan administrasi, pendaftaran, dan kelulusan santri berdasarkan periode (Read-Only)')

@section('content')
@php
    $filterAktif = array_filter([
        'tahun_ajaran' => $tahunTerpilih,
        'tanggal_mulai' => $tanggalMulai?->toDateString(),
        'tanggal_akhir' => $tanggalAkhir?->toDateString(),
        'jalur_pendidikan' => $jalur !== 'Semua' ? $jalur : null,
    ], fn ($nilai) => $nilai !== null && $nilai !== '');

    $tautanCetak = route('kepala-sekolah.laporan.cetak', $filterAktif);
    $tautanPdf = route('kepala-sekolah.laporan.pdf', $filterAktif);
    $tautanTab = fn (string $jenis) => route('kepala-sekolah.laporan', array_merge($filterAktif, ['jenis' => $jenis]));
    $jumlahJalur = max(1, $totalPendaftar);
    $tabAktif = $jenisLaporan;
@endphp

<div class="card card-modern p-4 mb-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pb-3 border-bottom mb-4">
        <div>
            <h4 class="fw-bold text-dark font-display mb-1">
                <i class="fa-solid fa-file-waveform text-green-mic me-2"></i> Laporan Resmi PSB MIC
            </h4>
            <p class="text-muted small mb-0">
                Laporan diambil langsung dari database berdasarkan <strong>Tahun Ajaran</strong> dan
                <strong>rentang tanggal pendaftaran</strong>.
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ $tautanCetak }}" target="_blank" class="btn btn-mic-outline">
                <i class="fa-solid fa-print me-1"></i> Cetak
            </a>
            <a href="{{ $tautanPdf }}" class="btn btn-mic-gold">
                <i class="fa-solid fa-file-pdf me-1"></i> Unduh PDF
            </a>
        </div>
    </div>

    <!-- Filter Periode -->
    <form action="{{ route('kepala-sekolah.laporan') }}" method="GET" class="row g-3 align-items-end mb-4">
        <input type="hidden" name="jenis" value="{{ $tabAktif }}">
        <div class="col-md-3">
            <label for="tahun_ajaran" class="form-label small fw-semibold text-muted mb-1">Tahun Ajaran</label>
            <select name="tahun_ajaran" id="tahun_ajaran" class="form-select">
                <option value="Semua" @selected($tahunTerpilih === 'Semua')>Semua Tahun Ajaran</option>
                @foreach($tahunOptions as $tahun)
                    <option value="{{ $tahun }}" @selected((string) $tahun === $tahunTerpilih)>
                        {{ $tahunAjaranLabels[$tahun] ?? ($tahun.'/'.($tahun + 1)) }}{{ $tahun === $tahunAktif ? ' (Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="tanggal_mulai" class="form-label small fw-semibold text-muted mb-1">Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control"
                   value="{{ $tanggalMulai?->toDateString() }}">
        </div>
        <div class="col-md-3">
            <label for="tanggal_akhir" class="form-label small fw-semibold text-muted mb-1">Tanggal Akhir</label>
            <input type="date" name="tanggal_akhir" id="tanggal_akhir" class="form-control"
                   value="{{ $tanggalAkhir?->toDateString() }}">
        </div>
        <div class="col-md-2">
            <label for="jalur_pendidikan" class="form-label small fw-semibold text-muted mb-1">Jalur Pendidikan</label>
            <select name="jalur_pendidikan" id="jalur_pendidikan" class="form-select">
                <option value="Semua" @selected($jalur === 'Semua')>Semua Jalur</option>
                @foreach(['MTs MIC', 'MA MIC', 'Tahfidz MIC'] as $opsiJalur)
                    <option value="{{ $opsiJalur }}" @selected($jalur === $opsiJalur)>{{ $opsiJalur }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1 d-flex gap-2">
            <button type="submit" class="btn btn-mic-primary w-100" title="Terapkan filter">
                <i class="fa-solid fa-filter"></i>
            </button>
            <a href="{{ route('kepala-sekolah.laporan') }}" class="btn btn-outline-secondary" title="Reset filter">
                <i class="fa-solid fa-rotate-left"></i>
            </a>
        </div>
    </form>

    <!-- Keterangan Periode -->
    <div class="d-flex flex-wrap gap-2 align-items-center p-3 rounded bg-light border mb-4">
        <span class="badge bg-green-mic"><i class="fa-regular fa-calendar me-1"></i> {{ $periodeTahunLabel }}</span>
        <span class="badge bg-light text-dark border"><i class="fa-regular fa-calendar-days me-1"></i> {{ $periodeTanggalLabel }}</span>
        @if($jalur !== 'Semua')
            <span class="badge bg-light text-dark border"><i class="fa-solid fa-graduation-cap me-1"></i> {{ $jalur }}</span>
        @endif
        <span class="text-muted small ms-auto">Data per {{ now()->translatedFormat('d F Y H:i') }} WIB</span>
    </div>

    @if($totalPendaftar === 0)
        <div class="alert alert-info border-0 border-start border-info border-4 mb-0">
            <i class="fa-solid fa-circle-info me-2 text-info"></i>
            <strong>Belum ada data.</strong> Tidak ada pendaftar pada periode
            <strong>{{ $periodeTahunLabel }}</strong> ({{ $periodeTanggalLabel }}).
            Silakan pilih tahun ajaran atau rentang tanggal lain.
        </div>
    @else
        <!-- Ringkasan Statistik -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card card-modern h-100 p-3 border-start border-4 border-success">
                    <div class="text-muted small">Total Pendaftar</div>
                    <div class="fs-3 fw-bold text-dark">{{ $totalPendaftar }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Orang pada periode ini</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card card-modern h-100 p-3 border-start border-4 border-primary">
                    <div class="text-muted small">MTs MIC</div>
                    <div class="fs-3 fw-bold text-dark">{{ $rekapMts }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">{{ round(($rekapMts / $jumlahJalur) * 100, 1) }}% dari total</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card card-modern h-100 p-3 border-start border-4 border-warning">
                    <div class="text-muted small">MA MIC</div>
                    <div class="fs-3 fw-bold text-dark">{{ $rekapMa }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">{{ round(($rekapMa / $jumlahJalur) * 100, 1) }}% dari total</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card card-modern h-100 p-3 border-start border-4 border-info">
                    <div class="text-muted small">Tahfidz MIC</div>
                    <div class="fs-3 fw-bold text-dark">{{ $rekapMadin }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">{{ round(($rekapMadin / $jumlahJalur) * 100, 1) }}% dari total</div>
                </div>
            </div>

            <div class="col-6 col-lg-2">
                <div class="card card-modern h-100 p-3">
                    <div class="text-muted small">Dokumen Lengkap</div>
                    <div class="fs-4 fw-bold text-success">{{ $dokumenLengkap }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <div class="card card-modern h-100 p-3">
                    <div class="text-muted small">Dokumen Belum Lengkap</div>
                    <div class="fs-4 fw-bold text-danger">{{ $dokumenBelumLengkap }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <div class="card card-modern h-100 p-3">
                    <div class="text-muted small">Sedang Diverifikasi</div>
                    <div class="fs-4 fw-bold text-warning">{{ $sedangDiverifikasi }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <div class="card card-modern h-100 p-3">
                    <div class="text-muted small">Mengikuti Seleksi</div>
                    <div class="fs-4 fw-bold text-primary">{{ $mengikutiSeleksi }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <div class="card card-modern h-100 p-3">
                    <div class="text-muted small">Diterima</div>
                    <div class="fs-4 fw-bold text-success">{{ $diterima }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <div class="card card-modern h-100 p-3">
                    <div class="text-muted small">Tidak Diterima</div>
                    <div class="fs-4 fw-bold text-danger">{{ $tidakDiterima }}</div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Grafik Pendaftar per Periode -->
            <div class="col-lg-7">
                <div class="card card-modern p-4 h-100">
                    <h5 class="fw-bold text-dark font-display mb-1">
                        <i class="fa-solid fa-chart-column text-green-mic me-2"></i> Jumlah Pendaftar per Periode
                    </h5>
                    <p class="text-muted small mb-4">
                        Perbandingan jumlah pendaftar pada periode terpilih. Pendaftar berstatus Draft yang belum
                        memiliki tanggal pendaftaran tidak dihitung pada grafik ini.
                    </p>

                    @forelse($grafikPeriode as $titik)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold text-dark">{{ $titik['label'] }}</span>
                                <span class="text-muted">{{ $titik['total'] }} pendaftar</span>
                            </div>
                            <div class="progress" style="height: 12px; background-color: #eef2f0;">
                                <div class="progress-bar" role="progressbar"
                                     style="width: {{ max($titik['persen'], $titik['total'] > 0 ? 4 : 0) }}%; background: linear-gradient(90deg, var(--mic-green-700), var(--mic-green-500));"
                                     aria-valuenow="{{ $titik['total'] }}" aria-valuemin="0" aria-valuemax="{{ $totalPendaftar }}"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Belum ada data tanggal pendaftaran pada periode ini.</p>
                    @endforelse
                </div>
            </div>

            <!-- Rekap Jalur Pendidikan -->
            <div class="col-lg-5">
                <div class="card card-modern p-4 h-100">
                    <h5 class="fw-bold text-dark font-display mb-1">
                        <i class="fa-solid fa-chart-pie text-green-mic me-2"></i> Rekapitulasi Jalur Pendidikan
                    </h5>
                    <p class="text-muted small mb-3">Peminat dan hasil seleksi per jalur.</p>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Jalur</th>
                                    <th class="text-center">Total</th>
                                    <th class="text-center">Diterima</th>
                                    <th class="text-center">Ditolak</th>
                                    <th class="text-center">Porsi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rekapPerJalur as $namaJalur => $rekap)
                                    <tr>
                                        <td class="fw-semibold text-dark">{{ $namaJalur }}</td>
                                        <td class="text-center">{{ $rekap['total'] }}</td>
                                        <td class="text-center text-success fw-semibold">{{ $rekap['diterima'] }}</td>
                                        <td class="text-center text-danger fw-semibold">{{ $rekap['ditolak'] }}</td>
                                        <td class="text-center">{{ round(($rekap['total'] / $jumlahJalur) * 100, 1) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td>Total</td>
                                    <td class="text-center">{{ array_sum(array_column($rekapPerJalur, 'total')) }}</td>
                                    <td class="text-center text-success">{{ array_sum(array_column($rekapPerJalur, 'diterima')) }}</td>
                                    <td class="text-center text-danger">{{ array_sum(array_column($rekapPerJalur, 'ditolak')) }}</td>
                                    <td class="text-center">100%</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rekapitulasi Status Pendaftaran -->
        <div class="card card-modern p-4 mb-4">
            <h5 class="fw-bold text-dark font-display mb-1">
                <i class="fa-solid fa-list-check text-green-mic me-2"></i> Rekapitulasi Status Pendaftaran
            </h5>
            <p class="text-muted small mb-3">Sebaran status pendaftaran pada periode terpilih.</p>

            <div class="row g-3">
                @foreach($rekapStatus as $status => $jumlah)
                    <div class="col-6 col-md-3 col-lg-2">
                        <div class="p-3 rounded bg-light border h-100">
                            <div class="text-muted small">{{ $status }}</div>
                            <div class="fs-4 fw-bold text-dark">{{ $jumlah }}</div>
                            <div class="progress mt-2" style="height: 6px;">
                                <div class="progress-bar bg-green-mic" style="width: {{ $totalPendaftar > 0 ? round(($jumlah / $totalPendaftar) * 100, 1) : 0 }}%"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Rincian Data -->
        <ul class="nav nav-pills mb-3 gap-2">
            <li class="nav-item">
                <a class="nav-link {{ $tabAktif === 'pendaftaran' ? 'active bg-green-mic' : 'text-dark border' }}" href="{{ $tautanTab('pendaftaran') }}">Data Pendaftaran</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $tabAktif === 'calon_murid' ? 'active bg-green-mic' : 'text-dark border' }}" href="{{ $tautanTab('calon_murid') }}">Data Calon Santri</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $tabAktif === 'dokumen' ? 'active bg-green-mic' : 'text-dark border' }}" href="{{ $tautanTab('dokumen') }}">Status Dokumen</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $tabAktif === 'hasil_seleksi' ? 'active bg-green-mic' : 'text-dark border' }}" href="{{ $tautanTab('hasil_seleksi') }}">Hasil Seleksi</a>
            </li>
        </ul>

        <div class="card card-modern p-3">
            @if($tabAktif === 'calon_murid')
                <div class="table-responsive">
                    <table class="table table-bordered align-middle small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">No</th>
                                <th>Nama Calon Santri</th>
                                <th>NISN / NIK</th>
                                <th>Tempat, Tanggal Lahir</th>
                                <th>Jenis Kelamin</th>
                                <th>Asal Sekolah / NPSN</th>
                                <th>Bantuan Pendidikan</th>
                                <th>Alamat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dataCalonMurid as $index => $cm)
                                <tr>
                                    <td class="fw-bold text-center">{{ $index + 1 }}</td>
                                    <td class="fw-bold text-dark">{{ $cm->nama_lengkap }}</td>
                                    <td>{{ $cm->nisn ?? '-' }} / {{ $cm->nik ?? '-' }}</td>
                                    <td>{{ $cm->tempat_lahir }}, {{ $cm->tanggal_lahir ? $cm->tanggal_lahir->format('d/m/Y') : '-' }}</td>
                                    <td>{{ $cm->jenis_kelamin }}</td>
                                    <td>{{ $cm->asal_sekolah ?? '-' }}<br><small class="text-muted">NPSN: {{ $cm->npsn ?? '-' }}</small></td>
                                    <td>{{ $cm->getBantuanPendidikanDisplay() }}</td>
                                    <td>{{ $cm->alamat }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data calon santri pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @elseif($tabAktif === 'dokumen')
                <div class="table-responsive">
                    <table class="table table-bordered align-middle small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">No</th>
                                <th>Nama Calon Santri</th>
                                <th>Jenis Dokumen</th>
                                <th>Status Dokumen</th>
                                <th>Keterangan / Alasan Penolakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dataDokumen as $index => $d)
                                <tr>
                                    <td class="fw-bold text-center">{{ $index + 1 }}</td>
                                    <td class="fw-bold">{{ $d->pendaftaran?->calonMurid?->nama_lengkap ?? '-' }}</td>
                                    <td>{{ $d->getLabelTampilan() }}</td>
                                    <td><span class="badge {{ $d->getStatusBadgeClass() }}">{{ $d->status_dokumen }}</span></td>
                                    <td>{{ $d->alasan_penolakan ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada data dokumen pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @elseif($tabAktif === 'hasil_seleksi')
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
                                    <td class="fw-bold">{{ $s->pendaftaran?->calonMurid?->nama_lengkap ?? '-' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $s->pendaftaran?->jalur_pendidikan ?? '-' }}</span></td>
                                    <td class="fw-bold">{{ $s->nilai ? number_format($s->nilai, 2) : '-' }}</td>
                                    <td><span class="badge {{ $s->getStatusKelulusanBadgeClass() }}">{{ $s->status_kelulusan }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada data seleksi pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered align-middle small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">No</th>
                                <th>Nomor Pendaftaran</th>
                                <th>Tanggal</th>
                                <th>Nama Calon Santri</th>
                                <th>Jalur Pendidikan</th>
                                <th>Status</th>
                                <th>Kelengkapan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dataPendaftaran as $index => $p)
                                <tr>
                                    <td class="fw-bold text-center">{{ $index + 1 }}</td>
                                    <td class="fw-bold text-green-mic">{{ $p->nomor_pendaftaran ?? 'DRAFT' }}</td>
                                    <td>{{ $p->tanggal_pendaftaran ? $p->tanggal_pendaftaran->translatedFormat('d F Y') : '-' }}</td>
                                    <td class="fw-semibold">{{ $p->calonMurid?->nama_lengkap ?? '-' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $p->jalur_pendidikan }}</span></td>
                                    <td><span class="badge {{ $p->getStatusPendaftaranBadgeClass() }}">{{ $p->status_pendaftaran }}</span></td>
                                    <td>{{ $p->status_kelengkapan }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data pendaftaran pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                        @if($dataPendaftaran->isNotEmpty())
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="6" class="text-end">Total</td>
                                    <td>{{ $dataPendaftaran->count() }} pendaftar</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
