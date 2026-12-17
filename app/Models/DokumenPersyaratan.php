<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DokumenPersyaratan extends Model
{
    use HasFactory;

    protected $table = 'dokumen_persyaratans';

    protected $fillable = [
        'pendaftaran_id',
        'jenis_dokumen',
        'jenis_ijazah_skl',
        'nama_file',
        'path_file',
        'tanggal_upload',
        'status_dokumen',
        'is_reupload_allowed',
        'alasan_penolakan',
        'catatan_admin',
    ];

    protected $casts = [
        'tanggal_upload' => 'datetime',
        'is_reupload_allowed' => 'boolean',
    ];

    public const JENIS_IJAZAH_SKL = [
        'Ijazah' => 'Ijazah',
        'SKL' => 'Surat Keterangan Lulus (SKL)',
    ];

    /**
     * Label tampilan dokumen. Data lama berlabel "Transkrip Nilai" tetap
     * ditampilkan sebagai "Nilai Rapor Terakhir".
     */
    public function getLabelTampilan(): string
    {
        $label = $this->jenis_dokumen === 'Transkrip Nilai'
            ? 'Nilai Rapor Terakhir'
            : (string) $this->jenis_dokumen;

        if ($this->jenis_dokumen === 'Ijazah/SKL' && ! empty($this->jenis_ijazah_skl)) {
            $label .= ' ('.$this->jenis_ijazah_skl.')';
        }

        return $label;
    }

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(DokumenHistory::class)->latest();
    }

    /**
     * URL preview dokumen. Dokumen disimpan pada disk privat dan hanya
     * dapat diakses melalui route terproteksi.
     */
    public function getFileUrl(): string
    {
        return route('dokumen.lihat', $this->getKey());
    }

    public function getDownloadUrl(): string
    {
        return route('dokumen.unduh', $this->getKey());
    }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status_dokumen) {
            'Belum Upload' => 'bg-secondary',
            'Menunggu Verifikasi' => 'bg-warning text-dark',
            'Disetujui' => 'bg-success',
            'Ditolak' => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    /**
     * Dokumen terkunci setelah diunggah. Siswa hanya dapat mengunggah ulang
     * jika admin telah membuka akses untuk dokumen tersebut.
     */
    public function isLocked(): bool
    {
        return ! $this->is_reupload_allowed;
    }

    public function getLockBadgeClass(): string
    {
        return $this->isLocked()
            ? 'bg-secondary-subtle text-secondary border border-secondary-subtle'
            : 'bg-warning-subtle text-warning border border-warning-subtle';
    }

    public function getLockLabel(): string
    {
        return $this->isLocked() ? 'Terkunci' : 'Akses Unggah Ulang Dibuka';
    }
}
