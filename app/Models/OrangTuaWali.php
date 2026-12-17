<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrangTuaWali extends Model
{
    use HasFactory;

    protected $table = 'orang_tua_walis';

    protected $fillable = [
        'calon_murid_id',
        // Ayah
        'nama_ayah',
        'pekerjaan_ayah',
        'penghasilan_ayah',
        'status_ayah',
        'tempat_lahir_ayah',
        'tanggal_lahir_ayah',
        'no_hp_ayah',
        // Ibu
        'nama_ibu',
        'pekerjaan_ibu',
        'penghasilan_ibu',
        'status_ibu',
        'tempat_lahir_ibu',
        'tanggal_lahir_ibu',
        'no_hp_ibu',
        // Wali
        'nama_wali',
        'pekerjaan_wali',
        'penghasilan_wali',
        'status_wali',
        'tempat_lahir_wali',
        'tanggal_lahir_wali',
        'no_hp_wali',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir_ayah' => 'date',
            'tanggal_lahir_ibu' => 'date',
            'tanggal_lahir_wali' => 'date',
        ];
    }

    public function calonMurid(): BelongsTo
    {
        return $this->belongsTo(CalonMurid::class);
    }

    /**
     * Cek apakah data orang tua / wali sudah lengkap
     * Wali opsional jika calon murid tinggal bersama orang tua
     * Jika ayah/ibu berstatus Meninggal, cukup nama yang terisi
     */
    public function isDataLengkap(): bool
    {
        $statusMeninggal = ['Meninggal', 'Meninggal Dunia'];

        $ayahLengkap = ! empty($this->nama_ayah) && (
            in_array($this->status_ayah, $statusMeninggal, true)
            || (! empty($this->pekerjaan_ayah) && ! empty($this->no_hp_ayah))
        );

        $ibuLengkap = ! empty($this->nama_ibu) && (
            in_array($this->status_ibu, $statusMeninggal, true)
            || (! empty($this->pekerjaan_ibu) && ! empty($this->no_hp_ibu))
        );

        $waliLengkap = ! empty($this->nama_wali) && ! empty($this->no_hp_wali);

        return ($ayahLengkap && $ibuLengkap) || $waliLengkap;
    }
}
