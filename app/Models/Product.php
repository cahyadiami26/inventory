<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Product
{
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT p.*, c.name AS category_name, u.name AS unit_name, u.symbol AS unit_symbol
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN units u ON u.id = p.unit_id
             WHERE p.id = ?',
            [$id]
        );
    }

    public static function findBySku(string $sku): ?array
    {
        return Database::fetch('SELECT * FROM products WHERE sku = ?', [$sku]);
    }

    /** @return array<int,array> */
    public static function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT p.*, c.name AS category_name, u.symbol AS unit_symbol
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN units u ON u.id = p.unit_id';
        if ($onlyActive) {
            $sql .= ' WHERE p.is_active = 1';
        }
        $sql .= ' ORDER BY p.name';
        return Database::fetchAll($sql);
    }

    /**
     * @return array{rows:array<int,array>,total:int}
     */
    public static function paginate(string $search, ?int $categoryId, string $stockFilter, int $page, int $perPage): array
    {
        $conds = [];
        $params = [];
        if ($search !== '') {
            $conds[] = '(p.name LIKE ? OR p.sku LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like);
        }
        if ($categoryId !== null && $categoryId > 0) {
            $conds[] = 'p.category_id = ?';
            $params[] = $categoryId;
        }
        if ($stockFilter === 'low') {
            $conds[] = 'p.min_stock > 0 AND p.current_stock <= p.min_stock';
        } elseif ($stockFilter === 'out') {
            $conds[] = 'p.current_stock <= 0';
        }
        $where = $conds ? ('WHERE ' . implode(' AND ', $conds)) : '';
        $total = (int) Database::fetchValue("SELECT COUNT(*) FROM products p $where", $params, 0);
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::fetchAll(
            "SELECT p.*, c.name AS category_name, u.name AS unit_name, u.symbol AS unit_symbol
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN units u ON u.id = p.unit_id
             $where
             ORDER BY p.name
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    public static function create(array $data, ?int $userId = null): int
    {
        return Database::transaction(static function () use ($data, $userId): int {
            $id = Database::insert('products', [
                'sku'                   => $data['sku'],
                'name'                  => $data['name'],
                'category_id'           => !empty($data['category_id']) ? (int) $data['category_id'] : null,
                'unit_id'               => !empty($data['unit_id']) ? (int) $data['unit_id'] : null,
                'buy_price_last'        => $data['buy_price_last'] ?? 0,
                'sell_price_retail'     => $data['sell_price_retail'] ?? 0,
                'sell_price_wholesale'  => $data['sell_price_wholesale'] ?? 0,
                'current_stock'         => 0,
                'min_stock'             => (int) ($data['min_stock'] ?? 0),
                'is_active'             => isset($data['is_active']) ? (int) $data['is_active'] : 1,
            ]);

            // Stok awal (opsional) dicatat sebagai mutasi 'opening' agar kartu stok konsisten.
            $opening = (int) ($data['opening_stock'] ?? 0);
            if ($opening > 0) {
                Database::insert('stock_movements', [
                    'product_id'     => $id,
                    'movement_date'  => date('Y-m-d H:i:s'),
                    'type'           => 'in',
                    'qty'            => $opening,
                    'stock_before'   => 0,
                    'stock_after'    => $opening,
                    'reference_type' => 'opening',
                    'reference_id'   => null,
                    'notes'          => 'Stok awal saat barang dibuat',
                    'created_by'     => $userId,
                ]);
                Database::update('products', ['current_stock' => $opening], 'id = :where_id', ['where_id' => $id]);
            }
            return $id;
        });
    }

    /** Update data master saja — `current_stock` tidak pernah diubah dari sini. */
    public static function update(int $id, array $data): void
    {
        Database::update('products', [
            'sku'                  => $data['sku'],
            'name'                 => $data['name'],
            'category_id'          => !empty($data['category_id']) ? (int) $data['category_id'] : null,
            'unit_id'              => !empty($data['unit_id']) ? (int) $data['unit_id'] : null,
            'buy_price_last'       => $data['buy_price_last'] ?? 0,
            'sell_price_retail'    => $data['sell_price_retail'] ?? 0,
            'sell_price_wholesale' => $data['sell_price_wholesale'] ?? 0,
            'min_stock'            => (int) ($data['min_stock'] ?? 0),
            'is_active'            => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ], 'id = :where_id', ['where_id' => $id]);
    }

    public static function delete(int $id): bool
    {
        $refs = (int) Database::fetchValue(
            'SELECT (SELECT COUNT(*) FROM purchase_items WHERE product_id = ?)
                  + (SELECT COUNT(*) FROM sale_items WHERE product_id = ?)
                  + (SELECT COUNT(*) FROM stock_movements WHERE product_id = ?)',
            [$id, $id, $id],
            0
        );
        if ($refs > 0) {
            return false;
        }
        Database::execute('DELETE FROM products WHERE id = ?', [$id]);
        return true;
    }

    /** Jumlah produk dengan stok di bawah/ sama dengan minimum. */
    public static function lowStockCount(): int
    {
        return (int) Database::fetchValue(
            'SELECT COUNT(*) FROM products WHERE is_active = 1 AND min_stock > 0 AND current_stock <= min_stock',
            [],
            0
        );
    }
}
