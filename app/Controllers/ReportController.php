<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Buyer;
use App\Models\Category;
use App\Models\PurchaseReturn;
use App\Models\Report;
use App\Models\SaleReturn;
use App\Models\SalesPerson;
use App\Models\Supplier;
use App\Services\CommissionService;
use App\Services\ActivityLogger;
use App\Services\PrintDocument;

/**
 * Modul Laporan (Batch 6): Pembelian, Penjualan, Hutang, Piutang, Kas, Stok Barang.
 * Mendukung filter periode (bulanan / tahunan / rentang tanggal / semua),
 * filter per supplier/buyer/kategori, pencetakan A4, dan ekspor CSV.
 */
final class ReportController extends Controller
{
    /** Definisi tab laporan: label, ikon, dan permission yang boleh melihat. */
    private const TABS = [
        'purchases'   => ['label' => 'Pembelian',   'icon' => 'shopping_cart',        'perm' => ['reports.view']],
        'sales'       => ['label' => 'Penjualan',   'icon' => 'receipt_long',         'perm' => ['reports.view', 'reports.sales']],
        'payables'    => ['label' => 'Hutang',      'icon' => 'account_balance_wallet', 'perm' => ['reports.view']],
        'receivables' => ['label' => 'Piutang',     'icon' => 'request_quote',        'perm' => ['reports.view', 'reports.sales']],
        'cash'        => ['label' => 'Kas',         'icon' => 'payments',             'perm' => ['reports.view']],
        'stock'       => ['label' => 'Stok Barang', 'icon' => 'warehouse',            'perm' => ['reports.view', 'reports.stock']],
        'returns'     => ['label' => 'Retur',       'icon' => 'assignment_return',    'perm' => ['reports.view', 'reports.returns', 'reports.sales']],
        'commissions' => ['label' => 'Komisi Sales', 'icon' => 'badge',               'perm' => ['reports.view', 'commissions.view']],
    ];

    public function index(Request $request): void
    {
        [$tab, $filters, $range] = $this->resolveContext($request);
        $data = $this->buildData($tab, $filters, $range);

        $this->render('reports/index', array_merge($data, [
            'title' => 'Laporan ' . self::TABS[$tab]['label'],
            'activeRoute' => 'reports',
            'tab' => $tab,
            'tabs' => self::visibleTabs(),
            'filters' => $filters,
            'range' => $range,
            'exportQuery' => $this->exportQuery($tab, $filters),
        ]));
    }

    /** Ekspor laporan sesuai tab & filter aktif sebagai CSV. */
    public function export(Request $request): void
    {
        [$tab, $filters, $range] = $this->resolveContext($request);
        $data = $this->buildData($tab, $filters, $range);

        [$headers, $rows] = $this->tableData($tab, $data);

        ActivityLogger::log('report.export', 'Ekspor CSV laporan ' . self::TABS[$tab]['label'] . ' (' . $range['label'] . ')');
        $filename = 'laporan-' . $tab . '-' . $range['slug'] . '.csv';
        Csv::download($filename, $headers, $rows);
    }

    /** Cetak laporan aktif sebagai PDF (dompdf) dengan toolbar pratinjau. */
    public function printReport(Request $request): void
    {
        [$tab, $filters, $range] = $this->resolveContext($request);
        $data = $this->buildData($tab, $filters, $range);
        [$headers, $rows] = $this->tableData($tab, $data);
        $params = $this->printParams($request);

        ActivityLogger::log('report.print', 'Cetak laporan ' . self::TABS[$tab]['label'] . ' (' . $range['label'] . ')');

        PrintDocument::serve($request, [
            'view' => 'print/pdf/report',
            'data' => [
                'title' => 'Laporan ' . self::TABS[$tab]['label'],
                'period' => $range['label'],
                'headers' => $headers,
                'rows' => $rows,
                'rowCount' => count($rows),
            ],
            'documentTitle' => 'Laporan ' . self::TABS[$tab]['label'],
            'filename' => 'Laporan-' . $tab . '-' . $range['slug'],
            'previewRoute' => 'print.report',
            'params' => $params,
            'backUrl' => url('reports', $params),
            'orientation' => count($headers) > 7 ? 'landscape' : 'portrait',
        ]);
    }

    /**
     * Header & baris tabel laporan (dipakai ekspor CSV dan cetak PDF).
     *
     * @return array{0:array<int,string>,1:array<int,array<int,mixed>>}
     */
    private function tableData(string $tab, array $data): array
    {
        return match ($tab) {
            'purchases'   => $this->csvPurchases($data['rows']),
            'sales'       => $this->csvSales($data['rows']),
            'payables'    => $this->csvPayables($data['rows']),
            'receivables' => $this->csvReceivables($data['rows']),
            'cash'        => $this->csvCash($data['cash']['rows']),
            'stock'       => $this->csvStock($data['rows']),
            'returns'     => $this->csvReturns($data['rows']),
            'commissions' => $this->csvCommissions($data['rows']),
            default       => [[], []],
        };
    }

    /**
     * Query string yang aman untuk pratinjau/tautan cetak laporan.
     *
     * @return array<string,mixed>
     */
    private function printParams(Request $request): array
    {
        $params = [];
        foreach (['tab', 'period', 'month', 'year', 'date_from', 'date_to', 'supplier_id', 'buyer_id', 'category_id', 'q', 'direction', 'sales_person_id'] as $key) {
            $value = $request->input($key);
            if ($value !== null && $value !== '') {
                $params[$key] = $value;
            }
        }
        return $params;
    }

    /**
     * Tentukan tab aktif, filter, dan rentang tanggal dari request.
     *
     * @return array{0:string,1:array<string,mixed>,2:array<string,mixed>}
     */
    private function resolveContext(Request $request): array
    {
        $allowed = array_keys(self::visibleTabs());
        $tab = $request->str('tab', $allowed[0] ?? 'purchases');
        if (!in_array($tab, $allowed, true)) {
            Response::abort(403, 'Anda tidak memiliki hak akses ke laporan ini.');
        }

        $range = Report::resolveRange(
            $request->str('period', 'month'),
            $request->str('month'),
            $request->str('year'),
            $request->str('date_from'),
            $request->str('date_to')
        );

        $filters = [
            'period'      => $range['period'],
            'month'       => $range['month'],
            'year'        => $range['year'],
            'date_from'   => $range['date_from'] ?? '',
            'date_to'     => $range['date_to'] ?? '',
            'supplier_id' => $request->int('supplier_id'),
            'buyer_id'    => $request->int('buyer_id'),
            'category_id' => $request->int('category_id'),
            'q'           => $request->str('q'),
            'direction'   => $request->str('direction'),
            'sales_person_id' => $request->int('sales_person_id'),
        ];
        // Saat period=custom, jaga isian asli agar form menampilkan tanggal yang dipilih.
        if ($range['period'] === 'custom') {
            $filters['date_from'] = $range['date_from'] ?? '';
            $filters['date_to'] = $range['date_to'] ?? '';
        }

        return [$tab, $filters, $range];
    }

    /** Data yang dibutuhkan view sesuai tab. */
    private function buildData(string $tab, array $filters, array $range): array
    {
        $from = $range['date_from'];
        $to = $range['date_to'];

        $data = ['suppliers' => [], 'buyers' => [], 'categories' => []];
        switch ($tab) {
            case 'purchases':
                $result = Report::purchases($from, $to, (int) $filters['supplier_id']);
                $data['rows'] = $result['rows'];
                $data['totals'] = $result['totals'];
                $data['suppliers'] = Supplier::all(false);
                break;
            case 'sales':
                $result = Report::sales($from, $to, (int) $filters['buyer_id']);
                $data['rows'] = $result['rows'];
                $data['totals'] = $result['totals'];
                $data['buyers'] = Buyer::all(false);
                break;
            case 'payables':
                $result = Report::payables($from, $to, (int) $filters['supplier_id']);
                $data['rows'] = $result['rows'];
                $data['totals'] = $result['totals'];
                $data['suppliers'] = Supplier::all(false);
                break;
            case 'receivables':
                $result = Report::receivables($from, $to, (int) $filters['buyer_id']);
                $data['rows'] = $result['rows'];
                $data['totals'] = $result['totals'];
                $data['buyers'] = Buyer::all(false);
                break;
            case 'cash':
                $data['cash'] = Report::cash($from, $to);
                $data['rows'] = $data['cash']['rows'];
                break;
            case 'stock':
                $result = Report::stock($from, $to, (int) $filters['category_id'], (string) $filters['q']);
                $data['rows'] = $result['rows'];
                $data['totals'] = $result['totals'];
                $data['categories'] = Category::all();
                break;
            case 'returns':
                $direction = in_array($filters['direction'] ?? '', ['purchase', 'sale'], true) ? $filters['direction'] : '';
                $result = Report::returns($from, $to, $direction);
                $data['rows'] = $result['rows'];
                $data['totals'] = $result['totals'];
                $data['direction'] = $direction;
                break;
            case 'commissions':
                $result = CommissionService::recap($from, $to, (int) $filters['sales_person_id']);
                $data['rows'] = $result['rows'];
                $data['totals'] = $result['totals'];
                $data['salesPersons'] = SalesPerson::all(true);
                $data['commissionSettings'] = CommissionService::settings();
                if ((int) $filters['sales_person_id'] > 0) {
                    $data['commissionDetail'] = CommissionService::detail((int) $filters['sales_person_id'], $from, $to);
                }
                break;
        }
        return $data;
    }

    /** @return array<string,array{label:string,icon:string,perm:array<int,string>}> */
    private static function visibleTabs(): array
    {
        $out = [];
        foreach (self::TABS as $key => $def) {
            if (Auth::canAny($def['perm'])) {
                $out[$key] = $def;
            }
        }
        return $out;
    }

    /** Query string untuk tautan ekspor (mempertahankan filter aktif). */
    private function exportQuery(string $tab, array $filters): array
    {
        $q = [
            'tab'    => $tab,
            'period' => $filters['period'],
            'month'  => $filters['month'],
            'year'   => $filters['year'],
            'date_from' => $filters['date_from'],
            'date_to'   => $filters['date_to'],
        ];
        foreach (['supplier_id', 'buyer_id', 'category_id', 'sales_person_id'] as $key) {
            if ((int) $filters[$key] > 0) {
                $q[$key] = (int) $filters[$key];
            }
        }
        if ((string) $filters['q'] !== '') {
            $q['q'] = $filters['q'];
        }
        if ((string) ($filters['direction'] ?? '') !== '') {
            $q['direction'] = $filters['direction'];
        }
        return array_filter($q, static fn ($v) => $v !== '' && $v !== null);
    }

    /** @return array{0:array<int,string>,1:array<int,array<int,mixed>>} */
    private function csvPurchases(array $rows): array
    {
        $headers = ['No. Nota', 'Tanggal', 'Supplier', 'Total', 'Terbayar', 'Sisa', 'Status Pembayaran', 'Status Penerimaan'];
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                $r['purchase_no'], $r['purchase_date'], $r['supplier_name'],
                (float) $r['total_amount'], (float) $r['paid_amount'], (float) $r['remaining'],
                Report::paymentStatusLabel($r['payment_status']),
                Report::receiptStatusLabel($r['receipt_status']),
            ];
        }
        return [$headers, $out];
    }

    /** @return array{0:array<int,string>,1:array<int,array<int,mixed>>} */
    private function csvSales(array $rows): array
    {
        $headers = ['No. Invoice', 'Tanggal', 'Buyer', 'Tipe Buyer', 'Total', 'Terbayar', 'Sisa', 'Status Pembayaran', 'Status Pengiriman'];
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                $r['invoice_no'], $r['sale_date'], $r['buyer_name'],
                $r['buyer_type'] === 'grosir' ? 'Grosir' : 'Retail',
                (float) $r['total_amount'], (float) $r['paid_amount'], (float) $r['remaining'],
                Report::paymentStatusLabel($r['payment_status']),
                Report::deliveryStatusLabel($r['delivery_status']),
            ];
        }
        return [$headers, $out];
    }

    /** @return array{0:array<int,string>,1:array<int,array<int,mixed>>} */
    private function csvPayables(array $rows): array
    {
        $headers = ['Supplier', 'No. Nota', 'Tanggal PO', 'Jatuh Tempo', 'Total Tagihan', 'Sisa Hutang', 'Status'];
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                $r['supplier_name'], $r['purchase_no'], $r['purchase_date'], (string) ($r['due_date'] ?? ''),
                (float) $r['total_amount'], (float) $r['remaining'],
                Report::paymentStatusLabel($r['payment_status']),
            ];
        }
        return [$headers, $out];
    }

    /** @return array{0:array<int,string>,1:array<int,array<int,mixed>>} */
    private function csvReceivables(array $rows): array
    {
        $headers = ['Buyer', 'No. Invoice', 'Tanggal Invoice', 'Jatuh Tempo', 'Total Tagihan', 'Sisa Piutang', 'Status'];
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                $r['buyer_name'], $r['invoice_no'], $r['sale_date'], (string) ($r['due_date'] ?? ''),
                (float) $r['total_amount'], (float) $r['remaining'],
                Report::paymentStatusLabel($r['payment_status']),
            ];
        }
        return [$headers, $out];
    }

    /** @return array{0:array<int,string>,1:array<int,array<int,mixed>>} */
    private function csvCash(array $rows): array
    {
        $headers = ['Tanggal', 'Keterangan', 'Kategori', 'Kas Masuk', 'Kas Keluar', 'Saldo'];
        $out = [];
        foreach ($rows as $r) {
            $isIn = $r['type'] === 'in';
            $out[] = [
                $r['trx_date'],
                (string) ($r['description'] ?? ''),
                \App\Models\CashTransaction::categoryLabel($r['category']),
                $isIn ? (float) $r['amount'] : 0,
                $isIn ? 0 : (float) $r['amount'],
                (float) $r['running_after'],
            ];
        }
        return [$headers, $out];
    }

    /** @return array{0:array<int,string>,1:array<int,array<int,mixed>>} */
    private function csvReturns(array $rows): array
    {
        $headers = ['No. Retur', 'Tanggal', 'Arah', 'Dokumen Sumber', 'Pihak', 'Alasan', 'Nilai Retur', 'Status', 'Penyelesaian'];
        $out = [];
        foreach ($rows as $r) {
            $isPurchase = $r['direction'] === 'purchase';
            $out[] = [
                $r['return_no'],
                $r['return_date'],
                $isPurchase ? 'Ke Supplier' : 'Dari Pembeli',
                $r['doc_no'],
                $r['party_name'],
                $isPurchase ? PurchaseReturn::reasonLabel($r['reason']) : SaleReturn::reasonLabel($r['reason']),
                (float) $r['total_amount'],
                $isPurchase ? PurchaseReturn::statusLabel($r['status']) : SaleReturn::statusLabel($r['status']),
                $isPurchase ? PurchaseReturn::settlementLabel($r['settlement']) : SaleReturn::settlementLabel($r['settlement']),
            ];
        }
        return [$headers, $out];
    }

    /** @return array{0:array<int,string>,1:array<int,array<int,mixed>>} */
    private function csvCommissions(array $rows): array
    {
        $headers = ['Kode Sales', 'Nama Sales', 'Jumlah Invoice', 'Omzet Bruto', 'Retur', 'Omzet Netto', 'Terbayar', 'Dasar Komisi', 'Nominal per Invoice', 'Rate Efektif (%)', 'Komisi'];
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                $r['sales_person_code'],
                $r['sales_person_name'],
                (int) $r['count'],
                (float) $r['gross'],
                (float) $r['returns'],
                (float) $r['net'],
                (float) $r['paid'],
                (float) $r['base'],
                (float) ($r['fixed'] ?? 0),
                (float) $r['avg_rate'],
                (float) $r['commission'],
            ];
        }
        return [$headers, $out];
    }

    /** @return array{0:array<int,string>,1:array<int,array<int,mixed>>} */
    private function csvStock(array $rows): array
    {
        $headers = ['SKU', 'Nama Barang', 'Kategori', 'Satuan', 'Stok Awal', 'Masuk', 'Keluar', 'Koreksi Masuk', 'Koreksi Keluar', 'Stok Akhir'];
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                $r['sku'], $r['name'], $r['category_name'], $r['unit_symbol'],
                (int) $r['opening'], (int) $r['masuk'], (int) $r['keluar'],
                (int) $r['koreksi_in'], (int) $r['koreksi_out'], (int) $r['closing'],
            ];
        }
        return [$headers, $out];
    }
}
