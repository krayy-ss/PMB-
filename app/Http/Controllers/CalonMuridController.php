<?php

namespace App\Http\Controllers;

use App\Models\CalonMurid;
use App\Models\DokumenHistory;
use App\Models\DokumenPersyaratan;
use App\Models\Notification;
use App\Models\OrangTuaWali;
use App\Models\Pendaftaran;
use App\Models\Seleksi;
use App\Models\TahunAjaran;
use App\Services\EmailVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class CalonMuridController extends Controller
{
    public function __construct(private EmailVerificationService $emailVerification) {}

    /**
     * Dapatkan instance CalonMurid dan Pendaftaran aktif dari user yang sedang login
     */
    private function getCalonMuridAndPendaftaran()
    {
        $user = Auth::user();
        $calonMurid = $user->calonMurid;

        if (! $calonMurid) {
            $calonMurid = CalonMurid::create([
                'user_id' => $user->id,
                'nama_lengkap' => $user->name,
            ]);

            // Pastikan relasi pada instance user aktif ikut diperbarui agar
            // tidak membuat data ganda pada request berikutnya.
            $user->setRelation('calonMurid', $calonMurid);
        }

        if (! $calonMurid->orangTuaWali) {
            OrangTuaWali::create([
                'calon_murid_id' => $calonMurid->id,
            ]);
        }

        $pendaftaran = $calonMurid->pendaftarans()->latest()->first();

        if (! $pendaftaran) {
            $pendaftaran = Pendaftaran::create([
                'calon_murid_id' => $calonMurid->id,
                'status_pendaftaran' => 'Draft',
                'status_kelengkapan' => 'Belum Lengkap',
            ]);
        }

        return [$calonMurid, $pendaftaran];
    }

    /**
     * Tahun penerimaan yang menjadi acuan pendaftaran. Gunakan snapshot pada
     * pendaftaran agar perubahan tahun ajaran aktif tidak mengubah data lama.
     */
    private function tahunPenerimaan(Pendaftaran $pendaftaran): int
    {
        return (int) ($pendaftaran->tahun_penerimaan ?: TahunAjaran::tahunAktif());
    }

    public function dashboard()
    {
        [$calonMurid, $pendaftaran] = $this->getCalonMuridAndPendaftaran();

        $dokumenList = $pendaftaran->dokumenPersyaratans()->get()->keyBy('jenis_dokumen');
        $seleksi = $pendaftaran->seleksi;

        // Hitung kelengkapan berkas & status
        $dataDiriLengkap = $calonMurid->isDataLengkap();
        $orangTuaLengkap = $calonMurid->orangTuaWali ? $calonMurid->orangTuaWali->isDataLengkap() : false;
        $jalurDipilih = ! empty($pendaftaran->jalur_pendidikan);
        $dokumenWajibCount = count(Pendaftaran::DOKUMEN_WAJIB);
        $dokumenUploadedCount = 0;

        foreach (Pendaftaran::DOKUMEN_WAJIB as $jenis) {
            $dokumen = Pendaftaran::cariDokumen($dokumenList, $jenis);

            if ($dokumen && in_array($dokumen->status_dokumen, ['Menunggu Verifikasi', 'Disetujui', 'Ditolak'], true)) {
                $dokumenUploadedCount++;
            }
        }

        // Notifikasi terbaru
        $recentNotifications = Auth::user()->notifications()->latest()->take(5)->get();

        return view('calon-murid.dashboard', compact(
            'calonMurid',
            'pendaftaran',
            'dokumenList',
            'seleksi',
            'dataDiriLengkap',
            'orangTuaLengkap',
            'jalurDipilih',
            'dokumenWajibCount',
            'dokumenUploadedCount',
            'recentNotifications'
        ));
    }

    public function dataDiri()
    {
        [$calonMurid, $pendaftaran] = $this->getCalonMuridAndPendaftaran();

        $usiaPerJalur = [];
        $kelayakanPerJalur = [];
        $tahunPenerimaan = $this->tahunPenerimaan($pendaftaran);

        foreach (array_keys(Pendaftaran::JALUR_PENDIDIKAN_LIST) as $jalur) {
            $usiaPerJalur[$jalur] = $calonMurid->validasiUsiaUntukJalur($jalur, $tahunPenerimaan);
            $kelayakanPerJalur[$jalur] = $calonMurid->validasiPendaftaranJalur($jalur, $tahunPenerimaan);
        }

        $usiaAktif = $pendaftaran->jalur_pendidikan
            ? $calonMurid->validasiPendaftaranJalur($pendaftaran->jalur_pendidikan, $tahunPenerimaan)
            : null;

        $jenjangOptions = CalonMurid::JENJANG_PENDIDIKAN_SEBELUMNYA;

        return view('calon-murid.data-diri', compact(
            'calonMurid',
            'pendaftaran',
            'usiaPerJalur',
            'kelayakanPerJalur',
            'usiaAktif',
            'jenjangOptions',
            'tahunPenerimaan'
        ));
    }

    public function updateDataDiri(Request $request)
    {
        [$calonMurid, $pendaftaran] = $this->getCalonMuridAndPendaftaran();

        $validator = Validator::make($request->all(), [
            'nama_lengkap' => 'required|string|max:255',
            'nisn' => [
                'required',
                'digits:10',
                Rule::unique('calon_murids', 'nisn')->ignore($calonMurid->id),
            ],
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('calon_murids', 'nik')->ignore($calonMurid->id),
            ],
            'tempat_lahir' => 'required|string|max:100',
            'tanggal_lahir' => 'required|date|before_or_equal:today',
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan',
            'agama' => 'required|string|max:50',
            'no_hp' => 'required|string|max:20|regex:/^[0-9+\-()\s]+$/',
            'alamat' => 'required|string',
            'asal_sekolah' => 'required|string|max:255',
            'npsn' => 'required|digits:8',
            'jenjang_pendidikan_sebelumnya' => 'required|in:'.implode(',', array_keys(CalonMurid::JENJANG_PENDIDIKAN_SEBELUMNYA)),
            'bantuan_pendidikan' => 'required|array|min:1',
            'bantuan_pendidikan.*' => 'in:'.implode(',', CalonMurid::opsiBantuanPendidikanKeys()),
            'bantuan_pendidikan_lainnya' => 'nullable|string|max:255',
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 255 karakter.',
            'nisn.required' => 'NISN wajib diisi.',
            'nisn.digits' => 'NISN harus terdiri dari tepat 10 digit angka.',
            'nisn.unique' => 'NISN sudah digunakan oleh pendaftar lain.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'nik.unique' => 'NIK sudah digunakan oleh pendaftar lain.',
            'tempat_lahir.required' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi tanggal hari ini.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin harus Laki-laki atau Perempuan.',
            'agama.required' => 'Agama wajib diisi.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.max' => 'Nomor HP maksimal 20 karakter.',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, tanda +, tanda -, dan tanda kurung.',
            'alamat.required' => 'Alamat tempat tinggal wajib diisi.',
            'asal_sekolah.required' => 'Nama sekolah asal wajib diisi.',
            'npsn.required' => 'NPSN sekolah asal wajib diisi.',
            'npsn.digits' => 'NPSN harus terdiri dari tepat 8 digit angka.',
            'jenjang_pendidikan_sebelumnya.required' => 'Jenjang pendidikan sebelumnya wajib dipilih.',
            'jenjang_pendidikan_sebelumnya.in' => 'Pilihan jenjang pendidikan sebelumnya tidak valid.',
            'bantuan_pendidikan.required' => 'Status penerima bantuan pendidikan wajib dipilih (pilih "Tidak Ada / Umum" bila tidak ada).',
            'bantuan_pendidikan.array' => 'Pilihan bantuan pendidikan tidak valid.',
            'bantuan_pendidikan.min' => 'Status penerima bantuan pendidikan wajib dipilih (pilih "Tidak Ada / Umum" bila tidak ada).',
            'bantuan_pendidikan.*.in' => 'Pilihan bantuan pendidikan tidak valid.',
            'bantuan_pendidikan_lainnya.max' => 'Keterangan "Lainnya" maksimal 255 karakter.',
        ]);

        $validator->after(function ($validator) use ($request) {
            $pilihan = array_map(
                fn ($nilai) => $nilai === 'tidak_memiliki' ? 'tidak_ada' : $nilai,
                (array) $request->input('bantuan_pendidikan', [])
            );
            $pilihan = array_values(array_unique($pilihan));
            $punyaTidakAda = in_array('tidak_ada', $pilihan, true);
            $punyaLainnya = in_array('lainnya', $pilihan, true);

            if ($punyaTidakAda && count($pilihan) > 1) {
                $validator->errors()->add(
                    'bantuan_pendidikan',
                    'Pilihan "Tidak Ada / Umum" tidak dapat digabung dengan pilihan bantuan pendidikan lain.'
                );
            }

            if ($punyaLainnya && trim((string) $request->input('bantuan_pendidikan_lainnya')) === '') {
                $validator->errors()->add(
                    'bantuan_pendidikan_lainnya',
                    'Keterangan "Lainnya" wajib diisi jika memilih opsi Lainnya.'
                );
            }
        });

        $validated = $validator->validate();

        $pilihanBantuan = array_values(array_unique(array_map(
            fn ($nilai) => $nilai === 'tidak_memiliki' ? 'tidak_ada' : $nilai,
            $validated['bantuan_pendidikan']
        )));

        if (in_array('tidak_ada', $pilihanBantuan, true)) {
            $pilihanBantuan = ['tidak_ada'];
        }

        $validated['npsn'] = (string) $validated['npsn'];
        $validated['bantuan_pendidikan'] = $pilihanBantuan;
        $validated['bantuan_pendidikan_lainnya'] = in_array('lainnya', $pilihanBantuan, true)
            ? trim((string) ($validated['bantuan_pendidikan_lainnya'] ?? ''))
            : null;

        $calonMurid->update($validated);

        // Update nama user jika berbeda
        Auth::user()->update(['name' => $validated['nama_lengkap']]);

        $calonMurid->refresh();

        if ($pendaftaran->jalur_pendidikan) {
            $validasi = $calonMurid->validasiPendaftaranJalur(
                $pendaftaran->jalur_pendidikan,
                $this->tahunPenerimaan($pendaftaran)
            );

            if (! $validasi['valid']) {
                return redirect()->route('calon-murid.data-diri')
                    ->with('warning', 'Data diri berhasil disimpan, tetapi ada peringatan: '.$validasi['pesan']);
            }

            return redirect()->route('calon-murid.data-diri')
                ->with('success', 'Data diri calon murid berhasil disimpan. Usia dan jenjang pendidikan memenuhi syarat jalur '.$pendaftaran->jalur_pendidikan.'.');
        }

        return redirect()->route('calon-murid.data-diri')
            ->with('success', 'Data diri calon murid berhasil disimpan.');
    }

    public function orangTua()
    {
        [$calonMurid, $pendaftaran] = $this->getCalonMuridAndPendaftaran();
        $orangTua = $calonMurid->orangTuaWali;

        return view('calon-murid.orang-tua', compact('calonMurid', 'orangTua', 'pendaftaran'));
    }

    public function updateOrangTua(Request $request)
    {
        [$calonMurid, $pendaftaran] = $this->getCalonMuridAndPendaftaran();

        $validated = $request->validate([
            // Data Ayah
            'nama_ayah' => 'nullable|string|max:255',
            'pekerjaan_ayah' => 'nullable|string|max:100',
            'penghasilan_ayah' => 'nullable|string|max:100',
            'status_ayah' => 'nullable|in:Hidup,Meninggal,Meninggal Dunia',
            'tempat_lahir_ayah' => 'nullable|string|max:100',
            'tanggal_lahir_ayah' => 'nullable|date|before_or_equal:today',
            'no_hp_ayah' => 'nullable|string|max:20',

            // Data Ibu
            'nama_ibu' => 'nullable|string|max:255',
            'pekerjaan_ibu' => 'nullable|string|max:100',
            'penghasilan_ibu' => 'nullable|string|max:100',
            'status_ibu' => 'nullable|in:Hidup,Meninggal,Meninggal Dunia',
            'tempat_lahir_ibu' => 'nullable|string|max:100',
            'tanggal_lahir_ibu' => 'nullable|date|before_or_equal:today',
            'no_hp_ibu' => 'nullable|string|max:20',

            // Data Wali (disamakan dengan ayah/ibu)
            'nama_wali' => 'nullable|string|max:255',
            'pekerjaan_wali' => 'nullable|string|max:100',
            'penghasilan_wali' => 'nullable|string|max:100',
            'status_wali' => 'nullable|in:Hidup,Meninggal,Meninggal Dunia',
            'tempat_lahir_wali' => 'nullable|string|max:100',
            'tanggal_lahir_wali' => 'nullable|date|before_or_equal:today',
            'no_hp_wali' => 'nullable|string|max:20',
        ], [
            'status_ayah.in' => 'Status Ayah harus Hidup atau Meninggal.',
            'status_ibu.in' => 'Status Ibu harus Hidup atau Meninggal.',
            'status_wali.in' => 'Status Wali harus Hidup atau Meninggal.',
            'tanggal_lahir_ayah.before_or_equal' => 'Tanggal lahir Ayah tidak boleh melebihi hari ini.',
            'tanggal_lahir_ibu.before_or_equal' => 'Tanggal lahir Ibu tidak boleh melebihi hari ini.',
            'tanggal_lahir_wali.before_or_equal' => 'Tanggal lahir Wali tidak boleh melebihi hari ini.',
        ]);

        if (empty($validated['nama_ayah']) && empty($validated['nama_ibu']) && empty($validated['nama_wali'])) {
            return back()->withInput()->with('error', 'Minimal isi data Ayah, Ibu, atau Wali. Data orang tua/wali tidak boleh kosong seluruhnya.');
        }

        $orangTua = $calonMurid->orangTuaWali;
        if ($orangTua) {
            $orangTua->update($validated);
        } else {
            $calonMurid->orangTuaWali()->create($validated);
        }

        return redirect()->route('calon-murid.orang-tua')
            ->with('success', 'Data Orang Tua / Wali berhasil disimpan.');
    }

    public function pendaftaran()
    {
        [$calonMurid, $pendaftaran] = $this->getCalonMuridAndPendaftaran();

        $dokumenList = $pendaftaran->dokumenPersyaratans()->get()->keyBy('jenis_dokumen');
        $allDocsUploaded = $pendaftaran->areAllRequiredDocumentsUploaded();
        $dataDiriLengkap = $calonMurid->isDataLengkap();
        $orangTuaLengkap = $calonMurid->orangTuaWali ? $calonMurid->orangTuaWali->isDataLengkap() : false;

        // Validasi usia dan jenjang pendidikan untuk setiap jalur pendidikan
        $usiaPerJalur = [];
        $kelayakanPerJalur = [];
        $tahunPenerimaan = $this->tahunPenerimaan($pendaftaran);

        foreach (array_keys(Pendaftaran::JALUR_PENDIDIKAN_LIST) as $jalur) {
            $usiaPerJalur[$jalur] = $calonMurid->validasiUsiaUntukJalur($jalur, $tahunPenerimaan);
            $kelayakanPerJalur[$jalur] = $calonMurid->validasiPendaftaranJalur($jalur, $tahunPenerimaan);
        }

        // Hasil validasi untuk jalur yang sedang dipilih (null jika belum memilih jalur).
        // Dipakai oleh view pendaftaran.blade.php pada bagian "Validasi Usia & Jenjang Pendidikan".
        $validasiUsiaTerpilih = $pendaftaran->jalur_pendidikan
            ? ($kelayakanPerJalur[$pendaftaran->jalur_pendidikan] ?? null)
            : null;

        return view('calon-murid.pendaftaran', compact(
            'calonMurid',
            'pendaftaran',
            'dokumenList',
            'allDocsUploaded',
            'dataDiriLengkap',
            'orangTuaLengkap',
            'usiaPerJalur',
            'kelayakanPerJalur',
            'validasiUsiaTerpilih',
            'tahunPenerimaan'
        ));
    }

    public function simpanJalur(Request $request)
    {
        [$calonMurid, $pendaftaran] = $this->getCalonMuridAndPendaftaran();

        if ($pendaftaran->nomor_pendaftaran) {
            return back()->with('error', 'Pendaftaran sudah dikirim. Jalur pendidikan tidak dapat diubah lagi.');
        }

        // ATURAN PENTING: Istilah 'jalur_pendidikan', validasi hanya MTs MIC, MA MIC, Tahfidz MIC
        $request->validate([
            'jalur_pendidikan' => 'required|in:MTs MIC,MA MIC,Tahfidz MIC',
        ], [
            'jalur_pendidikan.required' => 'Silakan pilih Jalur Pendidikan terlebih dahulu.',
            'jalur_pendidikan.in' => 'Pilihan Jalur Pendidikan harus salah satu dari: MTs MIC, MA MIC, atau Tahfidz MIC.',
        ]);

        // Validasi usia (tahun penerimaan - tahun lahir) dan kesesuaian
        // jenjang pendidikan sebelumnya.
        $validasi = $calonMurid->validasiPendaftaranJalur(
            $request->jalur_pendidikan,
            $this->tahunPenerimaan($pendaftaran)
        );

        if (! $validasi['valid']) {
            return back()->withInput()->with('error', $validasi['pesan']);
        }

        $pendaftaran->update([
            'jalur_pendidikan' => $request->jalur_pendidikan,
        ]);

        return redirect()->route('calon-murid.pendaftaran')
            ->with('success', 'Pilihan Jalur Pendidikan berhasil disimpan: '.$request->jalur_pendidikan.'. '.$validasi['pesan']);
    }

    public function submitPendaftaran(Request $request)
    {
        [$calonMurid, $pendaftaran] = $this->getCalonMuridAndPendaftaran();

        if ($pendaftaran->nomor_pendaftaran) {
            return redirect()->route('calon-murid.ringkasan')
                ->with('warning', 'Pendaftaran Anda sudah dikirim sebelumnya dengan nomor '.$pendaftaran->nomor_pendaftaran.'.');
        }

        $hasil = DB::transaction(function () use ($calonMurid, $pendaftaran) {
            // Kunci baris pendaftaran agar dua request submit paralel tidak
            // menghasilkan nomor pendaftaran ganda.
            $pendaftaran = Pendaftaran::whereKey($pendaftaran->id)->lockForUpdate()->firstOrFail();

            if ($pendaftaran->nomor_pendaftaran) {
                return ['redirect' => redirect()->route('calon-murid.ringkasan')
                    ->with('warning', 'Pendaftaran Anda sudah dikirim sebelumnya.')];
            }

            if (empty($pendaftaran->jalur_pendidikan)) {
                return ['redirect' => redirect()->route('calon-murid.pendaftaran')
                    ->with('error', 'Silakan pilih Jalur Pendidikan terlebih dahulu.')];
            }

            $tahunPenerimaan = $this->tahunPenerimaan($pendaftaran);
            $validasi = $calonMurid->validasiPendaftaranJalur($pendaftaran->jalur_pendidikan, $tahunPenerimaan);

            if (! $validasi['valid']) {
                return ['redirect' => redirect()->route('calon-murid.pendaftaran')
                    ->with('error', $validasi['pesan'])];
            }

            $dataDiriLengkap = $calonMurid->isDataLengkap();
            $orangTuaLengkap = $calonMurid->orangTuaWali ? $calonMurid->orangTuaWali->isDataLengkap() : false;
            $dokumenLengkap = $pendaftaran->areAllRequiredDocumentsUploaded();

            if (! $dataDiriLengkap || ! $orangTuaLengkap || ! $dokumenLengkap) {
                return ['redirect' => redirect()->route('calon-murid.pendaftaran')
                    ->with('error', 'Pendaftaran belum dapat disubmit. Silakan lengkapi data diri, data orang tua/wali, dan seluruh dokumen wajib terlebih dahulu.')];
            }

            $ijazahAda = $pendaftaran->dokumenPersyaratans()
                ->where('jenis_dokumen', 'Ijazah/SKL')
                ->exists();

            if (! $ijazahAda) {
                return ['redirect' => redirect()->route('calon-murid.pendaftaran')
                    ->with('error', 'Dokumen Ijazah/SKL wajib diunggah untuk jalur '.$pendaftaran->jalur_pendidikan.' ('.$validasi['syarat_ijazah'].').')];
            }

            // Nomor dibuat di dalam transaksi menggunakan counter terkunci
            // dan tahun penerimaan snapshot pendaftaran ini.
            $nomorPendaftaran = Pendaftaran::generateNomorPendaftaran($tahunPenerimaan);

            $pendaftaran->update([
                'nomor_pendaftaran' => $nomorPendaftaran,
                'tahun_penerimaan' => $pendaftaran->tahun_penerimaan ?: $tahunPenerimaan,
                'tanggal_pendaftaran' => now(),
                'status_pendaftaran' => 'Menunggu Verifikasi',
                'status_kelengkapan' => 'Menunggu Verifikasi',
            ]);

            if (! $pendaftaran->seleksi) {
                Seleksi::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'status_kelulusan' => 'Belum Seleksi',
                ]);
            }

            Notification::send(
                Auth::id(),
                'Pendaftaran Berhasil Dikirim',
                'Pendaftaran berhasil dikirim dengan Nomor '.$nomorPendaftaran.'. Silakan menunggu proses verifikasi oleh Admin PSB.',
                '/calon-murid/ringkasan'
            );

            return ['redirect' => redirect()->route('calon-murid.ringkasan')
                ->with('success', 'Pendaftaran berhasil dikirim dengan nomor '.$nomorPendaftaran.'. Silakan menunggu proses verifikasi oleh Admin PSB.')];
        });

        return $hasil['redirect'];
    }

    public function ringkasan()
    {
        [$calonMurid, $pendaftaran] = $this->getCalonMuridAndPendaftaran();

        return view('calon-murid.ringkasan', compact('calonMurid', 'pendaftaran'));
    }

    public function cetakBukti()
    {
        [$calonMurid, $pendaftaran] = $this->getCalonMuridAndPendaftaran();

        if (empty($pendaftaran->nomor_pendaftaran)) {
            return redirect()->route('calon-murid.pendaftaran')
                ->with('error', 'Nomor pendaftaran belum diterbitkan. Silakan submit pendaftaran terlebih dahulu.');
        }

        return view('calon-murid.cetak-bukti', compact('calonMurid', 'pendaftaran'));
    }

    public function dokumen()
    {
        [$calonMurid, $pendaftaran] = $this->getCalonMuridAndPendaftaran();

        $dokumenList = $pendaftaran->dokumenPersyaratans()->get()->keyBy('jenis_dokumen');

        return view('calon-murid.dokumen', compact('calonMurid', 'pendaftaran', 'dokumenList'));
    }

    private function cariDokumenPendaftaran(Pendaftaran $pendaftaran, string $jenis): ?DokumenPersyaratan
    {
        $aliases = Pendaftaran::aliasJenisDokumen($jenis);

        $dokumen = $pendaftaran->dokumenPersyaratans()
            ->whereIn('jenis_dokumen', $aliases)
            ->get();

        return $dokumen->firstWhere('jenis_dokumen', $jenis) ?? $dokumen->first();
    }

    public function uploadDokumen(Request $request)
    {
        [$calonMurid, $pendaftaran] = $this->getCalonMuridAndPendaftaran();

        $jenisValid = array_merge(Pendaftaran::DOKUMEN_WAJIB, ['Transkrip Nilai']);

        $validated = $request->validate([
            'jenis_dokumen' => 'required|in:'.implode(',', $jenisValid),
            'jenis_ijazah_skl' => 'nullable|required_if:jenis_dokumen,Ijazah/SKL|in:Ijazah,SKL',
            'file_dokumen' => 'required|file|mimes:jpg,jpeg,png,pdf|max:3072', // max 3MB
        ], [
            'jenis_dokumen.required' => 'Jenis dokumen wajib dipilih.',
            'jenis_dokumen.in' => 'Jenis dokumen tidak valid.',
            'jenis_ijazah_skl.required_if' => 'Jenis dokumen Ijazah/SKL wajib dipilih (Ijazah atau SKL).',
            'jenis_ijazah_skl.in' => 'Pilihan jenis Ijazah/SKL harus Ijazah atau SKL.',
            'file_dokumen.required' => 'File dokumen wajib dipilih.',
            'file_dokumen.mimes' => 'Format file hanya diperbolehkan JPG, JPEG, PNG, atau PDF.',
            'file_dokumen.max' => 'Ukuran file dokumen maksimal 3 MB.',
        ]);

        $jenisDokumen = $validated['jenis_dokumen'] === 'Transkrip Nilai'
            ? 'Nilai Rapor Terakhir'
            : $validated['jenis_dokumen'];
        $jenisIjazah = $jenisDokumen === 'Ijazah/SKL' ? ($validated['jenis_ijazah_skl'] ?? null) : null;
        $labelDokumen = $jenisDokumen === 'Ijazah/SKL' && $jenisIjazah
            ? $jenisDokumen.' ('.$jenisIjazah.')'
            : $jenisDokumen;

        $existingDoc = $this->cariDokumenPendaftaran($pendaftaran, $jenisDokumen);

        // PENTING: periksa status penguncian SEBELUM file disimpan.
        if ($existingDoc && $existingDoc->isLocked()) {
            return redirect()->route('calon-murid.dokumen')
                ->with('error', 'Dokumen '.$labelDokumen.' sudah diunggah dan terkunci. Dokumen tidak dapat diubah atau dihapus. Hubungi Admin PSB jika dokumen perlu diperbaiki.');
        }

        $file = $request->file('file_dokumen');
        $extension = strtolower($file->getClientOriginalExtension());
        $safeName = (string) Str::uuid().'.'.$extension;

        // Dokumen pribadi disimpan pada disk privat (storage/app/private).
        $path = $file->storeAs('dokumen', $safeName, 'local');

        try {
            DB::transaction(function () use ($pendaftaran, $existingDoc, $file, $path, $jenisDokumen, $jenisIjazah) {
                $dokumen = $existingDoc
                    ? DokumenPersyaratan::whereKey($existingDoc->id)->lockForUpdate()->firstOrFail()
                    : null;

                // Re-check penguncian setelah memperoleh row lock.
                if ($dokumen && $dokumen->isLocked()) {
                    throw ValidationException::withMessages([
                        'file_dokumen' => 'Dokumen sudah terkunci. Silakan muat ulang halaman.',
                    ]);
                }

                if ($dokumen) {
                    $pathLama = $dokumen->path_file;
                    $pathArsip = $this->arsipkanFileLama($dokumen);

                    // Simpan riwayat versi lama sebelum data diubah.
                    DokumenHistory::catat(
                        $dokumen,
                        'unggah_ulang',
                        'Diganti dengan file baru: '.$file->getClientOriginalName(),
                        Auth::id()
                    );

                    $dokumen->update([
                        'jenis_dokumen' => $jenisDokumen,
                        'jenis_ijazah_skl' => $jenisIjazah,
                        'nama_file' => $file->getClientOriginalName(),
                        'path_file' => $path,
                        'tanggal_upload' => now(),
                        'status_dokumen' => 'Menunggu Verifikasi',
                        'is_reupload_allowed' => false, // kunci kembali setelah unggah ulang
                        'alasan_penolakan' => null,
                        'catatan_admin' => null,
                    ]);

                    // Hapus file lama dari lokasi aktif (sudah diarsipkan).
                    if ($pathLama !== $dokumen->path_file) {
                        Storage::disk('local')->delete($pathLama);
                    }
                } else {
                    $dokumen = $pendaftaran->dokumenPersyaratans()->create([
                        'jenis_dokumen' => $jenisDokumen,
                        'jenis_ijazah_skl' => $jenisIjazah,
                        'nama_file' => $file->getClientOriginalName(),
                        'path_file' => $path,
                        'tanggal_upload' => now(),
                        'status_dokumen' => 'Menunggu Verifikasi',
                        'is_reupload_allowed' => false, // dokumen langsung terkunci
                        'alasan_penolakan' => null,
                        'catatan_admin' => null,
                    ]);

                    DokumenHistory::catat($dokumen, 'unggah_awal', 'Dokumen pertama kali diunggah.', Auth::id());
                }

                // Jika sebelumnya perlu perbaikan dan seluruh dokumen sudah
                // diunggah, kembalikan ke antrean verifikasi.
                if ($pendaftaran->status_pendaftaran === 'Dokumen Belum Lengkap'
                    && $pendaftaran->areAllRequiredDocumentsUploaded()) {
                    $pendaftaran->update([
                        'status_pendaftaran' => 'Menunggu Verifikasi',
                        'status_kelengkapan' => 'Menunggu Verifikasi',
                    ]);
                }
            });
        } catch (Throwable $e) {
            // Jangan biarkan file baru menumpuk jika penyimpanan data gagal.
            Storage::disk('local')->delete($path);

            throw $e;
        }

        return redirect()->route('calon-murid.dokumen')
            ->with('success', 'Dokumen '.$labelDokumen.' berhasil diunggah dan langsung dikunci.');
    }

    /**
     * Pindahkan file versi lama ke folder arsip privat agar tidak menumpuk
     * di folder aktif, tetapi riwayatnya tetap tersimpan.
     */
    private function arsipkanFileLama(DokumenPersyaratan $dokumen): ?string
    {
        $pathLama = $dokumen->path_file;

        if (! $pathLama || $pathLama === 'dokumen/sample_berkas.pdf') {
            return null;
        }

        $sumberDisk = Storage::disk('local')->exists($pathLama) ? 'local' : null;

        if (! $sumberDisk && Storage::disk('public')->exists($pathLama)) {
            $sumberDisk = 'public';
        }

        if (! $sumberDisk) {
            return null;
        }

        $pathArsip = 'dokumen/arsip/'.$dokumen->id.'/'.now()->format('YmdHis').'_'.basename($pathLama);

        Storage::disk('local')->put($pathArsip, Storage::disk($sumberDisk)->get($pathLama));
        Storage::disk('local')->setVisibility($pathArsip, 'private');

        return $pathArsip;
    }

    public function statusSeleksi()
    {
        [$calonMurid, $pendaftaran] = $this->getCalonMuridAndPendaftaran();
        $seleksi = $pendaftaran->seleksi;

        return view('calon-murid.status-seleksi', compact('calonMurid', 'pendaftaran', 'seleksi'));
    }

    public function notifikasi()
    {
        $notifications = Auth::user()->notifications()->latest()->paginate(10);

        // Tandai semua notifikasi sudah dibaca
        Auth::user()->notifications()->where('status_dibaca', false)->update(['status_dibaca' => true]);

        return view('calon-murid.notifikasi', compact('notifications'));
    }

    public function profil()
    {
        $user = Auth::user();

        return view('calon-murid.profil', compact('user'));
    }

    public function updateProfil(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => 'nullable|string|max:20|unique:users,phone,'.$user->id,
            'current_password' => 'nullable|string',
            'password' => 'nullable|string|min:8|confirmed',
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'phone.unique' => 'Nomor handphone sudah digunakan akun lain.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $emailBerubah = strcasecmp($validated['email'], $user->email) !== 0;

        if ($emailBerubah) {
            // Perubahan email hanya boleh dilakukan dengan konfirmasi password
            // saat ini, lalu wajib verifikasi ulang melalui OTP ke email baru.
            if (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $user->password)) {
                return back()->withInput()
                    ->withErrors(['current_password' => 'Password saat ini wajib diisi dengan benar untuk mengganti email.']);
            }

            $user->forceFill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'email_verified_at' => null,
                'verification_code' => null,
                'verification_code_expires_at' => null,
                'verification_sent_at' => null,
                'verification_attempts' => 0,
            ]);

            if (! empty($validated['password'])) {
                $user->password = $validated['password'];
            }

            $user->save();

            if ($user->calonMurid) {
                $user->calonMurid->update(['nama_lengkap' => $validated['name']]);
            }

            $terkirim = $this->emailVerification->sendCode($user);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            session(['verification_email' => $user->email]);

            $message = $terkirim
                ? 'Email berhasil diperbarui. Silakan verifikasi ulang melalui kode OTP yang dikirim ke email baru Anda.'
                : 'Email berhasil diperbarui, tetapi kode OTP gagal dikirim. Silakan gunakan tombol kirim ulang atau hubungi panitia.';

            return redirect()->route('verification.notice')
                ->with($terkirim ? 'success' : 'warning', $message);
        }

        $user->name = $validated['name'];
        $user->phone = $validated['phone'] ?? null;

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        if ($user->calonMurid) {
            $user->calonMurid->update(['nama_lengkap' => $validated['name']]);
        }

        return redirect()->route('calon-murid.profil')
            ->with('success', 'Profil akun Anda berhasil diperbarui.');
    }
}
