<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Query & agregasi untuk modul Laporan (Batch 6):
 * pembelian, penjualan, hutang, piutang, kas, dan stok barang.
 */
final class Report
{
    /** @var array<int,string> */
    private const MONTHS = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /**
     * Normalisasi filter periode menjadi rentang tanggal.
     *
     * @return array{period:string,month:string,year:string,date_from:?string,date_to:?string,label:string,slug:string}
     */
    public static function resolveRange(string $period, string $month, string $year, string $from, string $to): array
    {
        $now = time();
        $currentMonth = date('Y-m', $now);
        $currentYear = date('Y', $now);

        if (!in_array($period, ['month', 'year', 'custom', 'all'], true)) {
            $period = 'month';
        }
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : $currentMonth;
        $year = preg_match('/^\d{4}$/', $year) ? $year : $currentYear;

        if ($period === 'month') {
            $dateFrom = $month . '-01';
            $dateTo = date('Y-m-t', strtotime($dateFrom));
            $ts = (int) strtotime($dateFrom);
            $label = self::MONTHS[(int) date('n', $ts)] . ' ' . date('Y', $ts);
            $slug = $month;
        } elseif ($period === 'year') {
            $dateFrom = $year . '-01-01';
            $dateTo = $year . '-12-31';
            $label = 'Tahun ' . $year;
            $slug = $year;
        } elseif ($period === 'all') {
            $dateFrom = null;
            $dateTo = null;
            $label = 'Semua periode';
            $slug = 'semua';
        } else {
            $isDate = static function (string $d): bool {
                return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
            };
            $from = $isDate($from) ? $from : date('Y-m-01', $now);
            $to = $isDate($to) ? $to : date('Y-m-d', $now);
            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }
            $dateFrom = $from;
            $dateTo = $to;
            $label = date_id($from) . ' – ' . date_id($to);
            $slug = $from === $to ? $from : $from . '_' . $to;
        }

        return [
            'period' => $period,
            'month' => $month,
            'year' => $year,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'label' => $label,
            'slug' => $slug,
        ];
    }

    /**
     * Laporan Pembelian: No. Nota, Tanggal, Supplier, Total, Terbayar, Sisa, Status.
     *
     * @return array{rows:array<int,array>,totals:array{count:int,total:float,paid:float,remaining:float}}
     */
    public static function purchases(?string $dateFrom, ?string $dateTo, int $supplierId): array
    {
        $conds = [];
        $params = [];
        if ($dateFrom !== null && $dateFrom !== '') {
            $conds[] = 'p.purchase_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== null && $dateTo !== '') {
            $conds[] = 'p.purchase_date <= ?';
            $params[] = $dateTo;
        }
        if ($supplierId > 0) {
            $conds[] = 'p.supplier_id = ?';
            $params[] = $supplierId;
        }
        $where = $conds !== [] ? 'WHERE ' . implode(' AND ', $conds) : '';
        $rows = Database::fetchAll(
            "SELECT p.id, p.purchase_no, p.purchase_date, p.due_date, p.total_amount, p.return_amount, p.paid_amount,
                    p.payment_status, p.receipt_status,
                    s.name AS supplier_name, s.code AS supplier_code
             FROM purchases p
             JOIN suppliers s ON s.id = p.supplier_id
             $where
             ORDER BY p.purchase_date ASC, p.id ASC",
            $params
        );
        $totals = self::totalsFromRows($rows);
        return ['rows' => $rows, 'totals' => $totals];
    }

    /**
     * Laporan Penjualan: No. Invoice, Tanggal, Buyer, Total, Terbayar, Sisa, Status.
     *
     * @return array{rows:array<int,array>,totals:array{count:int,total:float,paid:float,remaining:float}}
     */
    public static function sales(?string $dateFrom, ?string $dateTo, int $buyerId): array
    {
        $conds = [];
        $params = [];
        if ($dateFrom !== null && $dateFrom !== '') {
            $conds[] = 's.sale_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== null && $dateTo !== '') {
            $conds[] = 's.sale_date <= ?';
            $params[] = $dateTo;
        }
        if ($buyerId > 0) {
            $conds[] = 's.buyer_id = ?';
            $params[] = $buyerId;
        }
        $where = $conds !== [] ? 'WHERE ' . implode(' AND ', $conds) : '';
        $rows = Database::fetchAll(
            "SELECT s.id, s.invoice_no, s.sale_date, s.due_date, s.total_amount, s.return_amount, s.paid_amount,
                    s.payment_status, s.delivery_status,
                    b.name AS buyer_name, b.code AS buyer_code, b.type AS buyer_type
             FROM sales s
             JOIN buyers b ON b.id = s.buyer_id
             $where
             ORDER BY s.sale_date ASC, s.id ASC",
            $params
        );
        $totals = self::totalsFromRows($rows);
        return ['rows' => $rows, 'totals' => $totals];
    }

    /**
     * Laporan Hutang: PO yang belum lunas (Supplier, No. Nota, Jatuh Tempo, Total, Sisa).
     *
     * @return array{rows:array<int,array>,totals:array{count:int,total:float,paid:float,remaining:float}}
     */
    public static function payables(?string $dateFrom, ?string $dateTo, int $supplierId): array
    {
        $conds = ["p.payment_status <> 'paid'"];
        $params = [];
        if ($dateFrom !== null && $dateFrom !== '') {
            $conds[] = 'p.purchase_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== null && $dateTo !== '') {
            $conds[] = 'p.purchase_date <= ?';
            $params[] = $dateTo;
        }
        if ($supplierId > 0) {
            $conds[] = 'p.supplier_id = ?';
            $params[] = $supplierId;
        }
        $where = 'WHERE ' . implode(' AND ', $conds);
        $rows = Database::fetchAll(
            "SELECT p.id, p.purchase_no, p.purchase_date, p.due_date, p.total_amount, p.return_amount, p.paid_amount,
                    p.payment_status, s.name AS supplier_name, s.code AS supplier_code, s.phone AS supplier_phone
             FROM purchases p
             JOIN suppliers s ON s.id = p.supplier_id
             $where
             ORDER BY p.due_date IS NULL, p.due_date ASC, p.purchase_date ASC, p.id ASC",
            $params
        );
        $totals = self::totalsFromRows($rows);
        return ['rows' => $rows, 'totals' => $totals];
    }

    /**
     * Laporan Piutang: Invoice yang belum lunas (Buyer, No. Invoice, Jatuh Tempo, Total, Sisa).
     *
     * @return array{rows:array<int,array>,totals:array{count:int,total:float,paid:float,remaining:float}}
     */
    public static function receivables(?string $dateFrom, ?string $dateTo, int $buyerId): array
    {
        $conds = ["s.payment_status <> 'paid'"];
        $params = [];
        if ($dateFrom !== null && $dateFrom !== '') {
            $conds[] = 's.sale_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== null && $dateTo !== '') {
            $conds[] = 's.sale_date <= ?';
            $params[] = $dateTo;
        }
        if ($buyerId > 0) {
            $conds[] = 's.buyer_id = ?';
            $params[] = $buyerId;
        }
        $where = 'WHERE ' . implode(' AND ', $conds);
        $rows = Database::fetchAll(
            "SELECT s.id, s.invoice_no, s.sale_date, s.due_date, s.total_amount, s.return_amount, s.paid_amount,
                    s.payment_status, b.name AS buyer_name, b.code AS buyer_code, b.type AS buyer_type, b.phone AS buyer_phone
             FROM sales s
             JOIN buyers b ON b.id = s.buyer_id
             $where
             ORDER BY s.due_date IS NULL, s.due_date ASC, s.sale_date ASC, s.id ASC",
            $params
        );
        $totals = self::totalsFromRows($rows);
        return ['rows' => $rows, 'totals' => $totals];
    }

    /**
     * Laporan Kas: buku kas dengan saldo awal & saldo berjalan (memakai ulang CashTransaction::ledger).
     *
     * @return array{rows:array<int,array>,opening:float,total_in:float,total_out:float,closing:float,total:int}
     */
    public static function cash(?string $dateFrom, ?string $dateTo): array
    {
        return CashTransaction::ledger([
            'search'    => '',
            'type'      => '',
            'category'  => '',
            'source'    => '',
            'date_from' => (string) ($dateFrom ?? ''),
            'date_to'   => (string) ($dateTo ?? ''),
        ]);
    }

    /**
     * Laporan Stok Barang per produk: Stok Awal, Masuk, Keluar, Koreksi, Stok Akhir.
     * - Stok Awal  = akumulasi mutasi sebelum tanggal awal periode.
     * - Masuk      = mutasi `in` non-penyesuaian (Penerimaan Barang / stok awal).
     * - Keluar     = mutasi `out` non-penyesuaian (surat jalan).
     * - Koreksi    = mutasi ber-reference `adjustment` (dipisah masuk & keluar).
     *
     * @return array{rows:array<int,array>,totals:array{count:int,opening:int,masuk:int,keluar:int,koreksi_in:int,koreksi_out:int,closing:int}}
     */
    public static function stock(?string $dateFrom, ?string $dateTo, int $categoryId, string $search): array
    {
        $conds = [];
        $params = [];
        if ($categoryId > 0) {
            $conds[] = 'pr.category_id = ?';
            $params[] = $categoryId;
        }
        if ($search !== '') {
            $conds[] = '(pr.sku LIKE ? OR pr.name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like);
        }
        $where = $conds !== [] ? 'WHERE ' . implode(' AND ', $conds) : '';
        $products = Database::fetchAll(
            "SELECT pr.id, pr.sku, pr.name, pr.current_stock,
                    c.name AS category_name, un.symbol AS unit_symbol
             FROM products pr
             LEFT JOIN categories c ON c.id = pr.category_id
             LEFT JOIN units un ON un.id = pr.unit_id
             $where
             ORDER BY pr.name ASC, pr.id ASC",
            $params
        );

        $dFrom = ($dateFrom !== null && $dateFrom !== '') ? $dateFrom : '0000-01-01';
        $dTo = ($dateTo !== null && $dateTo !== '') ? $dateTo : '9999-12-31';
        $agg = Database::fetchAll(
            "SELECT product_id,
                    SUM(CASE WHEN DATE(movement_date) < ? THEN (CASE WHEN type = 'out' THEN -qty ELSE qty END) ELSE 0 END) AS opening,
                    SUM(CASE WHEN DATE(movement_date) >= ? AND DATE(movement_date) <= ? AND reference_type <> 'adjustment' AND type = 'in' THEN qty ELSE 0 END) AS masuk,
                    SUM(CASE WHEN DATE(movement_date) >= ? AND DATE(movement_date) <= ? AND reference_type <> 'adjustment' AND type = 'out' THEN qty ELSE 0 END) AS keluar,
                    SUM(CASE WHEN DATE(movement_date) >= ? AND DATE(movement_date) <= ? AND reference_type = 'adjustment' AND type = 'in' THEN qty ELSE 0 END) AS koreksi_in,
                    SUM(CASE WHEN DATE(movement_date) >= ? AND DATE(movement_date) <= ? AND reference_type = 'adjustment' AND type = 'out' THEN qty ELSE 0 END) AS koreksi_out
             FROM stock_movements
             GROUP BY product_id",
            [$dFrom, $dFrom, $dTo, $dFrom, $dTo, $dFrom, $dTo, $dFrom, $dTo]
        );
        $byProduct = [];
        foreach ($agg as $a) {
            $byProduct[(int) $a['product_id']] = $a;
        }

        $rows = [];
        $totals = ['count' => 0, 'opening' => 0, 'masuk' => 0, 'keluar' => 0, 'koreksi_in' => 0, 'koreksi_out' => 0, 'closing' => 0];
        foreach ($products as $p) {
            $a = $byProduct[(int) $p['id']] ?? null;
            $opening = (int) ($a['opening'] ?? 0);
            $masuk = (int) ($a['masuk'] ?? 0);
            $keluar = (int) ($a['keluar'] ?? 0);
            $koreksiIn = (int) ($a['koreksi_in'] ?? 0);
            $koreksiOut = (int) ($a['koreksi_out'] ?? 0);
            $closing = $opening + $masuk - $keluar + $koreksiIn - $koreksiOut;
            $rows[] = [
                'product_id' => (int) $p['id'],
                'sku' => (string) $p['sku'],
                'name' => (string) $p['name'],
                'category_name' => (string) ($p['category_name'] ?? '-'),
                'unit_symbol' => (string) ($p['unit_symbol'] ?? ''),
                'current_stock' => (int) $p['current_stock'],
                'opening' => $opening,
                'masuk' => $masuk,
                'keluar' => $keluar,
                'koreksi_in' => $koreksiIn,
                'koreksi_out' => $koreksiOut,
                'closing' => $closing,
            ];
            $totals['count']++;
            $totals['opening'] += $opening;
            $totals['masuk'] += $masuk;
            $totals['keluar'] += $keluar;
            $totals['koreksi_in'] += $koreksiIn;
            $totals['koreksi_out'] += $koreksiOut;
            $totals['closing'] += $closing;
        }
        return ['rows' => $rows, 'totals' => $totals];
    }

    /** Label status untuk tampilan & ekspor CSV. */
    public static function paymentStatusLabel(?string $status): string
    {
        return match ($status) {
            'paid'    => 'Lunas',
            'partial' => 'Sebagian',
            default   => 'Belum Lunas',
        };
    }

    public static function receiptStatusLabel(?string $status): string
    {
        return match ($status) {
            'received' => 'Diterima Lengkap',
            'partial'  => 'Parsial',
            default    => 'Menunggu Penerimaan',
        };
    }

    public static function deliveryStatusLabel(?string $status): string
    {
        return match ($status) {
            'delivered' => 'Terkirim Lengkap',
            'partial'   => 'Terkirim Sebagian',
            default     => 'Menunggu Kirim',
        };
    }

    /**
     * @param array<int,array> $rows
     * @return array{count:int,total:float,paid:float,remaining:float}
     */
    /**
     * Laporan Retur: gabungan retur ke supplier (RTS) dan retur dari pembeli (RTP).
     *
     * @param string $direction '' (semua) | 'purchase' | 'sale'
     * @return array{rows:array<int,array>,totals:array{count:int,total:float,stock:float}}
     */
    public static function returns(?string $dateFrom, ?string $dateTo, string $direction): array
    {
        $rows = [];
        if ($direction === '' || $direction === 'purchase') {
            $conds = [];
            $params = [];
            if ($dateFrom !== null && $dateFrom !== '') {
                $conds[] = 'r.return_date >= ?';
                $params[] = $dateFrom;
            }
            if ($dateTo !== null && $dateTo !== '') {
                $conds[] = 'r.return_date <= ?';
                $params[] = $dateTo;
            }
            $conds[] = "r.status <> 'void'";
            $where = 'WHERE ' . implode(' AND ', $conds);
            foreach (Database::fetchAll(
                "SELECT r.id, r.return_no, r.return_date, r.reason, r.total_amount, r.status, r.settlement,
                        p.purchase_no AS doc_no, s.name AS party_name
                 FROM purchase_returns r
                 JOIN purchases p ON p.id = r.purchase_id
                 JOIN suppliers s ON s.id = p.supplier_id
                 $where
                 ORDER BY r.return_date ASC, r.id ASC",
                $params
            ) as $row) {
                $row['direction'] = 'purchase';
                $row['stock_amount'] = $row['total_amount'];
                $rows[] = $row;
            }
        }
        if ($direction === '' || $direction === 'sale') {
            $conds = [];
            $params = [];
            if ($dateFrom !== null && $dateFrom !== '') {
                $conds[] = 'r.return_date >= ?';
                $params[] = $dateFrom;
            }
            if ($dateTo !== null && $dateTo !== '') {
                $conds[] = 'r.return_date <= ?';
                $params[] = $dateTo;
            }
            $conds[] = "r.status <> 'void'";
            $where = 'WHERE ' . implode(' AND ', $conds);
            foreach (Database::fetchAll(
                "SELECT r.id, r.return_no, r.return_date, r.reason, r.total_amount, r.stock_amount, r.status, r.settlement,
                        s.invoice_no AS doc_no, b.name AS party_name
                 FROM sale_returns r
                 JOIN sales s ON s.id = r.sale_id
                 JOIN buyers b ON b.id = s.buyer_id
                 $where
                 ORDER BY r.return_date ASC, r.id ASC",
                $params
            ) as $row) {
                $row['direction'] = 'sale';
                $rows[] = $row;
            }
        }
        usort($rows, static fn (array $a, array $b): int => [$a['return_date'], $a['id']] <=> [$b['return_date'], $b['id']]);
        $total = 0.0;
        $stock = 0.0;
        foreach ($rows as &$row) {
            $total += (float) $row['total_amount'];
            $stock += (float) ($row['stock_amount'] ?? 0);
            $row['direction_label'] = $row['direction'] === 'purchase' ? 'Ke Supplier' : 'Dari Pembeli';
        }
        unset($row);
        return ['rows' => $rows, 'totals' => ['count' => count($rows), 'total' => $total, 'stock' => $stock]];
    }

    /** Rekap komisi (delegasi ke CommissionService agar laporan & CSV memakai angka yang sama). */
    public static function commissions(?string $dateFrom, ?string $dateTo, int $salesPersonId): array
    {
        return \App\Services\CommissionService::recap($dateFrom, $dateTo, $salesPersonId);
    }

    private static function totalsFromRows(array &$rows): array
    {
        $total = 0.0;
        $paid = 0.0;
        $remaining = 0.0;
        $returns = 0.0;
        foreach ($rows as &$r) {
            $gross = (float) $r['total_amount'];
            $returnAmount = (float) ($r['return_amount'] ?? 0);
            $rowTotal = max(0.0, $gross - $returnAmount);
            $rowPaid = (float) $r['paid_amount'];
            $rowRemaining = max(0.0, $rowTotal - $rowPaid);
            $r['net_amount'] = $rowTotal;
            $r['remaining'] = $rowRemaining;
            $total += $rowTotal;
            $returns += $returnAmount;
            $paid += $rowPaid;
            $remaining += $rowRemaining;
        }
        unset($r);
        return ['count' => count($rows), 'total' => $total, 'paid' => $paid, 'remaining' => $remaining, 'returns' => $returns];
    }
}
