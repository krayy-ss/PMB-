<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan PSB MIC - {{ $periodeTahunLabel }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; color: #1a202c; font-size: 12px; margin: 0; padding: 24px; background: #f8fafc; }
        .sheet { max-width: 900px; margin: 0 auto; background: #fff; padding: 28px 32px; box-shadow: 0 4px 18px rgba(0,0,0,.08); }
        .judul { text-align: center; margin: 10px 0 4px; }
        .judul h2 { font-size: 16px; margin: 0; text-transform: uppercase; text-decoration: underline; }
        .judul p { margin: 4px 0 0; font-size: 11px; color: #555; }
        .periode { text-align: center; font-size: 11px; color: #334155; margin: 10px 0 18px; }
        .periode strong { color: #073822; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.data th, table.data td { border: 1px solid #94a3b8; padding: 6px 8px; vertical-align: top; }
        table.data th { background: #e2e8f0; font-size: 10.5px; text-transform: uppercase; text-align: left; }
        table.data td.center, table.data th.center { text-align: center; }
        table.data tfoot td { font-weight: 700; background: #f1f5f9; }
        .muted { color: #64748b; }
        .section-title { font-size: 12px; font-weight: 700; color: #073822; margin: 22px 0 8px; text-transform: uppercase; letter-spacing: .04em; }
        .empty { border: 1px dashed #94a3b8; padding: 18px; text-align: center; color: #475569; margin-bottom: 18px; }
        .toolbar { max-width: 900px; margin: 0 auto 14px; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
        .btn { display: inline-block; padding: 8px 16px; border-radius: 6px; border: 0; cursor: pointer; font-size: 12px; font-weight: 600; text-decoration: none; }
        .btn-green { background: #0d6b46; color: #fff; }
        .btn-outline { background: #fff; border: 1px solid #94a3b8; color: #334155; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; max-width: none; padding: 0; }
            .toolbar { display: none; }
            @page { margin: 18mm 14mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('kepala-sekolah.laporan', array_filter(['tahun_ajaran' => $tahunTerpilih, 'tanggal_mulai' => $tanggalMulai?->toDateString(), 'tanggal_akhir' => $tanggalAkhir?->toDateString(), 'jalur_pendidikan' => $jalur !== 'Semua' ? $jalur : null])) }}" class="btn btn-outline">&larr; Kembali ke Laporan</a>
        <button type="button" class="btn btn-green" onclick="window.print()">Cetak Halaman Ini</button>
    </div>

    <div class="sheet">
        @include('admin.laporan._kop')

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
                        <td style="width: 28%;">Total Pendaftar</td>
                        <td class="center" style="width: 12%; font-weight: 700;">{{ $totalPendaftar }}</td>
                        <td>Dokumen Lengkap</td>
                        <td class="center" style="font-weight: 700;">{{ $dokumenLengkap }}</td>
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
                        <td class="center" style="font-weight: 700;">{{ $diterima }}</td>
                        <td>Tidak Diterima</td>
                        <td class="center" style="font-weight: 700;">{{ $tidakDiterima }}</td>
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
                            <td class="center" style="font-weight: 700;">{{ $jumlah }}</td>
                        @endforeach
                    </tr>
                </tbody>
            </table>

            <div class="section-title">D. Rincian Pendaftar</div>
            <table class="data">
                <thead>
                    <tr>
                        <th class="center" style="width: 34px;">No</th>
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
    </div>
</body>
</html>
