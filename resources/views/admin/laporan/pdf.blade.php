<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan PSB MIC</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1a202c; font-size: 9px; }
        .judul { text-align: center; margin: 12px 0 4px; }
        .judul h2 { font-size: 13px; margin: 0; text-transform: uppercase; text-decoration: underline; }
        .judul p { margin: 3px 0 0; font-size: 9px; color: #555; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 12px; }
        table.data th, table.data td { border: 1px solid #94a3b8; padding: 5px 6px; vertical-align: top; }
        table.data th { background: #e2e8f0; font-size: 8.5px; text-transform: uppercase; }
        table.data td.center { text-align: center; }
        table.data tfoot td { font-weight: bold; background: #f1f5f9; }
        .muted { color: #64748b; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    @include('admin.laporan._kop', ['pdf' => true])

    <div class="judul">
        <h2>
            @switch($jenisLaporan)
                @case('rekapitulasi') Laporan Rekapitulasi Penerimaan Santri Baru (PSB) @break
                @case('pendaftaran') Laporan Data Pendaftaran PSB @break
                @case('calon_murid') Laporan Data Calon Santri PSB @break
                @case('dokumen') Laporan Verifikasi Dokumen PSB @break
                @case('hasil_seleksi') Laporan Hasil Seleksi PSB @break
            @endswitch
        </h2>
        <p>
            Tahun Penerimaan: {{ $tahunPenerimaan === 'Semua' ? 'Semua Tahun' : $tahunPenerimaan }}
            &middot; Jalur: {{ $jalur }}
            &middot; Status: {{ $status }}
            &middot; Hasil Seleksi: {{ $hasilSeleksi }}
            &middot; Dicetak: {{ now()->translatedFormat('d F Y H:i') }}
        </p>
    </div>

    @if($jenisLaporan === 'rekapitulasi')
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 30px;">No</th>
                    <th>Jalur Pendidikan</th>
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
                        <td class="center">{{ $loop->iteration }}</td>
                        <td>{{ $label }}</td>
                        <td class="center">{{ $stat['total'] }}</td>
                        <td class="center">{{ $stat['diterima'] }}</td>
                        <td class="center">{{ $stat['ditolak'] }}</td>
                        <td class="center">{{ $totalPendaftar > 0 ? round(($stat['total'] / $totalPendaftar) * 100, 1) : 0 }}%</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" class="text-right">TOTAL KESELURUHAN</td>
                    <td class="center">{{ $totalPendaftar }}</td>
                    <td class="center">{{ $rekapDiterima }}</td>
                    <td class="center">{{ $rekapDitolak }}</td>
                    <td class="center">100%</td>
                </tr>
            </tfoot>
        </table>

    @elseif($jenisLaporan === 'pendaftaran')
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 24px;">No</th>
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
                        <td class="center">{{ $index + 1 }}</td>
                        <td>{{ $p->nomor_pendaftaran ?? 'DRAFT' }}</td>
                        <td>{{ $p->tanggal_pendaftaran ? $p->tanggal_pendaftaran->format('d/m/Y') : '-' }}</td>
                        <td>{{ $p->calonMurid?->nama_lengkap ?? '-' }}</td>
                        <td>{{ $p->jalur_pendidikan ?? '-' }}</td>
                        <td>{{ $p->status_pendaftaran }}</td>
                        <td>{{ $p->seleksi?->status_kelulusan ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="center muted">Tidak ada data sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>

    @elseif($jenisLaporan === 'calon_murid')
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 24px;">No</th>
                    <th>Nama Lengkap</th>
                    <th>NISN</th>
                    <th>NIK</th>
                    <th>Tempat, Tgl Lahir</th>
                    <th>Jenis Kelamin</th>
                    <th>Asal Sekolah / NPSN</th>
                    <th>Jenjang Sebelumnya</th>
                    <th>Bantuan Pendidikan</th>
                    <th>Alamat</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dataCalonMurid as $index => $cm)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td>{{ $cm->nama_lengkap }}</td>
                        <td>{{ $cm->nisn ?? '-' }}</td>
                        <td>{{ $cm->nik ?? '-' }}</td>
                        <td>{{ $cm->tempat_lahir }}, {{ $cm->tanggal_lahir ? $cm->tanggal_lahir->format('d/m/Y') : '-' }}</td>
                        <td>{{ $cm->jenis_kelamin }}</td>
                        <td>{{ $cm->asal_sekolah ?? '-' }} (NPSN: {{ $cm->npsn ?? '-' }})</td>
                        <td>{{ $cm->jenjang_pendidikan_sebelumnya ?? '-' }}</td>
                        <td>{{ $cm->getBantuanPendidikanDisplay() }}</td>
                        <td>{{ $cm->alamat }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="center muted">Tidak ada data sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>

    @elseif($jenisLaporan === 'dokumen')
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 24px;">No</th>
                    <th>Nama Calon Santri</th>
                    <th>Jenis Dokumen</th>
                    <th>Status Verifikasi</th>
                    <th>Keterangan / Alasan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dataDokumen as $index => $d)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td>{{ $d->pendaftaran?->calonMurid?->nama_lengkap ?? '-' }}</td>
                        <td>{{ $d->getLabelTampilan() }}</td>
                        <td>{{ $d->status_dokumen }}</td>
                        <td>{{ $d->alasan_penolakan ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="center muted">Tidak ada data sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>

    @elseif($jenisLaporan === 'hasil_seleksi')
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 24px;">No</th>
                    <th>Nama Calon Santri</th>
                    <th>Jalur Pendidikan</th>
                    <th>Nilai Seleksi</th>
                    <th>Status Kelulusan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dataSeleksi as $index => $s)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td>{{ $s->pendaftaran?->calonMurid?->nama_lengkap ?? '-' }}</td>
                        <td>{{ $s->pendaftaran?->jalur_pendidikan ?? '-' }}</td>
                        <td class="center">{{ $s->nilai !== null ? number_format($s->nilai, 2) : '-' }}</td>
                        <td>{{ $s->status_kelulusan }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="center muted">Tidak ada data sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @include('admin.laporan._tanda_tangan')
</body>
</html>
