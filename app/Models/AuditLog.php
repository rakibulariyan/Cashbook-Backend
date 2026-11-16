<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'actor_type',
        'actor_id',
        'action',
        'target_type',
        'target_id',
        'ip_address',
        'user_agent',
        'details',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Return privacy-compliant masked IP address (e.g., 192.168.***.***).
     */
    public function getMaskedIpAttribute(): string
    {
        if (empty($this->ip_address)) {
            return 'N/A';
        }

        // IPv4 masking
        if (filter_var($this->ip_address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $this->ip_address);
            if (count($parts) === 4) {
                return "{$parts[0]}.{$parts[1]}.***.***";
            }
        }

        // IPv6 masking
        if (filter_var($this->ip_address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $parts = explode(':', $this->ip_address);
            if (count($parts) >= 4) {
                return "{$parts[0]}:{$parts[1]}:****:****";
            }
        }

        return substr($this->ip_address, 0, 4) . '***';
    }

    /**
     * Compute visual severity class based on action type.
     */
    public function getSeverityAttribute(): string
    {
        $action = strtolower($this->action);

        if (str_contains($action, 'failed') || str_contains($action, 'lock') || str_contains($action, 'danger') || str_contains($action, 'error')) {
            return 'danger';
        }

        if (str_contains($action, 'suspend') || str_contains($action, 'warning') || str_contains($action, 'attempt')) {
            return 'warning';
        }

        if (str_contains($action, 'login') || str_contains($action, 'auth') || str_contains($action, 'verified') || str_contains($action, 'create')) {
            return 'success';
        }

        return 'info';
    }

    public static function record(
        string $action,
        string $actorType = 'system',
        ?string $actorId = null,
        ?string $targetType = null,
        ?string $targetId = null,
        ?array $details = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): self {
        return self::create([
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'ip_address' => $ipAddress ?? request()?->ip(),
            'user_agent' => $userAgent ?? request()?->userAgent(),
            'details' => $details,
            'created_at' => now(),
        ]);
    }
}
