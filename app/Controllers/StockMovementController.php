<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\PrintDocument;

final class StockMovementController extends Controller
{
    /** Daftar mutasi stok (semua pergerakan barang) + ringkasan. */
    public function index(Request $request): void
    {
        $filters = [
            'product_id'     => $request->int('product_id'),
            'type'           => $request->str('type'),
            'reference_type' => $request->str('reference_type'),
            'date_from'      => $request->str('date_from'),
            'date_to'        => $request->str('date_to'),
            'search'         => $request->str('q'),
        ];
        $page = max(1, $request->int('page', 1));
        $perPage = 20;

        $result = StockMovement::paginate($filters, $page, $perPage);
        $pagination = $this->pagination($result['total'], $page, $perPage);
        $summary = StockMovement::summary($filters);

        $this->render('stock_movements/index', [
            'title' => 'Mutasi & Kartu Stok',
            'activeRoute' => 'stock-movements',
            'movements' => $result['rows'],
            'pagination' => $pagination,
            'summary' => $summary,
            'filters' => $filters,
            'products' => Product::all(false),
        ]);
    }

    /** Kartu stok satu barang: saldo awal, mutasi kronologis, saldo berjalan, saldo akhir. */
    public function card(Request $request): void
    {
        [$product, $card, $products, $dateFrom, $dateTo] = $this->resolveCard($request);

        $this->render('stock_movements/card', [
            'title' => $product !== null ? 'Kartu Stok ' . $product['sku'] : 'Kartu Stok',
            'activeRoute' => 'stock-movements',
            'product' => $product,
            'card' => $card,
            'products' => $products,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    /** Cetak kartu stok sebagai PDF (dompdf) dengan toolbar pratinjau. */
    public function printCard(Request $request): void
    {
        [$product, $card, , $dateFrom, $dateTo] = $this->resolveCard($request);
        if ($product === null || $card === null) {
            $this->flash('error', 'Barang untuk kartu stok tidak ditemukan.');
            $this->redirectRoute('stock-movements');
        }

        $params = array_filter([
            'product_id' => (int) $product['id'],
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ], static fn ($v) => $v !== '' && $v !== null);

        PrintDocument::serve($request, [
            'view' => 'print/pdf/stock-card',
            'data' => [
                'product' => $product,
                'card' => $card,
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo,
            ],
            'documentTitle' => 'Kartu Stok ' . $product['sku'],
            'filename' => 'Kartu-Stok-' . $product['sku'],
            'previewRoute' => 'print.stock-card',
            'params' => $params,
            'backUrl' => url('stock-movements.card', $params),
        ]);
    }

    /**
     * Data kartu stok untuk halaman pratinjau & PDF.
     *
     * @return array{0:?array,1:?array,2:array,3:string,4:string}
     */
    private function resolveCard(Request $request): array
    {
        $productId = $request->int('product_id');
        $dateFrom = $request->str('date_from');
        $dateTo = $request->str('date_to');

        $product = null;
        $card = null;
        if ($productId > 0) {
            $product = Product::find($productId);
            if ($product !== null) {
                if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
                    [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
                }
                $card = StockMovement::card($productId, $dateFrom, $dateTo);
            }
        }

        $products = Product::all(false);
        if ($product === null && $products !== []) {
            $product = $products[0];
            $card = StockMovement::card((int) $product['id'], $dateFrom, $dateTo);
        }

        return [$product, $card, $products, $dateFrom, $dateTo];
    }
}
