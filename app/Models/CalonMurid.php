<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CalonMurid extends Model
{
    use HasFactory;

    protected $table = 'calon_murids';

    protected $fillable = [
        'user_id',
        'nama_lengkap',
        'nisn',
        'nik',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'agama',
        'no_hp',
        'alamat',
        'asal_sekolah',
        'npsn',
        'jenjang_pendidikan_sebelumnya',
        'bantuan_pendidikan',
        'bantuan_pendidikan_lainnya',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'bantuan_pendidikan' => 'array',
        ];
    }

    public const JENJANG_PENDIDIKAN_SEBELUMNYA = [
        'SD/MI' => 'SD/MI atau sederajat',
        'SMP/MTs' => 'SMP/MTs atau sederajat',
        'SMA/MA/SMK' => 'SMA/MA/SMK atau sederajat',
        'Lainnya' => 'Lainnya',
    ];

    public const BANTUAN_PENDIDIKAN_OPTIONS = [
        'tidak_ada' => 'Tidak Ada / Umum',
        'kip_pip' => 'KIP (Kartu Indonesia Pintar) / PIP',
        'pkh_kks' => 'PKH (Program Keluarga Harapan) / KKS (Kartu Keluarga Sejahtera)',
        'beasiswa_daerah' => 'Beasiswa Pemerintah Daerah (contoh: Beasiswa Kaltim)',
        'beasiswa_yayasan' => 'Beasiswa Yayasan / Prestasi / Tahfidz',
        'lainnya' => 'Lainnya',
    ];

    /**
     * Daftar opsi bantuan pendidikan (key) yang diizinkan.
     *
     * @return array<int, string>
     */
    public static function opsiBantuanPendidikanKeys(): array
    {
        return array_merge(array_keys(self::BANTUAN_PENDIDIKAN_OPTIONS), ['tidak_memiliki']);
    }

    /**
     * Label tampilan untuk pilihan bantuan pendidikan yang tersimpan.
     *
     * @return array<int, string>
     */
    public function getBantuanPendidikanLabels(): array
    {
        $nilai = $this->bantuan_pendidikan;

        if (is_string($nilai)) {
            $decoded = json_decode($nilai, true);
            $nilai = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($nilai)) {
            return [];
        }

        $labels = [];

        foreach ($nilai as $item) {
            $key = $item === 'tidak_memiliki' ? 'tidak_ada' : $item;
            $label = self::BANTUAN_PENDIDIKAN_OPTIONS[$key] ?? (string) $item;

            if ($key === 'lainnya' && ! empty($this->bantuan_pendidikan_lainnya)) {
                $label .= ': '.$this->bantuan_pendidikan_lainnya;
            }

            $labels[] = $label;
        }

        return array_values(array_unique($labels));
    }

    public function getBantuanPendidikanDisplay(): string
    {
        $labels = $this->getBantuanPendidikanLabels();

        return $labels === [] ? '-' : implode(', ', $labels);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orangTuaWali(): HasOne
    {
        return $this->hasOne(OrangTuaWali::class);
    }

    public function pendaftarans(): HasMany
    {
        return $this->hasMany(Pendaftaran::class);
    }

    public function latestPendaftaran(): HasOne
    {
        return $this->hasOne(Pendaftaran::class)->latestOfMany();
    }

    /**
     * Batas usia untuk jalur tertentu.
     *
     * @return array{min:int,max:int}|null null berarti tanpa batas usia.
     */
    public static function batasUsiaJalur(?string $jalur): ?array
    {
        if (! $jalur) {
            return null;
        }

        $batas = config('pmb.batas_usia.'.$jalur);

        if (! is_array($batas)) {
            return null;
        }

        return [
            'min' => (int) ($batas['min'] ?? 0),
            'max' => (int) ($batas['max'] ?? 999),
        ];
    }

    public static function syaratIjazahJalur(?string $jalur): string
    {
        if (! $jalur) {
            return '-';
        }

        return (string) config('pmb.syarat_ijazah.'.$jalur, '-');
    }

    /**
     * Jenjang pendidikan sebelumnya yang diperbolehkan untuk suatu jalur.
     */
    public static function jenjangDiperbolehkan(?string $jalur): array
    {
        if (! $jalur) {
            return [];
        }

        return (array) config('pmb.jenjang_pendidikan_sebelumnya.'.$jalur, []);
    }

    /**
     * Usia calon murid berdasarkan tahun penerimaan dan tahun lahir.
     *
     * Rumus resmi: Usia = Tahun Penerimaan - Tahun Lahir.
     * Bulan dan tanggal lahir sengaja diabaikan, begitu pula tanggal saat
     * formulir diisi.
     */
    public function usiaPadaTahunPenerimaan(?int $tahunPenerimaan = null): ?int
    {
        if (! $this->tanggal_lahir) {
            return null;
        }

        $tahun = $tahunPenerimaan ?: TahunAjaran::tahunAktif();

        return $tahun - (int) $this->tanggal_lahir->year;
    }

    /**
     * Validasi usia berdasarkan jalur pendidikan.
     *
     * @param  int|null  $tahunPenerimaan  Tahun penerimaan yang tersimpan pada
     *                                     pendaftaran (snapshot), bukan tahun
     *                                     berjalan.
     */
    public function validasiUsiaUntukJalur(?string $jalur, ?int $tahunPenerimaan = null): array
    {
        $tahunPenerimaan = $tahunPenerimaan ?: TahunAjaran::tahunAktif();
        $tahunLahir = $this->tanggal_lahir ? (int) $this->tanggal_lahir->year : null;
        $usia = $this->usiaPadaTahunPenerimaan($tahunPenerimaan);
        $batas = self::batasUsiaJalur($jalur);
        $syaratIjazah = self::syaratIjazahJalur($jalur);

        $dasar = [
            'tahun_penerimaan' => $tahunPenerimaan,
            'tahun_lahir' => $tahunLahir,
            'jalur' => $jalur,
            'usia_tahun' => $usia,
            'usia_bulan' => null,
            'usia_hari' => null,
            'batas_usia' => $batas['max'] ?? null,
            'batas_min' => $batas['min'] ?? null,
            'batas_maks' => $batas['max'] ?? null,
            'syarat_ijazah' => $syaratIjazah,
        ];

        if (! $jalur) {
            return array_merge($dasar, [
                'valid' => false,
                'status' => 'jalur_kosong',
                'pesan' => 'Silakan pilih Jalur Pendidikan terlebih dahulu.',
            ]);
        }

        // Jalur tanpa batas usia (Tahfidz MIC) tidak boleh diblokir oleh
        // perhitungan usia apa pun. Tanggal lahir tetap wajib untuk data diri.
        if ($batas === null) {
            $pesan = $tahunLahir === null
                ? 'Jalur '.$jalur.' tidak menerapkan batasan usia. Tanggal lahir tetap wajib dilengkapi pada Data Diri.'
                : 'Usia berdasarkan Tahun Penerimaan '.$tahunPenerimaan.' - Tahun Lahir '.$tahunLahir.
                    ' = '.$usia.' tahun. Jalur '.$jalur.' tidak menerapkan batasan usia.';

            return array_merge($dasar, [
                'valid' => true,
                'status' => 'tanpa_batas',
                'pesan' => $pesan,
            ]);
        }

        if ($usia === null) {
            return array_merge($dasar, [
                'valid' => false,
                'status' => 'tanggal_lahir_kosong',
                'pesan' => 'Tanggal lahir belum diisi. Lengkapi Data Diri terlebih dahulu agar sistem dapat menghitung usia.',
            ]);
        }

        $rentang = 'minimal '.$batas['min'].' tahun dan maksimal '.$batas['max'].' tahun';
        $dasarUsia = 'Usia berdasarkan Tahun Penerimaan '.$tahunPenerimaan.' - Tahun Lahir '.$tahunLahir.
            ' = '.$usia.' tahun';

        if ($usia < $batas['min']) {
            return array_merge($dasar, [
                'valid' => false,
                'status' => 'di_bawah_minimum',
                'pesan' => $dasarUsia.', belum memenuhi batas '.$rentang.' untuk '.$jalur.
                    '. Pendaftaran pada jalur ini tidak dapat dilanjutkan.',
            ]);
        }

        if ($usia > $batas['max']) {
            return array_merge($dasar, [
                'valid' => false,
                'status' => 'melebihi_batas',
                'pesan' => $dasarUsia.', melebihi batas '.$rentang.' untuk '.$jalur.
                    '. Pendaftaran pada jalur ini tidak dapat dilanjutkan.',
            ]);
        }

        return array_merge($dasar, [
            'valid' => true,
            'status' => 'memenuhi',
            'pesan' => $dasarUsia.' dan memenuhi batas '.$rentang.' untuk '.$jalur.
                '. Wajib memiliki '.$syaratIjazah.'.',
        ]);
    }

    /**
     * Validasi kesesuaian jenjang pendidikan sebelumnya dengan jalur.
     */
    public function validasiJenjangUntukJalur(?string $jalur): array
    {
        $jenjang = $this->jenjang_pendidikan_sebelumnya;
        $diperbolehkan = self::jenjangDiperbolehkan($jalur);
        $labelJenjang = self::JENJANG_PENDIDIKAN_SEBELUMNYA[$jenjang] ?? $jenjang;
        $daftarDiperbolehkan = implode(', ', array_map(
            fn ($item) => self::JENJANG_PENDIDIKAN_SEBELUMNYA[$item] ?? $item,
            $diperbolehkan
        ));

        if (! $jalur) {
            return [
                'valid' => false,
                'status' => 'jalur_kosong',
                'jenjang' => $jenjang,
                'pesan' => 'Silakan pilih Jalur Pendidikan terlebih dahulu.',
            ];
        }

        if (empty($jenjang)) {
            return [
                'valid' => false,
                'status' => 'jenjang_kosong',
                'jenjang' => null,
                'pesan' => 'Jenjang pendidikan sebelumnya belum diisi. Lengkapi Data Diri terlebih dahulu.',
            ];
        }

        if (! in_array($jenjang, $diperbolehkan, true)) {
            return [
                'valid' => false,
                'status' => 'tidak_sesuai',
                'jenjang' => $jenjang,
                'pesan' => 'Lulusan '.$labelJenjang.' tidak dapat memilih jalur '.$jalur.
                    '. Jalur '.$jalur.' hanya terbuka untuk lulusan '.$daftarDiperbolehkan.'.',
            ];
        }

        return [
            'valid' => true,
            'status' => 'sesuai',
            'jenjang' => $jenjang,
            'pesan' => 'Jenjang pendidikan sebelumnya ('.$labelJenjang.') sesuai dengan jalur '.$jalur.'.',
        ];
    }

    /**
     * Validasi lengkap: usia + jenjang pendidikan sebelumnya.
     */
    public function validasiPendaftaranJalur(?string $jalur, ?int $tahunPenerimaan = null): array
    {
        $usia = $this->validasiUsiaUntukJalur($jalur, $tahunPenerimaan);
        $jenjang = $this->validasiJenjangUntukJalur($jalur);

        $valid = $usia['valid'] && $jenjang['valid'];
        $pesan = $usia['valid'] ? $jenjang['pesan'] : $usia['pesan'];

        if (! $valid && $usia['valid'] && ! $jenjang['valid']) {
            $pesan = $jenjang['pesan'];
        }

        return array_merge($usia, [
            'valid' => $valid,
            'status' => $valid ? 'memenuhi_semua' : ($usia['valid'] ? 'jenjang_tidak_sesuai' : 'usia_tidak_memenuhi'),
            'pesan_usia' => $usia['pesan'],
            'pesan_jenjang' => $jenjang['pesan'],
            'valid_usia' => $usia['valid'],
            'valid_jenjang' => $jenjang['valid'],
            'jenjang' => $jenjang['jenjang'],
            'pesan' => $pesan,
        ]);
    }

    /**
     * Cek apakah data diri calon murid sudah lengkap untuk pendaftaran.
     */
    public function isDataLengkap(): bool
    {
        $bantuan = $this->bantuan_pendidikan;

        if (is_string($bantuan)) {
            $decoded = json_decode($bantuan, true);
            $bantuan = is_array($decoded) ? $decoded : [];
        }

        $bantuanLengkap = is_array($bantuan) && count($bantuan) > 0;

        if ($bantuanLengkap && in_array('lainnya', $bantuan, true)) {
            $bantuanLengkap = ! empty($this->bantuan_pendidikan_lainnya);
        }

        return ! empty($this->nama_lengkap)
            && ! empty($this->nisn)
            && ! empty($this->nik)
            && ! empty($this->tempat_lahir)
            && ! empty($this->tanggal_lahir)
            && ! empty($this->jenis_kelamin)
            && ! empty($this->agama)
            && ! empty($this->no_hp)
            && ! empty($this->alamat)
            && ! empty($this->asal_sekolah)
            && preg_match('/^\d{8}$/', (string) $this->npsn) === 1
            && ! empty($this->jenjang_pendidikan_sebelumnya)
            && $bantuanLengkap;
    }
}
