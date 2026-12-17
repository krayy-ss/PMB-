<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    protected $fillable = [
        'user_id',
        'judul',
        'pesan',
        'tautan',
        'status_dibaca',
    ];

    protected $casts = [
        'status_dibaca' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function send(int $userId, string $judul, string $pesan, ?string $tautan = null): self
    {
        return self::create([
            'user_id' => $userId,
            'judul' => $judul,
            'pesan' => $pesan,
            'tautan' => $tautan,
            'status_dibaca' => false,
        ]);
    }

    /**
     * Kirim pemberitahuan ke seluruh admin aktif.
     *
     * Dipakai untuk kejadian yang perlu dipantau panitia, misalnya kegagalan
     * pengiriman OTP atau adanya pendaftar baru.
     *
     * @return int jumlah admin yang menerima notifikasi
     */
    public static function sendToAdmins(string $judul, string $pesan, ?string $tautan = null): int
    {
        $adminIds = User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->pluck('id');

        foreach ($adminIds as $adminId) {
            self::send((int) $adminId, $judul, $pesan, $tautan);
        }

        return $adminIds->count();
    }
}
