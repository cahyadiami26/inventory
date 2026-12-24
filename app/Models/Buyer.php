<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Buyer
{
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM buyers WHERE id = ?', [$id]);
    }

    public static function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM buyers';
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY name';
        return Database::fetchAll($sql);
    }

    /**
     * @return array{rows:array<int,array>,total:int}
     */
    public static function paginate(string $search, string $type, int $page, int $perPage): array
    {
        $conds = [];
        $params = [];
        if ($search !== '') {
            $conds[] = '(b.name LIKE ? OR b.code LIKE ? OR b.phone LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        if ($type === 'retail' || $type === 'grosir') {
            $conds[] = 'b.type = ?';
            $params[] = $type;
        }
        $where = $conds ? ('WHERE ' . implode(' AND ', $conds)) : '';
        $total = (int) Database::fetchValue("SELECT COUNT(*) FROM buyers b $where", $params, 0);
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::fetchAll(
            "SELECT b.*, sp.name AS sales_person_name,
                    (SELECT COALESCE(SUM((s.total_amount - s.return_amount) - s.paid_amount), 0) FROM sales s WHERE s.buyer_id = b.id AND s.payment_status <> 'paid') AS receivable,
                    (SELECT COUNT(*) FROM sales s WHERE s.buyer_id = b.id) AS sale_count
             FROM buyers b
             LEFT JOIN sales_persons sp ON sp.id = b.sales_person_id
             $where
             ORDER BY b.name
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    public static function create(array $data): int
    {
        return Database::insert('buyers', [
            'code'         => $data['code'],
            'name'         => $data['name'],
            'type'         => $data['type'],
            'phone'        => $data['phone'] ?: null,
            'address'      => $data['address'] ?: null,
            'credit_limit' => $data['credit_limit'] ?? 0,
            'sales_person_id' => (int) ($data['sales_person_id'] ?? 0) > 0 ? (int) $data['sales_person_id'] : null,
            'is_active'    => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ]);
    }

    public static function update(int $id, array $data): void
    {
        Database::update('buyers', [
            'code'         => $data['code'],
            'name'         => $data['name'],
            'type'         => $data['type'],
            'phone'        => $data['phone'] ?: null,
            'address'      => $data['address'] ?: null,
            'credit_limit' => $data['credit_limit'] ?? 0,
            'sales_person_id' => (int) ($data['sales_person_id'] ?? 0) > 0 ? (int) $data['sales_person_id'] : null,
            'is_active'    => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ], 'id = :where_id', ['where_id' => $id]);
    }

    public static function delete(int $id): bool
    {
        $used = (int) Database::fetchValue('SELECT COUNT(*) FROM sales WHERE buyer_id = ?', [$id], 0);
        if ($used > 0) {
            return false;
        }
        Database::execute('DELETE FROM buyers WHERE id = ?', [$id]);
        return true;
    }

    public static function count(): int
    {
        return (int) Database::fetchValue('SELECT COUNT(*) FROM buyers', [], 0);
    }
}
