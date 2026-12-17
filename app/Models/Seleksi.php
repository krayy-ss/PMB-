<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Seleksi extends Model
{
    use HasFactory;

    protected $table = 'seleksis';

    protected $fillable = [
        'pendaftaran_id',
        'jadwal_seleksi',
        'lokasi_ruang',
        'nilai',
        'catatan_seleksi',
        'status_kelulusan',
    ];

    protected $casts = [
        'jadwal_seleksi' => 'datetime',
        'nilai' => 'decimal:2',
    ];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function getStatusKelulusanBadgeClass(): string
    {
        return match ($this->status_kelulusan) {
            'Belum Seleksi' => 'bg-secondary',
            'Dalam Proses Seleksi' => 'bg-info text-dark',
            'Diterima' => 'bg-success',
            'Ditolak' => 'bg-danger',
            default => 'bg-secondary',
        };
    }
}
