<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Services\ActivityLogger;

/**
 * Retur ke supplier (RTS).
 */
final class PurchaseReturnController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->str('q');
        $status = $request->str('status');
        $page = max(1, $request->int('page', 1));
        $perPage = 15;

        $result = PurchaseReturn::paginate($search, $status, $page, $perPage);
        $this->render('purchase_returns/index', [
            'title' => 'Retur ke Supplier',
            'activeRoute' => 'returns',
            'returns' => $result['rows'],
            'pagination' => $this->pagination($result['total'], $page, $perPage),
            'search' => $search,
            'status' => $status,
            'canManage' => Auth::can('returns.manage'),
        ]);
    }

    public function create(Request $request): void
    {
        $purchaseId = $request->int('purchase_id');
        $purchase = Purchase::find($purchaseId);
        if ($purchase === null) {
            $this->flash('error', 'Purchase order tidak ditemukan.');
            $this->redirectRoute('purchases');
        }
        $items = array_values(array_filter(
            PurchaseReturn::availableItems($purchaseId),
            static fn (array $row): bool => (int) $row['qty_received'] > (int) $row['qty_returned']
        ));
        if ($items === []) {
            $this->flash('error', 'Tidak ada barang yang masih bisa diretur pada PO ' . $purchase['purchase_no'] . '.');
            $this->redirectRoute('purchases.show', ['id' => $purchaseId]);
        }

        $this->render('purchase_returns/create', [
            'title' => 'Buat Retur — ' . $purchase['purchase_no'],
            'activeRoute' => 'returns',
            'purchase' => $purchase,
            'items' => $items,
            'reasons' => PurchaseReturn::REASONS,
        ]);
    }

    public function store(Request $request): void
    {
        $purchaseId = $request->int('purchase_id');
        $purchase = Purchase::find($purchaseId);
        if ($purchase === null) {
            $this->flash('error', 'Purchase order tidak ditemukan.');
            $this->redirectRoute('purchases');
        }

        $data = [
            'return_date' => $request->str('return_date', today()),
            'reason'      => $request->str('reason', 'other'),
            'notes'       => $request->str('notes'),
        ];
        $errors = Validator::validate($data, [
            'return_date' => 'required|date',
            'reason'      => 'required|in:' . implode(',', array_keys(PurchaseReturn::REASONS)),
        ]);

        $itemIds = $request->arr('purchase_item_id');
        $qtys = $request->arr('qty');
        $conditions = $request->arr('condition');
        $items = [];
        foreach ($itemIds as $idx => $itemId) {
            $itemId = (int) $itemId;
            $qty = (int) ($qtys[$idx] ?? 0);
            if ($itemId <= 0 || $qty <= 0) {
                continue;
            }
            $items[] = [
                'purchase_item_id' => $itemId,
                'qty'              => $qty,
                'condition'        => (($conditions[$idx] ?? 'good') === 'damaged') ? 'damaged' : 'good',
            ];
        }
        if ($items === []) {
            $errors['items'] = 'Isi qty minimal satu barang yang akan diretur.';
        }

        if ($errors !== []) {
            $this->failValidation('purchase-returns.create', ['purchase_id' => $purchaseId], $data, $errors);
        }

        try {
            $id = PurchaseReturn::create($purchaseId, $data['return_date'], $data['reason'], $data['notes'], $items, Auth::id());
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
            $this->redirectRoute('purchase-returns.create', ['purchase_id' => $purchaseId]);
        }

        $return = PurchaseReturn::find($id);
        ActivityLogger::log('purchase_return.create', 'Buat retur ' . ($return['return_no'] ?? ('#' . $id)) . ' untuk PO ' . $purchase['purchase_no']);
        $this->flash('success', 'Nota retur ' . ($return['return_no'] ?? '') . ' tersimpan sebagai draft. Posting untuk mengurangi stok & hutang.');
        $this->redirectRoute('purchase-returns.show', ['id' => $id]);
    }

    public function show(Request $request): void
    {
        $id = $request->int('id');
        $return = PurchaseReturn::find($id);
        if ($return === null) {
            $this->flash('error', 'Nota retur tidak ditemukan.');
            $this->redirectRoute('purchase-returns');
        }

        $this->render('purchase_returns/show', [
            'title' => 'Retur ' . $return['return_no'],
            'activeRoute' => 'returns',
            'return' => $return,
            'items' => PurchaseReturn::items($id),
            'canManage' => Auth::can('returns.manage'),
            'canPost' => Auth::can('returns.post'),
        ]);
    }

    public function post(Request $request): void
    {
        $id = $request->int('id');
        try {
            $result = PurchaseReturn::post($id, Auth::id());
            ActivityLogger::log('purchase_return.post', 'Posting retur ' . $result['return_no']);
            $this->flash('success', 'Retur ' . $result['return_no'] . ' diposting. Stok berkurang dan hutang turun ' . rupiah($result['total']) . '.');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirectRoute('purchase-returns.show', ['id' => $id]);
    }

    public function void(Request $request): void
    {
        $id = $request->int('id');
        $reason = $request->str('void_reason');
        if ($reason === '') {
            $this->flash('error', 'Alasan pembatalan wajib diisi.');
            $this->redirectRoute('purchase-returns.show', ['id' => $id]);
        }
        try {
            $return = PurchaseReturn::find($id);
            PurchaseReturn::void($id, $reason, Auth::id());
            ActivityLogger::log('purchase_return.void', 'Batalkan retur ' . ($return['return_no'] ?? ('#' . $id)));
            $this->flash('success', 'Retur dibatalkan. Stok dan hutang sudah dikembalikan.');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirectRoute('purchase-returns.show', ['id' => $id]);
    }

    public function settle(Request $request): void
    {
        $id = $request->int('id');
        $settlement = $request->str('settlement');
        $method = $request->str('method', 'cash');
        $date = $request->str('settle_date', today());
        try {
            PurchaseReturn::settle($id, $settlement, $method, $date, Auth::id());
            $return = PurchaseReturn::find($id);
            ActivityLogger::log('purchase_return.settle', 'Selesaikan retur ' . ($return['return_no'] ?? ('#' . $id)) . ' (' . $settlement . ')');
            $this->flash('success', $settlement === 'cash_refund'
                ? 'Uang kembali dari supplier dicatat sebagai kas masuk.'
                : 'Retur ditandai sebagai kredit supplier.');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirectRoute('purchase-returns.show', ['id' => $id]);
    }

    public function delete(Request $request): void
    {
        $id = $request->int('id');
        if (!PurchaseReturn::deleteDraft($id)) {
            $this->flash('error', 'Hanya nota retur berstatus draft yang bisa dihapus.');
            $this->redirectRoute('purchase-returns.show', ['id' => $id]);
        }
        ActivityLogger::log('purchase_return.delete', 'Hapus draft retur #' . $id);
        $this->flash('success', 'Draft retur berhasil dihapus.');
        $this->redirectRoute('purchase-returns');
    }
}
