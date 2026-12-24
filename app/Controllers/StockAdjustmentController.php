<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Services\ActivityLogger;
use App\Services\PrintDocument;

final class StockAdjustmentController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->str('q');
        $productId = $request->int('product_id');
        $type = $request->str('type');
        $page = max(1, $request->int('page', 1));
        $perPage = 15;

        $result = StockAdjustment::paginate($search, $productId, $type, $page, $perPage);
        $pagination = $this->pagination($result['total'], $page, $perPage);
        $form = $this->takeFormState();

        $this->render('stock_adjustments/index', [
            'title' => 'Stock Opname',
            'activeRoute' => 'stock-adjustments',
            'adjustments' => $result['rows'],
            'pagination' => $pagination,
            'search' => $search,
            'productId' => $productId,
            'type' => $type,
            'products' => Product::all(false),
            'old' => $form['old'],
            'errors' => $form['errors'],
            'canManage' => Auth::can('stock.adjust'),
        ]);
    }

    public function store(Request $request): void
    {
        $data = [
            'product_id'      => $request->int('product_id'),
            'adjustment_date' => $request->str('adjustment_date', today()),
            'type'            => $request->str('type', 'out'),
            'qty'             => $request->int('qty'),
            'reason'          => $request->str('reason'),
        ];

        $errors = Validator::validate($data, [
            'product_id'      => 'required|exists:products,id',
            'adjustment_date' => 'required|date',
            'type'            => 'required|in:in,out',
            'qty'             => 'required|int|min:1',
            'reason'          => 'required|max:255',
        ]);

        if ($errors !== []) {
            Response::redirectWithErrors('stock-adjustments', [], $data, $errors, 'Periksa kembali data penyesuaian stok.');
        }

        try {
            $result = StockAdjustment::create(
                (int) $data['product_id'],
                $data['adjustment_date'],
                $data['type'],
                (int) $data['qty'],
                $data['reason'],
                Auth::id()
            );
        } catch (\Throwable $e) {
            Response::redirectWithErrors('stock-adjustments', [], $data, ['qty' => $e->getMessage()], $e->getMessage());
        }

        $product = Product::find((int) $data['product_id']);
        $direction = $data['type'] === 'in' ? 'ditambah' : 'dikurangi';
        ActivityLogger::log(
            'stock.adjust',
            'Penyesuaian ' . $result['adjustment_no'] . ': ' . ($product['sku'] ?? '') . ' ' . $direction . ' ' . (int) $data['qty']
        );
        $this->flash(
            'success',
            'Penyesuaian ' . $result['adjustment_no'] . ' tersimpan. Stok ' . ($product['name'] ?? 'barang') . ' '
                . $direction . ' ' . num_id($data['qty']) . ' unit: '
                . num_id($result['stock_before']) . ' → ' . num_id($result['stock_after']) . '.'
        );
        $this->redirectRoute('stock-adjustments.show', ['id' => $result['adjustment_id']]);
    }

    /** Cetak bukti penyesuaian stok sebagai PDF (dompdf) dengan pratinjau. */
    public function printPdf(Request $request): void
    {
        $id = $request->int('id');
        $adjustment = StockAdjustment::find($id);
        if ($adjustment === null) {
            $this->flash('error', 'Dokumen penyesuaian stok tidak ditemukan.');
            $this->redirectRoute('stock-adjustments');
        }

        $movement = Database::fetch(
            "SELECT stock_before, stock_after FROM stock_movements WHERE reference_type = 'adjustment' AND reference_id = ? LIMIT 1",
            [$id]
        );

        PrintDocument::serve($request, [
            'view' => 'print/pdf/stock-adjustment',
            'data' => ['adjustment' => $adjustment, 'movement' => $movement],
            'documentTitle' => 'Penyesuaian Stok ' . $adjustment['adjustment_no'],
            'filename' => 'Penyesuaian-Stok-' . $adjustment['adjustment_no'],
            'previewRoute' => 'print.stock-adjustment',
            'params' => ['id' => $id],
            'backUrl' => url('stock-adjustments.show', ['id' => $id]),
        ]);
    }

    public function show(Request $request): void
    {
        $id = $request->int('id');
        $adjustment = StockAdjustment::find($id);
        if (!$adjustment) {
            $this->flash('error', 'Dokumen penyesuaian stok tidak ditemukan.');
            $this->redirectRoute('stock-adjustments');
        }
        $this->render('stock_adjustments/show', [
            'title' => 'Penyesuaian Stok ' . $adjustment['adjustment_no'],
            'activeRoute' => 'stock-adjustments',
            'adjustment' => $adjustment,
        ]);
    }
}
