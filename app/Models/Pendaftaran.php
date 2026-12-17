<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Pendaftaran extends Model
{
    use HasFactory;

    protected $table = 'pendaftarans';

    // ATURAN PENTING: Istilah 'jalur_pendidikan', BUKAN 'jurusan'
    protected $fillable = [
        'calon_murid_id',
        'nomor_pendaftaran',
        'tahun_penerimaan',
        'tanggal_pendaftaran',
        'jalur_pendidikan',
        'status_pendaftaran',
        'status_kelengkapan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pendaftaran' => 'datetime',
            'tahun_penerimaan' => 'integer',
        ];
    }

    /**
     * Setiap pendaftaran menyimpan snapshot tahun penerimaan. Perubahan tahun
     * ajaran aktif berikutnya tidak boleh mengubah data pendaftaran lama.
     */
    protected static function booted(): void
    {
        static::creating(function (Pendaftaran $pendaftaran) {
            if (empty($pendaftaran->tahun_penerimaan)) {
                $pendaftaran->tahun_penerimaan = TahunAjaran::tahunAktif();
            }
        });
    }

    public const JALUR_PENDIDIKAN_LIST = [
        'MTs MIC' => 'MTs MIC (Madrasah Tsanawiyah)',
        'MA MIC' => 'MA MIC (Madrasah Aliyah)',
        'Tahfidz MIC' => 'Tahfidz MIC',
    ];

    public const DOKUMEN_WAJIB = [
        'Pas Foto',
        'Akta Kelahiran',
        'Kartu Keluarga (KK)',
        'Ijazah/SKL',
        'Nilai Rapor Terakhir',
    ];

    /**
     * Alias jenis dokumen untuk kompatibilitas data lama.
     * Label "Transkrip Nilai" kini ditampilkan sebagai "Nilai Rapor Terakhir".
     */
    public const ALIAS_JENIS_DOKUMEN = [
        'Nilai Rapor Terakhir' => ['Nilai Rapor Terakhir', 'Transkrip Nilai'],
        'Transkrip Nilai' => ['Transkrip Nilai', 'Nilai Rapor Terakhir'],
    ];

    /**
     * @return array<int, string>
     */
    public static function aliasJenisDokumen(string $jenis): array
    {
        return self::ALIAS_JENIS_DOKUMEN[$jenis] ?? [$jenis];
    }

    /**
     * Cari dokumen untuk satu jenis persyaratan, termasuk label lama.
     */
    public static function cariDokumen(iterable $daftar, string $jenis): ?DokumenPersyaratan
    {
        $items = [];

        foreach ($daftar as $dokumen) {
            if ($dokumen instanceof DokumenPersyaratan) {
                $items[] = $dokumen;
            }
        }

        foreach (self::aliasJenisDokumen($jenis) as $alias) {
            foreach ($items as $dokumen) {
                if ($dokumen->jenis_dokumen === $alias) {
                    return $dokumen;
                }
            }
        }

        return null;
    }

    /**
     * Alur status pendaftaran yang diizinkan. Perubahan di luar alur ini
     * harus ditolak agar status tidak melompat sembarangan.
     */
    public const TRANSISI_STATUS = [
        'Draft' => ['Draft', 'Menunggu Verifikasi', 'Dokumen Belum Lengkap'],
        'Menunggu Verifikasi' => ['Menunggu Verifikasi', 'Dokumen Belum Lengkap', 'Dokumen Lengkap', 'Dalam Proses Seleksi'],
        'Dokumen Belum Lengkap' => ['Dokumen Belum Lengkap', 'Menunggu Verifikasi', 'Dokumen Lengkap'],
        'Dokumen Lengkap' => ['Dokumen Lengkap', 'Dalam Proses Seleksi', 'Dokumen Belum Lengkap'],
        'Dalam Proses Seleksi' => ['Dalam Proses Seleksi', 'Selesai', 'Dokumen Belum Lengkap'],
        'Selesai' => ['Selesai'],
    ];

    public function calonMurid(): BelongsTo
    {
        return $this->belongsTo(CalonMurid::class);
    }

    public function dokumenPersyaratans(): HasMany
    {
        return $this->hasMany(DokumenPersyaratan::class);
    }

    public function seleksi(): HasOne
    {
        return $this->hasOne(Seleksi::class);
    }

    /**
     * Generate nomor pendaftaran otomatis dan aman dari duplikasi.
     * Format: PSB-2026-001
     *
     * Counter disimpan pada tabel pmb_counters dan dikunci dengan
     * SELECT ... FOR UPDATE sehingga dua request paralel tidak mungkin
     * mendapatkan nomor yang sama.
     */
    public static function generateNomorPendaftaran(?int $year = null): string
    {
        $year = $year ?: TahunAjaran::tahunAktif();

        return DB::transaction(function () use ($year) {
            $counter = DB::table('pmb_counters')
                ->where('tahun', $year)
                ->lockForUpdate()
                ->first();

            if (! $counter) {
                DB::table('pmb_counters')->insertOrIgnore([
                    'tahun' => $year,
                    'last_number' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $counter = DB::table('pmb_counters')
                    ->where('tahun', $year)
                    ->lockForUpdate()
                    ->first();
            }

            $nextNumber = ((int) ($counter->last_number ?? 0)) + 1;

            // Lewati nomor yang sudah terpakai (misalnya data lama tanpa counter).
            do {
                $nomor = 'PSB-'.$year.'-'.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
                $sudahDipakai = DB::table('pendaftarans')
                    ->where('nomor_pendaftaran', $nomor)
                    ->exists();

                if ($sudahDipakai) {
                    $nextNumber++;
                }
            } while ($sudahDipakai);

            DB::table('pmb_counters')
                ->where('tahun', $year)
                ->update([
                    'last_number' => $nextNumber,
                    'updated_at' => now(),
                ]);

            return $nomor;
        });
    }

    /**
     * Cek apakah 5 dokumen wajib sudah diunggah.
     */
    public function areAllRequiredDocumentsUploaded(): bool
    {
        $docs = $this->dokumenPersyaratans()->get();

        foreach (self::DOKUMEN_WAJIB as $jenis) {
            $ada = $docs->contains(function (DokumenPersyaratan $dokumen) use ($jenis) {
                return in_array($dokumen->jenis_dokumen, self::aliasJenisDokumen($jenis), true)
                    && $dokumen->status_dokumen !== 'Belum Upload';
            });

            if (! $ada) {
                return false;
            }
        }

        return true;
    }

    /**
     * Cek apakah seluruh 5 dokumen wajib sudah ada dan disetujui.
     */
    public function areAllDocumentsApproved(): bool
    {
        $docs = $this->dokumenPersyaratans()->get();

        foreach (self::DOKUMEN_WAJIB as $jenis) {
            $disetujui = $docs->contains(function (DokumenPersyaratan $dokumen) use ($jenis) {
                return in_array($dokumen->jenis_dokumen, self::aliasJenisDokumen($jenis), true)
                    && $dokumen->status_dokumen === 'Disetujui';
            });

            if (! $disetujui) {
                return false;
            }
        }

        return true;
    }

    public function canTransitionTo(string $status): bool
    {
        $diizinkan = self::TRANSISI_STATUS[$this->status_pendaftaran] ?? [];

        return in_array($status, $diizinkan, true);
    }

    /**
     * Helper status badge styling
     */
    public function getStatusPendaftaranBadgeClass(): string
    {
        return match ($this->status_pendaftaran) {
            'Draft' => 'bg-secondary',
            'Menunggu Verifikasi' => 'bg-warning text-dark',
            'Dokumen Belum Lengkap' => 'bg-danger',
            'Dokumen Lengkap' => 'bg-info text-dark',
            'Dalam Proses Seleksi' => 'bg-primary',
            'Selesai' => 'bg-success',
            default => 'bg-secondary'
        };
    }

    public function getStatusKelengkapanBadgeClass(): string
    {
        return match ($this->status_kelengkapan) {
            'Belum Lengkap' => 'bg-secondary',
            'Menunggu Verifikasi' => 'bg-warning text-dark',
            'Dokumen Lengkap' => 'bg-success',
            'Perlu Perbaikan' => 'bg-danger',
            default => 'bg-secondary'
        };
    }
}
