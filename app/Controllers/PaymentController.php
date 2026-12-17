<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Payment;
use App\Services\ActivityLogger;
use App\Services\PaymentService;

final class PaymentController extends Controller
{
    /** Halaman Hutang & Piutang: daftar dokumen belum lunas + form catat pembayaran. */
    public function index(Request $request): void
    {
        $canSeePayable = Auth::can('purchases.view');    // admin/owner/gudang
        $canSeeReceivable = Auth::can('sales.view');     // admin/owner/sales
        $tab = $request->str('tab', $canSeePayable ? 'purchase' : 'sale'); // purchase = hutang usaha, sale = piutang usaha
        if (!in_array($tab, ['purchase', 'sale'], true)) {
            $tab = $canSeePayable ? 'purchase' : 'sale';
        }
        // Role gudang hanya melihat sisi hutang pembelian; role sales hanya sisi piutang penjualan.
        if ($tab === 'purchase' && !$canSeePayable) {
            $tab = 'sale';
        }
        if ($tab === 'sale' && !$canSeeReceivable) {
            $tab = 'purchase';
        }
        $search = $request->str('q');
        $statusFilter = $request->str('status');

        $rows = Payment::outstanding($tab, $search, $statusFilter);
        $recent = Payment::recent($tab, 8);

        // Statistik ringkas kedua sisi.
        $totals = Database::fetch(
            "SELECT
                (SELECT COALESCE(SUM(total_amount - paid_amount), 0) FROM purchases WHERE payment_status <> 'paid') AS payable,
                (SELECT COALESCE(SUM(total_amount - paid_amount), 0) FROM sales WHERE payment_status <> 'paid') AS receivable,
                (SELECT COUNT(*) FROM purchases WHERE payment_status <> 'paid') AS payable_count,
                (SELECT COUNT(*) FROM sales WHERE payment_status <> 'paid') AS receivable_count"
        ) ?? [];

        $form = $this->takeFormState();

        $this->render('payments/index', [
            'title' => 'Hutang & Piutang',
            'activeRoute' => 'payments',
            'tab' => $tab,
            'rows' => $rows,
            'recent' => $recent,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'totals' => $totals,
            'old' => $form['old'],
            'errors' => $form['errors'],
            'canManage' => Auth::can('payments.manage'),
            'canSeePayable' => $canSeePayable,
            'canSeeReceivable' => $canSeeReceivable,
        ]);
    }

    /** Simpan pembayaran (penuh/DP/cicilan) untuk PO (hutang) atau invoice (piutang). */
    public function store(Request $request): void
    {
        $referenceType = $request->str('reference_type', 'purchase');
        $referenceId = $request->int('reference_id');
        $amount = $request->float('amount');
        $method = $request->str('method', 'cash');
        $paymentDate = $request->str('payment_date', today());
        $notes = $request->str('notes');
        $redirectTo = $request->str('redirect', '');

        $data = [
            'reference_type' => $referenceType,
            'reference_id'   => $referenceId,
            'amount'         => $amount,
            'method'         => $method,
            'payment_date'   => $paymentDate,
            'notes'          => $notes,
        ];

        $errors = Validator::validate($data, [
            'reference_type' => 'required|in:purchase,sale',
            'reference_id'   => 'required|int|min:1',
            'amount'         => 'required|numeric|min:1',
            'method'         => 'required|in:cash,transfer,qris',
            'payment_date'   => 'required|date',
        ]);

        // Otorisasi sisi dokumen: hutang pembelian butuh purchases.view, piutang penjualan butuh sales.view.
        if ($referenceType === 'purchase' && !Auth::can('purchases.view')) {
            Response::abort(403, 'Anda tidak memiliki hak akses ke pembayaran pembelian.');
        }
        if ($referenceType === 'sale' && !Auth::can('sales.view')) {
            Response::abort(403, 'Anda tidak memiliki hak akses ke pembayaran penjualan.');
        }

        // Default kembali ke tab Hutang & Piutang sesuai jenis referensi.
        $backRoute = 'payments';
        $backParams = ['tab' => $referenceType === 'sale' ? 'sale' : 'purchase'];

        // Bila pembayaran dipicu dari halaman detail dokumen, kembali ke halaman tersebut.
        if ($redirectTo === 'purchase' && $referenceType === 'purchase' && $referenceId > 0) {
            $backRoute = 'purchases.show';
            $backParams = ['id' => $referenceId];
        } elseif ($redirectTo === 'sale' && $referenceType === 'sale' && $referenceId > 0) {
            $backRoute = 'sales.show';
            $backParams = ['id' => $referenceId];
        }

        if ($errors !== []) {
            Response::redirectWithErrors($backRoute, $backParams, $data, $errors, 'Periksa kembali data pembayaran.');
        }

        try {
            $result = PaymentService::record($referenceType, $referenceId, $amount, $method, $paymentDate, $notes, Auth::id());
        } catch (\Throwable $e) {
            Response::redirectWithErrors($backRoute, $backParams, $data, ['amount' => $e->getMessage()], $e->getMessage());
        }

        $doc = Database::fetch(
            'SELECT ' . ($referenceType === 'sale' ? 'invoice_no' : 'purchase_no') . ' AS doc_no FROM '
            . PaymentService::tableFor($referenceType) . ' WHERE id = ?',
            [$referenceId]
        );
        $docNo = $doc['doc_no'] ?? ('#' . $referenceId);
        ActivityLogger::log('payment.create', 'Pembayaran ' . $result['payment_no'] . ' untuk ' . $docNo . ' sebesar ' . rupiah($amount));

        $status = $result['status']['payment_status'];
        $msg = 'Pembayaran ' . $result['payment_no'] . ' (' . rupiah($amount) . ') tersimpan untuk ' . $docNo . '. Status tagihan: '
            . ($status === 'paid' ? 'LUNAS.' : 'sisa ' . rupiah($result['status']['remaining']) . '.');
        $this->flash('success', $msg);
        $this->redirectRoute($backRoute, $backParams);
    }
}
