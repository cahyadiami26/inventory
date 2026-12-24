<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class StockMovement
{
    /** SQL ekspresi nomor dokumen referensi untuk sebuah mutasi. */
    private const DOC_NO_SQL = "CASE sm.reference_type
            WHEN 'goods_receipt' THEN (SELECT gr.receipt_no FROM goods_receipts gr WHERE gr.id = sm.reference_id)
            WHEN 'delivery_order' THEN (SELECT d.do_no FROM delivery_orders d WHERE d.id = sm.reference_id)
            WHEN 'adjustment' THEN (SELECT sa.adjustment_no FROM stock_adjustments sa WHERE sa.id = sm.reference_id)
            ELSE NULL
        END";

    private const REF_NO_SQL = "CASE sm.reference_type
            WHEN 'goods_receipt' THEN (SELECT pu.purchase_no FROM goods_receipts gr JOIN purchases pu ON pu.id = gr.purchase_id WHERE gr.id = sm.reference_id)
            WHEN 'delivery_order' THEN (SELECT s.invoice_no FROM delivery_orders d JOIN sales s ON s.id = d.sale_id WHERE d.id = sm.reference_id)
            ELSE NULL
        END";

    public static function typeLabel(?string $type): string
    {
        return match ($type) {
            'in'         => 'Masuk',
            'out'        => 'Keluar',
            'adjustment' => 'Penyesuaian',
            default      => (string) $type,
        };
    }

    public static function referenceLabel(?string $referenceType): string
    {
        return match ($referenceType) {
            'goods_receipt'  => 'Penerimaan Barang',
            'delivery_order' => 'Surat Jalan',
            'purchase_return' => 'Retur ke Supplier',
            'sale_return'    => 'Retur dari Pembeli',
            'adjustment'     => 'Stock Opname',
            'opening'        => 'Stok Awal',
            'sale'           => 'Penjualan',
            default          => (string) $referenceType,
        };
    }

    public static function referenceTone(?string $referenceType): string
    {
        return match ($referenceType) {
            'goods_receipt'  => 'primary',
            'delivery_order' => 'warning',
            'purchase_return' => 'danger',
            'sale_return'    => 'secondary',
            'adjustment'     => 'danger',
            default          => 'neutral',
        };
    }

    /**
     * Bangun klausa WHERE dari filter.
     * @return array{0:string,1:array<int,mixed>}
     */
    private static function buildWhere(array $filters): array
    {
        $conds = [];
        $params = [];
        if (!empty($filters['product_id'])) {
            $conds[] = 'sm.product_id = ?';
            $params[] = (int) $filters['product_id'];
        }
        if (in_array($filters['type'] ?? '', ['in', 'out', 'adjustment'], true)) {
            $conds[] = 'sm.type = ?';
            $params[] = $filters['type'];
        }
        if (in_array($filters['reference_type'] ?? '', ['goods_receipt', 'delivery_order', 'adjustment', 'opening', 'sale', 'purchase_return', 'sale_return'], true)) {
            $conds[] = 'sm.reference_type = ?';
            $params[] = $filters['reference_type'];
        }
        if (!empty($filters['date_from'])) {
            $conds[] = 'DATE(sm.movement_date) >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conds[] = 'DATE(sm.movement_date) <= ?';
            $params[] = $filters['date_to'];
        }
        if (!empty($filters['search'])) {
            $conds[] = '(pr.sku LIKE ? OR pr.name LIKE ? OR sm.notes LIKE ?)';
            $like = '%' . $filters['search'] . '%';
            array_push($params, $like, $like, $like);
        }
        return [$conds ? 'WHERE ' . implode(' AND ', $conds) : '', $params];
    }

    /**
     * @return array{rows:array<int,array>,total:int}
     */
    public static function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = self::buildWhere($filters);
        $base = "FROM stock_movements sm
                 JOIN products pr ON pr.id = sm.product_id
                 LEFT JOIN units un ON un.id = pr.unit_id
                 LEFT JOIN users u ON u.id = sm.created_by
                 $where";
        $total = (int) Database::fetchValue("SELECT COUNT(*) $base", $params, 0);
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::fetchAll(
            "SELECT sm.*, pr.sku, pr.name AS product_name, pr.unit_id, un.symbol AS unit_symbol,
                    u.name AS creator_name,
                    " . self::DOC_NO_SQL . " AS doc_no,
                    " . self::REF_NO_SQL . " AS ref_no
             $base
             ORDER BY sm.movement_date DESC, sm.id DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Ringkasan total qty masuk / keluar sesuai filter.
     * @return array{total_in:float,total_out:float,movement_count:int,product_count:int}
     */
    public static function summary(array $filters): array
    {
        [$where, $params] = self::buildWhere($filters);
        $row = Database::fetch(
            "SELECT
                COALESCE(SUM(CASE WHEN sm.type IN ('in','adjustment') THEN sm.qty ELSE 0 END), 0) AS total_in,
                COALESCE(SUM(CASE WHEN sm.type = 'out' THEN sm.qty ELSE 0 END), 0) AS total_out,
                COUNT(*) AS movement_count,
                COUNT(DISTINCT sm.product_id) AS product_count
             FROM stock_movements sm
             JOIN products pr ON pr.id = sm.product_id
             $where",
            $params
        ) ?? [];
        return [
            'total_in' => (float) ($row['total_in'] ?? 0),
            'total_out' => (float) ($row['total_out'] ?? 0),
            'movement_count' => (int) ($row['movement_count'] ?? 0),
            'product_count' => (int) ($row['product_count'] ?? 0),
        ];
    }

    /**
     * Kartu stok satu produk, urut kronologis dengan saldo berjalan.
     * Bila $dateFrom diisi, saldo awal dihitung dari seluruh mutasi sebelum tanggal tersebut.
     *
     * @return array{rows:array<int,array>,opening:int,opening_in:int,opening_out:int,total_in:int,total_out:int,closing:int}
     */
    public static function card(int $productId, string $dateFrom = '', string $dateTo = ''): array
    {
        $opening = 0;
        $openingIn = 0;
        $openingOut = 0;
        if ($dateFrom !== '') {
            $before = Database::fetch(
                "SELECT
                    COALESCE(SUM(CASE WHEN type IN ('in','adjustment') THEN qty ELSE 0 END), 0) AS qty_in,
                    COALESCE(SUM(CASE WHEN type = 'out' THEN qty ELSE 0 END), 0) AS qty_out
                 FROM stock_movements
                 WHERE product_id = ? AND DATE(movement_date) < ?",
                [$productId, $dateFrom]
            ) ?? ['qty_in' => 0, 'qty_out' => 0];
            $openingIn = (int) $before['qty_in'];
            $openingOut = (int) $before['qty_out'];
            $opening = $openingIn - $openingOut;
        }

        $conds = ['sm.product_id = ?'];
        $params = [$productId];
        if ($dateFrom !== '') {
            $conds[] = 'DATE(sm.movement_date) >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $conds[] = 'DATE(sm.movement_date) <= ?';
            $params[] = $dateTo;
        }
        $where = 'WHERE ' . implode(' AND ', $conds);

        $rows = Database::fetchAll(
            "SELECT sm.*, u.name AS creator_name,
                    " . self::DOC_NO_SQL . " AS doc_no,
                    " . self::REF_NO_SQL . " AS ref_no
             FROM stock_movements sm
             LEFT JOIN users u ON u.id = sm.created_by
             $where
             ORDER BY sm.movement_date ASC, sm.id ASC",
            $params
        );

        // Saldo berjalan dihitung ulang dari saldo awal (lebih andal daripada memakai stock_before tersimpan).
        $balance = $opening;
        $totalIn = 0;
        $totalOut = 0;
        foreach ($rows as &$row) {
            $qty = (int) $row['qty'];
            $isIn = in_array($row['type'], ['in', 'adjustment'], true);
            $row['running_before'] = $balance;
            if ($isIn) {
                $balance += $qty;
                $totalIn += $qty;
            } else {
                $balance -= $qty;
                $totalOut += $qty;
            }
            $row['running_after'] = $balance;
        }
        unset($row);

        return [
            'rows' => $rows,
            'opening' => $opening,
            'opening_in' => $openingIn,
            'opening_out' => $openingOut,
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'closing' => $balance,
        ];
    }

    /** Mutasi terbaru untuk satu produk (ringkas, untuk panel detail barang). */
    public static function recentForProduct(int $productId, int $limit = 10): array
    {
        $limit = max(1, $limit);
        return Database::fetchAll(
            "SELECT sm.*, u.name AS creator_name,
                    " . self::DOC_NO_SQL . " AS doc_no
             FROM stock_movements sm
             LEFT JOIN users u ON u.id = sm.created_by
             WHERE sm.product_id = ?
             ORDER BY sm.movement_date DESC, sm.id DESC
             LIMIT $limit",
            [$productId]
        );
    }
}
