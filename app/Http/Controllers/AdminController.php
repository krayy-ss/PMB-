<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CalonMurid;
use App\Models\DokumenHistory;
use App\Models\DokumenPersyaratan;
use App\Models\Notification;
use App\Models\Pendaftaran;
use App\Models\Seleksi;
use App\Models\TahunAjaran;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    public function dashboard()
    {
        // Statistik Pendaftaran PMB MIC
        $totalPendaftar = Pendaftaran::whereNotNull('nomor_pendaftaran')->count();
        $totalMts = Pendaftaran::where('jalur_pendidikan', 'MTs MIC')->count();
        $totalMa = Pendaftaran::where('jalur_pendidikan', 'MA MIC')->count();
        $totalMadin = Pendaftaran::where('jalur_pendidikan', 'Tahfidz MIC')->count();

        $menungguVerifikasi = Pendaftaran::where('status_pendaftaran', 'Menunggu Verifikasi')->count();
        $dalamSeleksi = Pendaftaran::where('status_pendaftaran', 'Dalam Proses Seleksi')->count();

        $diterima = Seleksi::where('status_kelulusan', 'Diterima')->count();
        $totalDitolak = Seleksi::where('status_kelulusan', 'Ditolak')->count();

        // Dokumen yang butuh verifikasi
        $dokumenPendingCount = DokumenPersyaratan::where('status_dokumen', 'Menunggu Verifikasi')->count();

        // 5 Pendaftar Terbaru
        $pendaftarTerbaru = Pendaftaran::with(['calonMurid', 'seleksi'])
            ->whereNotNull('nomor_pendaftaran')
            ->latest('tanggal_pendaftaran')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalPendaftar',
            'totalMts',
            'totalMa',
            'totalMadin',
            'menungguVerifikasi',
            'dalamSeleksi',
            'diterima',
            'totalDitolak',
            'dokumenPendingCount',
            'pendaftarTerbaru'
        ));
    }

    public function calonMuridIndex(Request $request)
    {
        $query = CalonMurid::with(['user', 'orangTuaWali', 'latestPendaftaran']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('asal_sekolah', 'like', "%{$search}%");
            });
        }

        $calonMurids = $query->latest()->paginate(10)->withQueryString();

        return view('admin.calon-murid.index', compact('calonMurids'));
    }

    public function calonMuridDetail($id)
    {
        $calonMurid = CalonMurid::with(['user', 'orangTuaWali', 'pendaftarans.dokumenPersyaratans', 'pendaftarans.seleksi'])->findOrFail($id);

        return view('admin.calon-murid.show', compact('calonMurid'));
    }

    public function pendaftaranIndex(Request $request)
    {
        $query = Pendaftaran::with(['calonMurid.user', 'seleksi']);

        // Search pendaftar
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nomor_pendaftaran', 'like', "%{$search}%")
                    ->orWhereHas('calonMurid', function ($cq) use ($search) {
                        $cq->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nisn', 'like', "%{$search}%");
                    });
            });
        }

        // Filter Jalur Pendidikan (ATURAN: Menggunakan Jalur Pendidikan, BUKAN Jurusan)
        if ($request->filled('jalur_pendidikan') && $request->jalur_pendidikan !== 'Semua') {
            $query->where('jalur_pendidikan', $request->jalur_pendidikan);
        }

        // Filter Status
        if ($request->filled('status') && $request->status !== 'Semua') {
            $query->where('status_pendaftaran', $request->status);
        }

        // CASE bersifat portabel (MySQL & SQLite), berbeda dengan FIELD() milik MySQL.
        $pendaftarans = $query->orderByRaw("CASE status_pendaftaran
                WHEN 'Menunggu Verifikasi' THEN 1
                WHEN 'Dokumen Belum Lengkap' THEN 2
                WHEN 'Dalam Proses Seleksi' THEN 3
                WHEN 'Dokumen Lengkap' THEN 4
                WHEN 'Selesai' THEN 5
                WHEN 'Draft' THEN 6
                ELSE 7
            END")
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $jalurOptions = Pendaftaran::JALUR_PENDIDIKAN_LIST;

        return view('admin.pendaftaran.index', compact('pendaftarans', 'jalurOptions'));
    }

    public function pendaftaranDetail($id)
    {
        $pendaftaran = Pendaftaran::with(['calonMurid.orangTuaWali', 'calonMurid.user', 'dokumenPersyaratans', 'seleksi'])->findOrFail($id);

        $activityLogs = ActivityLog::with('user')
            ->where('subject_type', Pendaftaran::class)
            ->where('subject_id', $pendaftaran->id)
            ->latest()
            ->take(30)
            ->get();

        $riwayatDokumen = DokumenHistory::with('changedBy')
            ->whereHas('dokumenPersyaratan', fn ($q) => $q->where('pendaftaran_id', $pendaftaran->id))
            ->latest()
            ->take(30)
            ->get();

        return view('admin.pendaftaran.show', compact('pendaftaran', 'activityLogs', 'riwayatDokumen'));
    }

    public function pendaftaranEdit($id)
    {
        $pendaftaran = Pendaftaran::with(['calonMurid'])->findOrFail($id);
        $jalurOptions = Pendaftaran::JALUR_PENDIDIKAN_LIST;

        return view('admin.pendaftaran.edit', compact('pendaftaran', 'jalurOptions'));
    }

    public function pendaftaranUpdate(Request $request, $id)
    {
        $pendaftaran = Pendaftaran::with(['calonMurid', 'dokumenPersyaratans', 'seleksi'])->findOrFail($id);

        $validated = $request->validate([
            'jalur_pendidikan' => 'required|in:MTs MIC,MA MIC,Tahfidz MIC',
            'status_pendaftaran' => 'required|in:Draft,Menunggu Verifikasi,Dokumen Belum Lengkap,Dokumen Lengkap,Dalam Proses Seleksi,Selesai',
            'status_kelengkapan' => 'required|in:Belum Lengkap,Menunggu Verifikasi,Dokumen Lengkap,Perlu Perbaikan',
            'catatan' => 'nullable|string',
        ]);

        $statusBaru = $validated['status_pendaftaran'];
        $statusLama = $pendaftaran->status_pendaftaran;

        if ($statusBaru !== $statusLama && ! $pendaftaran->canTransitionTo($statusBaru)) {
            return back()->withInput()->with('error',
                "Perubahan status dari '{$statusLama}' ke '{$statusBaru}' tidak sesuai alur pendaftaran.");
        }

        if (in_array($statusBaru, ['Dokumen Lengkap', 'Dalam Proses Seleksi'], true)
            && ! $pendaftaran->areAllDocumentsApproved()) {
            return back()->withInput()->with('error',
                'Status tidak dapat diubah karena seluruh 5 dokumen wajib belum terverifikasi/disetujui.');
        }

        if ($statusBaru === 'Selesai') {
            $hasil = $pendaftaran->seleksi?->status_kelulusan;

            if ($statusLama !== 'Dalam Proses Seleksi' || ! in_array($hasil, ['Diterima', 'Ditolak'], true)) {
                return back()->withInput()->with('error',
                    'Status Selesai hanya dapat ditetapkan setelah pendaftaran berada di tahap seleksi dan hasil seleksi final telah ditetapkan.');
            }
        }

        if ($validated['jalur_pendidikan'] !== $pendaftaran->jalur_pendidikan) {
            $validasi = $pendaftaran->calonMurid->validasiPendaftaranJalur(
                $validated['jalur_pendidikan'],
                $pendaftaran->tahun_penerimaan ?: TahunAjaran::tahunAktif()
            );

            if (! $validasi['valid']) {
                return back()->withInput()->with('error',
                    'Jalur pendidikan tidak dapat diubah: '.$validasi['pesan']);
            }
        }

        $oldValues = $pendaftaran->only(['jalur_pendidikan', 'status_pendaftaran', 'status_kelengkapan', 'catatan']);
        $pendaftaran->update($validated);

        ActivityLog::rekam(
            'pendaftaran.status_diubah',
            'Admin mengubah data pendaftaran '.($pendaftaran->nomor_pendaftaran ?? 'DRAFT').'.',
            $pendaftaran,
            $oldValues,
            $pendaftaran->only(['jalur_pendidikan', 'status_pendaftaran', 'status_kelengkapan', 'catatan'])
        );

        return redirect()->route('admin.pendaftaran.show', $pendaftaran->id)
            ->with('success', 'Data pendaftaran berhasil diperbarui.');
    }

    public function verifikasiDokumenIndex(Request $request)
    {
        $query = Pendaftaran::with(['calonMurid', 'dokumenPersyaratans'])
            ->whereNotNull('nomor_pendaftaran')
            ->whereIn('status_pendaftaran', ['Menunggu Verifikasi', 'Dokumen Belum Lengkap', 'Dokumen Lengkap']);

        if ($request->filled('jalur_pendidikan') && $request->jalur_pendidikan !== 'Semua') {
            $query->where('jalur_pendidikan', $request->jalur_pendidikan);
        }

        $pendaftarans = $query->latest()->paginate(10)->withQueryString();

        return view('admin.verifikasi.index', compact('pendaftarans'));
    }

    public function verifikasiDokumenDetail($pendaftaranId)
    {
        $pendaftaran = Pendaftaran::with(['calonMurid.user', 'dokumenPersyaratans'])->findOrFail($pendaftaranId);
        $dokumens = $pendaftaran->dokumenPersyaratans()->get();

        return view('admin.verifikasi.show', compact('pendaftaran', 'dokumens'));
    }

    public function setujuiDokumen($dokumenId)
    {
        $dokumen = DokumenPersyaratan::with('pendaftaran.calonMurid.user')->findOrFail($dokumenId);
        $pendaftaran = $dokumen->pendaftaran;

        if ($pendaftaran->status_pendaftaran === 'Selesai') {
            return back()->with('error', 'Pendaftaran sudah Selesai. Dokumen tidak dapat diubah lagi.');
        }

        $statusLama = $dokumen->status_dokumen;

        $dokumen->update([
            'status_dokumen' => 'Disetujui',
            'alasan_penolakan' => null,
            'is_reupload_allowed' => false, // dokumen tetap terkunci setelah disetujui
        ]);

        DokumenHistory::catat($dokumen, 'diverifikasi', 'Dokumen disetujui oleh admin.', Auth::id());

        // Cek apakah seluruh 5 dokumen wajib sudah disetujui
        if ($pendaftaran->areAllDocumentsApproved()) {
            $pendaftaran->update([
                'status_kelengkapan' => 'Dokumen Lengkap',
                'status_pendaftaran' => 'Dokumen Lengkap',
            ]);

            // Buat data seleksi jika belum ada
            if (! $pendaftaran->seleksi) {
                Seleksi::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'status_kelulusan' => 'Belum Seleksi',
                ]);
            }

            Notification::send(
                $pendaftaran->calonMurid->user_id,
                'Seluruh Dokumen Telah Diverifikasi & Disetujui',
                'Selamat! Seluruh dokumen persyaratan pendaftaran Anda telah disetujui oleh panitia PMB MIC.',
                '/calon-murid/dashboard'
            );
        }

        $labelDokumen = $dokumen->getLabelTampilan();

        ActivityLog::rekam(
            'dokumen.disetujui',
            "Admin menyetujui dokumen {$labelDokumen} milik {$pendaftaran->calonMurid->nama_lengkap}.",
            $pendaftaran,
            ['status_dokumen' => $statusLama],
            ['status_dokumen' => 'Disetujui', 'dokumen_id' => $dokumen->id]
        );

        return back()->with('success', "Dokumen {$labelDokumen} berhasil disetujui.");
    }

    public function tolakDokumen(Request $request, $dokumenId)
    {
        $request->validate([
            'alasan_penolakan' => 'required|string|min:5|max:500',
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan dokumen wajib diisi.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $dokumen = DokumenPersyaratan::with('pendaftaran.calonMurid.user')->findOrFail($dokumenId);
        $pendaftaran = $dokumen->pendaftaran;

        if ($pendaftaran->status_pendaftaran === 'Selesai') {
            return back()->with('error', 'Pendaftaran sudah Selesai. Dokumen tidak dapat diubah lagi.');
        }

        $statusLama = $dokumen->status_dokumen;
        $labelDokumen = $dokumen->getLabelTampilan();

        $dokumen->update([
            'status_dokumen' => 'Ditolak',
            'alasan_penolakan' => $request->alasan_penolakan,
            'catatan_admin' => $request->alasan_penolakan,
            'is_reupload_allowed' => true, // buka akses unggah ulang khusus dokumen ini
        ]);

        $pendaftaran->update([
            'status_pendaftaran' => 'Dokumen Belum Lengkap',
            'status_kelengkapan' => 'Perlu Perbaikan',
            'catatan' => "Dokumen {$labelDokumen} ditolak: {$request->alasan_penolakan}",
        ]);

        DokumenHistory::catat($dokumen, 'ditolak', $request->alasan_penolakan, Auth::id());

        Notification::send(
            $pendaftaran->calonMurid->user_id,
            "Dokumen {$labelDokumen} Perlu Diperbaiki",
            "Dokumen ditolak: {$request->alasan_penolakan}. Akses unggah ulang telah dibuka khusus untuk dokumen ini. Setelah diunggah ulang, dokumen akan dikunci kembali.",
            '/calon-murid/dokumen'
        );

        ActivityLog::rekam(
            'dokumen.ditolak',
            "Admin menolak dokumen {$labelDokumen} milik {$pendaftaran->calonMurid->nama_lengkap} dengan catatan: {$request->alasan_penolakan}",
            $pendaftaran,
            ['status_dokumen' => $statusLama],
            ['status_dokumen' => 'Ditolak', 'alasan_penolakan' => $request->alasan_penolakan]
        );

        return back()->with('warning', "Dokumen {$labelDokumen} ditolak dan akses unggah ulang telah dibuka. Calon murid telah diberi notifikasi.");
    }

    /**
     * Admin memberikan catatan dan membuka akses unggah ulang untuk satu dokumen.
     */
    public function bukaAksesUnggahUlang(Request $request, $dokumenId)
    {
        $request->validate([
            'catatan_admin' => 'required|string|min:5|max:500',
        ], [
            'catatan_admin.required' => 'Catatan admin wajib diisi agar siswa mengetahui bagian yang perlu diperbaiki.',
            'catatan_admin.min' => 'Catatan admin minimal 5 karakter.',
            'catatan_admin.max' => 'Catatan admin maksimal 500 karakter.',
        ]);

        $dokumen = DokumenPersyaratan::with('pendaftaran.calonMurid.user')->findOrFail($dokumenId);
        $pendaftaran = $dokumen->pendaftaran;

        if ($pendaftaran->status_pendaftaran === 'Selesai') {
            return back()->with('error', 'Pendaftaran sudah Selesai. Dokumen tidak dapat diubah lagi.');
        }

        $labelDokumen = $dokumen->getLabelTampilan();

        $dokumen->update([
            'status_dokumen' => 'Ditolak',
            'alasan_penolakan' => $request->catatan_admin,
            'catatan_admin' => $request->catatan_admin,
            'is_reupload_allowed' => true,
        ]);

        $pendaftaran->update([
            'status_pendaftaran' => 'Dokumen Belum Lengkap',
            'status_kelengkapan' => 'Perlu Perbaikan',
            'catatan' => "Dokumen {$labelDokumen} perlu diperbaiki: {$request->catatan_admin}",
        ]);

        DokumenHistory::catat($dokumen, 'buka_unggah_ulang', $request->catatan_admin, Auth::id());

        Notification::send(
            $pendaftaran->calonMurid->user_id,
            "Akses Unggah Ulang Dibuka: {$labelDokumen}",
            "Admin PSB memberikan catatan: {$request->catatan_admin}. Silakan unggah ulang dokumen tersebut melalui menu Dokumen Persyaratan. Setelah diunggah ulang, dokumen akan dikunci kembali.",
            '/calon-murid/dokumen'
        );

        ActivityLog::rekam(
            'dokumen.buka_unggah_ulang',
            "Admin membuka akses unggah ulang dokumen {$labelDokumen} milik {$pendaftaran->calonMurid->nama_lengkap}. Catatan: {$request->catatan_admin}",
            $pendaftaran,
            ['is_reupload_allowed' => false],
            ['is_reupload_allowed' => true, 'catatan_admin' => $request->catatan_admin]
        );

        return back()->with('warning', "Akses unggah ulang untuk dokumen {$labelDokumen} telah dibuka dengan catatan admin.");
    }

    public function lanjutkanKeSeleksi($pendaftaranId)
    {
        $hasil = DB::transaction(function () use ($pendaftaranId) {
            $pendaftaran = Pendaftaran::with(['calonMurid.user', 'seleksi'])
                ->whereKey($pendaftaranId)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $pendaftaran->areAllDocumentsApproved()) {
                return ['error' => 'Seluruh 5 dokumen wajib harus terverifikasi dan disetujui sebelum masuk tahap seleksi.'];
            }

            if (! in_array($pendaftaran->status_pendaftaran, ['Dokumen Lengkap', 'Menunggu Verifikasi'], true)) {
                return ['error' => 'Pendaftaran tidak berada pada status yang dapat dilanjutkan ke seleksi.'];
            }

            $statusLama = $pendaftaran->status_pendaftaran;

            $pendaftaran->update([
                'status_pendaftaran' => 'Dalam Proses Seleksi',
                'status_kelengkapan' => 'Dokumen Lengkap',
            ]);

            $seleksi = $pendaftaran->seleksi;
            if (! $seleksi) {
                $seleksi = Seleksi::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'status_kelulusan' => 'Dalam Proses Seleksi',
                ]);
            } else {
                $seleksi->update(['status_kelulusan' => 'Dalam Proses Seleksi']);
            }

            Notification::send(
                $pendaftaran->calonMurid->user_id,
                'Memasuki Tahap Seleksi PMB MIC',
                'Pendaftaran Anda kini berada dalam tahap proses seleksi. Pantau terus jadwal dan pengumuman seleksi di dashboard.',
                '/calon-murid/status-seleksi'
            );

            ActivityLog::rekam(
                'pendaftaran.lanjut_seleksi',
                'Admin melanjutkan pendaftaran '.($pendaftaran->nomor_pendaftaran ?? 'DRAFT').' ke tahap seleksi.',
                $pendaftaran,
                ['status_pendaftaran' => $statusLama],
                ['status_pendaftaran' => 'Dalam Proses Seleksi']
            );

            return ['success' => 'Status pendaftaran berhasil diubah menjadi Dalam Proses Seleksi.'];
        });

        if (isset($hasil['error'])) {
            return back()->with('error', $hasil['error']);
        }

        return back()->with('success', $hasil['success']);
    }

    public function seleksiIndex(Request $request)
    {
        $query = Seleksi::with(['pendaftaran.calonMurid']);

        if ($request->filled('jalur_pendidikan') && $request->jalur_pendidikan !== 'Semua') {
            $query->whereHas('pendaftaran', function ($q) use ($request) {
                $q->where('jalur_pendidikan', $request->jalur_pendidikan);
            });
        }

        if ($request->filled('status_kelulusan') && $request->status_kelulusan !== 'Semua') {
            $query->where('status_kelulusan', $request->status_kelulusan);
        }

        $seleksis = $query->latest()->paginate(10)->withQueryString();

        return view('admin.seleksi.index', compact('seleksis'));
    }

    public function seleksiUpdate(Request $request, $id)
    {
        $validated = $request->validate([
            'jadwal_seleksi' => 'nullable|date',
            'lokasi_ruang' => 'nullable|string|max:100',
            'nilai' => 'nullable|numeric|min:0|max:100',
            'catatan_seleksi' => 'nullable|string',
            'status_kelulusan' => 'required|in:Belum Seleksi,Dalam Proses Seleksi,Diterima,Ditolak',
        ], [
            'nilai.numeric' => 'Nilai seleksi harus berupa angka.',
            'nilai.min' => 'Nilai seleksi minimal 0.',
            'nilai.max' => 'Nilai seleksi maksimal 100.',
        ]);

        $hasil = DB::transaction(function () use ($id, $validated) {
            $seleksi = Seleksi::with('pendaftaran.calonMurid.user')->whereKey($id)->lockForUpdate()->firstOrFail();
            $pendaftaran = $seleksi->pendaftaran;

            if (! $pendaftaran->areAllDocumentsApproved()) {
                return ['error' => 'Hasil seleksi belum dapat ditetapkan karena seluruh dokumen wajib belum terverifikasi.'];
            }

            if (! in_array($pendaftaran->status_pendaftaran, ['Dalam Proses Seleksi', 'Selesai'], true)) {
                return ['error' => 'Pendaftaran belum berada di tahap seleksi. Lanjutkan pendaftaran ke tahap seleksi terlebih dahulu.'];
            }

            if (in_array($validated['status_kelulusan'], ['Diterima', 'Ditolak'], true)
                && ($validated['nilai'] === null || $validated['nilai'] === '')) {
                return ['errors' => ['nilai' => 'Nilai seleksi wajib diisi sebelum menetapkan hasil Diterima/Ditolak.']];
            }

            $statusLama = $seleksi->status_kelulusan;
            $nilaiLama = $seleksi->nilai;

            $seleksi->update($validated);

            if (in_array($validated['status_kelulusan'], ['Diterima', 'Ditolak'], true)) {
                $pendaftaran->update(['status_pendaftaran' => 'Selesai']);

                $pesan = $validated['status_kelulusan'] === 'Diterima'
                    ? "Selamat! Anda dinyatakan DITERIMA pada Jalur Pendidikan {$pendaftaran->jalur_pendidikan}. Silakan unduh bukti kelulusan pada dashboard."
                    : 'Mohon maaf, Anda belum berhasil pada tahap seleksi PMB MIC kali ini. Tetap semangat!';

                Notification::send(
                    $pendaftaran->calonMurid->user_id,
                    "Pengumuman Hasil Seleksi: {$validated['status_kelulusan']}",
                    $pesan,
                    '/calon-murid/status-seleksi'
                );

                ActivityLog::rekam(
                    'seleksi.hasil_ditetapkan',
                    "Admin menetapkan hasil seleksi {$validated['status_kelulusan']} untuk {$pendaftaran->calonMurid->nama_lengkap}.",
                    $pendaftaran,
                    ['status_kelulusan' => $statusLama, 'nilai' => $nilaiLama],
                    ['status_kelulusan' => $validated['status_kelulusan'], 'nilai' => $validated['nilai']]
                );
            } else {
                ActivityLog::rekam(
                    'seleksi.nilai_diubah',
                    "Admin memperbarui nilai/jadwal seleksi {$pendaftaran->calonMurid->nama_lengkap}.",
                    $pendaftaran,
                    ['nilai' => $nilaiLama, 'status_kelulusan' => $statusLama],
                    ['nilai' => $validated['nilai'], 'status_kelulusan' => $validated['status_kelulusan']]
                );
            }

            return ['success' => 'Data hasil seleksi berhasil diperbarui.'];
        });

        if (isset($hasil['errors'])) {
            return back()->withInput()->withErrors($hasil['errors']);
        }

        if (isset($hasil['error'])) {
            return back()->withInput()->with('error', $hasil['error']);
        }

        return back()->with('success', $hasil['success']);
    }

    public function laporanIndex(Request $request)
    {
        $data = $this->buildLaporan($request);

        return view('admin.laporan.index', $data);
    }

    public function laporanCetak(Request $request)
    {
        $data = $this->buildLaporan($request);

        return view('admin.laporan.cetak', $data);
    }

    /**
     * Hasilkan file PDF laporan langsung dari data database.
     */
    public function laporanPdf(Request $request)
    {
        $data = $this->buildLaporan($request);

        $pdf = Pdf::loadView('admin.laporan.pdf', $data)
            ->setPaper('a4', 'landscape');

        $nama = 'laporan-pmb-'.$data['jenisLaporan'].'-'.now()->format('Ymd-His').'.pdf';

        return $pdf->download($nama);
    }

    /**
     * Kumpulkan data laporan dengan filter jalur, status pendaftaran, dan
     * hasil seleksi. Semua query berbasis tabel pendaftaran agar tidak
     * menghasilkan baris ganda.
     */
    private function buildLaporan(Request $request): array
    {
        $jenisLaporan = $request->get('jenis', 'rekapitulasi');
        if (! in_array($jenisLaporan, ['rekapitulasi', 'pendaftaran', 'calon_murid', 'dokumen', 'hasil_seleksi'], true)) {
            $jenisLaporan = 'rekapitulasi';
        }

        $jalur = $request->get('jalur_pendidikan', 'Semua');
        if (! in_array($jalur, ['Semua', 'MTs MIC', 'MA MIC', 'Tahfidz MIC'], true)) {
            $jalur = 'Semua';
        }

        $status = $request->get('status', 'Semua');
        $statusOptions = ['Semua', 'Draft', 'Menunggu Verifikasi', 'Dokumen Belum Lengkap', 'Dokumen Lengkap', 'Dalam Proses Seleksi', 'Selesai'];
        if (! in_array($status, $statusOptions, true)) {
            $status = 'Semua';
        }

        $hasilSeleksi = $request->get('hasil_seleksi', 'Semua');
        $hasilOptions = ['Semua', 'Belum Seleksi', 'Dalam Proses Seleksi', 'Diterima', 'Ditolak'];
        if (! in_array($hasilSeleksi, $hasilOptions, true)) {
            $hasilSeleksi = 'Semua';
        }

        // Filter tahun penerimaan memakai snapshot pada pendaftaran, bukan
        // config, agar laporan tahun lama tetap akurat.
        $tahunPenerimaan = (string) $request->get('tahun_penerimaan', 'Semua');
        $tahunOptions = Pendaftaran::query()
            ->whereNotNull('tahun_penerimaan')
            ->distinct()
            ->orderByDesc('tahun_penerimaan')
            ->pluck('tahun_penerimaan')
            ->map(fn ($tahun) => (string) $tahun)
            ->push((string) TahunAjaran::tahunAktif())
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        if ($tahunPenerimaan !== 'Semua' && ! in_array($tahunPenerimaan, $tahunOptions, true)) {
            $tahunPenerimaan = 'Semua';
        }

        $tahunTerpilih = $tahunPenerimaan === 'Semua' ? null : (int) $tahunPenerimaan;
        $tahunAktif = TahunAjaran::tahunAktif();

        $base = Pendaftaran::query()->with([
            'calonMurid.orangTuaWali',
            'calonMurid.user',
            'seleksi',
        ]);
        $this->applyPendaftaranFilters($base, $jalur, $status, $hasilSeleksi, $tahunTerpilih);

        $dataPendaftaran = (clone $base)
            ->orderBy('tanggal_pendaftaran')
            ->orderBy('id')
            ->get();

        $rekapMts = (clone $base)->where('jalur_pendidikan', 'MTs MIC')->count();
        $rekapMa = (clone $base)->where('jalur_pendidikan', 'MA MIC')->count();
        $rekapMadin = (clone $base)->where('jalur_pendidikan', 'Tahfidz MIC')->count();
        $totalPendaftar = $rekapMts + $rekapMa + $rekapMadin;

        $rekapDiterima = (clone $base)->whereHas('seleksi', fn ($q) => $q->where('status_kelulusan', 'Diterima'))->count();
        $rekapDitolak = (clone $base)->whereHas('seleksi', fn ($q) => $q->where('status_kelulusan', 'Ditolak'))->count();
        $rekapDalamProses = (clone $base)->whereHas('seleksi', fn ($q) => $q->where('status_kelulusan', 'Dalam Proses Seleksi'))->count();

        // Rekapitulasi per jalur dihitung dari query terfilter yang sama agar
        // angka pada tabel tidak pernah berbeda dengan angka total.
        $rekapPerJalur = [];
        foreach (['MTs MIC', 'MA MIC', 'Tahfidz MIC'] as $namaJalur) {
            $rekapPerJalur[$namaJalur] = [
                'total' => (clone $base)->where('jalur_pendidikan', $namaJalur)->count(),
                'diterima' => (clone $base)->where('jalur_pendidikan', $namaJalur)
                    ->whereHas('seleksi', fn ($q) => $q->where('status_kelulusan', 'Diterima'))->count(),
                'ditolak' => (clone $base)->where('jalur_pendidikan', $namaJalur)
                    ->whereHas('seleksi', fn ($q) => $q->where('status_kelulusan', 'Ditolak'))->count(),
            ];
        }

        // Data calon santri: gunakan whereHas agar tidak terjadi duplikasi
        // ketika seorang calon murid memiliki lebih dari satu record pendaftaran.
        $queryCalon = CalonMurid::with(['orangTuaWali', 'user']);

        if ($jalur !== 'Semua' || $status !== 'Semua' || $hasilSeleksi !== 'Semua' || $tahunTerpilih !== null) {
            $queryCalon->whereHas('pendaftarans', function ($q) use ($jalur, $status, $hasilSeleksi, $tahunTerpilih) {
                $this->applyPendaftaranFilters($q, $jalur, $status, $hasilSeleksi, $tahunTerpilih);
            });
        }

        $dataCalonMurid = $queryCalon->orderBy('nama_lengkap')->get();

        $dataDokumen = DokumenPersyaratan::with('pendaftaran.calonMurid')
            ->whereHas('pendaftaran', function ($q) use ($jalur, $status, $hasilSeleksi, $tahunTerpilih) {
                $this->applyPendaftaranFilters($q, $jalur, $status, $hasilSeleksi, $tahunTerpilih);
            })
            ->orderBy('pendaftaran_id')
            ->orderBy('jenis_dokumen')
            ->get();

        $querySeleksi = Seleksi::with('pendaftaran.calonMurid')
            ->whereHas('pendaftaran', function ($q) use ($jalur, $status, $hasilSeleksi, $tahunTerpilih) {
                $this->applyPendaftaranFilters($q, $jalur, $status, $hasilSeleksi, $tahunTerpilih);
            });

        if ($hasilSeleksi !== 'Semua') {
            $querySeleksi->where('status_kelulusan', $hasilSeleksi);
        }

        $dataSeleksi = $querySeleksi->orderBy('id')->get();

        return compact(
            'jenisLaporan',
            'jalur',
            'status',
            'hasilSeleksi',
            'tahunPenerimaan',
            'tahunOptions',
            'tahunAktif',
            'statusOptions',
            'hasilOptions',
            'rekapMts',
            'rekapMa',
            'rekapMadin',
            'totalPendaftar',
            'rekapDiterima',
            'rekapDitolak',
            'rekapDalamProses',
            'rekapPerJalur',
            'dataCalonMurid',
            'dataPendaftaran',
            'dataDokumen',
            'dataSeleksi'
        );
    }

    private function applyPendaftaranFilters(
        Builder $query,
        string $jalur,
        string $status,
        string $hasilSeleksi,
        ?int $tahunPenerimaan = null
    ): Builder {
        if ($tahunPenerimaan !== null) {
            $query->where('tahun_penerimaan', $tahunPenerimaan);
        }

        if ($jalur !== 'Semua') {
            $query->where('jalur_pendidikan', $jalur);
        }

        if ($status !== 'Semua') {
            $query->where('status_pendaftaran', $status);
        }

        if ($hasilSeleksi !== 'Semua') {
            $query->whereHas('seleksi', fn ($q) => $q->where('status_kelulusan', $hasilSeleksi));
        }

        return $query;
    }

    public function profil()
    {
        $user = Auth::user();

        return view('admin.profil', compact('user'));
    }

    public function updateProfil(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20|unique:users,phone,'.$user->id,
            'password' => [
                'nullable',
                'string',
                'confirmed',
                Password::min(12)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'password.min' => 'Password admin minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung angka.',
            'password.symbols' => 'Password harus mengandung simbol khusus.',
        ]);

        $user->name = $request->name;
        $user->phone = $request->phone;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return redirect()->route('admin.profil')
            ->with('success', 'Profil Admin berhasil diperbarui.');
    }

    public function notifikasiIndex()
    {
        $notifications = Auth::user()->notifications()->latest()->paginate(15);
        Auth::user()->notifications()->where('status_dibaca', false)->update(['status_dibaca' => true]);

        return view('admin.notifikasi', compact('notifications'));
    }

    /**
     * Pemantauan pengiriman OTP: berhasil, gagal, dan kategori kegagalannya.
     *
     * Halaman ini tidak pernah menampilkan kode OTP karena kode hanya
     * disimpan sebagai hash dan dikirim ke email pengguna.
     */
    public function emailIndex(Request $request)
    {
        $aksiVerifikasi = ['otp.dikirim', 'otp.gagal_dikirim'];
        $aksiReset = ['password_reset.otp_dikirim', 'password_reset.otp_gagal_dikirim'];
        $aksiBerhasil = ['otp.dikirim', 'password_reset.otp_dikirim'];
        $aksiGagal = ['otp.gagal_dikirim', 'password_reset.otp_gagal_dikirim'];
        $semuaAksi = array_merge($aksiVerifikasi, $aksiReset);

        $query = ActivityLog::with('user')
            ->whereIn('action', $semuaAksi)
            ->latest();

        $status = (string) $request->query('status', '');

        if ($status === 'berhasil') {
            $query->whereIn('action', $aksiBerhasil);
        } elseif ($status === 'gagal') {
            $query->whereIn('action', $aksiGagal);
        }

        $jenis = (string) $request->query('jenis', '');

        if ($jenis === 'verifikasi') {
            $query->whereIn('action', $aksiVerifikasi);
        } elseif ($jenis === 'reset') {
            $query->whereIn('action', $aksiReset);
        }

        $cari = trim((string) $request->query('q', ''));

        if ($cari !== '') {
            $query->where(function (Builder $q) use ($cari) {
                $q->where('description', 'like', '%'.$cari.'%')
                    ->orWhere('new_values', 'like', '%'.$cari.'%');
            });
        }

        $logs = $query->paginate(20)->withQueryString();

        $ringkasan = [
            'total' => ActivityLog::whereIn('action', $semuaAksi)->count(),
            'berhasil' => ActivityLog::whereIn('action', $aksiBerhasil)->count(),
            'gagal' => ActivityLog::whereIn('action', $aksiGagal)->count(),
            'gagal_24_jam' => ActivityLog::whereIn('action', $aksiGagal)
                ->where('created_at', '>=', now()->subDay())
                ->count(),
        ];

        return view('admin.email', compact('logs', 'ringkasan'));
    }

    /**
     * Log aktivitas global untuk menelusuri seluruh tindakan penting
     * yang tercatat di tabel activity_logs.
     */
    public function aktivitasIndex(Request $request)
    {
        $query = ActivityLog::with('user')->latest();

        $action = (string) $request->query('action', '');

        if ($action !== '') {
            $query->where('action', $action);
        }

        $userId = $request->query('user_id');

        if ($userId !== null && $userId !== '') {
            $query->where('user_id', (int) $userId);
        }

        $cari = trim((string) $request->query('q', ''));

        if ($cari !== '') {
            $query->where(function (Builder $q) use ($cari) {
                $q->where('description', 'like', '%'.$cari.'%')
                    ->orWhere('action', 'like', '%'.$cari.'%')
                    ->orWhereHas('user', function (Builder $u) use ($cari) {
                        $u->where('name', 'like', '%'.$cari.'%')
                            ->orWhere('email', 'like', '%'.$cari.'%');
                    });
            });
        }

        $logs = $query->paginate(25)->withQueryString();
        $actions = ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');
        $pengguna = User::query()
            ->whereIn('id', ActivityLog::query()->select('user_id')->whereNotNull('user_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return view('admin.aktivitas', compact('logs', 'actions', 'pengguna'));
    }

    /*
    |--------------------------------------------------------------------------
    | Super Admin: Pengaturan Tahun Ajaran / Tahun Penerimaan
    |--------------------------------------------------------------------------
    */

    public function tahunAjaranIndex()
    {
        $tahunAjaranAktif = TahunAjaran::aktifSekarang();
        $tahunAktif = TahunAjaran::tahunAktif();
        $tahunAjarans = TahunAjaran::withCount('pendaftarans')
            ->orderByDesc('tahun')
            ->get();

        $totalPendaftaran = Pendaftaran::query()->count();
        $pendaftaranTahunAktif = Pendaftaran::query()
            ->where('tahun_penerimaan', $tahunAktif)
            ->count();

        return view('admin.super.tahun-ajaran', compact(
            'tahunAjaranAktif',
            'tahunAktif',
            'tahunAjarans',
            'totalPendaftaran',
            'pendaftaranTahunAktif'
        ));
    }

    public function tahunAjaranStore(Request $request)
    {
        $validated = $request->validate([
            'tahun' => 'required|integer|min:2000|max:2100|unique:tahun_ajarans,tahun',
            'nama' => 'nullable|string|max:50',
            'keterangan' => 'nullable|string|max:500',
        ], [
            'tahun.required' => 'Tahun penerimaan wajib diisi.',
            'tahun.integer' => 'Tahun penerimaan harus berupa angka.',
            'tahun.min' => 'Tahun penerimaan minimal 2000.',
            'tahun.max' => 'Tahun penerimaan maksimal 2100.',
            'tahun.unique' => 'Tahun penerimaan tersebut sudah terdaftar.',
            'nama.max' => 'Nama tahun ajaran maksimal 50 karakter.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
        ]);

        $tahunAjaran = TahunAjaran::create([
            'tahun' => (int) $validated['tahun'],
            'nama' => $validated['nama'] ?: ((int) $validated['tahun'].'/'.((int) $validated['tahun'] + 1)),
            'is_active' => false,
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        ActivityLog::rekam(
            'tahun_ajaran.ditambahkan',
            'Super Admin menambahkan tahun ajaran '.$tahunAjaran->label.'.',
            $tahunAjaran,
            [],
            [
                'tahun' => $tahunAjaran->tahun,
                'nama' => $tahunAjaran->label,
                'is_active' => false,
            ]
        );

        return back()->with('success', 'Tahun ajaran '.$tahunAjaran->label.' berhasil ditambahkan. Aktifkan tahun ajaran tersebut bila sudah siap digunakan.');
    }

    public function tahunAjaranAktifkan(Request $request, $id)
    {
        $tahunAjaran = TahunAjaran::findOrFail($id);
        $tahunLama = TahunAjaran::aktifSekarang();

        if ($tahunAjaran->is_active) {
            return back()->with('warning', 'Tahun ajaran '.$tahunAjaran->label.' sudah menjadi tahun ajaran aktif.');
        }

        // Perubahan setelah ada pendaftaran berisiko membingungkan panitia.
        // Wajib dikonfirmasi, tetapi data pendaftaran lama tidak diubah.
        if (Pendaftaran::query()->exists() && ! $request->boolean('konfirmasi')) {
            return back()->with('error',
                'Sudah terdapat data pendaftaran. Centang konfirmasi terlebih dahulu sebelum mengubah tahun ajaran aktif. Data pendaftaran lama tidak akan diubah.');
        }

        $tahunAjaran = TahunAjaran::setAktif(
            (int) $tahunAjaran->tahun,
            'Diaktifkan oleh Super Admin pada '.now()->translatedFormat('d F Y H:i').'.'
        );

        ActivityLog::rekam(
            'tahun_ajaran.diaktifkan',
            'Super Admin mengubah tahun ajaran aktif dari '.
                ($tahunLama?->label ?? '-').' menjadi '.$tahunAjaran->label.'.',
            $tahunAjaran,
            ['tahun_ajaran_aktif' => $tahunLama?->tahun],
            [
                'tahun_ajaran_aktif' => $tahunAjaran->tahun,
                'catatan' => 'Data pendaftaran lama tidak diubah; tahun penerimaan disimpan sebagai snapshot pada setiap pendaftaran.',
            ]
        );

        return back()->with('success',
            'Tahun ajaran aktif berhasil diubah menjadi '.$tahunAjaran->label.
            '. Pendaftaran baru akan memakai tahun ini; data pendaftaran lama tetap memakai tahun penerimaannya masing-masing.');
    }

    /*
    |--------------------------------------------------------------------------
    | Super Admin: Pengaturan Hak Akses Akun Admin
    |--------------------------------------------------------------------------
    */

    public function akunAdminIndex()
    {
        $admins = User::where('role', 'admin')
            ->orderByDesc('is_super_admin')
            ->orderBy('name')
            ->get();

        return view('admin.super.akun-admin', compact('admins'));
    }

    public function akunAdminStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'required|string|max:20|unique:users,phone',
            'password' => [
                'required',
                'string',
                'min:12',
                'confirmed',
                Password::min(12)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'name.required' => 'Nama admin wajib diisi.',
            'email.required' => 'Email admin wajib diisi.',
            'email.email' => 'Format email admin tidak valid.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'phone.required' => 'Nomor handphone admin wajib diisi.',
            'phone.unique' => 'Nomor handphone sudah digunakan akun lain.',
            'password.required' => 'Password admin wajib diisi.',
            'password.min' => 'Password admin minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi password admin tidak cocok.',
            'password.mixed' => 'Password admin harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password admin harus mengandung angka.',
            'password.symbols' => 'Password admin harus mengandung simbol khusus.',
        ]);

        $admin = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
            'is_super_admin' => false,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        Notification::send(
            $admin->id,
            'Akun Admin PSB MIC Dibuat',
            'Akun administrator Anda telah dibuat oleh Super Admin. Gunakan email dan password yang diberikan untuk login.',
            '/admin/dashboard'
        );

        ActivityLog::rekam(
            'admin.akun_dibuat',
            'Super Admin membuat akun admin baru: '.$admin->email,
            $admin,
            [],
            ['email' => $admin->email, 'role' => 'admin']
        );

        return back()->with('success', 'Akun admin baru berhasil dibuat: '.$admin->email);
    }

    public function akunAdminToggle($id)
    {
        $admin = User::where('role', 'admin')->findOrFail($id);

        if ($admin->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($admin->isSuperAdmin()) {
            return back()->with('error', 'Akun Super Admin tidak dapat dinonaktifkan dari halaman ini.');
        }

        $statusLama = $admin->is_active;
        $admin->update(['is_active' => ! $admin->is_active]);

        ActivityLog::rekam(
            'admin.status_akun_diubah',
            'Super Admin '.($admin->is_active ? 'mengaktifkan' : 'menonaktifkan').' akun '.$admin->email.'.',
            $admin,
            ['is_active' => $statusLama],
            ['is_active' => $admin->is_active]
        );

        return back()->with('success', 'Status akun '.$admin->email.' berhasil '.($admin->is_active ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function akunAdminResetPassword(Request $request, $id)
    {
        $admin = User::where('role', 'admin')->findOrFail($id);

        if ($admin->isSuperAdmin() && $admin->id !== Auth::id()) {
            return back()->with('error', 'Password Super Admin lain hanya dapat diubah oleh pemilik akun.');
        }

        $request->validate([
            'password' => [
                'required',
                'string',
                'min:12',
                'confirmed',
                Password::min(12)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.mixed' => 'Password baru harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password baru harus mengandung angka.',
            'password.symbols' => 'Password baru harus mengandung simbol khusus.',
        ]);

        $admin->update([
            'password' => Hash::make($request->password),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);

        ActivityLog::rekam(
            'admin.password_direset',
            'Super Admin mereset password akun '.$admin->email.'.',
            $admin
        );

        return back()->with('success', 'Password akun '.$admin->email.' berhasil direset. Akun juga telah dibuka dari status terkunci.');
    }
}
