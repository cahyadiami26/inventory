<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Generator nomor dokumen berurutan per periode bulanan.
 * Contoh: PO-202612-001, PB-202612-001, INV-202612-001, SJ-202612-001, PAY-202612-001, ADJ-202612-001, KOM-202612-001.
 */
final class NumberSequence
{
    /**
     * Mengambil nomor berikutnya. Harus dipanggil di dalam transaksi agar aman dari race.
     * Baris sequence dikunci (SELECT ... FOR UPDATE) supaya dua request tidak dapat nomor sama.
     */
    public static function next(string $prefix, ?string $date = null): string
    {
        $period = date('Ym', strtotime($date ?? 'now'));
        $pdo = Database::pdo();

        $stmt = $pdo->prepare('SELECT id, last_number FROM number_sequences WHERE prefix = ? AND period = ? FOR UPDATE');
        $stmt->execute([$prefix, $period]);
        $row = $stmt->fetch();

        if ($row === false) {
            $insert = $pdo->prepare('INSERT INTO number_sequences (prefix, period, last_number) VALUES (?, ?, 1)');
            $insert->execute([$prefix, $period]);
            $number = 1;
        } else {
            $number = (int) $row['last_number'] + 1;
            $update = $pdo->prepare('UPDATE number_sequences SET last_number = ? WHERE id = ?');
            $update->execute([$number, (int) $row['id']]);
        }

        return sprintf('%s-%s-%03d', strtoupper($prefix), $period, $number);
    }

    /** Pratinjau nomor berikutnya tanpa menaikkan sequence. */
    public static function peek(string $prefix, ?string $date = null): string
    {
        $period = date('Ym', strtotime($date ?? 'now'));
        $last = (int) Database::fetchValue(
            'SELECT last_number FROM number_sequences WHERE prefix = ? AND period = ?',
            [$prefix, $period],
            0
        );
        return sprintf('%s-%s-%03d', strtoupper($prefix), $period, $last + 1);
    }
}
