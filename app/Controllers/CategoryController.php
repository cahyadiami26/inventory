<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Category;
use App\Services\ActivityLogger;

final class CategoryController extends Controller
{
    public function index(Request $request): void
    {
        $form = $this->takeFormState();
        $this->render('master/categories/index', [
            'title' => 'Kategori Barang',
            'activeRoute' => 'products',
            'categories' => Category::all(),
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    public function store(Request $request): void
    {
        $data = ['name' => $request->str('name'), 'description' => $request->str('description')];
        $errors = Validator::validate($data, [
            'name' => 'required|max:100|unique:categories,name',
            'description' => 'max:255',
        ]);
        if ($errors !== []) {
            Response::redirectWithErrors('categories', [], $data, $errors);
        }
        $id = Category::create($data);
        ActivityLogger::log('category.create', 'Tambah kategori: ' . $data['name']);
        $this->flash('success', 'Kategori "' . $data['name'] . '" berhasil ditambahkan.');
        $this->redirectRoute('categories', ['highlight' => $id]);
    }

    public function update(Request $request): void
    {
        $id = $request->int('id');
        $category = Category::find($id);
        if (!$category) {
            $this->flash('error', 'Kategori tidak ditemukan.');
            $this->redirectRoute('categories');
        }
        $data = ['name' => $request->str('name'), 'description' => $request->str('description')];
        $errors = Validator::validate($data, [
            'name' => 'required|max:100|unique:categories,name,' . $id,
            'description' => 'max:255',
        ]);
        if ($errors !== []) {
            Response::redirectWithErrors('categories', ['edit' => $id], $data, $errors);
        }
        Category::update($id, $data);
        ActivityLogger::log('category.update', 'Ubah kategori: ' . $data['name']);
        $this->flash('success', 'Kategori "' . $data['name'] . '" berhasil diperbarui.');
        $this->redirectRoute('categories');
    }

    public function delete(Request $request): void
    {
        $id = $request->int('id');
        $category = Category::find($id);
        if (!$category) {
            $this->flash('error', 'Kategori tidak ditemukan.');
            $this->redirectRoute('categories');
        }
        if (!Category::delete($id)) {
            $this->flash('error', 'Kategori "' . $category['name'] . '" masih dipakai oleh barang sehingga tidak dapat dihapus.');
            $this->redirectRoute('categories');
        }
        ActivityLogger::log('category.delete', 'Hapus kategori: ' . $category['name']);
        $this->flash('success', 'Kategori "' . $category['name'] . '" berhasil dihapus.');
        $this->redirectRoute('categories');
    }
}
