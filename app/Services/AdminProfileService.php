<?php

namespace App\Services;

use App\Models\AdminUser;
use App\Models\AuditLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminProfileService
{
    /**
     * Store and optimize an uploaded admin avatar.
     *
     * @throws ValidationException
     */
    public function updateAvatar(AdminUser $admin, UploadedFile $file): string
    {
        // 1. Validate actual image integrity and mime type
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        $clientMime = $file->getMimeType();

        if (!in_array($clientMime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'avatar' => ['The uploaded file must be a valid JPG, PNG, or WebP image.'],
            ]);
        }

        // 2. Validate using getimagesize
        $imageInfo = @getimagesize($file->getRealPath());
        if (!$imageInfo) {
            throw ValidationException::withMessages([
                'avatar' => ['The uploaded file is not a valid or readable image.'],
            ]);
        }

        // 3. Remove old avatar if exists
        $this->deleteAvatar($admin);

        // 4. Generate unique filename and store securely
        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = 'avatar_' . $admin->id . '_' . Str::random(16) . '.' . strtolower($extension);
        $relativePath = 'admin_avatars/' . $filename;

        // Ensure storage directory exists
        Storage::disk('public')->makeDirectory('admin_avatars');

        // Store file
        Storage::disk('public')->putFileAs('admin_avatars', $file, $filename);

        // Update admin record
        $admin->update([
            'avatar_path' => $relativePath,
        ]);

        AuditLog::record('admin.avatar_updated', 'admin', (string) $admin->id, 'admin_user', (string) $admin->id, [
            'file_name' => $filename,
            'mime' => $clientMime,
            'size' => $file->getSize(),
        ]);

        return $admin->avatar_url ?? asset('storage/' . $relativePath);
    }

    /**
     * Remove the current avatar for an admin.
     */
    public function deleteAvatar(AdminUser $admin): bool
    {
        if ($admin->avatar_path) {
            if (Storage::disk('public')->exists($admin->avatar_path)) {
                Storage::disk('public')->delete($admin->avatar_path);
            }

            $admin->update(['avatar_path' => null]);

            AuditLog::record('admin.avatar_removed', 'admin', (string) $admin->id, 'admin_user', (string) $admin->id);

            return true;
        }

        return false;
    }

    /**
     * Get active session records for the given administrator.
     * Never exposes raw session IDs, password hashes, or sensitive tokens.
     */
    public function getActiveSessions(AdminUser $admin, string $currentSessionId): array
    {
        $sessions = [];

        if (Schema::hasTable('sessions')) {
            // Find sessions where user_id matches admin id
            $rawSessions = DB::table('sessions')
                ->where('user_id', (string) $admin->id)
                ->orderBy('last_activity', 'desc')
                ->get();

            // If none found by user_id, check if payload contains admin login identifier
            if ($rawSessions->isEmpty()) {
                $rawSessions = DB::table('sessions')
                    ->where('last_activity', '>=', now()->subDays(7)->getTimestamp())
                    ->orderBy('last_activity', 'desc')
                    ->limit(20)
                    ->get()
                    ->filter(function ($s) use ($admin) {
                        try {
                            $payload = unserialize(base64_decode($s->payload));
                            foreach ($payload as $key => $val) {
                                if (str_starts_with($key, 'login_admin_') && (int) $val === $admin->id) {
                                    return true;
                                }
                            }
                        } catch (\Throwable) {
                            return false;
                        }
                        return false;
                    });
            }

            foreach ($rawSessions as $session) {
                $isCurrent = ($session->id === $currentSessionId);
                $agent = $this->parseUserAgent($session->user_agent ?? '');

                $sessions[] = [
                    'session_hash' => hash('sha256', $session->id), // Obfuscated identifier for revocation
                    'is_current' => $isCurrent,
                    'ip_address' => $this->maskIp($session->ip_address ?? '127.0.0.1'),
                    'browser' => $agent['browser'],
                    'platform' => $agent['platform'],
                    'device_type' => $agent['device_type'],
                    'last_activity' => Carbon::createFromTimestamp($session->last_activity)->diffForHumans(),
                    'last_activity_exact' => Carbon::createFromTimestamp($session->last_activity)->toFormattedDateString() . ' ' . Carbon::createFromTimestamp($session->last_activity)->toTimeString(),
                ];
            }
        }

        // If no sessions table or empty (e.g. testing array session), provide current session representation
        if (empty($sessions)) {
            $agent = $this->parseUserAgent(request()->userAgent() ?? 'Current Browser');
            $sessions[] = [
                'session_hash' => hash('sha256', $currentSessionId),
                'is_current' => true,
                'ip_address' => $this->maskIp(request()->ip() ?? '127.0.0.1'),
                'browser' => $agent['browser'],
                'platform' => $agent['platform'],
                'device_type' => $agent['device_type'],
                'last_activity' => 'Just now',
                'last_activity_exact' => now()->toFormattedDateString() . ' ' . now()->toTimeString(),
            ];
        }

        return $sessions;
    }

    /**
     * Revoke a specific session by obfuscated session hash.
     */
    public function revokeSession(AdminUser $admin, string $sessionHash, string $currentSessionId): bool
    {
        if (hash('sha256', $currentSessionId) === $sessionHash) {
            throw ValidationException::withMessages([
                'session' => ['You cannot revoke your active current session from this button. Use Sign Out instead.'],
            ]);
        }

        if (Schema::hasTable('sessions')) {
            $sessions = DB::table('sessions')
                ->where('user_id', (string) $admin->id)
                ->get();

            foreach ($sessions as $session) {
                if (hash('sha256', $session->id) === $sessionHash) {
                    DB::table('sessions')->where('id', $session->id)->delete();

                    AuditLog::record('admin.session_revoked', 'admin', (string) $admin->id, 'session', null, [
                        'revoked_session_ip' => $session->ip_address,
                    ]);

                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Revoke all other sessions for this administrator.
     */
    public function revokeOtherSessions(AdminUser $admin, string $currentSessionId): int
    {
        $deleted = 0;

        if (Schema::hasTable('sessions')) {
            $deleted = DB::table('sessions')
                ->where('user_id', (string) $admin->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();

            AuditLog::record('admin.other_sessions_revoked', 'admin', (string) $admin->id, 'session', null, [
                'count' => $deleted,
            ]);
        }

        return $deleted;
    }

    /**
     * Get recent security audit events for this admin.
     */
    public function getRecentSecurityEvents(AdminUser $admin, int $limit = 10): array
    {
        return AuditLog::where(function ($q) use ($admin) {
            $q->where(function ($sq) use ($admin) {
                $sq->where('actor_type', 'admin')
                   ->where('actor_id', (string) $admin->id);
            })->orWhere(function ($sq) use ($admin) {
                $sq->where('target_type', 'admin_user')
                   ->where('target_id', (string) $admin->id);
            });
        })
        ->orderBy('created_at', 'desc')
        ->limit($limit)
        ->get()
        ->map(function ($log) {
            return [
                'action' => $this->formatActionLabel($log->action),
                'raw_action' => $log->action,
                'ip_address' => $this->maskIp($log->ip_address ?? '127.0.0.1'),
                'time_ago' => $log->created_at->diffForHumans(),
                'exact_time' => $log->created_at->toFormattedDateString() . ' ' . $log->created_at->toTimeString(),
                'severity' => $this->determineSeverity($log->action),
            ];
        })
        ->toArray();
    }

    /**
     * Format action names into friendly labels.
     */
    protected function formatActionLabel(string $action): string
    {
        return match ($action) {
            'admin.login' => 'Admin Sign In Successful',
            'admin.login_failed' => 'Failed Sign In Attempt',
            'admin.logout' => 'Admin Signed Out',
            'admin.password_change' => 'Password Changed by Admin',
            'admin.password_reset' => 'Password Reset via Email OTP',
            'admin.profile_updated' => 'Profile Details Updated',
            'admin.avatar_updated' => 'Profile Photo Uploaded',
            'admin.avatar_removed' => 'Profile Photo Removed',
            'admin.email_changed' => 'Admin Email Address Changed',
            'admin.session_revoked' => 'Device Session Revoked',
            'admin.other_sessions_revoked' => 'All Other Sessions Revoked',
            default => str_replace(['admin.', '_'], ['', ' '], $action),
        };
    }

    /**
     * Determine severity level for badge display.
     */
    protected function determineSeverity(string $action): string
    {
        if (str_contains($action, 'failed') || str_contains($action, 'locked') || str_contains($action, 'revoked')) {
            return 'danger';
        }
        if (str_contains($action, 'password') || str_contains($action, 'email_change')) {
            return 'warning';
        }
        return 'info';
    }

    /**
     * Mask IPv4 or IPv6 address for privacy preservation.
     */
    protected function maskIp(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            return $parts[0] . '.' . $parts[1] . '.***.***';
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $parts = explode(':', $ip);
            return $parts[0] . ':' . ($parts[1] ?? '0000') . ':****:****';
        }

        return '***.***.***.***';
    }

    /**
     * Parse browser and platform from User-Agent string.
     */
    protected function parseUserAgent(string $userAgent): array
    {
        $platform = 'Unknown OS';
        $browser = 'Unknown Browser';
        $deviceType = 'Desktop';

        // Detect Platform
        if (preg_match('/windows|win32/i', $userAgent)) {
            $platform = 'Windows';
        } elseif (preg_match('/macintosh|mac os x/i', $userAgent)) {
            $platform = 'macOS';
        } elseif (preg_match('/android/i', $userAgent)) {
            $platform = 'Android';
            $deviceType = 'Mobile';
        } elseif (preg_match('/iphone|ipad|ipod/i', $userAgent)) {
            $platform = 'iOS';
            $deviceType = 'Mobile';
        } elseif (preg_match('/linux/i', $userAgent)) {
            $platform = 'Linux';
        }

        // Detect Browser
        if (preg_match('/edg/i', $userAgent)) {
            $browser = 'Microsoft Edge';
        } elseif (preg_match('/chrome|crios/i', $userAgent)) {
            $browser = 'Google Chrome';
        } elseif (preg_match('/firefox|fxios/i', $userAgent)) {
            $browser = 'Mozilla Firefox';
        } elseif (preg_match('/safari/i', $userAgent) && !preg_match('/chrome/i', $userAgent)) {
            $browser = 'Apple Safari';
        } elseif (preg_match('/opera|opr/i', $userAgent)) {
            $browser = 'Opera';
        }

        return [
            'platform' => $platform,
            'browser' => $browser,
            'device_type' => $deviceType,
        ];
    }
}
