<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OtpChallenge extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'destination',
        'channel',
        'purpose',
        'hashed_otp',
        'attempts',
        'max_attempts',
        'resend_after',
        'expires_at',
        'verified_at',
        'consumed_at',
        'ip_address',
        'user_agent',
        'metadata',
    ];

    protected $hidden = [
        'hashed_otp',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'max_attempts' => 'integer',
            'resend_after' => 'datetime',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'consumed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }

    public function isLocked(): bool
    {
        return $this->attempts >= $this->max_attempts;
    }

    public function canResend(): bool
    {
        return now()->isAfter($this->resend_after);
    }

    public function markAsConsumed(): void
    {
        $this->update(['consumed_at' => now()]);
    }
}
