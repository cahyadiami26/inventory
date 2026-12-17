<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Satu-satunya pintu untuk mengubah stok barang.
 * Setiap perubahan selalu menulis kartu stok (stock_movements) dengan
 * stock_before / stock_after, sehingga riwayat dapat diaudit.
 *
 * Harus dipanggil di dalam transaksi database (Database::transaction).
 */
final class StockService
{
    /**
     * Catat mutasi stok dan perbarui products.current_stock.
     *
     * @param string $type 'in' | 'out' | 'adjustment'
     * @param string $referenceType 'goods_receipt' | 'delivery_order' | 'adjustment' | 'opening' | 'sale'
     * @param float|null $unitCost bila diisi dan $type='in', memperbarui buy_price_last (harga beli terakhir)
     * @return array{movement_id:int,stock_before:int,stock_after:int}
     */
    public static function record(
        int $productId,
        string $type,
        int $qty,
        string $referenceType,
        ?int $referenceId,
        ?string $notes,
        ?int $userId,
        ?float $unitCost = null,
        ?string $movementDate = null
    ): array {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Jumlah mutasi stok harus lebih besar dari 0.');
        }
        if (!in_array($type, ['in', 'out', 'adjustment'], true)) {
            throw new \InvalidArgumentException('Tipe mutasi stok tidak valid: ' . $type);
        }

        // Kunci baris produk agar dua request bersamaan tidak menghasilkan stok salah.
        $product = Database::lockRow('products', $productId);
        if ($product === null) {
            throw new \RuntimeException('Barang dengan ID ' . $productId . ' tidak ditemukan.');
        }

        $before = (int) $product['current_stock'];
        if ($type === 'out') {
            if ($before < $qty) {
                throw new \RuntimeException(sprintf(
                    'Stok tidak cukup untuk %s (%s). Tersedia: %d, dibutuhkan: %d.',
                    $product['name'],
                    $product['sku'],
                    $before,
                    $qty
                ));
            }
            $after = $before - $qty;
        } else {
            $after = $before + $qty;
        }

        $update = ['current_stock' => $after];
        if ($unitCost !== null && $unitCost > 0 && $type === 'in') {
            $update['buy_price_last'] = $unitCost;
        }
        Database::update('products', $update, 'id = :where_id', ['where_id' => $productId]);

        $movementId = Database::insert('stock_movements', [
            'product_id'     => $productId,
            'movement_date'  => $movementDate ?? date('Y-m-d H:i:s'),
            'type'           => $type,
            'qty'            => $qty,
            'stock_before'   => $before,
            'stock_after'    => $after,
            'reference_type' => $referenceType,
            'reference_id'   => $referenceId,
            'notes'          => $notes !== null && $notes !== '' ? mb_substr($notes, 0, 255) : null,
            'created_by'     => $userId,
        ]);

        return ['movement_id' => $movementId, 'stock_before' => $before, 'stock_after' => $after];
    }
}
