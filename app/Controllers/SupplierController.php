<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Supplier;
use App\Services\ActivityLogger;

final class SupplierController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->str('q');
        $page = max(1, $request->int('page', 1));
        $perPage = 15;
        $result = Supplier::paginate($search, $page, $perPage);
        $pagination = $this->pagination($result['total'], $page, $perPage);
        $form = $this->takeFormState();

        $this->render('master/suppliers/index', [
            'title' => 'Supplier',
            'activeRoute' => 'suppliers',
            'suppliers' => $result['rows'],
            'pagination' => $pagination,
            'search' => $search,
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    public function store(Request $request): void
    {
        $data = $this->payload($request);
        $errors = Validator::validate($data, [
            'code'    => 'required|max:30|unique:suppliers,code',
            'name'    => 'required|max:150',
            'phone'   => 'max:30',
            'address' => 'max:2000',
            'notes'   => 'max:2000',
        ]);
        if ($errors !== []) {
            Response::redirectWithErrors('suppliers', [], $data, $errors);
        }
        $id = Supplier::create($data);
        ActivityLogger::log('supplier.create', 'Tambah supplier: ' . $data['name']);
        $this->flash('success', 'Supplier "' . $data['name'] . '" berhasil ditambahkan.');
        $this->redirectRoute('suppliers', ['highlight' => $id]);
    }

    public function update(Request $request): void
    {
        $id = $request->int('id');
        $supplier = Supplier::find($id);
        if (!$supplier) {
            $this->flash('error', 'Supplier tidak ditemukan.');
            $this->redirectRoute('suppliers');
        }
        $data = $this->payload($request);
        $errors = Validator::validate($data, [
            'code'    => 'required|max:30|unique:suppliers,code,' . $id,
            'name'    => 'required|max:150',
            'phone'   => 'max:30',
            'address' => 'max:2000',
            'notes'   => 'max:2000',
        ]);
        if ($errors !== []) {
            Response::redirectWithErrors('suppliers', ['edit' => $id], $data, $errors);
        }
        Supplier::update($id, $data);
        ActivityLogger::log('supplier.update', 'Ubah supplier: ' . $data['name']);
        $this->flash('success', 'Supplier "' . $data['name'] . '" berhasil diperbarui.');
        $this->redirectRoute('suppliers');
    }

    public function delete(Request $request): void
    {
        $id = $request->int('id');
        $supplier = Supplier::find($id);
        if (!$supplier) {
            $this->flash('error', 'Supplier tidak ditemukan.');
            $this->redirectRoute('suppliers');
        }
        if (!Supplier::delete($id)) {
            $this->flash('error', 'Supplier "' . $supplier['name'] . '" sudah memiliki riwayat pembelian sehingga tidak dapat dihapus. Nonaktifkan saja.');
            $this->redirectRoute('suppliers');
        }
        ActivityLogger::log('supplier.delete', 'Hapus supplier: ' . $supplier['name']);
        $this->flash('success', 'Supplier "' . $supplier['name'] . '" berhasil dihapus.');
        $this->redirectRoute('suppliers');
    }

    private function payload(Request $request): array
    {
        return [
            'code'     => strtoupper($request->str('code')),
            'name'     => $request->str('name'),
            'phone'    => $request->str('phone'),
            'address'  => $request->str('address'),
            'notes'    => $request->str('notes'),
            'is_active' => $request->bool('is_active') ? 1 : 0,
        ];
    }
}
