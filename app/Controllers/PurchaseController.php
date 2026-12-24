<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\GoodsReceipt;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\ActivityLogger;

final class PurchaseController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->str('q');
        $supplierId = $request->int('supplier_id');
        $receiptStatus = $request->str('receipt_status');
        $paymentStatus = $request->str('payment_status');
        $page = max(1, $request->int('page', 1));
        $perPage = 15;

        $result = Purchase::paginate($search, $supplierId, $receiptStatus, $paymentStatus, $page, $perPage);
        $pagination = $this->pagination($result['total'], $page, $perPage);
        $form = $this->takeFormState();

        // Mode ubah (?edit=ID): hanya PO yang belum memiliki penerimaan barang.
        $editing = null;
        $editingItems = [];
        $editId = $request->int('edit');
        if ($editId > 0 && Auth::can('purchases.manage')) {
            $candidate = Purchase::find($editId);
            if ($candidate === null) {
                $this->flash('error', 'Purchase Order tidak ditemukan.');
                $this->redirectRoute('purchases');
            }
            if ($candidate['receipt_status'] !== 'pending') {
                $this->flash('error', 'PO ' . $candidate['purchase_no'] . ' sudah memiliki penerimaan barang sehingga tidak dapat diubah.');
                $this->redirectRoute('purchases.show', ['id' => $editId]);
            }
            $editing = $candidate;
            $editingItems = array_map(static fn (array $it): array => [
                'product_id'  => (int) $it['product_id'],
                'qty_ordered' => (int) $it['qty_ordered'],
                'unit_price'  => (float) $it['unit_price'],
            ], Purchase::items($editId));
        }
        if ($editing !== null && $form['old'] === []) {
            $form = [
                'old' => [
                    'supplier_id'   => (string) $editing['supplier_id'],
                    'purchase_date' => $editing['purchase_date'],
                    'due_date'      => (string) ($editing['due_date'] ?? ''),
                    'discount'      => (string) (0 + $editing['discount']),
                    'notes'         => (string) ($editing['notes'] ?? ''),
                    'items'         => $editingItems,
                ],
                'errors' => $form['errors'],
            ];
        }

        $this->render('purchases/index', [
            'editing' => $editing,
            'title' => 'Purchase Order',
            'activeRoute' => 'purchases',
            'purchases' => $result['rows'],
            'pagination' => $pagination,
            'search' => $search,
            'supplierId' => $supplierId,
            'receiptStatus' => $receiptStatus,
            'paymentStatus' => $paymentStatus,
            'suppliers' => Supplier::all(true),
            'products' => Product::all(true),
            'old' => $form['old'],
            'errors' => $form['errors'],
            'canManage' => Auth::can('purchases.manage'),
            'showCost' => Auth::can('cost.view') || Auth::isOwnerOrAdmin(),
        ]);
    }

    public function show(Request $request): void
    {
        $id = $request->int('id');
        $purchase = Purchase::find($id);
        if (!$purchase) {
            $this->flash('error', 'Purchase Order tidak ditemukan.');
            $this->redirectRoute('purchases');
        }

        $items = Purchase::items($id);
        $payments = Payment::forReference('purchase', $id);
        $receipts = Purchase::receipts($id);
        $form = $this->takeFormState();

        $this->render('purchases/show', [
            'title' => 'Detail PO ' . $purchase['purchase_no'],
            'activeRoute' => 'purchases',
            'purchase' => $purchase,
            'items' => $items,
            'payments' => $payments,
            'receipts' => $receipts,
            'returns' => \App\Models\PurchaseReturn::forPurchase($id),
            'canReturn' => Auth::can('returns.manage'),
            'canPostReturn' => Auth::can('returns.post'),
            'canManage' => Auth::can('purchases.manage'),
            'canPay' => Auth::can('payments.manage'),
            'canReceive' => Auth::can('receipts.manage'),
            'showCost' => Auth::can('cost.view') || Auth::isOwnerOrAdmin(),
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    public function store(Request $request): void
    {
        $data = $this->payload($request);
        [$items, $itemErrors] = $this->parseItems($request);
        $errors = $this->validate($data, $items);

        foreach ($itemErrors as $field => $message) {
            $errors[$field] = $message;
        }
        if ($errors === [] && $items === []) {
            $errors['items'] = 'Tambahkan minimal satu barang pada PO.';
        }

        if ($errors !== []) {
            Response::redirectWithErrors('purchases', [], array_merge($data, ['items' => $items]), $errors);
        }

        $id = Purchase::create($data, $items, Auth::id());
        $purchase = Purchase::find($id);
        ActivityLogger::log('purchase.create', 'Buat PO ' . ($purchase['purchase_no'] ?? '#' . $id) . ' total ' . rupiah($purchase['total_amount'] ?? 0));
        $this->flash('success', 'Purchase Order ' . ($purchase['purchase_no'] ?? '') . ' berhasil dibuat. Stok belum bertambah — proses lewat Penerimaan Barang (GRN) saat barang tiba.');
        $this->redirectRoute('purchases.show', ['id' => $id]);
    }

    public function update(Request $request): void
    {
        $id = $request->int('id');
        $purchase = Purchase::find($id);
        if (!$purchase) {
            $this->flash('error', 'Purchase Order tidak ditemukan.');
            $this->redirectRoute('purchases');
        }
        if ($purchase['receipt_status'] !== 'pending') {
            $this->flash('error', 'PO sudah memiliki penerimaan barang sehingga tidak dapat diubah.');
            $this->redirectRoute('purchases.show', ['id' => $id]);
        }

        $data = $this->payload($request);
        [$items, $itemErrors] = $this->parseItems($request);
        $errors = $this->validate($data, $items);
        foreach ($itemErrors as $field => $message) {
            $errors[$field] = $message;
        }
        if ($errors === [] && $items === []) {
            $errors['items'] = 'Tambahkan minimal satu barang pada PO.';
        }
        if ($errors !== []) {
            Response::redirectWithErrors('purchases', ['edit' => $id], array_merge($data, ['items' => $items]), $errors);
        }

        try {
            Purchase::update($id, $data, $items);
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
            $this->redirectRoute('purchases.show', ['id' => $id]);
        }
        ActivityLogger::log('purchase.update', 'Ubah PO #' . $id);
        $this->flash('success', 'Purchase Order berhasil diperbarui.');
        $this->redirectRoute('purchases.show', ['id' => $id]);
    }

    public function delete(Request $request): void
    {
        $id = $request->int('id');
        $purchase = Purchase::find($id);
        if (!$purchase) {
            $this->flash('error', 'Purchase Order tidak ditemukan.');
            $this->redirectRoute('purchases');
        }
        if (!Purchase::delete($id)) {
            $this->flash('error', 'PO ' . $purchase['purchase_no'] . ' tidak dapat dihapus karena sudah ada penerimaan barang atau pembayaran.');
            $this->redirectRoute('purchases.show', ['id' => $id]);
        }
        ActivityLogger::log('purchase.delete', 'Hapus PO ' . $purchase['purchase_no']);
        $this->flash('success', 'PO ' . $purchase['purchase_no'] . ' berhasil dihapus.');
        $this->redirectRoute('purchases');
    }

    private function payload(Request $request): array
    {
        return [
            'supplier_id'   => $request->int('supplier_id'),
            'purchase_date' => $request->str('purchase_date', today()),
            'due_date'      => $request->str('due_date'),
            'discount'      => $request->float('discount'),
            'notes'         => $request->str('notes'),
        ];
    }

    /**
     * Baca item PO dari form (array product_id[], qty_ordered[], unit_price[]).
     * Baris yang product_id / qty kosong atau nol dilewati.
     *
     * @return array{0:array<int,array{product_id:int,qty_ordered:int,unit_price:float}>,1:array<string,string>}
     */
    private function parseItems(Request $request): array
    {
        $productIds = $request->arr('product_id');
        $qtys = $request->arr('qty_ordered');
        $prices = $request->arr('unit_price');
        $items = [];
        $errors = [];
        $seen = [];

        foreach ($productIds as $idx => $productIdRaw) {
            $productId = (int) $productIdRaw;
            $qtyRaw = trim((string) ($qtys[$idx] ?? ''));
            $priceRaw = trim((string) ($prices[$idx] ?? '0'));

            if ($productId <= 0) {
                continue; // baris belum diisi barang — abaikan
            }
            $qty = (int) $qtyRaw;
            if ($qty <= 0) {
                $errors['items'] = 'Qty pesanan harus lebih besar dari 0.';
                continue;
            }
            if (isset($seen[$productId])) {
                $errors['items'] = 'Barang yang sama tidak boleh dipilih lebih dari sekali dalam satu PO.';
                continue;
            }
            if (!is_numeric($priceRaw) || (float) $priceRaw < 0) {
                $errors['items'] = 'Harga satuan tidak valid.';
                continue;
            }
            $seen[$productId] = true;
            $items[] = [
                'product_id'  => $productId,
                'qty_ordered' => $qty,
                'unit_price'  => (float) $priceRaw,
            ];
        }

        return [$items, $errors];
    }

    /** @return array<string,string> */
    private function validate(array $data, array $items): array
    {
        $rules = [
            'supplier_id'   => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'due_date'      => 'date',
            'discount'      => 'decimal',
        ];
        $errors = Validator::validate($data, $rules);

        if (!empty($data['due_date']) && !empty($data['purchase_date']) && $data['due_date'] < $data['purchase_date']) {
            $errors['due_date'] = 'Jatuh tempo tidak boleh sebelum tanggal pembelian.';
        }
        foreach ($items as $item) {
            if ((int) $item['product_id'] <= 0 || !\App\Core\Database::fetchValue('SELECT COUNT(*) FROM products WHERE id = ?', [(int) $item['product_id']])) {
                $errors['items'] = 'Ada barang yang tidak ditemukan.';
                break;
            }
        }
        return $errors;
    }
}
