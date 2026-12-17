<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Services\ActivityLogger;

final class ProductController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->str('q');
        $categoryId = $request->int('category_id');
        $stockFilter = $request->str('stock');
        $page = max(1, $request->int('page', 1));
        $perPage = 15;

        $result = Product::paginate($search, $categoryId > 0 ? $categoryId : null, $stockFilter, $page, $perPage);
        $pagination = $this->pagination($result['total'], $page, $perPage);

        $form = $this->takeFormState();

        $this->render('master/products/index', [
            'title' => 'Barang & Satuan',
            'activeRoute' => 'products',
            'products' => $result['rows'],
            'pagination' => $pagination,
            'search' => $search,
            'categoryId' => $categoryId,
            'stockFilter' => $stockFilter,
            'categories' => Category::all(),
            'units' => Unit::all(),
            'old' => $form['old'],
            'errors' => $form['errors'],
            'canManage' => Auth::can('products.manage'),
            'showCost' => Auth::can('cost.view') || Auth::isOwnerOrAdmin(),
        ]);
    }

    public function store(Request $request): void
    {
        $data = $this->payload($request);
        $errors = $this->validate($data);

        if ($errors !== []) {
            Response::redirectWithErrors('products', [], $data, $errors);
        }

        $id = Product::create($data, Auth::id());
        ActivityLogger::log('product.create', 'Tambah barang: ' . $data['name'] . ' (' . $data['sku'] . ')');
        $this->flash('success', 'Barang "' . $data['name'] . '" berhasil ditambahkan.');
        $this->redirectRoute('products', ['highlight' => $id]);
    }

    public function update(Request $request): void
    {
        $id = $request->int('id');
        $product = Product::find($id);
        if (!$product) {
            $this->flash('error', 'Barang tidak ditemukan.');
            $this->redirectRoute('products');
        }
        $data = $this->payload($request);
        $errors = $this->validate($data, $id);

        if ($errors !== []) {
            Response::redirectWithErrors('products', ['edit' => $id], $data, $errors);
        }

        Product::update($id, $data);
        ActivityLogger::log('product.update', 'Ubah barang: ' . $data['name'] . ' (' . $data['sku'] . ')');
        $this->flash('success', 'Data barang "' . $data['name'] . '" berhasil diperbarui.');
        $this->redirectRoute('products');
    }

    public function delete(Request $request): void
    {
        $id = $request->int('id');
        $product = Product::find($id);
        if (!$product) {
            $this->flash('error', 'Barang tidak ditemukan.');
            $this->redirectRoute('products');
        }
        if (!Product::delete($id)) {
            $this->flash('error', 'Barang "' . $product['name'] . '" tidak dapat dihapus karena sudah dipakai transaksi/mutasi. Nonaktifkan saja bila tidak dijual lagi.');
            $this->redirectRoute('products');
        }
        ActivityLogger::log('product.delete', 'Hapus barang: ' . $product['name'] . ' (' . $product['sku'] . ')');
        $this->flash('success', 'Barang "' . $product['name'] . '" berhasil dihapus.');
        $this->redirectRoute('products');
    }

    /** Normalisasi payload form (uang & angka). */
    private function payload(Request $request): array
    {
        return [
            'sku'                  => strtoupper($request->str('sku')),
            'name'                 => $request->str('name'),
            'category_id'          => $request->int('category_id'),
            'unit_id'              => $request->int('unit_id'),
            'buy_price_last'       => $request->float('buy_price_last'),
            'sell_price_retail'    => $request->float('sell_price_retail'),
            'sell_price_wholesale' => $request->float('sell_price_wholesale'),
            'min_stock'            => $request->int('min_stock'),
            'opening_stock'        => $request->int('opening_stock'),
            'is_active'            => $request->bool('is_active') ? 1 : 0,
        ];
    }

    /** @return array<string,string> */
    private function validate(array $data, ?int $ignoreId = null): array
    {
        $rules = [
            'sku'                  => 'required|max:50|unique:products,sku' . ($ignoreId ? ',' . $ignoreId : ''),
            'name'                 => 'required|max:150',
            'buy_price_last'       => 'decimal',
            'sell_price_retail'    => 'decimal',
            'sell_price_wholesale' => 'decimal',
            'min_stock'            => 'int|min:0',
            'opening_stock'        => 'int|min:0',
        ];
        if (!empty($data['category_id'])) {
            $rules['category_id'] = 'exists:categories,id';
        }
        if (!empty($data['unit_id'])) {
            $rules['unit_id'] = 'exists:units,id';
        }
        return Validator::validate($data, $rules);
    }
}
