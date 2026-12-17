<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Supplier
{
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM suppliers WHERE id = ?', [$id]);
    }

    public static function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM suppliers';
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY name';
        return Database::fetchAll($sql);
    }

    /**
     * @return array{rows:array<int,array>,total:int}
     */
    public static function paginate(string $search, int $page, int $perPage): array
    {
        $where = '';
        $params = [];
        if ($search !== '') {
            $where = 'WHERE s.name LIKE ? OR s.code LIKE ? OR s.phone LIKE ?';
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
        }
        $total = (int) Database::fetchValue("SELECT COUNT(*) FROM suppliers s $where", $params, 0);
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::fetchAll(
            "SELECT s.*,
                    (SELECT COUNT(*) FROM purchases p WHERE p.supplier_id = s.id) AS purchase_count,
                    (SELECT COALESCE(SUM(p.total_amount - p.paid_amount), 0) FROM purchases p WHERE p.supplier_id = s.id AND p.payment_status <> 'paid') AS outstanding
             FROM suppliers s
             $where
             ORDER BY s.name
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    public static function create(array $data): int
    {
        return Database::insert('suppliers', [
            'code'      => $data['code'],
            'name'      => $data['name'],
            'phone'     => $data['phone'] ?: null,
            'address'   => $data['address'] ?: null,
            'notes'     => $data['notes'] ?: null,
            'is_active' => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ]);
    }

    public static function update(int $id, array $data): void
    {
        Database::update('suppliers', [
            'code'      => $data['code'],
            'name'      => $data['name'],
            'phone'     => $data['phone'] ?: null,
            'address'   => $data['address'] ?: null,
            'notes'     => $data['notes'] ?: null,
            'is_active' => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ], 'id = :where_id', ['where_id' => $id]);
    }

    public static function delete(int $id): bool
    {
        $used = (int) Database::fetchValue('SELECT COUNT(*) FROM purchases WHERE supplier_id = ?', [$id], 0);
        if ($used > 0) {
            return false;
        }
        Database::execute('DELETE FROM suppliers WHERE id = ?', [$id]);
        return true;
    }

    public static function count(): int
    {
        return (int) Database::fetchValue('SELECT COUNT(*) FROM suppliers', [], 0);
    }
}
