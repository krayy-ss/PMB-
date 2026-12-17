<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan PSB MIC - {{ strtoupper(str_replace('_', ' ', $jenisLaporan)) }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; color: #1a202c; background: #f8fafc; }
        .kop-surat { border-bottom: 3px double #073822; padding-bottom: 12px; margin-bottom: 20px; }
        .print-card { background: #ffffff; border: 1px solid #cbd5e1; padding: 35px; max-width: 960px; margin: 20px auto; box-shadow: 0 4px 15px rgba(0,0,0,0.06); }
        @media print {
            body { background: #ffffff !important; color: #000000 !important; }
            .print-card { border: none !important; box-shadow: none !important; padding: 0 !important; margin: 0 !important; max-width: 100% !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="container py-3">
    <div class="text-end mb-3 no-print mx-auto" style="max-width: 960px;">
        <button onclick="window.print()" class="btn btn-success px-4 fw-bold">
            <i class="fa-solid fa-print me-1"></i> Cetak Laporan / PDF
        </button>
        <button onclick="window.close()" class="btn btn-outline-secondary ms-2">Tutup</button>
    </div>

    <div class="print-card">
        @include('admin.laporan._kop')

        <div class="text-center my-3">
            <h5 class="fw-bold text-uppercase text-decoration-underline mb-1 font-display">
                @switch($jenisLaporan)
                    @case('rekapitulasi') LAPORAN REKAPITULASI PENERIMAAN SANTRI BARU (PSB) @break
                    @case('pendaftaran') LAPORAN DATA PENDAFTARAN PSB @break
                    @case('calon_murid') LAPORAN DATA CALON SANTRI PSB @break
                    @case('dokumen') LAPORAN VERIFIKASI DOKUMEN PSB @break
                    @case('hasil_seleksi') LAPORAN HASIL SELEKSI PSB @break
                @endswitch
            </h5>
            <small class="text-muted">
                TAHUN PENERIMAAN: {{ $tahunPenerimaan === 'Semua' ? 'SEMUA TAHUN' : $tahunPenerimaan }}
                | JALUR: {{ strtoupper($jalur) }}
                | STATUS: {{ strtoupper($status) }}
                | HASIL: {{ strtoupper($hasilSeleksi) }}
            </small>
        </div>

        @if($jenisLaporan === 'rekapitulasi')
            <div class="table-responsive my-4">
                <table class="table table-bordered align-middle text-center small">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th class="text-start">Jalur Pendidikan</th>
                            <th>Total Pendaftar</th>
                            <th>Diterima</th>
                            <th>Ditolak</th>
                            <th>Persentase Peminat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(['MTs MIC' => 'MTs MIC (Madrasah Tsanawiyah)', 'MA MIC' => 'MA MIC (Madrasah Aliyah)', 'Tahfidz MIC' => 'Tahfidz MIC'] as $namaJalur => $label)
                            @php $stat = $rekapPerJalur[$namaJalur] ?? ['total' => 0, 'diterima' => 0, 'ditolak' => 0]; @endphp
                            <tr>
                                <td class="fw-bold">{{ $loop->iteration }}</td>
                                <td class="text-start fw-bold">{{ $label }}</td>
                                <td>{{ $stat['total'] }} Orang</td>
                                <td>{{ $stat['diterima'] }} Orang</td>
                                <td>{{ $stat['ditolak'] }} Orang</td>
                                <td>{{ $totalPendaftar > 0 ? round(($stat['total'] / $totalPendaftar) * 100, 1) : 0 }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="2" class="text-end">TOTAL KESELURUHAN:</td>
                            <td>{{ $totalPendaftar }} Orang</td>
                            <td>{{ $rekapDiterima }} Orang</td>
                            <td>{{ $rekapDitolak }} Orang</td>
                            <td>100%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

        @elseif($jenisLaporan === 'pendaftaran')
            <div class="table-responsive my-4">
                <table class="table table-bordered align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 40px;">No</th>
                            <th>No. Pendaftaran</th>
                            <th>Tanggal</th>
                            <th>Nama Calon Santri</th>
                            <th>Jalur Pendidikan</th>
                            <th>Status Pendaftaran</th>
                            <th>Hasil Seleksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dataPendaftaran as $index => $p)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>{{ $p->nomor_pendaftaran ?? 'DRAFT' }}</td>
                                <td>{{ $p->tanggal_pendaftaran ? $p->tanggal_pendaftaran->format('d/m/Y') : '-' }}</td>
                                <td class="fw-semibold">{{ $p->calonMurid?->nama_lengkap ?? '-' }}</td>
                                <td>{{ $p->jalur_pendidikan ?? '-' }}</td>
                                <td>{{ $p->status_pendaftaran }}</td>
                                <td>{{ $p->seleksi?->status_kelulusan ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">Tidak ada data sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @elseif($jenisLaporan === 'calon_murid')
            <div class="table-responsive my-4">
                <table class="table table-bordered align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 40px;">No</th>
                            <th>Nama Lengkap</th>
                            <th>NISN</th>
                            <th>NIK</th>
                            <th>Tempat, Tgl Lahir</th>
                            <th>Jenis Kelamin</th>
                            <th>Asal Sekolah / NPSN</th>
                            <th>Jenjang Sebelumnya</th>
                            <th>Bantuan Pendidikan</th>
                            <th>Alamat Domisili</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dataCalonMurid as $index => $cm)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $cm->nama_lengkap }}</td>
                                <td>{{ $cm->nisn ?? '-' }}</td>
                                <td>{{ $cm->nik ?? '-' }}</td>
                                <td>{{ $cm->tempat_lahir }}, {{ $cm->tanggal_lahir ? $cm->tanggal_lahir->format('d/m/Y') : '-' }}</td>
                                <td>{{ $cm->jenis_kelamin }}</td>
                                <td>{{ $cm->asal_sekolah ?? '-' }}<br><small>NPSN: {{ $cm->npsn ?? '-' }}</small></td>
                                <td>{{ $cm->jenjang_pendidikan_sebelumnya ?? '-' }}</td>
                                <td>{{ $cm->getBantuanPendidikanDisplay() }}</td>
                                <td>{{ $cm->alamat }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted">Tidak ada data sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @elseif($jenisLaporan === 'dokumen')
            <div class="table-responsive my-4">
                <table class="table table-bordered align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 40px;">No</th>
                            <th>Nama Calon Santri</th>
                            <th>Jenis Dokumen</th>
                            <th>Status Verifikasi</th>
                            <th>Keterangan / Alasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dataDokumen as $index => $d)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $d->pendaftaran?->calonMurid?->nama_lengkap ?? '-' }}</td>
                                <td>{{ $d->getLabelTampilan() }}</td>
                                <td>{{ $d->status_dokumen }}</td>
                                <td>{{ $d->alasan_penolakan ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">Tidak ada data sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @elseif($jenisLaporan === 'hasil_seleksi')
            <div class="table-responsive my-4">
                <table class="table table-bordered align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 40px;">No</th>
                            <th>Nama Calon Santri</th>
                            <th>Jalur Pendidikan</th>
                            <th>Nilai Seleksi</th>
                            <th>Status Kelulusan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dataSeleksi as $index => $s)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $s->pendaftaran?->calonMurid?->nama_lengkap ?? '-' }}</td>
                                <td>{{ $s->pendaftaran?->jalur_pendidikan ?? '-' }}</td>
                                <td>{{ $s->nilai !== null ? number_format($s->nilai, 2) : '-' }}</td>
                                <td><strong>{{ $s->status_kelulusan }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">Tidak ada data sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @include('admin.laporan._tanda_tangan')
    </div>
</div>

</body>
</html>
