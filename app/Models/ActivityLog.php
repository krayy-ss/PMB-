<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use HasFactory;

    protected $table = 'activity_logs';

    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'old_values',
        'new_values',
        'ip_address',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Catat tindakan penting beserta pengguna, waktu, dan perubahan data.
     */
    public static function rekam(
        string $action,
        string $description,
        ?Model $subject = null,
        array $oldValues = [],
        array $newValues = []
    ): self {
        return self::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }

    public function getActionLabelAttribute(): string
    {
        return match ($this->action) {
            'dokumen.disetujui' => 'Dokumen disetujui',
            'dokumen.ditolak' => 'Dokumen ditolak',
            'dokumen.buka_unggah_ulang' => 'Akses unggah ulang dibuka',
            'pendaftaran.status_diubah' => 'Status pendaftaran diubah',
            'pendaftaran.lanjut_seleksi' => 'Dilanjutkan ke seleksi',
            'seleksi.nilai_diubah' => 'Nilai seleksi diubah',
            'seleksi.hasil_ditetapkan' => 'Hasil seleksi ditetapkan',
            'otp.dikirim' => 'OTP verifikasi dikirim',
            'otp.gagal_dikirim' => 'OTP verifikasi gagal dikirim',
            'otp.verifikasi_gagal' => 'Percobaan verifikasi OTP gagal',
            'password_reset.otp_dikirim' => 'OTP reset kata sandi dikirim',
            'password_reset.otp_gagal_dikirim' => 'OTP reset kata sandi gagal dikirim',
            'password.direset' => 'Kata sandi direset',
            'email.terverifikasi' => 'Email terverifikasi',
            default => $this->action,
        };
    }
}
