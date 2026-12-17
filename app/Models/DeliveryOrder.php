<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\NumberSequence;
use App\Services\StockService;

final class DeliveryOrder
{
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT d.*, s.invoice_no, s.sale_date, s.buyer_id, s.delivery_status,
                    b.name AS buyer_name, b.code AS buyer_code, b.phone AS buyer_phone, b.address AS buyer_address,
                    u.name AS creator_name
             FROM delivery_orders d
             JOIN sales s ON s.id = d.sale_id
             JOIN buyers b ON b.id = s.buyer_id
             LEFT JOIN users u ON u.id = d.created_by
             WHERE d.id = ?',
            [$id]
        );
    }

    /** @return array<int,array> item surat jalan (TANPA harga jual) */
    public static function items(int $deliveryId): array
    {
        return Database::fetchAll(
            'SELECT di.*, si.qty AS qty_ordered, si.qty_delivered AS qty_delivered_total,
                    pr.sku, pr.name AS product_name, un.symbol AS unit_symbol
             FROM delivery_order_items di
             JOIN sale_items si ON si.id = di.sale_item_id
             JOIN products pr ON pr.id = di.product_id
             LEFT JOIN units un ON un.id = pr.unit_id
             WHERE di.delivery_order_id = ?
             ORDER BY di.id',
            [$deliveryId]
        );
    }

    /**
     * @return array{rows:array<int,array>,total:int}
     */
    public static function paginate(string $search, int $saleId, int $page, int $perPage): array
    {
        $conds = [];
        $params = [];
        if ($search !== '') {
            $conds[] = '(d.do_no LIKE ? OR s.invoice_no LIKE ? OR b.name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        if ($saleId > 0) {
            $conds[] = 'd.sale_id = ?';
            $params[] = $saleId;
        }
        $where = $conds ? ('WHERE ' . implode(' AND ', $conds)) : '';
        $total = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM delivery_orders d
             JOIN sales s ON s.id = d.sale_id
             JOIN buyers b ON b.id = s.buyer_id
             $where",
            $params,
            0
        );
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::fetchAll(
            "SELECT d.*, s.invoice_no, b.name AS buyer_name, u.name AS creator_name,
                    (SELECT COALESCE(SUM(di.qty_delivered), 0) FROM delivery_order_items di WHERE di.delivery_order_id = d.id) AS total_qty
             FROM delivery_orders d
             JOIN sales s ON s.id = d.sale_id
             JOIN buyers b ON b.id = s.buyer_id
             LEFT JOIN users u ON u.id = d.created_by
             $where
             ORDER BY d.delivery_date DESC, d.id DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Proses pengiriman barang (surat jalan penuh atau parsial) untuk sebuah invoice.
     * Semua langkah dalam satu transaksi database:
     *   1. kunci invoice & item-itemnya
     *   2. validasi qty kirim tidak melebihi sisa pesanan
     *   3. insert delivery_orders + delivery_order_items
     *   4. StockService: mutasi OUT + validasi stok cukup + products.current_stock -= qty
     *   5. update sale_items.qty_delivered
     *   6. update sales.delivery_status (pending -> partial -> delivered)
     *
     * @param array<int,int> $qtyByItem sale_item_id => qty dikirim sekarang
     * @return array{delivery_id:int,do_no:string,delivery_status:string}
     */
    public static function deliver(
        int $saleId,
        string $deliveryDate,
        array $qtyByItem,
        ?string $driverName,
        ?string $vehicleNo,
        ?string $notes,
        ?int $userId
    ): array {
        return Database::transaction(static function () use ($saleId, $deliveryDate, $qtyByItem, $driverName, $vehicleNo, $notes, $userId): array {
            $sale = Database::lockRow('sales', $saleId);
            if ($sale === null) {
                throw new \RuntimeException('Invoice tidak ditemukan.');
            }
            if ($sale['delivery_status'] === 'delivered') {
                throw new \RuntimeException('Semua barang pada invoice ini sudah dikirim.');
            }

            $stmt = Database::pdo()->prepare(
                'SELECT si.*, pr.name AS product_name, pr.sku, pr.current_stock
                 FROM sale_items si
                 JOIN products pr ON pr.id = si.product_id
                 WHERE si.sale_id = ?
                 ORDER BY si.id
                 FOR UPDATE'
            );
            $stmt->execute([$saleId]);
            $items = $stmt->fetchAll();
            if ($items === []) {
                throw new \RuntimeException('Invoice ini tidak memiliki item.');
            }

            $toDeliver = [];
            foreach ($items as $item) {
                $itemId = (int) $item['id'];
                $qty = (int) ($qtyByItem[$itemId] ?? 0);
                if ($qty < 0) {
                    throw new \RuntimeException('Jumlah kirim tidak boleh negatif.');
                }
                if ($qty === 0) {
                    continue;
                }
                $remaining = (int) $item['qty'] - (int) $item['qty_delivered'];
                if ($qty > $remaining) {
                    throw new \RuntimeException(sprintf(
                        'Qty kirim untuk %s (%s) melebihi sisa pesanan (%d).',
                        $item['product_name'],
                        $item['sku'],
                        $remaining
                    ));
                }
                $toDeliver[] = ['item' => $item, 'qty' => $qty];
            }

            if ($toDeliver === []) {
                throw new \RuntimeException('Isi minimal satu kuantitas barang yang dikirim.');
            }

            $doNo = NumberSequence::next('SJ', $deliveryDate);
            $deliveryId = Database::insert('delivery_orders', [
                'do_no'          => $doNo,
                'sale_id'        => $saleId,
                'delivery_date'  => $deliveryDate,
                'driver_name'    => $driverName !== null && trim($driverName) !== '' ? mb_substr(trim($driverName), 0, 100) : null,
                'vehicle_no'     => $vehicleNo !== null && trim($vehicleNo) !== '' ? mb_substr(trim($vehicleNo), 0, 30) : null,
                'notes'          => $notes !== null && trim($notes) !== '' ? $notes : null,
                'created_by'     => $userId,
            ]);

            $movementDate = $deliveryDate . ' ' . date('H:i:s');

            foreach ($toDeliver as $entry) {
                $item = $entry['item'];
                $qty = $entry['qty'];

                Database::insert('delivery_order_items', [
                    'delivery_order_id' => $deliveryId,
                    'sale_item_id'      => (int) $item['id'],
                    'product_id'        => (int) $item['product_id'],
                    'qty_delivered'     => $qty,
                ]);

                // StockService memvalidasi stok cukup, mengurangi current_stock, dan menulis kartu stok OUT.
                StockService::record(
                    (int) $item['product_id'],
                    'out',
                    $qty,
                    'delivery_order',
                    $deliveryId,
                    'Pengiriman barang ' . $doNo . ' (Invoice ' . $sale['invoice_no'] . ')',
                    $userId,
                    null,
                    $movementDate
                );

                Database::execute(
                    'UPDATE sale_items SET qty_delivered = qty_delivered + ? WHERE id = ?',
                    [$qty, (int) $item['id']]
                );
            }

            $row = Database::fetch(
                'SELECT COALESCE(SUM(qty), 0) AS ordered, COALESCE(SUM(qty_delivered), 0) AS delivered
                 FROM sale_items WHERE sale_id = ?',
                [$saleId]
            );
            $ordered = (int) ($row['ordered'] ?? 0);
            $deliveredQty = (int) ($row['delivered'] ?? 0);
            $status = $deliveredQty <= 0 ? 'pending' : ($deliveredQty >= $ordered ? 'delivered' : 'partial');

            Database::update('sales', ['delivery_status' => $status], 'id = :where_id', ['where_id' => $saleId]);

            return ['delivery_id' => $deliveryId, 'do_no' => $doNo, 'delivery_status' => $status];
        });
    }
}
