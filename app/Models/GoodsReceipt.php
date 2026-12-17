<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\NumberSequence;
use App\Services\StockService;

final class GoodsReceipt
{
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT gr.*, p.purchase_no, p.purchase_date, p.supplier_id, p.receipt_status,
                    s.name AS supplier_name, s.code AS supplier_code, s.phone AS supplier_phone, s.address AS supplier_address,
                    u.name AS receiver_name
             FROM goods_receipts gr
             JOIN purchases p ON p.id = gr.purchase_id
             JOIN suppliers s ON s.id = p.supplier_id
             LEFT JOIN users u ON u.id = gr.received_by
             WHERE gr.id = ?',
            [$id]
        );
    }

    /** @return array<int,array> */
    public static function items(int $receiptId): array
    {
        return Database::fetchAll(
            'SELECT gri.*, pi.qty_ordered, pi.unit_price, pi.qty_received AS qty_received_total,
                    pr.sku, pr.name AS product_name, un.symbol AS unit_symbol
             FROM goods_receipt_items gri
             JOIN purchase_items pi ON pi.id = gri.purchase_item_id
             JOIN products pr ON pr.id = gri.product_id
             LEFT JOIN units un ON un.id = pr.unit_id
             WHERE gri.receipt_id = ?
             ORDER BY gri.id',
            [$receiptId]
        );
    }

    /**
     * @return array{rows:array<int,array>,total:int}
     */
    public static function paginate(string $search, int $purchaseId, int $page, int $perPage): array
    {
        $conds = [];
        $params = [];
        if ($search !== '') {
            $conds[] = '(gr.receipt_no LIKE ? OR p.purchase_no LIKE ? OR s.name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        if ($purchaseId > 0) {
            $conds[] = 'gr.purchase_id = ?';
            $params[] = $purchaseId;
        }
        $where = $conds ? ('WHERE ' . implode(' AND ', $conds)) : '';
        $total = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM goods_receipts gr
             JOIN purchases p ON p.id = gr.purchase_id
             JOIN suppliers s ON s.id = p.supplier_id
             $where",
            $params,
            0
        );
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::fetchAll(
            "SELECT gr.*, p.purchase_no, s.name AS supplier_name, u.name AS receiver_name,
                    (SELECT COALESCE(SUM(gri.qty_received), 0) FROM goods_receipt_items gri WHERE gri.receipt_id = gr.id) AS total_qty
             FROM goods_receipts gr
             JOIN purchases p ON p.id = gr.purchase_id
             JOIN suppliers s ON s.id = p.supplier_id
             LEFT JOIN users u ON u.id = gr.received_by
             $where
             ORDER BY gr.receipt_date DESC, gr.id DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Konfirmasi penerimaan barang (penuh atau parsial) untuk sebuah PO.
     * Semua langkah berjalan dalam satu transaksi database:
     *   1. kunci PO & item-itemnya
     *   2. validasi qty diterima tidak melebihi sisa pesanan
     *   3. insert goods_receipts + goods_receipt_items
     *   4. update purchase_items.qty_received
     *   5. StockService: mutasi IN + products.current_stock + buy_price_last
     *   6. update purchases.receipt_status (pending -> partial -> received)
     *
     * @param array<int,int> $qtyByItem purchase_item_id => qty diterima sekarang
     * @return array{receipt_id:int,receipt_no:string,receipt_status:string}
     */
    public static function receive(int $purchaseId, string $receiptDate, array $qtyByItem, ?string $notes, ?int $userId): array
    {
        return Database::transaction(static function () use ($purchaseId, $receiptDate, $qtyByItem, $notes, $userId): array {
            $po = Database::lockRow('purchases', $purchaseId);
            if ($po === null) {
                throw new \RuntimeException('Purchase Order tidak ditemukan.');
            }
            if ($po['receipt_status'] === 'received') {
                throw new \RuntimeException('Semua barang pada PO ini sudah diterima.');
            }

            // Ambil item PO yang masih punya sisa.
            $stmt = Database::pdo()->prepare(
                'SELECT pi.*, pr.name AS product_name, pr.sku
                 FROM purchase_items pi
                 JOIN products pr ON pr.id = pi.product_id
                 WHERE pi.purchase_id = ?
                 ORDER BY pi.id
                 FOR UPDATE'
            );
            $stmt->execute([$purchaseId]);
            $items = $stmt->fetchAll();
            if ($items === []) {
                throw new \RuntimeException('PO ini tidak memiliki item.');
            }

            $toReceive = [];
            foreach ($items as $item) {
                $itemId = (int) $item['id'];
                $qty = (int) ($qtyByItem[$itemId] ?? 0);
                if ($qty < 0) {
                    throw new \RuntimeException('Jumlah diterima tidak boleh negatif.');
                }
                if ($qty === 0) {
                    continue;
                }
                $remaining = (int) $item['qty_ordered'] - (int) $item['qty_received'];
                if ($qty > $remaining) {
                    throw new \RuntimeException(sprintf(
                        'Qty diterima untuk %s (%s) melebihi sisa pesanan (%d).',
                        $item['product_name'],
                        $item['sku'],
                        $remaining
                    ));
                }
                $toReceive[] = ['item' => $item, 'qty' => $qty];
            }

            if ($toReceive === []) {
                throw new \RuntimeException('Isi minimal satu kuantitas barang yang diterima.');
            }

            $receiptNo = NumberSequence::next('GRN', $receiptDate);
            $receiptId = Database::insert('goods_receipts', [
                'receipt_no'   => $receiptNo,
                'purchase_id'  => $purchaseId,
                'receipt_date' => $receiptDate,
                'received_by'  => $userId,
                'notes'        => $notes !== null && trim($notes) !== '' ? $notes : null,
            ]);

            $movementDate = $receiptDate . ' ' . date('H:i:s');

            foreach ($toReceive as $entry) {
                $item = $entry['item'];
                $qty = $entry['qty'];

                Database::insert('goods_receipt_items', [
                    'receipt_id'       => $receiptId,
                    'purchase_item_id' => (int) $item['id'],
                    'product_id'       => (int) $item['product_id'],
                    'qty_received'     => $qty,
                ]);

                Database::execute(
                    'UPDATE purchase_items SET qty_received = qty_received + ? WHERE id = ?',
                    [$qty, (int) $item['id']]
                );

                StockService::record(
                    (int) $item['product_id'],
                    'in',
                    $qty,
                    'goods_receipt',
                    $receiptId,
                    'Penerimaan barang ' . $receiptNo . ' (PO ' . $po['purchase_no'] . ')',
                    $userId,
                    (float) $item['unit_price'],
                    $movementDate
                );
            }

            // Tentukan status penerimaan PO.
            $row = Database::fetch(
                'SELECT COALESCE(SUM(qty_ordered), 0) AS ordered, COALESCE(SUM(qty_received), 0) AS received
                 FROM purchase_items WHERE purchase_id = ?',
                [$purchaseId]
            );
            $ordered = (int) ($row['ordered'] ?? 0);
            $received = (int) ($row['received'] ?? 0);
            $receiptStatus = $received <= 0 ? 'pending' : ($received >= $ordered ? 'received' : 'partial');

            Database::update('purchases', ['receipt_status' => $receiptStatus], 'id = :where_id', ['where_id' => $purchaseId]);

            return ['receipt_id' => $receiptId, 'receipt_no' => $receiptNo, 'receipt_status' => $receiptStatus];
        });
    }
}
