<?php

namespace App\Http\Controllers;

use App\Models\CalonMurid;
use App\Models\DokumenPersyaratan;
use App\Models\Pendaftaran;
use App\Models\Seleksi;
use App\Models\TahunAjaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class KepalaSekolahController extends Controller
{
    public function dashboard()
    {
        // Rekapitulasi PMB MIC (Read-only)
        $totalPendaftar = Pendaftaran::whereNotNull('nomor_pendaftaran')->count();
        $totalMts = Pendaftaran::where('jalur_pendidikan', 'MTs MIC')->count();
        $totalMa = Pendaftaran::where('jalur_pendidikan', 'MA MIC')->count();
        $totalMadin = Pendaftaran::where('jalur_pendidikan', 'Tahfidz MIC')->count();

        $totalDiterima = Seleksi::where('status_kelulusan', 'Diterima')->count();
        $totalDitolak = Seleksi::where('status_kelulusan', 'Ditolak')->count();
        $dalamSeleksi = Seleksi::where('status_kelulusan', 'Dalam Proses Seleksi')->count();
        $menungguVerifikasi = Pendaftaran::where('status_pendaftaran', 'Menunggu Verifikasi')->count();

        // 5 Pendaftar Terakhir
        $pendaftarTerbaru = Pendaftaran::with(['calonMurid', 'seleksi'])
            ->whereNotNull('nomor_pendaftaran')
            ->latest('tanggal_pendaftaran')
            ->take(5)
            ->get();

        return view('kepala-sekolah.dashboard', compact(
            'totalPendaftar',
            'totalMts',
            'totalMa',
            'totalMadin',
            'totalDiterima',
            'totalDitolak',
            'dalamSeleksi',
            'menungguVerifikasi',
            'pendaftarTerbaru'
        ));
    }

    public function laporan(Request $request)
    {
        return view('kepala-sekolah.laporan', $this->buildLaporan($request));
    }

    /**
     * Tampilan cetak (HTML) yang mengikuti periode terpilih. Angka diambil
     * dari builder yang sama dengan dashboard sehingga tidak pernah berbeda.
     */
    public function laporanCetak(Request $request)
    {
        return view('kepala-sekolah.laporan-cetak', $this->buildLaporan($request));
    }

    /**
     * Unduh PDF laporan langsung dari database sesuai periode terpilih.
     */
    public function laporanPdf(Request $request)
    {
        $data = $this->buildLaporan($request);

        $pdf = Pdf::loadView('kepala-sekolah.laporan-pdf', $data)
            ->setPaper('a4', 'portrait');

        $nama = 'laporan-pmb-kepala-sekolah-'.$data['periodeSlug'].'-'.now()->format('Ymd-His').'.pdf';

        return $pdf->download($nama);
    }

    /**
     * Kumpulkan seluruh data laporan Kepala Sekolah untuk periode terpilih.
     *
     * Periode memakai tahun ajaran yang sudah tersimpan (snapshot
     * `tahun_penerimaan` pada pendaftaran) dan opsional rentang tanggal
     * pendaftaran. Tidak ada sumber periode baru di luar data PMB.
     */
    private function buildLaporan(Request $request): array
    {
        $tahunAktif = TahunAjaran::tahunAktif();

        // Daftar tahun: gabungan tabel tahun ajaran dan snapshot pendaftaran
        // agar tahun lama yang tidak lagi aktif tetap bisa dipilih.
        $tahunOptions = TahunAjaran::query()->orderByDesc('tahun')->pluck('tahun')
            ->merge(Pendaftaran::query()->whereNotNull('tahun_penerimaan')->distinct()->pluck('tahun_penerimaan'))
            ->push($tahunAktif)
            ->map(fn ($tahun) => (int) $tahun)
            ->unique()
            ->sortDesc()
            ->values();

        $tahunAjaranLabels = TahunAjaran::query()->get()
            ->mapWithKeys(fn (TahunAjaran $tahun) => [(int) $tahun->tahun => $tahun->label]);

        $tahunTerpilih = (string) $request->get('tahun_ajaran', (string) $tahunAktif);

        if ($tahunTerpilih !== 'Semua' && ! $tahunOptions->contains((int) $tahunTerpilih)) {
            $tahunTerpilih = (string) $tahunAktif;
        }

        $jenisLaporan = (string) $request->get('jenis', 'pendaftaran');

        if (! in_array($jenisLaporan, ['rekapitulasi', 'pendaftaran', 'calon_murid', 'dokumen', 'hasil_seleksi'], true)) {
            $jenisLaporan = 'rekapitulasi';
        }

        $jalur = (string) $request->get('jalur_pendidikan', 'Semua');

        if (! in_array($jalur, ['Semua', 'MTs MIC', 'MA MIC', 'Tahfidz MIC'], true)) {
            $jalur = 'Semua';
        }

        // Rentang tanggal pendaftaran (opsional). Input tidak valid diabaikan
        // agar halaman tidak pernah error karena parameter URL.
        [$tanggalMulai, $tanggalAkhir] = $this->parseRentangTanggal($request);

        // Satu sumber filter dipakai untuk pendaftaran, calon murid, dokumen,
        // dan seleksi supaya seluruh angka pada laporan selalu konsisten.
        $terapkanFilter = function (Builder $query) use ($tahunTerpilih, $jalur, $tanggalMulai, $tanggalAkhir): Builder {
            if ($tahunTerpilih !== 'Semua') {
                $query->where('tahun_penerimaan', (int) $tahunTerpilih);
            }

            if ($jalur !== 'Semua') {
                $query->where('jalur_pendidikan', $jalur);
            }

            if ($tanggalMulai !== null) {
                $query->whereDate('tanggal_pendaftaran', '>=', $tanggalMulai->toDateString());
            }

            if ($tanggalAkhir !== null) {
                $query->whereDate('tanggal_pendaftaran', '<=', $tanggalAkhir->toDateString());
            }

            return $query;
        };

        $base = $terapkanFilter(Pendaftaran::query());

        $totalPendaftar = (clone $base)->count();
        $rekapMts = (clone $base)->where('jalur_pendidikan', 'MTs MIC')->count();
        $rekapMa = (clone $base)->where('jalur_pendidikan', 'MA MIC')->count();
        $rekapMadin = (clone $base)->where('jalur_pendidikan', 'Tahfidz MIC')->count();

        $dokumenLengkap = (clone $base)->where('status_kelengkapan', 'Dokumen Lengkap')->count();
        $dokumenBelumLengkap = max(0, $totalPendaftar - $dokumenLengkap);
        $sedangDiverifikasi = (clone $base)->where('status_pendaftaran', 'Menunggu Verifikasi')->count();
        $mengikutiSeleksi = (clone $base)->where(function (Builder $q) {
            $q->where('status_pendaftaran', 'Dalam Proses Seleksi')
                ->orWhereHas('seleksi', fn (Builder $s) => $s->where('status_kelulusan', 'Dalam Proses Seleksi'));
        })->count();
        $diterima = (clone $base)->whereHas('seleksi', fn (Builder $q) => $q->where('status_kelulusan', 'Diterima'))->count();
        $tidakDiterima = (clone $base)->whereHas('seleksi', fn (Builder $q) => $q->where('status_kelulusan', 'Ditolak'))->count();

        // Rekap status pendaftaran memakai daftar status baku agar laporan
        // mudah dibaca, ditambah baris "Lainnya" bila ada status tak terduga.
        $statusOptions = ['Draft', 'Menunggu Verifikasi', 'Dokumen Belum Lengkap', 'Dokumen Lengkap', 'Dalam Proses Seleksi', 'Selesai'];
        $rekapStatus = [];
        foreach ($statusOptions as $status) {
            $rekapStatus[$status] = (clone $base)->where('status_pendaftaran', $status)->count();
        }
        $rekapStatus['Lainnya'] = max(0, $totalPendaftar - array_sum($rekapStatus));

        $rekapPerJalur = [];
        foreach (['MTs MIC', 'MA MIC', 'Tahfidz MIC'] as $namaJalur) {
            $rekapPerJalur[$namaJalur] = [
                'total' => (clone $base)->where('jalur_pendidikan', $namaJalur)->count(),
                'diterima' => (clone $base)->where('jalur_pendidikan', $namaJalur)
                    ->whereHas('seleksi', fn (Builder $q) => $q->where('status_kelulusan', 'Diterima'))->count(),
                'ditolak' => (clone $base)->where('jalur_pendidikan', $namaJalur)
                    ->whereHas('seleksi', fn (Builder $q) => $q->where('status_kelulusan', 'Ditolak'))->count(),
            ];
        }

        // Pendaftar yang belum memilih jalur (umumnya masih Draft) tetap
        // ditampilkan agar jumlah pada tabel rekap sama dengan total pendaftar.
        $kondisiTanpaJalur = fn (Builder $q) => $q->whereNull('jalur_pendidikan')
            ->orWhereNotIn('jalur_pendidikan', ['MTs MIC', 'MA MIC', 'Tahfidz MIC']);
        $totalTanpaJalur = (clone $base)->where($kondisiTanpaJalur)->count();

        if ($totalTanpaJalur > 0) {
            $rekapPerJalur['Belum Memilih Jalur'] = [
                'total' => $totalTanpaJalur,
                'diterima' => (clone $base)->where($kondisiTanpaJalur)
                    ->whereHas('seleksi', fn (Builder $q) => $q->where('status_kelulusan', 'Diterima'))->count(),
                'ditolak' => (clone $base)->where($kondisiTanpaJalur)
                    ->whereHas('seleksi', fn (Builder $q) => $q->where('status_kelulusan', 'Ditolak'))->count(),
            ];
        }

        $grafikPeriode = $this->buildGrafikPeriode($base, $tahunTerpilih, $tanggalMulai, $tanggalAkhir);

        $dataPendaftaran = (clone $base)
            ->with(['calonMurid.user', 'seleksi'])
            ->orderBy('tanggal_pendaftaran')
            ->orderBy('id')
            ->get();

        $dataCalonMurid = CalonMurid::with(['orangTuaWali', 'user'])
            ->whereHas('pendaftarans', fn (Builder $q) => $terapkanFilter($q))
            ->orderBy('nama_lengkap')
            ->get();

        $dataDokumen = DokumenPersyaratan::with('pendaftaran.calonMurid')
            ->whereHas('pendaftaran', fn (Builder $q) => $terapkanFilter($q))
            ->orderBy('pendaftaran_id')
            ->orderBy('jenis_dokumen')
            ->get();

        $dataSeleksi = Seleksi::with('pendaftaran.calonMurid')
            ->whereHas('pendaftaran', fn (Builder $q) => $terapkanFilter($q))
            ->orderBy('id')
            ->get();

        $labelTahun = $tahunAjaranLabels[(int) $tahunTerpilih] ?? ((int) $tahunTerpilih.'/'.((int) $tahunTerpilih + 1));

        if ($tahunTerpilih === 'Semua') {
            $periodeTahunLabel = 'Semua Tahun Ajaran';
            $periodeSlug = 'semua-tahun';
        } else {
            $periodeTahunLabel = 'Tahun Ajaran '.$labelTahun;
            $periodeSlug = 'tahun-'.$tahunTerpilih;
        }

        if ($tanggalMulai !== null || $tanggalAkhir !== null) {
            $periodeTanggalLabel = ($tanggalMulai?->translatedFormat('d F Y') ?? 'Awal')
                .' s.d. '.($tanggalAkhir?->translatedFormat('d F Y') ?? 'Sekarang');
            $periodeSlug .= '-'.($tanggalMulai?->format('Ymd') ?? 'awal').'-'.($tanggalAkhir?->format('Ymd') ?? 'akhir');
        } else {
            $periodeTanggalLabel = 'Seluruh tanggal pendaftaran';
        }

        return compact(
            'tahunOptions',
            'tahunAjaranLabels',
            'tahunAktif',
            'tahunTerpilih',
            'tanggalMulai',
            'tanggalAkhir',
            'jenisLaporan',
            'jalur',
            'periodeTahunLabel',
            'periodeTanggalLabel',
            'periodeSlug',
            'totalPendaftar',
            'rekapMts',
            'rekapMa',
            'rekapMadin',
            'dokumenLengkap',
            'dokumenBelumLengkap',
            'sedangDiverifikasi',
            'mengikutiSeleksi',
            'diterima',
            'tidakDiterima',
            'rekapStatus',
            'rekapPerJalur',
            'grafikPeriode',
            'dataPendaftaran',
            'dataCalonMurid',
            'dataDokumen',
            'dataSeleksi'
        );
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function parseRentangTanggal(Request $request): array
    {
        $mulai = null;
        $akhir = null;

        try {
            if ($request->filled('tanggal_mulai')) {
                $mulai = Carbon::parse($request->get('tanggal_mulai'))->startOfDay();
            }
        } catch (\Throwable) {
            $mulai = null;
        }

        try {
            if ($request->filled('tanggal_akhir')) {
                $akhir = Carbon::parse($request->get('tanggal_akhir'))->startOfDay();
            }
        } catch (\Throwable) {
            $akhir = null;
        }

        // Bila tanggal terbalik, tukar agar hasil tetap masuk akal.
        if ($mulai !== null && $akhir !== null && $mulai->gt($akhir)) {
            [$mulai, $akhir] = [$akhir, $mulai];
        }

        return [$mulai, $akhir];
    }

    /**
     * Grafik jumlah pendaftar berdasarkan periode:
     * - ada rentang tanggal: dikelompokkan per bulan,
     * - hanya tahun ajaran: per bulan dalam tahun tersebut,
     * - semua tahun: per tahun penerimaan.
     *
     * @return array<int, array{label: string, total: int, persen: float}>
     */
    private function buildGrafikPeriode(Builder $base, string $tahunTerpilih, ?Carbon $mulai, ?Carbon $akhir): array
    {
        $tanggal = (clone $base)->whereNotNull('tanggal_pendaftaran')
            ->pluck('tanggal_pendaftaran')
            ->map(fn ($nilai) => Carbon::parse($nilai));

        $kelompok = [];

        if ($tahunTerpilih === 'Semua' && $mulai === null && $akhir === null) {
            foreach ((clone $base)->whereNotNull('tahun_penerimaan')->pluck('tahun_penerimaan') as $tahun) {
                $kelompok[(int) $tahun] = 0;
            }

            foreach ($tanggal as $item) {
                $tahunItem = $item->year;
                $kelompok[$tahunItem] = ($kelompok[$tahunItem] ?? 0) + 1;
            }

            ksort($kelompok);
            $label = fn ($kunci) => (string) $kunci;
        } else {
            // Tentukan rentang bulan yang ditampilkan. Bila tahun "Semua"
            // dipadukan dengan satu batas tanggal saja, pakai tahun dari
            // batas yang tersedia agar tidak menghasilkan tahun 0.
            $tahunAcuan = (int) $tahunTerpilih;

            if ($tahunAcuan <= 0) {
                $tahunAcuan = ($mulai ?? $akhir ?? now())->year;
            }

            $awal = $mulai ?? Carbon::create($tahunAcuan, 1, 1)->startOfMonth();
            $selesai = $akhir ?? Carbon::create($tahunAcuan, 12, 1)->endOfMonth();

            if ($selesai->lt($awal)) {
                [$awal, $selesai] = [$selesai, $awal];
            }

            $kursor = $awal->copy()->startOfMonth();

            while ($kursor->lte($selesai)) {
                $kelompok[$kursor->format('Y-m')] = 0;
                $kursor->addMonth();
            }

            foreach ($tanggal as $item) {
                $kunci = $item->format('Y-m');

                if (array_key_exists($kunci, $kelompok)) {
                    $kelompok[$kunci]++;
                }
            }

            $label = fn ($kunci) => Carbon::createFromFormat('Y-m', $kunci)->translatedFormat('M Y');
        }

        $maksimal = max(1, $kelompok === [] ? 1 : max($kelompok));

        $hasil = [];
        foreach ($kelompok as $kunci => $jumlah) {
            $hasil[] = [
                'label' => $label($kunci),
                'total' => $jumlah,
                'persen' => round(($jumlah / $maksimal) * 100, 1),
            ];
        }

        return $hasil;
    }

    public function rekapitulasi()
    {
        $jalurData = [
            'MTs MIC' => [
                'nama' => 'MTs MIC (Madrasah Tsanawiyah)',
                'total' => Pendaftaran::where('jalur_pendidikan', 'MTs MIC')->count(),
                'menunggu' => Pendaftaran::where('jalur_pendidikan', 'MTs MIC')->where('status_pendaftaran', 'Menunggu Verifikasi')->count(),
                'proses' => Pendaftaran::where('jalur_pendidikan', 'MTs MIC')->where('status_pendaftaran', 'Dalam Proses Seleksi')->count(),
                'diterima' => Seleksi::whereHas('pendaftaran', fn ($q) => $q->where('jalur_pendidikan', 'MTs MIC'))->where('status_kelulusan', 'Diterima')->count(),
                'ditolak' => Seleksi::whereHas('pendaftaran', fn ($q) => $q->where('jalur_pendidikan', 'MTs MIC'))->where('status_kelulusan', 'Ditolak')->count(),
            ],
            'MA MIC' => [
                'nama' => 'MA MIC (Madrasah Aliyah)',
                'total' => Pendaftaran::where('jalur_pendidikan', 'MA MIC')->count(),
                'menunggu' => Pendaftaran::where('jalur_pendidikan', 'MA MIC')->where('status_pendaftaran', 'Menunggu Verifikasi')->count(),
                'proses' => Pendaftaran::where('jalur_pendidikan', 'MA MIC')->where('status_pendaftaran', 'Dalam Proses Seleksi')->count(),
                'diterima' => Seleksi::whereHas('pendaftaran', fn ($q) => $q->where('jalur_pendidikan', 'MA MIC'))->where('status_kelulusan', 'Diterima')->count(),
                'ditolak' => Seleksi::whereHas('pendaftaran', fn ($q) => $q->where('jalur_pendidikan', 'MA MIC'))->where('status_kelulusan', 'Ditolak')->count(),
            ],
            'Tahfidz MIC' => [
                'nama' => 'Tahfidz MIC',
                'total' => Pendaftaran::where('jalur_pendidikan', 'Tahfidz MIC')->count(),
                'menunggu' => Pendaftaran::where('jalur_pendidikan', 'Tahfidz MIC')->where('status_pendaftaran', 'Menunggu Verifikasi')->count(),
                'proses' => Pendaftaran::where('jalur_pendidikan', 'Tahfidz MIC')->where('status_pendaftaran', 'Dalam Proses Seleksi')->count(),
                'diterima' => Seleksi::whereHas('pendaftaran', fn ($q) => $q->where('jalur_pendidikan', 'Tahfidz MIC'))->where('status_kelulusan', 'Diterima')->count(),
                'ditolak' => Seleksi::whereHas('pendaftaran', fn ($q) => $q->where('jalur_pendidikan', 'Tahfidz MIC'))->where('status_kelulusan', 'Ditolak')->count(),
            ],
        ];

        $grandTotal = [
            'total' => array_sum(array_column($jalurData, 'total')),
            'menunggu' => array_sum(array_column($jalurData, 'menunggu')),
            'proses' => array_sum(array_column($jalurData, 'proses')),
            'diterima' => array_sum(array_column($jalurData, 'diterima')),
            'ditolak' => array_sum(array_column($jalurData, 'ditolak')),
        ];

        return view('kepala-sekolah.rekapitulasi', compact('jalurData', 'grandTotal'));
    }
}
