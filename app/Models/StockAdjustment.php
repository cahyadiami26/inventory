<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\NumberSequence;
use App\Services\StockService;

final class StockAdjustment
{
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT sa.*, pr.sku, pr.name AS product_name, un.symbol AS unit_symbol,
                    pr.current_stock, u.name AS creator_name
             FROM stock_adjustments sa
             JOIN products pr ON pr.id = sa.product_id
             LEFT JOIN units un ON un.id = pr.unit_id
             LEFT JOIN users u ON u.id = sa.created_by
             WHERE sa.id = ?',
            [$id]
        );
    }

    /**
     * @return array{rows:array<int,array>,total:int}
     */
    public static function paginate(string $search, int $productId, string $type, int $page, int $perPage): array
    {
        $conds = [];
        $params = [];
        if ($search !== '') {
            $conds[] = '(sa.adjustment_no LIKE ? OR pr.sku LIKE ? OR pr.name LIKE ? OR sa.reason LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if ($productId > 0) {
            $conds[] = 'sa.product_id = ?';
            $params[] = $productId;
        }
        if (in_array($type, ['in', 'out'], true)) {
            $conds[] = 'sa.type = ?';
            $params[] = $type;
        }
        $where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';
        $base = "FROM stock_adjustments sa
                 JOIN products pr ON pr.id = sa.product_id
                 LEFT JOIN units un ON un.id = pr.unit_id
                 LEFT JOIN users u ON u.id = sa.created_by
                 $where";
        $total = (int) Database::fetchValue("SELECT COUNT(*) $base", $params, 0);
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::fetchAll(
            "SELECT sa.*, pr.sku, pr.name AS product_name, un.symbol AS unit_symbol,
                    u.name AS creator_name,
                    (SELECT sm.stock_before FROM stock_movements sm
                      WHERE sm.reference_type = 'adjustment' AND sm.reference_id = sa.id LIMIT 1) AS stock_before,
                    (SELECT sm.stock_after FROM stock_movements sm
                      WHERE sm.reference_type = 'adjustment' AND sm.reference_id = sa.id LIMIT 1) AS stock_after
             $base
             ORDER BY sa.adjustment_date DESC, sa.id DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Catat penyesuaian stok (stock opname) dalam satu transaksi:
     *   1. nomor ADJ-YYYYMM-XXX
     *   2. insert stock_adjustments (qty, tipe, alasan)
     *   3. StockService::record(type in/out, reference_type 'adjustment') → kartu stok + current_stock
     *
     * @param string $type 'in' (tambah) | 'out' (kurangi)
     * @return array{adjustment_id:int,adjustment_no:string,stock_before:int,stock_after:int}
     */
    public static function create(int $productId, string $adjustmentDate, string $type, int $qty, string $reason, ?int $userId): array
    {
        if (!in_array($type, ['in', 'out'], true)) {
            throw new \InvalidArgumentException('Tipe penyesuaian harus tambah (in) atau kurang (out).');
        }
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Jumlah penyesuaian harus lebih besar dari 0.');
        }

        return Database::transaction(static function () use ($productId, $adjustmentDate, $type, $qty, $reason, $userId): array {
            $product = Database::lockRow('products', $productId);
            if ($product === null) {
                throw new \RuntimeException('Barang yang akan disesuaikan tidak ditemukan.');
            }

            $adjustmentNo = NumberSequence::next('ADJ', $adjustmentDate);
            $adjustmentId = Database::insert('stock_adjustments', [
                'adjustment_no'   => $adjustmentNo,
                'adjustment_date' => $adjustmentDate,
                'product_id'      => $productId,
                'type'            => $type,
                'qty'             => $qty,
                'reason'          => $reason !== '' ? mb_substr($reason, 0, 255) : null,
                'created_by'      => $userId,
            ]);

            $movement = StockService::record(
                $productId,
                $type,
                $qty,
                'adjustment',
                $adjustmentId,
                'Penyesuaian ' . $adjustmentNo . ($reason !== '' ? ' — ' . $reason : ''),
                $userId,
                null,
                $adjustmentDate . ' ' . date('H:i:s')
            );

            return [
                'adjustment_id' => $adjustmentId,
                'adjustment_no' => $adjustmentNo,
                'stock_before' => $movement['stock_before'],
                'stock_after' => $movement['stock_after'],
            ];
        });
    }
}
