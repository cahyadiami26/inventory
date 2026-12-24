<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\SalesPerson;
use App\Models\User;
use App\Services\ActivityLogger;

/**
 * Master Sales Person & rate komisi default.
 */
final class SalesPersonController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->str('q');
        $page = max(1, $request->int('page', 1));
        $perPage = 15;
        $result = SalesPerson::paginate($search, $page, $perPage);
        $form = $this->takeFormState();

        $this->render('master/sales_persons/index', [
            'title' => 'Sales Person',
            'activeRoute' => 'sales-persons',
            'salesPersons' => $result['rows'],
            'pagination' => $this->pagination($result['total'], $page, $perPage),
            'search' => $search,
            'users' => User::all(),
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    public function store(Request $request): void
    {
        $data = $this->payload($request);
        $errors = $this->validate($data);
        if ($errors !== []) {
            Response::redirectWithErrors('sales-persons', [], $data, $errors);
        }
        $id = SalesPerson::create($data);
        ActivityLogger::log('sales_person.create', 'Tambah sales person: ' . $data['name']);
        $this->flash('success', 'Sales person "' . $data['name'] . '" berhasil ditambahkan.');
        $this->redirectRoute('sales-persons', ['highlight' => $id]);
    }

    public function update(Request $request): void
    {
        $id = $request->int('id');
        $salesPerson = SalesPerson::find($id);
        if ($salesPerson === null) {
            $this->flash('error', 'Sales person tidak ditemukan.');
            $this->redirectRoute('sales-persons');
        }
        $data = $this->payload($request);
        $errors = $this->validate($data, $id);
        if ($errors !== []) {
            Response::redirectWithErrors('sales-persons', ['edit' => $id], $data, $errors);
        }
        SalesPerson::update($id, $data);
        ActivityLogger::log('sales_person.update', 'Ubah sales person: ' . $data['name']);
        $this->flash('success', 'Sales person "' . $data['name'] . '" berhasil diperbarui.');
        $this->redirectRoute('sales-persons');
    }

    public function delete(Request $request): void
    {
        $id = $request->int('id');
        $salesPerson = SalesPerson::find($id);
        if ($salesPerson === null) {
            $this->flash('error', 'Sales person tidak ditemukan.');
            $this->redirectRoute('sales-persons');
        }
        if (!SalesPerson::delete($id)) {
            $this->flash('error', 'Sales person "' . $salesPerson['name'] . '" sudah memiliki invoice sehingga tidak dapat dihapus. Nonaktifkan saja.');
            $this->redirectRoute('sales-persons');
        }
        ActivityLogger::log('sales_person.delete', 'Hapus sales person: ' . $salesPerson['name']);
        $this->flash('success', 'Sales person "' . $salesPerson['name'] . '" berhasil dihapus.');
        $this->redirectRoute('sales-persons');
    }

    private function payload(Request $request): array
    {
        return [
            'code'         => strtoupper($request->str('code')),
            'name'         => $request->str('name'),
            'phone'        => $request->str('phone'),
            'email'        => $request->str('email'),
            'user_id'      => $request->int('user_id'),
            'default_rate' => $request->float('default_rate'),
            'joined_at'    => $request->str('joined_at'),
            'notes'        => $request->str('notes'),
            'is_active'    => $request->bool('is_active') ? 1 : 0,
        ];
    }

    /** @return array<string,string> */
    private function validate(array $data, ?int $ignoreId = null): array
    {
        $errors = Validator::validate($data, [
            'code'         => 'required|max:20|unique:sales_persons,code' . ($ignoreId ? ',' . $ignoreId : ''),
            'name'         => 'required|max:100',
            'phone'        => 'max:30',
            'email'        => 'email|max:100',
            'default_rate' => 'decimal',
            'joined_at'    => 'date',
            'notes'        => 'max:2000',
        ]);
        if ((float) $data['default_rate'] < 0 || (float) $data['default_rate'] > 100) {
            $errors['default_rate'] = 'Persentase komisi harus antara 0 dan 100.';
        }
        if ((int) $data['user_id'] > 0 && User::find((int) $data['user_id']) === null) {
            $errors['user_id'] = 'Akun pengguna tidak ditemukan.';
        }
        return $errors;
    }
}
