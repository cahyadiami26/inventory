<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\View;

final class DashboardController
{
    public function index(Request $request): void
    {
        $this->ensureInstalled();

        $data = [
            'title' => 'Dashboard',
            'activeRoute' => 'dashboard',
            'stats' => $this->stats(),
            'movementSeries' => $this->movementSeries(),
            'latestMovements' => $this->latestMovements(),
            'pendingPurchases' => $this->pendingPurchases(),
            'pendingSales' => $this->pendingSales(),
            'receivables' => $this->receivablesSummary(),
        ];

        View::render('dashboard/index', $data);
    }

    /** Halaman placeholder untuk modul yang belum aktif (batch berikutnya). */
    public function placeholder(Request $request, string $route): void
    {
        $menuItem = null;
        foreach (require ROOT_PATH . '/config/menu.php' as $group) {
            foreach ($group['items'] as $item) {
                if ($item['route'] === $route) {
                    $menuItem = $item + ['group' => $group['group']];
                }
            }
        }
        $requestedRoute = (string) ($_GET['route'] ?? $route);

        View::render('placeholder', [
            'title' => $menuItem['label'] ?? 'Modul',
            'activeRoute' => $requestedRoute,
            'menuItem' => $menuItem,
        ]);
    }

    private function ensureInstalled(): void
    {
        try {
            Database::fetchValue('SELECT COUNT(*) FROM users');
        } catch (\Throwable $e) {
            redirect_to_installer($e);
        }
    }

    private function stats(): array
    {
        $inventoryValue = (float) Database::fetchValue(
            'SELECT COALESCE(SUM(current_stock * buy_price_last), 0) FROM products WHERE is_active = 1',
            [],
            0
        );
        $activeSkus = (int) Database::fetchValue('SELECT COUNT(*) FROM products WHERE is_active = 1', [], 0);

        $poWaiting = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM purchases WHERE receipt_status IN ('pending','partial')",
            [],
            0
        );
        $poPartial = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM purchases WHERE receipt_status = 'partial'",
            [],
            0
        );

        $saleReady = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM sales WHERE delivery_status IN ('pending','partial')",
            [],
            0
        );

        // Sisa tagihan dihitung netto setelah retur (total − retur − dibayar).
        $totalReceivable = (float) Database::fetchValue(
            "SELECT COALESCE(SUM(GREATEST(0, total_amount - return_amount - paid_amount)), 0)
               FROM sales WHERE payment_status <> 'paid'",
            [],
            0
        );
        $totalPayable = (float) Database::fetchValue(
            "SELECT COALESCE(SUM(GREATEST(0, total_amount - return_amount - paid_amount)), 0)
               FROM purchases WHERE payment_status <> 'paid'",
            [],
            0
        );

        // Retur posted bulan berjalan (RTS + RTP).
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        $returCount = 0;
        $returAmount = 0.0;
        foreach (['purchase_returns' => 'purchase', 'sale_returns' => 'sale'] as $table => $direction) {
            $row = Database::fetch(
                "SELECT COUNT(*) AS c, COALESCE(SUM(total_amount), 0) AS total
                   FROM `$table` WHERE status = 'posted' AND return_date BETWEEN ? AND ?",
                [$monthStart, $monthEnd]
            );
            $returCount += (int) ($row['c'] ?? 0);
            $returAmount += (float) ($row['total'] ?? 0);
        }
        $dueSoon = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM sales WHERE payment_status <> 'paid' AND due_date IS NOT NULL AND due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)",
            [],
            0
        );

        $lowStock = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM products WHERE is_active = 1 AND min_stock > 0 AND current_stock <= min_stock',
            [],
            0
        );

        return [
            'inventory_value' => $inventoryValue,
            'active_skus' => $activeSkus,
            'po_waiting' => $poWaiting,
            'po_partial' => $poPartial,
            'sale_ready' => $saleReady,
            'total_receivable' => $totalReceivable,
            'total_payable' => $totalPayable,
            'due_soon' => $dueSoon,
            'low_stock' => $lowStock,
            'retur_count' => $returCount,
            'retur_amount' => $returAmount,
        ];
    }

    /** 7 hari terakhir: total qty IN vs OUT per hari. */
    private function movementSeries(): array
    {
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} day"));
            $days[$date] = ['date' => $date, 'label' => day_label($date), 'in' => 0, 'out' => 0];
        }

        $rows = Database::fetchAll(
            "SELECT DATE(movement_date) AS d, type, COALESCE(SUM(qty), 0) AS total
             FROM stock_movements
             WHERE movement_date >= ? AND type IN ('in','out')
             GROUP BY DATE(movement_date), type",
            [date('Y-m-d', strtotime('-6 day')) . ' 00:00:00']
        );
        foreach ($rows as $row) {
            $d = (string) $row['d'];
            if (isset($days[$d])) {
                $days[$d][$row['type']] = (int) $row['total'];
            }
        }

        $max = 1;
        foreach ($days as $day) {
            $max = max($max, $day['in'], $day['out']);
        }
        foreach ($days as &$day) {
            $day['in_pct'] = (int) round($day['in'] / $max * 100);
            $day['out_pct'] = (int) round($day['out'] / $max * 100);
        }
        unset($day);

        $totalIn = array_sum(array_column($days, 'in'));
        $totalOut = array_sum(array_column($days, 'out'));

        return ['days' => array_values($days), 'total_in' => $totalIn, 'total_out' => $totalOut];
    }

    private function latestMovements(): array
    {
        return Database::fetchAll(
            "SELECT sm.id, sm.movement_date, sm.type, sm.qty, sm.notes, sm.reference_type, sm.reference_id,
                    p.sku, p.name AS product_name, u.symbol AS unit_symbol,
                    CASE sm.reference_type
                        WHEN 'goods_receipt' THEN (SELECT gr.receipt_no FROM goods_receipts gr WHERE gr.id = sm.reference_id)
                        WHEN 'delivery_order' THEN (SELECT d.do_no FROM delivery_orders d WHERE d.id = sm.reference_id)
                        WHEN 'adjustment' THEN (SELECT sa.adjustment_no FROM stock_adjustments sa WHERE sa.id = sm.reference_id)
                        ELSE NULL
                    END AS doc_no,
                    CASE sm.reference_type
                        WHEN 'goods_receipt' THEN (SELECT pu.purchase_no FROM goods_receipts gr JOIN purchases pu ON pu.id = gr.purchase_id WHERE gr.id = sm.reference_id)
                        WHEN 'delivery_order' THEN (SELECT s.invoice_no FROM delivery_orders d JOIN sales s ON s.id = d.sale_id WHERE d.id = sm.reference_id)
                        ELSE NULL
                    END AS ref_no
             FROM stock_movements sm
             JOIN products p ON p.id = sm.product_id
             LEFT JOIN units u ON u.id = p.unit_id
             ORDER BY sm.movement_date DESC, sm.id DESC
             LIMIT 5"
        );
    }

    private function pendingPurchases(): array
    {
        return Database::fetchAll(
            "SELECT pu.id, pu.purchase_no, pu.receipt_status, pu.payment_status, pu.total_amount, pu.paid_amount,
                    s.name AS supplier_name,
                    COALESCE(SUM(pi.qty_ordered), 0) AS qty_ordered,
                    COALESCE(SUM(pi.qty_received), 0) AS qty_received
             FROM purchases pu
             JOIN suppliers s ON s.id = pu.supplier_id
             LEFT JOIN purchase_items pi ON pi.purchase_id = pu.id
             WHERE pu.receipt_status IN ('pending','partial')
             GROUP BY pu.id
             ORDER BY pu.purchase_date DESC, pu.id DESC
             LIMIT 5"
        );
    }

    private function pendingSales(): array
    {
        return Database::fetchAll(
            "SELECT s.id, s.invoice_no, s.delivery_status, s.payment_status, s.total_amount, s.paid_amount,
                    b.name AS buyer_name,
                    (SELECT MAX(d.do_no) FROM delivery_orders d WHERE d.sale_id = s.id) AS last_do_no
             FROM sales s
             JOIN buyers b ON b.id = s.buyer_id
             WHERE s.delivery_status IN ('pending','partial')
                OR s.payment_status <> 'paid'
             ORDER BY s.sale_date DESC, s.id DESC
             LIMIT 5"
        );
    }

    private function receivablesSummary(): array
    {
        $saleTotal = (float) Database::fetchValue('SELECT COALESCE(SUM(total_amount), 0) FROM sales', [], 0);
        $salePaid = (float) Database::fetchValue('SELECT COALESCE(SUM(paid_amount), 0) FROM sales', [], 0);
        $purchaseTotal = (float) Database::fetchValue('SELECT COALESCE(SUM(total_amount), 0) FROM purchases', [], 0);
        $purchasePaid = (float) Database::fetchValue('SELECT COALESCE(SUM(paid_amount), 0) FROM purchases', [], 0);

        $receivable = max(0, $saleTotal - $salePaid);
        $payable = max(0, $purchaseTotal - $purchasePaid);

        return [
            'receivable_total' => $receivable,
            'receivable_gross' => $saleTotal,
            'receivable_pct' => $saleTotal > 0 ? (int) round($salePaid / $saleTotal * 100) : 0,
            'payable_total' => $payable,
            'payable_gross' => $purchaseTotal,
            'payable_pct' => $purchaseTotal > 0 ? (int) round($purchasePaid / $purchaseTotal * 100) : 0,
        ];
    }
}
