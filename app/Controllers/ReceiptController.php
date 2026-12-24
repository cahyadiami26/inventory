<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\GoodsReceipt;
use App\Models\Purchase;
use App\Services\ActivityLogger;

final class ReceiptController extends Controller
{
    /** Daftar penerimaan barang */
    public function index(Request $request): void
    {
        $search = $request->str('q');
        $purchaseId = $request->int('purchase_id');
        $page = max(1, $request->int('page', 1));
        $perPage = 15;

        $result = GoodsReceipt::paginate($search, $purchaseId, $page, $perPage);
        $pagination = $this->pagination($result['total'], $page, $perPage);

        $this->render('receipts/index', [
            'title' => 'Penerimaan Barang',
            'activeRoute' => 'receipts',
            'receipts' => $result['rows'],
            'pagination' => $pagination,
            'search' => $search,
            'purchaseId' => $purchaseId,
        ]);
    }

    /** Form penerimaan barang untuk sebuah PO (penuh atau parsial). */
    public function create(Request $request): void
    {
        $purchaseId = $request->int('purchase_id');
        $purchase = null;
        $items = [];
        if ($purchaseId > 0) {
            $purchase = Purchase::find($purchaseId);
            if ($purchase) {
                $items = Purchase::items($purchaseId);
            }
        }

        $form = $this->takeFormState();

        // Pilihan PO yang masih menunggu penerimaan (pending/partial).
        $openPurchases = \App\Core\Database::fetchAll(
            "SELECT p.id, p.purchase_no, p.receipt_status, p.purchase_date, s.name AS supplier_name
             FROM purchases p JOIN suppliers s ON s.id = p.supplier_id
             WHERE p.receipt_status IN ('pending','partial')
             ORDER BY p.purchase_date DESC, p.id DESC"
        );
        // PO yang sudah received tidak bisa diproses lagi — beri pesan jelas bila URL diarahkan ke sana.
        $alreadyReceived = false;
        if ($purchaseId > 0 && $purchase === null) {
            $this->flash('error', 'Purchase Order tidak ditemukan.');
            $this->redirectRoute('receipts.create');
        }
        if ($purchase !== null && $purchase['receipt_status'] === 'received') {
            $alreadyReceived = true;
        }

        $this->render('receipts/create', [
            'title' => 'Proses Penerimaan Barang',
            'activeRoute' => 'receipts',
            'openPurchases' => $openPurchases,
            'purchase' => $purchase,
            'items' => $items,
            'old' => $form['old'],
            'errors' => $form['errors'],
            'alreadyReceived' => $alreadyReceived,
        ]);
    }

    /** Simpan penerimaan: menulis mutasi stok IN + update status PO (dalam transaksi). */
    public function store(Request $request): void
    {
        $purchaseId = $request->int('purchase_id');
        $purchase = Purchase::find($purchaseId);
        if (!$purchase) {
            $this->flash('error', 'Purchase Order tidak ditemukan.');
            $this->redirectRoute('receipts');
        }

        $receiptDate = $request->str('receipt_date', today());
        $notes = $request->str('notes');

        $errors = Validator::validate(['receipt_date' => $receiptDate], ['receipt_date' => 'required|date']);
        if ($errors !== []) {
            Response::redirectWithErrors('receipts.create', ['purchase_id' => $purchaseId], ['receipt_date' => $receiptDate, 'notes' => $notes], $errors);
        }

        $qtyRaw = $request->arr('qty_received');
        $qtyByItem = [];
        $sum = 0;
        foreach ($qtyRaw as $itemId => $qty) {
            $qtyInt = is_numeric($qty) ? (int) $qty : 0;
            if ($qtyInt < 0) {
                Response::redirectWithErrors('receipts.create', ['purchase_id' => $purchaseId], ['receipt_date' => $receiptDate, 'notes' => $notes], ['qty' => 'Qty diterima tidak boleh negatif.']);
            }
            if ($qtyInt > 0) {
                $qtyByItem[(int) $itemId] = $qtyInt;
                $sum += $qtyInt;
            }
        }
        if ($sum <= 0) {
            Response::redirectWithErrors('receipts.create', ['purchase_id' => $purchaseId], ['receipt_date' => $receiptDate, 'notes' => $notes], ['qty' => 'Isi minimal satu kuantitas barang yang diterima.']);
        }

        try {
            $result = GoodsReceipt::receive($purchaseId, $receiptDate, $qtyByItem, $notes, Auth::id());
        } catch (\Throwable $e) {
            Response::redirectWithErrors('receipts.create', ['purchase_id' => $purchaseId], ['receipt_date' => $receiptDate, 'notes' => $notes], ['qty' => $e->getMessage()], $e->getMessage());
        }

        ActivityLogger::log('receipt.create', 'Terima barang ' . $result['receipt_no'] . ' untuk PO ' . $purchase['purchase_no']);
        $statusText = match ($result['receipt_status']) {
            'received' => 'PO sudah diterima lengkap.',
            'partial'  => 'PO masih berstatus parsial (sebagian barang belum tiba).',
            default    => '',
        };
        $this->flash('success', 'Penerimaan barang ' . $result['receipt_no'] . ' tersimpan. Stok bertambah otomatis. ' . $statusText);
        $this->redirectRoute('receipts.show', ['id' => $result['receipt_id']]);
    }

    /** Detail / pratinjau bukti penerimaan barang. */
    public function show(Request $request): void
    {
        $id = $request->int('id');
        $receipt = GoodsReceipt::find($id);
        if (!$receipt) {
            $this->flash('error', 'Bukti penerimaan barang tidak ditemukan.');
            $this->redirectRoute('receipts');
        }
        $this->render('receipts/show', [
            'title' => 'Penerimaan Barang ' . $receipt['receipt_no'],
            'activeRoute' => 'receipts',
            'receipt' => $receipt,
            'items' => GoodsReceipt::items($id),
        ]);
    }
}
