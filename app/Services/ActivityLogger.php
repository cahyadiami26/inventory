<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

/**
 * Pencatat aktivitas pengguna (audit trail ringan).
 */
final class ActivityLogger
{
    public static function log(string $action, string $description = ''): void
    {
        try {
            Database::insert('activity_logs', [
                'user_id'     => Auth::id(),
                'action'      => $action,
                'description' => mb_substr($description, 0, 255),
                'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\Throwable) {
            // Jangan sampai audit log menggagalkan proses bisnis.
        }
    }
}
