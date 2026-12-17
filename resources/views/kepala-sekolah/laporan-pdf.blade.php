<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan PSB MIC - {{ $periodeTahunLabel }}</title>
    <style>
        @page { margin: 22px 26px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1a202c; font-size: 9px; }
        .judul { text-align: center; margin: 10px 0 4px; }
        .judul h2 { font-size: 13px; margin: 0; text-transform: uppercase; text-decoration: underline; }
        .judul p { margin: 3px 0 0; font-size: 9px; color: #555; }
        .periode { text-align: center; font-size: 8.5px; color: #334155; margin: 8px 0 14px; }
        .periode strong { color: #073822; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; margin-bottom: 14px; }
        table.data th, table.data td { border: 1px solid #94a3b8; padding: 4px 6px; vertical-align: top; }
        table.data th { background: #e2e8f0; font-size: 8px; text-transform: uppercase; }
        table.data td.center, table.data th.center { text-align: center; }
        table.data tfoot td { font-weight: bold; background: #f1f5f9; }
        .section-title { font-size: 9.5px; font-weight: bold; color: #073822; margin: 14px 0 4px; text-transform: uppercase; }
        .empty { border: 1px dashed #94a3b8; padding: 16px; text-align: center; color: #475569; margin: 14px 0; }
        .muted { color: #64748b; }
    </style>
</head>
<body>
    @include('admin.laporan._kop', ['pdf' => true])

    <div class="judul">
        <h2>Laporan Penerimaan Murid Baru (PSB) MIC</h2>
        <p>Rekapitulasi pendaftaran, kelengkapan dokumen, dan hasil seleksi</p>
    </div>

    <div class="periode">
        <strong>{{ $periodeTahunLabel }}</strong> &middot; {{ $periodeTanggalLabel }}
        @if($jalur !== 'Semua') &middot; Jalur {{ $jalur }} @endif
        <br>
        Dicetak pada {{ now()->translatedFormat('d F Y H:i') }} WIB
    </div>

    @if($totalPendaftar === 0)
        <div class="empty">
            <strong>Belum ada data.</strong><br>
            Tidak ada pendaftar pada periode {{ $periodeTahunLabel }} ({{ $periodeTanggalLabel }}).
        </div>
    @else
        <div class="section-title">A. Ringkasan Statistik</div>
        <table class="data">
            <tbody>
                <tr>
                    <td style="width: 30%;">Total Pendaftar</td>
                    <td class="center" style="width: 12%; font-weight: bold;">{{ $totalPendaftar }}</td>
                    <td>Dokumen Lengkap</td>
                    <td class="center" style="font-weight: bold;">{{ $dokumenLengkap }}</td>
                </tr>
                <tr>
                    <td>MTs MIC</td>
                    <td class="center">{{ $rekapMts }}</td>
                    <td>Dokumen Belum Lengkap</td>
                    <td class="center">{{ $dokumenBelumLengkap }}</td>
                </tr>
                <tr>
                    <td>MA MIC</td>
                    <td class="center">{{ $rekapMa }}</td>
                    <td>Sedang Diverifikasi</td>
                    <td class="center">{{ $sedangDiverifikasi }}</td>
                </tr>
                <tr>
                    <td>Tahfidz MIC</td>
                    <td class="center">{{ $rekapMadin }}</td>
                    <td>Mengikuti Seleksi</td>
                    <td class="center">{{ $mengikutiSeleksi }}</td>
                </tr>
                <tr>
                    <td>Diterima</td>
                    <td class="center" style="font-weight: bold;">{{ $diterima }}</td>
                    <td>Tidak Diterima</td>
                    <td class="center" style="font-weight: bold;">{{ $tidakDiterima }}</td>
                </tr>
            </tbody>
        </table>

        <div class="section-title">B. Rekapitulasi Jalur Pendidikan</div>
        <table class="data">
            <thead>
                <tr>
                    <th>Jalur Pendidikan</th>
                    <th class="center">Total Pendaftar</th>
                    <th class="center">Diterima</th>
                    <th class="center">Ditolak</th>
                    <th class="center">Persentase</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rekapPerJalur as $namaJalur => $rekap)
                    <tr>
                        <td>{{ $namaJalur }}</td>
                        <td class="center">{{ $rekap['total'] }}</td>
                        <td class="center">{{ $rekap['diterima'] }}</td>
                        <td class="center">{{ $rekap['ditolak'] }}</td>
                        <td class="center">{{ $totalPendaftar > 0 ? round(($rekap['total'] / $totalPendaftar) * 100, 1) : 0 }}%</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>Total</td>
                    <td class="center">{{ array_sum(array_column($rekapPerJalur, 'total')) }}</td>
                    <td class="center">{{ array_sum(array_column($rekapPerJalur, 'diterima')) }}</td>
                    <td class="center">{{ array_sum(array_column($rekapPerJalur, 'ditolak')) }}</td>
                    <td class="center">100%</td>
                </tr>
            </tfoot>
        </table>

        <div class="section-title">C. Rekapitulasi Status Pendaftaran</div>
        <table class="data">
            <thead>
                <tr>
                    @foreach($rekapStatus as $status => $jumlah)
                        <th class="center">{{ $status }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <tr>
                    @foreach($rekapStatus as $jumlah)
                        <td class="center" style="font-weight: bold;">{{ $jumlah }}</td>
                    @endforeach
                </tr>
            </tbody>
        </table>

        <div class="section-title">D. Rincian Pendaftar</div>
        <table class="data">
            <thead>
                <tr>
                    <th class="center" style="width: 28px;">No</th>
                    <th>Nomor Pendaftaran</th>
                    <th>Tanggal</th>
                    <th>Nama Calon Santri</th>
                    <th>NPSN</th>
                    <th>Bantuan Pendidikan</th>
                    <th>Jalur</th>
                    <th>Status</th>
                    <th>Kelengkapan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($dataPendaftaran as $index => $p)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td>{{ $p->nomor_pendaftaran ?? 'DRAFT' }}</td>
                        <td>{{ $p->tanggal_pendaftaran ? $p->tanggal_pendaftaran->translatedFormat('d/m/Y') : '-' }}</td>
                        <td>{{ $p->calonMurid?->nama_lengkap ?? '-' }}</td>
                        <td>{{ $p->calonMurid?->npsn ?? '-' }}</td>
                        <td>{{ $p->calonMurid?->getBantuanPendidikanDisplay() ?? '-' }}</td>
                        <td>{{ $p->jalur_pendidikan }}</td>
                        <td>{{ $p->status_pendaftaran }}</td>
                        <td>{{ $p->status_kelengkapan }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="8" style="text-align: right;">Total</td>
                    <td>{{ $dataPendaftaran->count() }} pendaftar</td>
                </tr>
            </tfoot>
        </table>
    @endif

    @include('admin.laporan._tanda_tangan')
</body>
</html>
