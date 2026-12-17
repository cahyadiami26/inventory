<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Product;
use App\Models\StockMovement;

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
        $productId = $request->int('product_id');
        $dateFrom = $request->str('date_from');
        $dateTo = $request->str('date_to');

        $product = null;
        $card = null;
        if ($productId > 0) {
            $product = Product::find($productId);
            if ($product !== null) {
                // Normalisasi bila tanggal terbalik.
                if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
                    [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
                }
                $card = StockMovement::card($productId, $dateFrom, $dateTo);
            }
        }

        $products = Product::all(false);
        if ($product === null && $products !== []) {
            // Default: barang pertama agar halaman langsung menampilkan kartu stok.
            $product = $products[0];
            $productId = (int) $product['id'];
            $card = StockMovement::card($productId, $dateFrom, $dateTo);
        }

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
}
