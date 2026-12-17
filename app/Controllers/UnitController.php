<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Unit;
use App\Services\ActivityLogger;

final class UnitController extends Controller
{
    public function index(Request $request): void
    {
        $form = $this->takeFormState();
        $this->render('master/units/index', [
            'title' => 'Satuan Barang',
            'activeRoute' => 'products',
            'units' => Unit::all(),
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    public function store(Request $request): void
    {
        $data = ['name' => $request->str('name'), 'symbol' => $request->str('symbol')];
        $errors = Validator::validate($data, [
            'name' => 'required|max:50|unique:units,name',
            'symbol' => 'required|max:20',
        ]);
        if ($errors !== []) {
            Response::redirectWithErrors('units', [], $data, $errors);
        }
        $id = Unit::create($data);
        ActivityLogger::log('unit.create', 'Tambah satuan: ' . $data['name']);
        $this->flash('success', 'Satuan "' . $data['name'] . '" berhasil ditambahkan.');
        $this->redirectRoute('units', ['highlight' => $id]);
    }

    public function update(Request $request): void
    {
        $id = $request->int('id');
        $unit = Unit::find($id);
        if (!$unit) {
            $this->flash('error', 'Satuan tidak ditemukan.');
            $this->redirectRoute('units');
        }
        $data = ['name' => $request->str('name'), 'symbol' => $request->str('symbol')];
        $errors = Validator::validate($data, [
            'name' => 'required|max:50|unique:units,name,' . $id,
            'symbol' => 'required|max:20',
        ]);
        if ($errors !== []) {
            Response::redirectWithErrors('units', ['edit' => $id], $data, $errors);
        }
        Unit::update($id, $data);
        ActivityLogger::log('unit.update', 'Ubah satuan: ' . $data['name']);
        $this->flash('success', 'Satuan "' . $data['name'] . '" berhasil diperbarui.');
        $this->redirectRoute('units');
    }

    public function delete(Request $request): void
    {
        $id = $request->int('id');
        $unit = Unit::find($id);
        if (!$unit) {
            $this->flash('error', 'Satuan tidak ditemukan.');
            $this->redirectRoute('units');
        }
        if (!Unit::delete($id)) {
            $this->flash('error', 'Satuan "' . $unit['name'] . '" masih dipakai oleh barang sehingga tidak dapat dihapus.');
            $this->redirectRoute('units');
        }
        ActivityLogger::log('unit.delete', 'Hapus satuan: ' . $unit['name']);
        $this->flash('success', 'Satuan "' . $unit['name'] . '" berhasil dihapus.');
        $this->redirectRoute('units');
    }
}
