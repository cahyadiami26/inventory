<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Unit
{
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM units WHERE id = ?', [$id]);
    }

    /** @return array<int,array> */
    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT u.*, (SELECT COUNT(*) FROM products p WHERE p.unit_id = u.id) AS product_count
             FROM units u ORDER BY u.name'
        );
    }

    public static function create(array $data): int
    {
        return Database::insert('units', [
            'name'   => $data['name'],
            'symbol' => $data['symbol'],
        ]);
    }

    public static function update(int $id, array $data): void
    {
        Database::update('units', [
            'name'   => $data['name'],
            'symbol' => $data['symbol'],
        ], 'id = :where_id', ['where_id' => $id]);
    }

    public static function delete(int $id): bool
    {
        $used = (int) Database::fetchValue('SELECT COUNT(*) FROM products WHERE unit_id = ?', [$id], 0);
        if ($used > 0) {
            return false;
        }
        Database::execute('DELETE FROM units WHERE id = ?', [$id]);
        return true;
    }
}
