<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class SalesPerson
{
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT sp.*, u.name AS user_name, u.username
             FROM sales_persons sp
             LEFT JOIN users u ON u.id = sp.user_id
             WHERE sp.id = ?',
            [$id]
        );
    }

    /** @return array<int,array> */
    public static function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM sales_persons';
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        return Database::fetchAll($sql . ' ORDER BY name');
    }

    /**
     * @return array{rows:array<int,array>,total:int}
     */
    public static function paginate(string $search, int $page, int $perPage): array
    {
        $conds = [];
        $params = [];
        if ($search !== '') {
            $conds[] = '(sp.code LIKE ? OR sp.name LIKE ? OR sp.phone LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        $where = $conds !== [] ? 'WHERE ' . implode(' AND ', $conds) : '';
        $total = (int) Database::fetchValue("SELECT COUNT(*) FROM sales_persons sp $where", $params, 0);
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::fetchAll(
            "SELECT sp.*,
                    (SELECT COUNT(*) FROM sales s WHERE s.sales_person_id = sp.id) AS invoice_count,
                    (SELECT COALESCE(SUM(s.total_amount - s.return_amount), 0) FROM sales s WHERE s.sales_person_id = sp.id) AS omzet,
                    (SELECT COUNT(*) FROM buyers b WHERE b.sales_person_id = sp.id) AS buyer_count
             FROM sales_persons sp
             $where
             ORDER BY sp.name
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    public static function create(array $data): int
    {
        return Database::insert('sales_persons', [
            'code'         => $data['code'],
            'name'         => $data['name'],
            'phone'        => $data['phone'] !== '' ? $data['phone'] : null,
            'email'        => $data['email'] !== '' ? $data['email'] : null,
            'user_id'      => (int) ($data['user_id'] ?? 0) > 0 ? (int) $data['user_id'] : null,
            'default_rate' => (float) ($data['default_rate'] ?? 0),
            'joined_at'    => $data['joined_at'] !== '' ? $data['joined_at'] : null,
            'is_active'    => isset($data['is_active']) ? (int) $data['is_active'] : 1,
            'notes'        => $data['notes'] !== '' ? $data['notes'] : null,
        ]);
    }

    public static function update(int $id, array $data): void
    {
        Database::update('sales_persons', [
            'code'         => $data['code'],
            'name'         => $data['name'],
            'phone'        => $data['phone'] !== '' ? $data['phone'] : null,
            'email'        => $data['email'] !== '' ? $data['email'] : null,
            'user_id'      => (int) ($data['user_id'] ?? 0) > 0 ? (int) $data['user_id'] : null,
            'default_rate' => (float) ($data['default_rate'] ?? 0),
            'joined_at'    => $data['joined_at'] !== '' ? $data['joined_at'] : null,
            'is_active'    => isset($data['is_active']) ? (int) $data['is_active'] : 0,
            'notes'        => $data['notes'] !== '' ? $data['notes'] : null,
        ], 'id = :where_id', ['where_id' => $id]);
    }

    public static function delete(int $id): bool
    {
        $used = (int) Database::fetchValue('SELECT COUNT(*) FROM sales WHERE sales_person_id = ?', [$id], 0);
        if ($used > 0) {
            return false;
        }
        Database::execute('UPDATE buyers SET sales_person_id = NULL WHERE sales_person_id = ?', [$id]);
        Database::execute('DELETE FROM sales_persons WHERE id = ?', [$id]);
        return true;
    }

    public static function count(): int
    {
        return (int) Database::fetchValue('SELECT COUNT(*) FROM sales_persons WHERE is_active = 1', [], 0);
    }
}
