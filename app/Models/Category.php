<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Category
{
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    /** @return array<int,array> */
    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
             FROM categories c ORDER BY c.name'
        );
    }

    public static function create(array $data): int
    {
        return Database::insert('categories', [
            'name'        => $data['name'],
            'description' => $data['description'] ?: null,
        ]);
    }

    public static function update(int $id, array $data): void
    {
        Database::update('categories', [
            'name'        => $data['name'],
            'description' => $data['description'] ?: null,
        ], 'id = :where_id', ['where_id' => $id]);
    }

    public static function delete(int $id): bool
    {
        $used = (int) Database::fetchValue('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id], 0);
        if ($used > 0) {
            return false;
        }
        Database::execute('DELETE FROM categories WHERE id = ?', [$id]);
        return true;
    }
}
