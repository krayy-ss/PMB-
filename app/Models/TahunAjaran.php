<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class TahunAjaran extends Model
{
    protected $table = 'tahun_ajarans';

    protected $fillable = [
        'tahun',
        'nama',
        'is_active',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function pendaftarans(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'tahun_penerimaan', 'tahun');
    }

    public function getLabelAttribute(): string
    {
        return $this->nama ?: $this->tahun.'/'.($this->tahun + 1);
    }

    /**
     * Tahun ajaran yang sedang aktif.
     *
     * Sengaja tidak dinamai `aktif()` karena Eloquent akan menganggap
     * `$tahunAjaran->aktif` sebagai relasi dan melempar LogicException.
     */
    public static function aktifSekarang(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->orderByDesc('tahun')
            ->first();
    }

    /**
     * Tahun penerimaan yang sedang berlaku. Nilai konfigurasi hanya dipakai
     * sebagai cadangan jika tabel belum berisi data (misalnya saat instalasi
     * pertama sebelum seeder dijalankan).
     */
    public static function tahunAktif(): int
    {
        return static::aktifSekarang()?->tahun
            ?? (int) config('pmb.tahun_penerimaan', date('Y'));
    }

    /**
     * Jadikan satu tahun ajaran sebagai satu-satunya tahun aktif.
     * Data pendaftaran lama tidak disentuh sama sekali.
     */
    public static function setAktif(int $tahun, ?string $keterangan = null): self
    {
        return DB::transaction(function () use ($tahun, $keterangan) {
            static::query()->where('is_active', true)->update(['is_active' => false]);

            $tahunAjaran = static::query()->firstOrCreate(
                ['tahun' => $tahun],
                ['nama' => $tahun.'/'.($tahun + 1), 'is_active' => false]
            );

            $tahunAjaran->forceFill([
                'is_active' => true,
                'nama' => $tahunAjaran->nama ?: ($tahun.'/'.($tahun + 1)),
            ]);

            if ($keterangan !== null) {
                $tahunAjaran->keterangan = $keterangan;
            }

            $tahunAjaran->save();

            return $tahunAjaran->refresh();
        });
    }
}
