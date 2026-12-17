<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\NumberSequence;
use App\Services\PaymentService;

final class Sale
{
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT s.*, b.name AS buyer_name, b.code AS buyer_code, b.type AS buyer_type,
                    b.phone AS buyer_phone, b.address AS buyer_address,
                    u.name AS creator_name
             FROM sales s
             JOIN buyers b ON b.id = s.buyer_id
             LEFT JOIN users u ON u.id = s.created_by
             WHERE s.id = ?',
            [$id]
        );
    }

    /** @return array<int,array> item invoice beserta data produk & sisa qty belum dikirim */
    public static function items(int $saleId): array
    {
        return Database::fetchAll(
            'SELECT si.*, pr.sku, pr.name AS product_name, pr.current_stock,
                    un.symbol AS unit_symbol,
                    (si.qty - si.qty_delivered) AS qty_remaining
             FROM sale_items si
             JOIN products pr ON pr.id = si.product_id
             LEFT JOIN units un ON un.id = pr.unit_id
             WHERE si.sale_id = ?
             ORDER BY si.id',
            [$saleId]
        );
    }

    /**
     * @return array{rows:array<int,array>,total:int}
     */
    public static function paginate(string $search, int $buyerId, string $deliveryStatus, string $paymentStatus, int $page, int $perPage): array
    {
        $conds = [];
        $params = [];
        if ($search !== '') {
            $conds[] = '(s.invoice_no LIKE ? OR b.name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like);
        }
        if ($buyerId > 0) {
            $conds[] = 's.buyer_id = ?';
            $params[] = $buyerId;
        }
        if (in_array($deliveryStatus, ['pending', 'partial', 'delivered'], true)) {
            $conds[] = 's.delivery_status = ?';
            $params[] = $deliveryStatus;
        }
        if (in_array($paymentStatus, ['unpaid', 'partial', 'paid'], true)) {
            $conds[] = 's.payment_status = ?';
            $params[] = $paymentStatus;
        }
        $where = $conds ? ('WHERE ' . implode(' AND ', $conds)) : '';
        $total = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM sales s JOIN buyers b ON b.id = s.buyer_id $where",
            $params,
            0
        );
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::fetchAll(
            "SELECT s.*, b.name AS buyer_name, b.type AS buyer_type,
                    (SELECT COUNT(*) FROM delivery_orders d WHERE d.sale_id = s.id) AS delivery_count
             FROM sales s
             JOIN buyers b ON b.id = s.buyer_id
             $where
             ORDER BY s.sale_date DESC, s.id DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Simpan invoice baru beserta itemnya dalam satu transaksi (stok belum berubah).
     * @param array<int,array{product_id:int, qty:int, unit_price:float}> $items
     */
    public static function create(array $data, array $items, ?int $userId): int
    {
        return Database::transaction(static function () use ($data, $items, $userId): int {
            $invoiceNo = NumberSequence::next('INV', $data['sale_date']);
            [$subtotal, $total] = self::calculateTotals($items, (float) ($data['discount'] ?? 0));

            $id = Database::insert('sales', [
                'invoice_no'      => $invoiceNo,
                'buyer_id'        => (int) $data['buyer_id'],
                'sale_date'       => $data['sale_date'],
                'due_date'        => $data['due_date'] !== '' ? $data['due_date'] : null,
                'subtotal'        => $subtotal,
                'discount'        => (float) ($data['discount'] ?? 0),
                'total_amount'    => $total,
                'paid_amount'     => 0,
                'payment_status'  => 'unpaid',
                'delivery_status' => 'pending',
                'price_type'      => in_array($data['price_type'] ?? '', ['retail', 'grosir'], true) ? $data['price_type'] : 'retail',
                'notes'           => $data['notes'] !== '' ? $data['notes'] : null,
                'created_by'      => $userId,
            ]);

            foreach ($items as $item) {
                $qty = (int) $item['qty'];
                $price = (float) $item['unit_price'];
                Database::insert('sale_items', [
                    'sale_id'       => $id,
                    'product_id'    => (int) $item['product_id'],
                    'qty'           => $qty,
                    'qty_delivered' => 0,
                    'unit_price'    => $price,
                    'subtotal'      => $qty * $price,
                ]);
            }

            return $id;
        });
    }

    /**
     * Ubah invoice — hanya boleh saat belum ada surat jalan (delivery_status = pending).
     * @param array<int,array{product_id:int, qty:int, unit_price:float}> $items
     */
    public static function update(int $id, array $data, array $items): void
    {
        Database::transaction(static function () use ($id, $data, $items): void {
            $sale = Database::lockRow('sales', $id);
            if ($sale === null) {
                throw new \RuntimeException('Invoice tidak ditemukan.');
            }
            if ($sale['delivery_status'] !== 'pending') {
                throw new \RuntimeException('Invoice sudah memiliki surat jalan sehingga tidak dapat diubah.');
            }

            [$subtotal, $total] = self::calculateTotals($items, (float) ($data['discount'] ?? 0));
            $alreadyPaid = PaymentService::totalPaid(PaymentService::TYPE_SALE, $id);
            if ($alreadyPaid > $total + 0.0001) {
                throw new \RuntimeException('Total invoice baru (' . rupiah($total) . ') lebih kecil dari pembayaran yang sudah masuk (' . rupiah($alreadyPaid) . '). Invoice tidak dapat diubah.');
            }

            Database::update('sales', [
                'buyer_id'       => (int) $data['buyer_id'],
                'sale_date'      => $data['sale_date'],
                'due_date'       => $data['due_date'] !== '' ? $data['due_date'] : null,
                'subtotal'       => $subtotal,
                'discount'       => (float) ($data['discount'] ?? 0),
                'total_amount'   => $total,
                'price_type'     => in_array($data['price_type'] ?? '', ['retail', 'grosir'], true) ? $data['price_type'] : 'retail',
                'notes'          => $data['notes'] !== '' ? $data['notes'] : null,
            ], 'id = :where_id', ['where_id' => $id]);

            Database::execute('DELETE FROM sale_items WHERE sale_id = ?', [$id]);
            foreach ($items as $item) {
                $qty = (int) $item['qty'];
                $price = (float) $item['unit_price'];
                Database::insert('sale_items', [
                    'sale_id'       => $id,
                    'product_id'    => (int) $item['product_id'],
                    'qty'           => $qty,
                    'qty_delivered' => 0,
                    'unit_price'    => $price,
                    'subtotal'      => $qty * $price,
                ]);
            }

            PaymentService::recalculate(PaymentService::TYPE_SALE, $id);
        });
    }

    /** Hapus invoice hanya bila belum ada surat jalan dan belum ada pembayaran. */
    public static function delete(int $id): bool
    {
        $deliveries = (int) Database::fetchValue('SELECT COUNT(*) FROM delivery_orders WHERE sale_id = ?', [$id], 0);
        $payments = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM payments WHERE reference_type = 'sale' AND reference_id = ?",
            [$id],
            0
        );
        if ($deliveries > 0 || $payments > 0) {
            return false;
        }
        Database::execute('DELETE FROM sales WHERE id = ?', [$id]);
        return true;
    }

    /**
     * @return array{0:float,1:float}
     */
    private static function calculateTotals(array $items, float $discount): array
    {
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += (int) $item['qty'] * (float) $item['unit_price'];
        }
        $total = max(0.0, $subtotal - $discount);
        return [$subtotal, $total];
    }

    public static function deliveries(int $saleId): array
    {
        return Database::fetchAll(
            'SELECT d.*, u.name AS creator_name,
                    (SELECT COALESCE(SUM(di.qty_delivered), 0) FROM delivery_order_items di WHERE di.delivery_order_id = d.id) AS total_qty
             FROM delivery_orders d
             LEFT JOIN users u ON u.id = d.created_by
             WHERE d.sale_id = ?
             ORDER BY d.id',
            [$saleId]
        );
    }
}
