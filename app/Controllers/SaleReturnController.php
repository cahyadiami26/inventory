<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Services\ActivityLogger;

/**
 * Retur dari pembeli (RTP).
 */
final class SaleReturnController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->str('q');
        $status = $request->str('status');
        $page = max(1, $request->int('page', 1));
        $perPage = 15;

        $result = SaleReturn::paginate($search, $status, $page, $perPage);
        $this->render('sale_returns/index', [
            'title' => 'Retur dari Pembeli',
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
        $saleId = $request->int('sale_id');
        $sale = Sale::find($saleId);
        if ($sale === null) {
            $this->flash('error', 'Invoice tidak ditemukan.');
            $this->redirectRoute('sales');
        }
        $items = array_values(array_filter(
            SaleReturn::availableItems($saleId),
            static fn (array $row): bool => (int) $row['qty_delivered'] > (int) $row['qty_returned']
        ));
        if ($items === []) {
            $this->flash('error', 'Tidak ada barang yang masih bisa diretur pada invoice ' . $sale['invoice_no'] . '.');
            $this->redirectRoute('sales.show', ['id' => $saleId]);
        }

        $this->render('sale_returns/create', [
            'title' => 'Buat Retur — ' . $sale['invoice_no'],
            'activeRoute' => 'returns',
            'sale' => $sale,
            'items' => $items,
            'reasons' => SaleReturn::REASONS,
        ]);
    }

    public function store(Request $request): void
    {
        $saleId = $request->int('sale_id');
        $sale = Sale::find($saleId);
        if ($sale === null) {
            $this->flash('error', 'Invoice tidak ditemukan.');
            $this->redirectRoute('sales');
        }

        $data = [
            'return_date' => $request->str('return_date', today()),
            'reason'      => $request->str('reason', 'other'),
            'notes'       => $request->str('notes'),
        ];
        $errors = Validator::validate($data, [
            'return_date' => 'required|date',
            'reason'      => 'required|in:' . implode(',', array_keys(SaleReturn::REASONS)),
        ]);

        $itemIds = $request->arr('sale_item_id');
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
                'sale_item_id' => $itemId,
                'qty'          => $qty,
                'condition'    => (($conditions[$idx] ?? 'good') === 'damaged') ? 'damaged' : 'good',
            ];
        }
        if ($items === []) {
            $errors['items'] = 'Isi qty minimal satu barang yang akan diretur.';
        }

        if ($errors !== []) {
            $this->failValidation('sale-returns.create', ['sale_id' => $saleId], $data, $errors);
        }

        try {
            $id = SaleReturn::create($saleId, $data['return_date'], $data['reason'], $data['notes'], $items, Auth::id());
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
            $this->redirectRoute('sale-returns.create', ['sale_id' => $saleId]);
        }

        $return = SaleReturn::find($id);
        ActivityLogger::log('sale_return.create', 'Buat retur ' . ($return['return_no'] ?? ('#' . $id)) . ' untuk invoice ' . $sale['invoice_no']);
        $this->flash('success', 'Nota retur ' . ($return['return_no'] ?? '') . ' tersimpan sebagai draft. Posting untuk mengubah stok & piutang.');
        $this->redirectRoute('sale-returns.show', ['id' => $id]);
    }

    public function show(Request $request): void
    {
        $id = $request->int('id');
        $return = SaleReturn::find($id);
        if ($return === null) {
            $this->flash('error', 'Nota retur tidak ditemukan.');
            $this->redirectRoute('sale-returns');
        }

        $this->render('sale_returns/show', [
            'title' => 'Retur ' . $return['return_no'],
            'activeRoute' => 'returns',
            'return' => $return,
            'items' => SaleReturn::items($id),
            'canManage' => Auth::can('returns.manage'),
            'canPost' => Auth::can('returns.post'),
        ]);
    }

    public function post(Request $request): void
    {
        $id = $request->int('id');
        try {
            $result = SaleReturn::post($id, Auth::id());
            ActivityLogger::log('sale_return.post', 'Posting retur ' . $result['return_no']);
            $this->flash('success', 'Retur ' . $result['return_no'] . ' diposting. Stok barang baik bertambah dan piutang berkurang ' . rupiah($result['total']) . '.');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirectRoute('sale-returns.show', ['id' => $id]);
    }

    public function void(Request $request): void
    {
        $id = $request->int('id');
        $reason = $request->str('void_reason');
        if ($reason === '') {
            $this->flash('error', 'Alasan pembatalan wajib diisi.');
            $this->redirectRoute('sale-returns.show', ['id' => $id]);
        }
        try {
            $return = SaleReturn::find($id);
            SaleReturn::void($id, $reason, Auth::id());
            ActivityLogger::log('sale_return.void', 'Batalkan retur ' . ($return['return_no'] ?? ('#' . $id)));
            $this->flash('success', 'Retur dibatalkan. Stok dan piutang sudah dikembalikan.');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirectRoute('sale-returns.show', ['id' => $id]);
    }

    public function settle(Request $request): void
    {
        $id = $request->int('id');
        $settlement = $request->str('settlement');
        $method = $request->str('method', 'cash');
        $date = $request->str('settle_date', today());
        try {
            SaleReturn::settle($id, $settlement, $method, $date, Auth::id());
            $return = SaleReturn::find($id);
            ActivityLogger::log('sale_return.settle', 'Selesaikan retur ' . ($return['return_no'] ?? ('#' . $id)) . ' (' . $settlement . ')');
            $this->flash('success', $settlement === 'cash_refund'
                ? 'Uang kembali dicatat sebagai kas keluar.'
                : 'Retur ditandai sebagai kredit buyer.');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirectRoute('sale-returns.show', ['id' => $id]);
    }

    public function delete(Request $request): void
    {
        $id = $request->int('id');
        if (!SaleReturn::deleteDraft($id)) {
            $this->flash('error', 'Hanya nota retur berstatus draft yang bisa dihapus.');
            $this->redirectRoute('sale-returns.show', ['id' => $id]);
        }
        ActivityLogger::log('sale_return.delete', 'Hapus draft retur #' . $id);
        $this->flash('success', 'Draft retur berhasil dihapus.');
        $this->redirectRoute('sale-returns');
    }
}
