<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\NumberSequence;
use App\Services\PaymentService;
use App\Services\StockService;

/**
 * Retur ke supplier (RTS).
 *
 * Draft → posted (stok keluar, hutang berkurang) → void. Penyelesaian:
 * uang kembali dari supplier (kas masuk) atau kredit supplier.
 */
final class PurchaseReturn
{
    public const REASONS = [
        'damaged'    => 'Barang rusak',
        'wrong_item' => 'Salah kirim barang',
        'expired'    => 'Kadaluarsa',
        'quality'    => 'Kualitas tidak sesuai',
        'other'      => 'Lainnya',
    ];

    public static function reasonLabel(?string $reason): string
    {
        return self::REASONS[$reason] ?? (string) $reason;
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            'draft'  => 'Draft',
            'posted' => 'Diposting',
            'void'   => 'Dibatalkan',
            default  => (string) $status,
        };
    }

    public static function statusTone(?string $status): string
    {
        return match ($status) {
            'posted' => 'success',
            'void'   => 'danger',
            default  => 'neutral',
        };
    }

    public static function settlementLabel(?string $settlement): string
    {
        return match ($settlement) {
            'cash_refund'     => 'Uang kembali dari supplier (kas masuk)',
            'supplier_credit' => 'Kredit supplier',
            default           => 'Belum diselesaikan',
        };
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT r.*, p.purchase_no, p.purchase_date, p.total_amount AS purchase_total, p.paid_amount AS purchase_paid,
                    p.return_amount AS purchase_return_amount, p.payment_status, p.receipt_status,
                    s.name AS supplier_name, s.code AS supplier_code, s.phone AS supplier_phone, s.address AS supplier_address,
                    u.name AS creator_name, pu.name AS poster_name
             FROM purchase_returns r
             JOIN purchases p ON p.id = r.purchase_id
             JOIN suppliers s ON s.id = p.supplier_id
             LEFT JOIN users u ON u.id = r.created_by
             LEFT JOIN users pu ON pu.id = r.posted_by
             WHERE r.id = ?',
            [$id]
        );
    }

    /** @return array<int,array> */
    /** Riwayat retur ke supplier untuk satu PO (termasuk draft & void). */
    public static function forPurchase(int $purchaseId): array
    {
        return Database::fetchAll(
            'SELECT r.*, u.name AS creator_name
             FROM purchase_returns r
             LEFT JOIN users u ON u.id = r.created_by
             WHERE r.purchase_id = ?
             ORDER BY r.id DESC',
            [$purchaseId]
        );
    }

    public static function items(int $returnId): array
    {
        return Database::fetchAll(
            'SELECT ri.*, pr.sku, pr.name AS product_name, un.symbol AS unit_symbol
             FROM purchase_return_items ri
             JOIN products pr ON pr.id = ri.product_id
             LEFT JOIN units un ON un.id = pr.unit_id
             WHERE ri.return_id = ?
             ORDER BY ri.id',
            [$returnId]
        );
    }

    /**
     * Item PO yang masih bisa diretur: qty diterima - qty sudah diretur (posted).
     *
     * @return array<int,array>
     */
    public static function availableItems(int $purchaseId): array
    {
        return Database::fetchAll(
            "SELECT pi.*, pr.sku, pr.name AS product_name, pr.current_stock, un.symbol AS unit_symbol,
                    COALESCE((
                        SELECT SUM(ri.qty)
                        FROM purchase_return_items ri
                        JOIN purchase_returns r ON r.id = ri.return_id
                        WHERE ri.purchase_item_id = pi.id AND r.status = 'posted'
                    ), 0) AS qty_returned
             FROM purchase_items pi
             JOIN products pr ON pr.id = pi.product_id
             LEFT JOIN units un ON un.id = pr.unit_id
             WHERE pi.purchase_id = ?
             ORDER BY pi.id",
            [$purchaseId]
        );
    }

    /**
     * @return array{rows:array<int,array>,total:int}
     */
    public static function paginate(string $search, string $status, int $page, int $perPage): array
    {
        $conds = [];
        $params = [];
        if ($search !== '') {
            $conds[] = '(r.return_no LIKE ? OR p.purchase_no LIKE ? OR s.name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        if (in_array($status, ['draft', 'posted', 'void'], true)) {
            $conds[] = 'r.status = ?';
            $params[] = $status;
        }
        $where = $conds !== [] ? 'WHERE ' . implode(' AND ', $conds) : '';
        $total = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM purchase_returns r JOIN purchases p ON p.id = r.purchase_id JOIN suppliers s ON s.id = p.supplier_id $where",
            $params,
            0
        );
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::fetchAll(
            "SELECT r.*, p.purchase_no, s.name AS supplier_name
             FROM purchase_returns r
             JOIN purchases p ON p.id = r.purchase_id
             JOIN suppliers s ON s.id = p.supplier_id
             $where
             ORDER BY r.return_date DESC, r.id DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Simpan nota retur ke supplier (draft).
     *
     * @param array<int,array{purchase_item_id:int, qty:int, condition?:string}> $items
     */
    public static function create(int $purchaseId, string $returnDate, string $reason, string $notes, array $items, ?int $userId): int
    {
        return Database::transaction(static function () use ($purchaseId, $returnDate, $reason, $notes, $items, $userId): int {
            $purchase = Database::fetch('SELECT * FROM purchases WHERE id = ?', [$purchaseId]);
            if ($purchase === null) {
                throw new \RuntimeException('Purchase order tidak ditemukan.');
            }
            if ($purchase['receipt_status'] === 'pending') {
                throw new \RuntimeException('Barang belum pernah diterima untuk PO ini, retur tidak dapat dibuat.');
            }

            $available = [];
            foreach (self::availableItems($purchaseId) as $row) {
                $available[(int) $row['id']] = $row;
            }

            $lines = [];
            $total = 0.0;
            foreach ($items as $item) {
                $itemId = (int) ($item['purchase_item_id'] ?? 0);
                $qty = (int) ($item['qty'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                if (!isset($available[$itemId])) {
                    throw new \RuntimeException('Ada barang retur yang bukan bagian dari PO ini.');
                }
                $row = $available[$itemId];
                $max = max(0, (int) $row['qty_received'] - (int) $row['qty_returned']);
                if ($qty > $max) {
                    throw new \RuntimeException(sprintf(
                        'Qty retur %s melebihi sisa yang diterima (maksimal %d).',
                        $row['product_name'],
                        $max
                    ));
                }

                $gross = $qty * (float) $row['unit_price'];
                $baseNet = (float) $purchase['subtotal'];
                $globalShare = $baseNet > 0 ? (float) $purchase['discount'] * ($gross / $baseNet) : 0.0;
                $value = round($gross - $globalShare, 2);
                $condition = ($item['condition'] ?? 'good') === 'damaged' ? 'damaged' : 'good';

                $lines[] = [
                    'purchase_item_id' => $itemId,
                    'product_id'       => (int) $row['product_id'],
                    'qty'              => $qty,
                    'qty_received'     => (int) $row['qty_received'],
                    'unit_price'       => (float) $row['unit_price'],
                    'discount_share'   => round($globalShare, 2),
                    'subtotal'         => $value,
                    'condition'        => $condition,
                ];
                $total += $value;
            }

            if ($lines === []) {
                throw new \RuntimeException('Pilih minimal satu barang dengan qty lebih dari 0.');
            }
            if ($total > (float) $purchase['total_amount'] + 0.0001) {
                throw new \RuntimeException('Nilai retur melebihi total PO.');
            }

            $returnNo = NumberSequence::next('RTS', $returnDate);
            $id = Database::insert('purchase_returns', [
                'return_no'    => $returnNo,
                'purchase_id'  => $purchaseId,
                'return_date'  => $returnDate,
                'reason'       => array_key_exists($reason, self::REASONS) ? $reason : 'other',
                'total_amount' => round($total, 2),
                'status'       => 'draft',
                'settlement'   => 'none',
                'notes'        => $notes !== '' ? $notes : null,
                'created_by'   => $userId,
            ]);

            foreach ($lines as $line) {
                Database::insert('purchase_return_items', array_merge($line, ['return_id' => $id]));
            }

            return $id;
        });
    }

    /** Posting retur ke supplier: stok keluar & hutang berkurang. */
    public static function post(int $id, ?int $userId): array
    {
        return Database::transaction(static function () use ($id, $userId): array {
            $return = Database::lockRow('purchase_returns', $id);
            if ($return === null) {
                throw new \RuntimeException('Nota retur tidak ditemukan.');
            }
            if ($return['status'] !== 'draft') {
                throw new \RuntimeException('Hanya nota retur berstatus draft yang bisa diposting.');
            }
            $purchase = Database::lockRow('purchases', (int) $return['purchase_id']);
            if ($purchase === null) {
                throw new \RuntimeException('PO sumber tidak ditemukan.');
            }

            $items = self::items($id);
            $postedQty = [];
            foreach (Database::fetchAll(
                "SELECT ri.purchase_item_id, SUM(ri.qty) AS qty
                 FROM purchase_return_items ri JOIN purchase_returns r ON r.id = ri.return_id
                 WHERE r.purchase_id = ? AND r.status = 'posted'
                 GROUP BY ri.purchase_item_id",
                [(int) $return['purchase_id']]
            ) as $row) {
                $postedQty[(int) $row['purchase_item_id']] = (int) $row['qty'];
            }

            $movementDate = $return['return_date'] . ' ' . date('H:i:s');
            foreach ($items as $item) {
                $purchaseItem = Database::fetch('SELECT * FROM purchase_items WHERE id = ?', [(int) $item['purchase_item_id']]);
                if ($purchaseItem === null) {
                    throw new \RuntimeException('Item PO tidak ditemukan.');
                }
                $already = $postedQty[(int) $item['purchase_item_id']] ?? 0;
                $max = max(0, (int) $purchaseItem['qty_received'] - $already);
                if ((int) $item['qty'] > $max) {
                    throw new \RuntimeException(sprintf(
                        'Qty retur %s melebihi sisa yang diterima (maksimal %d).',
                        $item['product_name'] ?? ('#' . $item['product_id']),
                        $max
                    ));
                }
                StockService::record(
                    (int) $item['product_id'],
                    'out',
                    (int) $item['qty'],
                    'purchase_return',
                    $id,
                    'Retur ke supplier ' . $return['return_no'] . ' — ' . $purchase['purchase_no'],
                    $userId,
                    null,
                    $movementDate
                );
            }

            $returnTotal = (float) Database::fetchValue(
                "SELECT COALESCE(SUM(total_amount), 0) FROM purchase_returns WHERE purchase_id = ? AND status = 'posted'",
                [(int) $return['purchase_id']],
                0
            ) + (float) $return['total_amount'];

            Database::update('purchases', ['return_amount' => round($returnTotal, 2)], 'id = :where_id', ['where_id' => (int) $return['purchase_id']]);
            PaymentService::recalculate(PaymentService::TYPE_PURCHASE, (int) $return['purchase_id']);

            Database::update('purchase_returns', [
                'status'    => 'posted',
                'posted_by' => $userId,
                'posted_at' => now(),
            ], 'id = :where_id', ['where_id' => $id]);

            return ['return_no' => $return['return_no'], 'total' => (float) $return['total_amount'], 'purchase_id' => (int) $return['purchase_id']];
        });
    }

    /** Batalkan retur posted (stok masuk kembali). Harus belum ada penyelesaian kas/kredit. */
    public static function void(int $id, string $reason, ?int $userId): void
    {
        Database::transaction(static function () use ($id, $reason, $userId): void {
            $return = Database::lockRow('purchase_returns', $id);
            if ($return === null) {
                throw new \RuntimeException('Nota retur tidak ditemukan.');
            }
            if ($return['status'] !== 'posted') {
                throw new \RuntimeException('Hanya nota retur yang sudah diposting yang bisa dibatalkan.');
            }
            if ($return['settlement'] !== 'none') {
                throw new \RuntimeException('Retur sudah diselesaikan (kas/kredit). Batalkan penyelesaiannya terlebih dahulu.');
            }
            $purchase = Database::lockRow('purchases', (int) $return['purchase_id']);
            if ($purchase === null) {
                throw new \RuntimeException('PO sumber tidak ditemukan.');
            }

            foreach (self::items($id) as $item) {
                StockService::record(
                    (int) $item['product_id'],
                    'in',
                    (int) $item['qty'],
                    'purchase_return',
                    $id,
                    'Pembatalan retur ' . $return['return_no'],
                    $userId,
                    null,
                    $return['return_date'] . ' ' . date('H:i:s')
                );
            }

            $otherTotal = (float) Database::fetchValue(
                "SELECT COALESCE(SUM(total_amount), 0) FROM purchase_returns WHERE purchase_id = ? AND status = 'posted' AND id <> ?",
                [(int) $return['purchase_id'], $id],
                0
            );
            Database::update('purchases', ['return_amount' => round($otherTotal, 2)], 'id = :where_id', ['where_id' => (int) $return['purchase_id']]);
            PaymentService::recalculate(PaymentService::TYPE_PURCHASE, (int) $return['purchase_id']);

            Database::update('purchase_returns', [
                'status'      => 'void',
                'void_reason' => $reason !== '' ? $reason : null,
            ], 'id = :where_id', ['where_id' => $id]);
        });
    }

    /** Uang kembali dari supplier (kas masuk) atau kredit supplier (tanpa kas). */
    public static function settle(int $id, string $settlement, string $method, string $date, ?int $userId): void
    {
        if (!in_array($settlement, ['cash_refund', 'supplier_credit'], true)) {
            throw new \InvalidArgumentException('Jenis penyelesaian retur tidak valid.');
        }
        if (!in_array($method, ['cash', 'transfer', 'qris'], true)) {
            $method = 'cash';
        }
        Database::transaction(static function () use ($id, $settlement, $method, $date, $userId): void {
            $return = Database::lockRow('purchase_returns', $id);
            if ($return === null) {
                throw new \RuntimeException('Nota retur tidak ditemukan.');
            }
            if ($return['status'] !== 'posted') {
                throw new \RuntimeException('Retur harus diposting sebelum diselesaikan.');
            }
            if ($return['settlement'] !== 'none') {
                throw new \RuntimeException('Retur ini sudah diselesaikan.');
            }
            if ($settlement === 'cash_refund') {
                Database::insert('cash_transactions', [
                    'trx_date'       => $date,
                    'type'           => 'in',
                    'category'       => 'retur_pembelian',
                    'reference_type' => 'purchase_return',
                    'reference_id'   => $id,
                    'amount'         => (float) $return['total_amount'],
                    'description'    => 'Uang kembali retur ' . $return['return_no'] . ' (' . PaymentService::methodLabel($method) . ')',
                    'created_by'     => $userId,
                ]);
            }
            Database::update('purchase_returns', [
                'settlement' => $settlement,
                'settled_at' => now(),
            ], 'id = :where_id', ['where_id' => $id]);
        });
    }

    public static function deleteDraft(int $id): bool
    {
        $return = self::find($id);
        if ($return === null || $return['status'] !== 'draft') {
            return false;
        }
        Database::execute('DELETE FROM purchase_returns WHERE id = ?', [$id]);
        return true;
    }
}
