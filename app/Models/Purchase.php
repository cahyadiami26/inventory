<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\NumberSequence;
use App\Services\PaymentService;

final class Purchase
{
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT p.*, s.name AS supplier_name, s.code AS supplier_code, s.phone AS supplier_phone, s.address AS supplier_address,
                    u.name AS creator_name
             FROM purchases p
             JOIN suppliers s ON s.id = p.supplier_id
             LEFT JOIN users u ON u.id = p.created_by
             WHERE p.id = ?',
            [$id]
        );
    }

    /** @return array<int,array> item PO beserta data produk & qty yang sudah diterima */
    public static function items(int $purchaseId): array
    {
        return Database::fetchAll(
            'SELECT pi.*, pr.sku, pr.name AS product_name, pr.current_stock,
                    un.symbol AS unit_symbol, un.name AS unit_name,
                    (pi.qty_ordered - pi.qty_received) AS qty_remaining
             FROM purchase_items pi
             JOIN products pr ON pr.id = pi.product_id
             LEFT JOIN units un ON un.id = pr.unit_id
             WHERE pi.purchase_id = ?
             ORDER BY pi.id',
            [$purchaseId]
        );
    }

    /**
     * @return array{rows:array<int,array>,total:int}
     */
    public static function paginate(string $search, int $supplierId, string $receiptStatus, string $paymentStatus, int $page, int $perPage): array
    {
        $conds = [];
        $params = [];
        if ($search !== '') {
            $conds[] = '(p.purchase_no LIKE ? OR s.name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like);
        }
        if ($supplierId > 0) {
            $conds[] = 'p.supplier_id = ?';
            $params[] = $supplierId;
        }
        if (in_array($receiptStatus, ['pending', 'partial', 'received'], true)) {
            $conds[] = 'p.receipt_status = ?';
            $params[] = $receiptStatus;
        }
        if (in_array($paymentStatus, ['unpaid', 'partial', 'paid'], true)) {
            $conds[] = 'p.payment_status = ?';
            $params[] = $paymentStatus;
        }
        $where = $conds ? ('WHERE ' . implode(' AND ', $conds)) : '';
        $total = (int) Database::fetchValue("SELECT COUNT(*) FROM purchases p JOIN suppliers s ON s.id = p.supplier_id $where", $params, 0);
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::fetchAll(
            "SELECT p.*, s.name AS supplier_name,
                    (SELECT COUNT(*) FROM goods_receipts gr WHERE gr.purchase_id = p.id) AS receipt_count
             FROM purchases p
             JOIN suppliers s ON s.id = p.supplier_id
             $where
             ORDER BY p.purchase_date DESC, p.id DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Simpan PO baru beserta itemnya dalam satu transaksi.
     * @param array<int,array{product_id:int, qty_ordered:int, unit_price:float}> $items
     */
    public static function create(array $data, array $items, ?int $userId): int
    {
        return Database::transaction(static function () use ($data, $items, $userId): int {
            $purchaseNo = NumberSequence::next('PO', $data['purchase_date']);

            [$subtotal, $total] = self::calculateTotals($items, (float) ($data['discount'] ?? 0));

            $id = Database::insert('purchases', [
                'purchase_no'    => $purchaseNo,
                'supplier_id'    => (int) $data['supplier_id'],
                'purchase_date'  => $data['purchase_date'],
                'due_date'       => $data['due_date'] !== '' ? $data['due_date'] : null,
                'subtotal'       => $subtotal,
                'discount'       => (float) ($data['discount'] ?? 0),
                'total_amount'   => $total,
                'paid_amount'    => 0,
                'payment_status' => 'unpaid',
                'receipt_status' => 'pending',
                'notes'          => $data['notes'] !== '' ? $data['notes'] : null,
                'created_by'     => $userId,
            ]);

            foreach ($items as $item) {
                $qty = (int) $item['qty_ordered'];
                $price = (float) $item['unit_price'];
                Database::insert('purchase_items', [
                    'purchase_id'  => $id,
                    'product_id'   => (int) $item['product_id'],
                    'qty_ordered'  => $qty,
                    'qty_received' => 0,
                    'unit_price'   => $price,
                    'subtotal'     => $qty * $price,
                ]);
            }

            return $id;
        });
    }

    /**
     * Ubah PO — hanya boleh saat belum ada penerimaan barang (receipt_status = pending).
     * @param array<int,array{product_id:int, qty_ordered:int, unit_price:float}> $items
     */
    public static function update(int $id, array $data, array $items): void
    {
        Database::transaction(static function () use ($id, $data, $items): void {
            $po = Database::lockRow('purchases', $id);
            if ($po === null) {
                throw new \RuntimeException('Purchase Order tidak ditemukan.');
            }
            if ($po['receipt_status'] !== 'pending') {
                throw new \RuntimeException('PO sudah memiliki penerimaan barang sehingga tidak dapat diubah.');
            }

            [$subtotal, $total] = self::calculateTotals($items, (float) ($data['discount'] ?? 0));

            $alreadyPaid = PaymentService::totalPaid(PaymentService::TYPE_PURCHASE, $id);
            if ($alreadyPaid > $total + 0.0001) {
                throw new \RuntimeException('Total PO baru (' . rupiah($total) . ') lebih kecil dari pembayaran yang sudah masuk (' . rupiah($alreadyPaid) . '). PO tidak dapat diubah.');
            }

            Database::update('purchases', [
                'supplier_id'   => (int) $data['supplier_id'],
                'purchase_date' => $data['purchase_date'],
                'due_date'      => $data['due_date'] !== '' ? $data['due_date'] : null,
                'subtotal'      => $subtotal,
                'discount'      => (float) ($data['discount'] ?? 0),
                'total_amount'  => $total,
                'notes'         => $data['notes'] !== '' ? $data['notes'] : null,
            ], 'id = :where_id', ['where_id' => $id]);

            Database::execute('DELETE FROM purchase_items WHERE purchase_id = ?', [$id]);
            foreach ($items as $item) {
                $qty = (int) $item['qty_ordered'];
                $price = (float) $item['unit_price'];
                Database::insert('purchase_items', [
                    'purchase_id'  => $id,
                    'product_id'   => (int) $item['product_id'],
                    'qty_ordered'  => $qty,
                    'qty_received' => 0,
                    'unit_price'   => $price,
                    'subtotal'     => $qty * $price,
                ]);
            }

            // Status pembayaran dihitung ulang berdasarkan total baru.
            PaymentService::recalculate(PaymentService::TYPE_PURCHASE, $id);
        });
    }

    /** Hapus PO hanya bila belum ada penerimaan dan belum ada pembayaran. */
    public static function delete(int $id): bool
    {
        $receipts = (int) Database::fetchValue('SELECT COUNT(*) FROM goods_receipts WHERE purchase_id = ?', [$id], 0);
        $payments = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM payments WHERE reference_type = 'purchase' AND reference_id = ?",
            [$id],
            0
        );
        if ($receipts > 0 || $payments > 0) {
            return false;
        }
        Database::execute('DELETE FROM purchases WHERE id = ?', [$id]);
        return true;
    }

    /**
     * Hitung subtotal & total.
     * @return array{0:float,1:float}
     */
    private static function calculateTotals(array $items, float $discount): array
    {
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += (int) $item['qty_ordered'] * (float) $item['unit_price'];
        }
        $total = max(0.0, $subtotal - $discount);
        return [$subtotal, $total];
    }

    public static function payments(int $purchaseId): array
    {
        return Database::fetchAll(
            'SELECT pay.*, u.name AS creator_name
             FROM payments pay
             LEFT JOIN users u ON u.id = pay.created_by
             WHERE pay.reference_type = ? AND pay.reference_id = ?
             ORDER BY pay.payment_date, pay.id',
            [PaymentService::TYPE_PURCHASE, $purchaseId]
        );
    }

    public static function receipts(int $purchaseId): array
    {
        return Database::fetchAll(
            'SELECT gr.*, u.name AS receiver_name
             FROM goods_receipts gr
             LEFT JOIN users u ON u.id = gr.received_by
             WHERE gr.purchase_id = ?
             ORDER BY gr.id',
            [$purchaseId]
        );
    }
}
