<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'is_super_admin',
        'is_active',
        'avatar',
        'password',
        'failed_login_attempts',
        'locked_until',
        'verification_code',
        'verification_code_expires_at',
        'verification_sent_at',
        'verification_attempts',
        'reset_code',
        'reset_code_expires_at',
        'reset_sent_at',
        'reset_attempts',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'verification_code',
        'reset_code',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'is_active' => 'boolean',
            'failed_login_attempts' => 'integer',
            'verification_attempts' => 'integer',
            'locked_until' => 'datetime',
            'verification_code_expires_at' => 'datetime',
            'verification_sent_at' => 'datetime',
            'reset_code_expires_at' => 'datetime',
            'reset_sent_at' => 'datetime',
            'reset_attempts' => 'integer',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'admin' && $this->is_super_admin;
    }

    public function isCalonMurid(): bool
    {
        return $this->role === 'calon_murid';
    }

    public function isKepalaSekolah(): bool
    {
        return $this->role === 'kepala_sekolah';
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function calonMurid(): HasOne
    {
        return $this->hasOne(CalonMurid::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function unreadNotificationsCount(): int
    {
        return $this->notifications()->where('status_dibaca', false)->count();
    }
}
