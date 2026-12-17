<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenHistory extends Model
{
    use HasFactory;

    protected $table = 'dokumen_histories';

    protected $fillable = [
        'dokumen_persyaratan_id',
        'jenis_dokumen',
        'nama_file',
        'path_file',
        'status_dokumen',
        'catatan',
        'aksi',
        'changed_by',
    ];

    public function dokumenPersyaratan(): BelongsTo
    {
        return $this->belongsTo(DokumenPersyaratan::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public static function catat(
        DokumenPersyaratan $dokumen,
        string $aksi,
        ?string $catatan = null,
        ?int $changedBy = null
    ): self {
        return self::create([
            'dokumen_persyaratan_id' => $dokumen->id,
            'jenis_dokumen' => $dokumen->jenis_dokumen,
            'nama_file' => $dokumen->nama_file,
            'path_file' => $dokumen->path_file,
            'status_dokumen' => $dokumen->status_dokumen,
            'catatan' => $catatan,
            'aksi' => $aksi,
            'changed_by' => $changedBy,
        ]);
    }
}
