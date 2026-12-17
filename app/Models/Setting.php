<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Setting
{
    /** @return array<string,string> */
    public static function all(): array
    {
        $out = [];
        foreach (Database::fetchAll('SELECT setting_key, setting_value FROM settings') as $row) {
            $out[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
        return $out;
    }

    public static function get(string $key, string $default = ''): string
    {
        $v = Database::fetchValue('SELECT setting_value FROM settings WHERE setting_key = ?', [$key]);
        return $v === null ? $default : (string) $v;
    }

    /** Simpan banyak key sekaligus (upsert). */
    public static function putMany(array $values): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($values as $key => $value) {
            $stmt->execute([$key, (string) $value]);
        }
    }
}
