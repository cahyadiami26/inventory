<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class CashTransaction
{
    /** Kategori transaksi otomatis (dari pembayaran & komisi). */
    public const AUTO_CATEGORIES = ['penjualan', 'pembelian', 'komisi'];

    /** Kategori transaksi manual yang dapat dipilih pengguna. */
    public const MANUAL_CATEGORIES = ['operasional', 'gaji', 'transport', 'modal', 'lainnya'];

    public static function categories(): array
    {
        return [
            'penjualan'   => 'Penjualan',
            'pembelian'   => 'Pembelian',
            'komisi'      => 'Komisi Sales',
            'operasional' => 'Operasional',
            'gaji'        => 'Gaji',
            'transport'   => 'Transport',
            'modal'       => 'Modal',
            'lainnya'     => 'Lainnya',
        ];
    }

    public static function categoryLabel(?string $category): string
    {
        $map = self::categories();
        return $map[$category ?? ''] ?? ucfirst((string) $category);
    }

    public static function categoryTone(?string $category): string
    {
        return match ($category) {
            'penjualan'   => 'success',
            'pembelian'   => 'primary',
            'komisi'      => 'warning',
            'modal'       => 'warning',
            default       => 'neutral',
        };
    }

    /**
     * Bangun WHERE untuk filter.
     * @return array{0:string,1:array<int,mixed>}
     */
    private static function buildWhere(array $filters): array
    {
        $conds = [];
        $params = [];
        if (!empty($filters['search'])) {
            $like = '%' . $filters['search'] . '%';
            $conds[] = '(c.description LIKE ? OR c.category LIKE ? OR c.reference_type LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if (in_array($filters['type'] ?? '', ['in', 'out'], true)) {
            $conds[] = 'c.type = ?';
            $params[] = $filters['type'];
        }
        if (($filters['category'] ?? '') !== '' && array_key_exists($filters['category'], self::categories())) {
            $conds[] = 'c.category = ?';
            $params[] = $filters['category'];
        }
        if (($filters['source'] ?? '') === 'manual') {
            $conds[] = "c.reference_type = 'manual'";
        } elseif (($filters['source'] ?? '') === 'auto') {
            $conds[] = "c.reference_type <> 'manual'";
        }
        if (!empty($filters['date_from'])) {
            $conds[] = 'c.trx_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conds[] = 'c.trx_date <= ?';
            $params[] = $filters['date_to'];
        }
        return [$conds ? 'WHERE ' . implode(' AND ', $conds) : '', $params];
    }

    /**
     * Ambil seluruh baris sesuai filter dalam urutan kronologis + hitung saldo berjalan
     * (dipakai untuk laporan kas & pagination yang konsisten).
     *
     * @return array{rows:array<int,array>,opening:float,total_in:float,total_out:float,closing:float,total:int}
     */
    public static function ledger(array $filters): array
    {
        // Saldo kas sebelum rentang tanggal (bila filter tanggal awal dipakai).
        $opening = 0.0;
        if (!empty($filters['date_from'])) {
            $opening = (float) Database::fetchValue(
                "SELECT COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE -amount END), 0)
                 FROM cash_transactions WHERE trx_date < ?",
                [$filters['date_from']],
                0
            );
        }

        [$where, $params] = self::buildWhere($filters);
        $rows = Database::fetchAll(
            "SELECT c.*, u.name AS creator_name,
                    CASE c.reference_type
                        WHEN 'payment' THEN (SELECT p.payment_no FROM payments p WHERE p.id = c.reference_id)
                        ELSE NULL
                    END AS payment_no
             FROM cash_transactions c
             LEFT JOIN users u ON u.id = c.created_by
             $where
             ORDER BY c.trx_date ASC, c.id ASC",
            $params
        );

        $balance = $opening;
        $totalIn = 0.0;
        $totalOut = 0.0;
        foreach ($rows as &$row) {
            $amount = (float) $row['amount'];
            $row['running_before'] = $balance;
            if ($row['type'] === 'in') {
                $balance += $amount;
                $totalIn += $amount;
            } else {
                $balance -= $amount;
                $totalOut += $amount;
            }
            $row['running_after'] = $balance;
            $row['is_manual'] = $row['reference_type'] === 'manual';
        }
        unset($row);

        return [
            'rows' => $rows,
            'opening' => $opening,
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'closing' => $balance,
            'total' => count($rows),
        ];
    }

    /**
     * Ringkasan global (tanpa filter) untuk kartu di halaman kas.
     * @return array{total_in:float,total_out:float,balance:float,manual_count:int,auto_count:int}
     */
    public static function overallSummary(): array
    {
        $row = Database::fetch(
            "SELECT
                COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) AS total_in,
                COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) AS total_out,
                COALESCE(SUM(CASE WHEN reference_type = 'manual' THEN 1 ELSE 0 END), 0) AS manual_count,
                COALESCE(SUM(CASE WHEN reference_type <> 'manual' THEN 1 ELSE 0 END), 0) AS auto_count
             FROM cash_transactions"
        ) ?? [];
        $in = (float) ($row['total_in'] ?? 0);
        $out = (float) ($row['total_out'] ?? 0);
        return [
            'total_in' => $in,
            'total_out' => $out,
            'balance' => $in - $out,
            'manual_count' => (int) ($row['manual_count'] ?? 0),
            'auto_count' => (int) ($row['auto_count'] ?? 0),
        ];
    }

    /**
     * Catat transaksi kas manual (operasional, gaji, transport, modal, lainnya).
     * @return int id transaksi
     */
    public static function createManual(array $data, ?int $userId): int
    {
        $type = in_array($data['type'] ?? '', ['in', 'out'], true) ? $data['type'] : 'out';
        $category = in_array($data['category'] ?? '', self::MANUAL_CATEGORIES, true) ? $data['category'] : 'lainnya';
        return Database::insert('cash_transactions', [
            'trx_date'       => $data['trx_date'],
            'type'           => $type,
            'category'       => $category,
            'reference_type' => 'manual',
            'reference_id'   => null,
            'amount'         => (float) $data['amount'],
            'description'    => $data['description'] !== '' ? mb_substr($data['description'], 0, 255) : null,
            'created_by'     => $userId,
        ]);
    }

    /** Hapus transaksi kas manual (transaksi otomatis dari pembayaran tidak boleh dihapus). */
    public static function deleteManual(int $id): bool
    {
        $row = Database::fetch('SELECT id, reference_type FROM cash_transactions WHERE id = ?', [$id]);
        if ($row === null || $row['reference_type'] !== 'manual') {
            return false;
        }
        Database::execute('DELETE FROM cash_transactions WHERE id = ?', [$id]);
        return true;
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            "SELECT c.*, u.name AS creator_name,
                    CASE c.reference_type
                        WHEN 'payment' THEN (SELECT p.payment_no FROM payments p WHERE p.id = c.reference_id)
                        ELSE NULL
                    END AS payment_no
             FROM cash_transactions c
             LEFT JOIN users u ON u.id = c.created_by
             WHERE c.id = ?",
            [$id]
        );
    }
}
