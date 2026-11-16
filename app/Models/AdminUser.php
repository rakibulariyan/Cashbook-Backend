<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class AdminUser extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'display_name',
        'email',
        'phone',
        'job_title',
        'department',
        'bio',
        'avatar_path',
        'pending_email',
        'password',
        'role',
        'is_active',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Get the public URL for the admin avatar if uploaded.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if ($this->avatar_path && file_exists(public_path('storage/' . $this->avatar_path))) {
            return asset('storage/' . $this->avatar_path);
        }

        if ($this->avatar_path && file_exists(storage_path('app/public/' . $this->avatar_path))) {
            return asset('storage/' . $this->avatar_path);
        }

        return null;
    }

    /**
     * Compute 2-character initials for fallback avatar badge.
     */
    public function getInitialsAttribute(): string
    {
        $source = trim($this->display_name ?: $this->name);
        $words = preg_split('/\s+/', $source);
        $initials = '';

        foreach ($words as $word) {
            if (!empty($word)) {
                $initials .= mb_strtoupper(mb_substr($word, 0, 1));
            }
            if (mb_strlen($initials) >= 2) {
                break;
            }
        }

        if (empty($initials)) {
            $initials = 'AD';
        }

        return $initials;
    }

    /**
     * Preferred display name with fallback to full name.
     */
    public function getEffectiveNameAttribute(): string
    {
        return $this->display_name ?: $this->name;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin'], true);
    }

    public function isSupportStaff(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'support_staff'], true);
    }
}
