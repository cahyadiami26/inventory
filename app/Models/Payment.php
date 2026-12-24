<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\PaymentService;

final class Payment
{
    /** @return array<int,array> riwayat pembayaran sebuah dokumen */
    public static function forReference(string $referenceType, int $referenceId): array
    {
        return Database::fetchAll(
            'SELECT pay.*, u.name AS creator_name
             FROM payments pay
             LEFT JOIN users u ON u.id = pay.created_by
             WHERE pay.reference_type = ? AND pay.reference_id = ?
             ORDER BY pay.payment_date, pay.id',
            [$referenceType, $referenceId]
        );
    }

    /**
     * Daftar dokumen yang masih punya sisa tagihan (hutang/piutang) untuk halaman Hutang & Piutang.
     *
     * @param string $kind 'purchase' (hutang usaha) atau 'sale' (piutang usaha)
     * @return array<int,array>
     */
    public static function outstanding(string $kind, string $search, string $statusFilter): array
    {
        $params = [];
        if ($kind === PaymentService::TYPE_SALE) {
            $sql = "SELECT s.id AS doc_id, s.invoice_no AS doc_no, s.sale_date AS doc_date, s.due_date,
                           (s.total_amount - s.return_amount) AS total_amount, s.return_amount,
                           s.paid_amount, s.payment_status, s.delivery_status,
                           b.name AS party_name, b.type AS party_type, b.phone AS party_phone
                    FROM sales s
                    JOIN buyers b ON b.id = s.buyer_id
                    WHERE s.payment_status <> 'paid'";
            $searchCond = '(s.invoice_no LIKE ? OR b.name LIKE ?)';
            $statusCol = 's.payment_status';
        } else {
            $sql = "SELECT p.id AS doc_id, p.purchase_no AS doc_no, p.purchase_date AS doc_date, p.due_date,
                           (p.total_amount - p.return_amount) AS total_amount, p.return_amount,
                           p.paid_amount, p.payment_status, p.receipt_status,
                           s.name AS party_name, 'supplier' AS party_type, s.phone AS party_phone
                    FROM purchases p
                    JOIN suppliers s ON s.id = p.supplier_id
                    WHERE p.payment_status <> 'paid'";
            $searchCond = '(p.purchase_no LIKE ? OR s.name LIKE ?)';
            $statusCol = 'p.payment_status';
        }

        if ($search !== '') {
            $sql .= ' AND ' . $searchCond;
            $like = '%' . $search . '%';
            array_push($params, $like, $like);
        }
        if (in_array($statusFilter, ['unpaid', 'partial'], true)) {
            $sql .= ' AND ' . $statusCol . ' = ?';
            $params[] = $statusFilter;
        }
        $sql .= ' ORDER BY due_date IS NULL, due_date ASC, doc_date DESC, doc_id DESC';
        return Database::fetchAll($sql, $params);
    }

    /** Riwayat pembayaran terbaru (lintas dokumen) untuk halaman Hutang & Piutang. */
    public static function recent(string $kind, int $limit = 10): array
    {
        $limit = max(1, $limit);
        $rows = Database::fetchAll(
            "SELECT pay.*, u.name AS creator_name
             FROM payments pay
             LEFT JOIN users u ON u.id = pay.created_by
             WHERE pay.reference_type = ?
             ORDER BY pay.id DESC
             LIMIT $limit",
            [$kind]
        );
        foreach ($rows as &$row) {
            if ($kind === PaymentService::TYPE_SALE) {
                $doc = Database::fetch('SELECT invoice_no AS doc_no FROM sales WHERE id = ?', [(int) $row['reference_id']]);
            } else {
                $doc = Database::fetch('SELECT purchase_no AS doc_no FROM purchases WHERE id = ?', [(int) $row['reference_id']]);
            }
            $row['doc_no'] = $doc['doc_no'] ?? ('#' . $row['reference_id']);
            $row['doc_exists'] = $doc !== null;
        }
        unset($row);
        return $rows;
    }
}
