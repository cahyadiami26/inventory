<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Buyer;
use App\Services\ActivityLogger;

final class BuyerController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->str('q');
        $type = $request->str('type');
        $page = max(1, $request->int('page', 1));
        $perPage = 15;
        $result = Buyer::paginate($search, $type, $page, $perPage);
        $pagination = $this->pagination($result['total'], $page, $perPage);
        $form = $this->takeFormState();

        $this->render('master/buyers/index', [
            'title' => 'Buyer / Pelanggan',
            'activeRoute' => 'buyers',
            'buyers' => $result['rows'],
            'salesPersons' => \App\Models\SalesPerson::all(true),
            'pagination' => $pagination,
            'search' => $search,
            'type' => $type,
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    public function store(Request $request): void
    {
        $data = $this->payload($request);
        $errors = $this->validate($data);
        if ($errors !== []) {
            Response::redirectWithErrors('buyers', [], $data, $errors);
        }
        $id = Buyer::create($data);
        ActivityLogger::log('buyer.create', 'Tambah buyer: ' . $data['name']);
        $this->flash('success', 'Buyer "' . $data['name'] . '" berhasil ditambahkan.');
        $this->redirectRoute('buyers', ['highlight' => $id]);
    }

    public function update(Request $request): void
    {
        $id = $request->int('id');
        $buyer = Buyer::find($id);
        if (!$buyer) {
            $this->flash('error', 'Buyer tidak ditemukan.');
            $this->redirectRoute('buyers');
        }
        $data = $this->payload($request);
        $errors = $this->validate($data, $id);
        if ($errors !== []) {
            Response::redirectWithErrors('buyers', ['edit' => $id], $data, $errors);
        }
        Buyer::update($id, $data);
        ActivityLogger::log('buyer.update', 'Ubah buyer: ' . $data['name']);
        $this->flash('success', 'Buyer "' . $data['name'] . '" berhasil diperbarui.');
        $this->redirectRoute('buyers');
    }

    public function delete(Request $request): void
    {
        $id = $request->int('id');
        $buyer = Buyer::find($id);
        if (!$buyer) {
            $this->flash('error', 'Buyer tidak ditemukan.');
            $this->redirectRoute('buyers');
        }
        if (!Buyer::delete($id)) {
            $this->flash('error', 'Buyer "' . $buyer['name'] . '" sudah memiliki riwayat penjualan sehingga tidak dapat dihapus. Nonaktifkan saja.');
            $this->redirectRoute('buyers');
        }
        ActivityLogger::log('buyer.delete', 'Hapus buyer: ' . $buyer['name']);
        $this->flash('success', 'Buyer "' . $buyer['name'] . '" berhasil dihapus.');
        $this->redirectRoute('buyers');
    }

    private function payload(Request $request): array
    {
        return [
            'code'         => strtoupper($request->str('code')),
            'name'         => $request->str('name'),
            'type'         => $request->str('type', 'retail'),
            'phone'        => $request->str('phone'),
            'address'      => $request->str('address'),
            'credit_limit' => $request->float('credit_limit'),
            'sales_person_id' => $request->int('sales_person_id'),
            'is_active'    => $request->bool('is_active') ? 1 : 0,
        ];
    }

    /** @return array<string,string> */
    private function validate(array $data, ?int $ignoreId = null): array
    {
        return Validator::validate($data, [
            'code'         => 'required|max:30|unique:buyers,code' . ($ignoreId ? ',' . $ignoreId : ''),
            'name'         => 'required|max:150',
            'type'         => 'required|in:retail,grosir',
            'phone'        => 'max:30',
            'address'      => 'max:2000',
            'credit_limit' => 'decimal',
        ]);
    }
}
