<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\NumberSequence;
use App\Services\PaymentService;
use App\Services\StockService;

/**
 * Retur dari pembeli (RTP).
 *
 * Alur: draft → posted (stok masuk untuk barang kondisi baik, piutang berkurang,
 * komisi menyesuaikan) → void (membalik semua efek, hanya bila belum ada
 * penyelesaian kas).
 */
final class SaleReturn
{
    public const REASONS = [
        'damaged'       => 'Barang rusak',
        'wrong_item'    => 'Salah kirim barang',
        'expired'       => 'Kadaluarsa',
        'quality'       => 'Kualitas tidak sesuai',
        'over_delivery' => 'Kelebihan kirim',
        'other'         => 'Lainnya',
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
            'cash_refund'   => 'Uang dikembalikan (kas keluar)',
            'buyer_credit'  => 'Kredit buyer',
            default         => 'Belum diselesaikan',
        };
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT r.*, s.invoice_no, s.sale_date, s.total_amount AS sale_total, s.paid_amount AS sale_paid,
                    s.return_amount AS sale_return_amount, s.payment_status, s.delivery_status,
                    b.name AS buyer_name, b.code AS buyer_code, b.phone AS buyer_phone, b.address AS buyer_address,
                    u.name AS creator_name, pu.name AS poster_name
             FROM sale_returns r
             JOIN sales s ON s.id = r.sale_id
             JOIN buyers b ON b.id = s.buyer_id
             LEFT JOIN users u ON u.id = r.created_by
             LEFT JOIN users pu ON pu.id = r.posted_by
             WHERE r.id = ?',
            [$id]
        );
    }

    /** @return array<int,array> */
    public static function items(int $returnId): array
    {
        return Database::fetchAll(
            'SELECT ri.*, pr.sku, pr.name AS product_name, un.symbol AS unit_symbol
             FROM sale_return_items ri
             JOIN products pr ON pr.id = ri.product_id
             LEFT JOIN units un ON un.id = pr.unit_id
             WHERE ri.return_id = ?
             ORDER BY ri.id',
            [$returnId]
        );
    }

    /**
     * Item invoice yang masih bisa diretur: qty dikirim - qty sudah diretur (posted).
     *
     * @return array<int,array>
     */
    public static function availableItems(int $saleId): array
    {
        return Database::fetchAll(
            "SELECT si.*, pr.sku, pr.name AS product_name, pr.current_stock, un.symbol AS unit_symbol,
                    COALESCE((
                        SELECT SUM(ri.qty)
                        FROM sale_return_items ri
                        JOIN sale_returns r ON r.id = ri.return_id
                        WHERE ri.sale_item_id = si.id AND r.status = 'posted'
                    ), 0) AS qty_returned
             FROM sale_items si
             JOIN products pr ON pr.id = si.product_id
             LEFT JOIN units un ON un.id = pr.unit_id
             WHERE si.sale_id = ?
             ORDER BY si.id",
            [$saleId]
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
            $conds[] = '(r.return_no LIKE ? OR s.invoice_no LIKE ? OR b.name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        if (in_array($status, ['draft', 'posted', 'void'], true)) {
            $conds[] = 'r.status = ?';
            $params[] = $status;
        }
        $where = $conds !== [] ? 'WHERE ' . implode(' AND ', $conds) : '';
        $total = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM sale_returns r JOIN sales s ON s.id = r.sale_id JOIN buyers b ON b.id = s.buyer_id $where",
            $params,
            0
        );
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::fetchAll(
            "SELECT r.*, s.invoice_no, b.name AS buyer_name
             FROM sale_returns r
             JOIN sales s ON s.id = r.sale_id
             JOIN buyers b ON b.id = s.buyer_id
             $where
             ORDER BY r.return_date DESC, r.id DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Simpan nota retur (draft). Stok & piutang belum berubah.
     *
     * @param array<int,array{sale_item_id:int, qty:int, condition?:string}> $items
     */
    public static function create(int $saleId, string $returnDate, string $reason, string $notes, array $items, ?int $userId): int
    {
        return Database::transaction(static function () use ($saleId, $returnDate, $reason, $notes, $items, $userId): int {
            $sale = Database::fetch('SELECT * FROM sales WHERE id = ?', [$saleId]);
            if ($sale === null) {
                throw new \RuntimeException('Invoice tidak ditemukan.');
            }
            if ($sale['delivery_status'] === 'pending') {
                throw new \RuntimeException('Barang belum pernah dikirim untuk invoice ini, retur tidak dapat dibuat.');
            }

            $available = [];
            foreach (self::availableItems($saleId) as $row) {
                $available[(int) $row['id']] = $row;
            }

            $lines = [];
            $total = 0.0;
            $stockAmount = 0.0;
            foreach ($items as $item) {
                $itemId = (int) ($item['sale_item_id'] ?? 0);
                $qty = (int) ($item['qty'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                if (!isset($available[$itemId])) {
                    throw new \RuntimeException('Ada barang retur yang bukan bagian dari invoice ini.');
                }
                $row = $available[$itemId];
                $max = max(0, (int) $row['qty_delivered'] - (int) $row['qty_returned']);
                if ($qty > $max) {
                    throw new \RuntimeException(sprintf(
                        'Qty retur %s melebihi sisa yang dikirim (maksimal %d).',
                        $row['product_name'],
                        $max
                    ));
                }

                $gross = $qty * (float) $row['unit_price'];
                $lineDiscount = (int) $row['qty'] > 0
                    ? $qty * ((float) $row['discount'] / (int) $row['qty'])
                    : 0.0;
                $netLine = $gross - $lineDiscount;
                $baseNet = (float) $sale['subtotal'] - (float) $sale['item_discount'];
                $globalShare = $baseNet > 0 ? (float) $sale['discount'] * ($netLine / $baseNet) : 0.0;
                $value = round($netLine - $globalShare, 2);
                $condition = ($item['condition'] ?? 'good') === 'damaged' ? 'damaged' : 'good';

                $lines[] = [
                    'sale_item_id'   => $itemId,
                    'product_id'     => (int) $row['product_id'],
                    'qty'            => $qty,
                    'qty_delivered'  => (int) $row['qty_delivered'],
                    'unit_price'     => (float) $row['unit_price'],
                    'discount_share' => round($lineDiscount + $globalShare, 2),
                    'subtotal'       => $value,
                    'condition'      => $condition,
                ];
                $total += $value;
                if ($condition === 'good') {
                    $stockAmount += $value;
                }
            }

            if ($lines === []) {
                throw new \RuntimeException('Pilih minimal satu barang dengan qty lebih dari 0.');
            }
            if ($total > (float) $sale['total_amount'] + 0.0001) {
                throw new \RuntimeException('Nilai retur melebihi total invoice.');
            }

            $returnNo = NumberSequence::next('RTP', $returnDate);
            $id = Database::insert('sale_returns', [
                'return_no'     => $returnNo,
                'sale_id'       => $saleId,
                'return_date'   => $returnDate,
                'reason'        => array_key_exists($reason, self::REASONS) ? $reason : 'other',
                'total_amount'  => round($total, 2),
                'stock_amount'  => round($stockAmount, 2),
                'status'        => 'draft',
                'settlement'    => 'none',
                'notes'         => $notes !== '' ? $notes : null,
                'created_by'    => $userId,
            ]);

            foreach ($lines as $line) {
                Database::insert('sale_return_items', array_merge($line, ['return_id' => $id]));
            }

            return $id;
        });
    }

    /** Posting retur: stok masuk (kondisi baik), piutang & komisi menyesuaikan. */
    public static function post(int $id, ?int $userId): array
    {
        return Database::transaction(static function () use ($id, $userId): array {
            $return = Database::lockRow('sale_returns', $id);
            if ($return === null) {
                throw new \RuntimeException('Nota retur tidak ditemukan.');
            }
            if ($return['status'] !== 'draft') {
                throw new \RuntimeException('Hanya nota retur berstatus draft yang bisa diposting.');
            }
            $sale = Database::lockRow('sales', (int) $return['sale_id']);
            if ($sale === null) {
                throw new \RuntimeException('Invoice sumber tidak ditemukan.');
            }

            $items = self::items($id);
            $postedQty = [];
            foreach (Database::fetchAll(
                "SELECT ri.sale_item_id, SUM(ri.qty) AS qty
                 FROM sale_return_items ri JOIN sale_returns r ON r.id = ri.return_id
                 WHERE r.sale_id = ? AND r.status = 'posted'
                 GROUP BY ri.sale_item_id",
                [(int) $return['sale_id']]
            ) as $row) {
                $postedQty[(int) $row['sale_item_id']] = (int) $row['qty'];
            }

            $movementDate = $return['return_date'] . ' ' . date('H:i:s');
            foreach ($items as $item) {
                $saleItem = Database::fetch('SELECT * FROM sale_items WHERE id = ?', [(int) $item['sale_item_id']]);
                if ($saleItem === null) {
                    throw new \RuntimeException('Item invoice tidak ditemukan.');
                }
                $already = $postedQty[(int) $item['sale_item_id']] ?? 0;
                $max = max(0, (int) $saleItem['qty_delivered'] - $already);
                if ((int) $item['qty'] > $max) {
                    throw new \RuntimeException(sprintf(
                        'Qty retur %s melebihi sisa yang dikirim (maksimal %d).',
                        $item['product_name'] ?? ('#' . $item['product_id']),
                        $max
                    ));
                }
                if ($item['condition'] === 'good') {
                    StockService::record(
                        (int) $item['product_id'],
                        'in',
                        (int) $item['qty'],
                        'sale_return',
                        $id,
                        'Retur pembeli ' . $return['return_no'] . ' — ' . $sale['invoice_no'],
                        $userId,
                        null,
                        $movementDate
                    );
                }
            }

            // Hitung ulang total retur dari semua nota posted (sumber kebenaran).
            $returnTotal = (float) Database::fetchValue(
                "SELECT COALESCE(SUM(total_amount), 0) FROM sale_returns WHERE sale_id = ? AND status = 'posted'",
                [(int) $return['sale_id']],
                0
            ) + (float) $return['total_amount'];

            Database::update('sales', ['return_amount' => round($returnTotal, 2)], 'id = :where_id', ['where_id' => (int) $return['sale_id']]);
            PaymentService::recalculate(PaymentService::TYPE_SALE, (int) $return['sale_id']);

            Database::update('sale_returns', [
                'status'    => 'posted',
                'posted_by' => $userId,
                'posted_at' => now(),
            ], 'id = :where_id', ['where_id' => $id]);

            return ['return_no' => $return['return_no'], 'total' => (float) $return['total_amount'], 'sale_id' => (int) $return['sale_id']];
        });
    }

    /** Batalkan retur posted (membalik stok & piutang). Harus belum ada penyelesaian kas. */
    public static function void(int $id, string $reason, ?int $userId): void
    {
        Database::transaction(static function () use ($id, $reason, $userId): void {
            $return = Database::lockRow('sale_returns', $id);
            if ($return === null) {
                throw new \RuntimeException('Nota retur tidak ditemukan.');
            }
            if ($return['status'] !== 'posted') {
                throw new \RuntimeException('Hanya nota retur yang sudah diposting yang bisa dibatalkan.');
            }
            if ($return['settlement'] !== 'none') {
                throw new \RuntimeException('Retur sudah diselesaikan (kas/kredit). Batalkan penyelesaiannya terlebih dahulu.');
            }
            $sale = Database::lockRow('sales', (int) $return['sale_id']);
            if ($sale === null) {
                throw new \RuntimeException('Invoice sumber tidak ditemukan.');
            }

            foreach (self::items($id) as $item) {
                if ($item['condition'] === 'good') {
                    StockService::record(
                        (int) $item['product_id'],
                        'out',
                        (int) $item['qty'],
                        'sale_return',
                        $id,
                        'Pembatalan retur ' . $return['return_no'],
                        $userId,
                        null,
                        $return['return_date'] . ' ' . date('H:i:s')
                    );
                }
            }

            $otherTotal = (float) Database::fetchValue(
                "SELECT COALESCE(SUM(total_amount), 0) FROM sale_returns WHERE sale_id = ? AND status = 'posted' AND id <> ?",
                [(int) $return['sale_id'], $id],
                0
            );
            Database::update('sales', ['return_amount' => round($otherTotal, 2)], 'id = :where_id', ['where_id' => (int) $return['sale_id']]);
            PaymentService::recalculate(PaymentService::TYPE_SALE, (int) $return['sale_id']);

            Database::update('sale_returns', [
                'status'      => 'void',
                'void_reason' => $reason !== '' ? $reason : null,
            ], 'id = :where_id', ['where_id' => $id]);
        });
    }

    /** Tandai penyelesaian retur: kredit buyer (tanpa kas) atau uang kembali (kas keluar). */
    public static function settle(int $id, string $settlement, string $method, string $date, ?int $userId): void
    {
        if (!in_array($settlement, ['cash_refund', 'buyer_credit'], true)) {
            throw new \InvalidArgumentException('Jenis penyelesaian retur tidak valid.');
        }
        if (!in_array($method, ['cash', 'transfer', 'qris'], true)) {
            $method = 'cash';
        }
        Database::transaction(static function () use ($id, $settlement, $method, $date, $userId): void {
            $return = Database::lockRow('sale_returns', $id);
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
                    'type'           => 'out',
                    'category'       => 'retur_penjualan',
                    'reference_type' => 'sale_return',
                    'reference_id'   => $id,
                    'amount'         => (float) $return['total_amount'],
                    'description'    => 'Uang kembali retur ' . $return['return_no'] . ' (' . PaymentService::methodLabel($method) . ')',
                    'created_by'     => $userId,
                ]);
            }
            Database::update('sale_returns', [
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
        Database::execute('DELETE FROM sale_returns WHERE id = ?', [$id]);
        return true;
    }
}
