<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\User;
use App\Services\ActivityLogger;

final class UserController extends Controller
{
    public function index(Request $request): void
    {
        $form = $this->takeFormState();
        $this->render('master/users/index', [
            'title' => 'Pengguna',
            'activeRoute' => 'users',
            'users' => User::all(),
            'roles' => Auth::roleLabels(),
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    public function store(Request $request): void
    {
        $data = [
            'name'      => $request->str('name'),
            'username'  => strtolower($request->str('username')),
            'email'     => strtolower($request->str('email')),
            'password'  => (string) $request->post('password', ''),
            'role'      => $request->str('role', 'sales'),
            'is_active' => $request->bool('is_active') ? 1 : 0,
        ];

        $errors = Validator::validate($data, [
            'name'     => 'required|max:100',
            'username' => 'required|max:50|unique:users,username',
            'email'    => 'email|max:100|unique:users,email',
            'password' => 'required|min:6',
            'role'     => 'required|in:' . implode(',', array_keys(Auth::roleLabels())),
        ]);
        if ($errors !== []) {
            unset($data['password']);
            Response::redirectWithErrors('users', [], $data, $errors);
        }

        $id = User::create($data);
        ActivityLogger::log('user.create', 'Tambah pengguna: ' . $data['username'] . ' (' . $data['role'] . ')');
        $this->flash('success', 'Pengguna "' . $data['name'] . '" berhasil ditambahkan.');
        $this->redirectRoute('users', ['highlight' => $id]);
    }

    public function update(Request $request): void
    {
        $id = $request->int('id');
        $user = User::find($id);
        if (!$user) {
            $this->flash('error', 'Pengguna tidak ditemukan.');
            $this->redirectRoute('users');
        }

        $data = [
            'name'      => $request->str('name'),
            'username'  => strtolower($request->str('username')),
            'email'     => strtolower($request->str('email')),
            'role'      => $request->str('role', $user['role']),
            'is_active' => $request->bool('is_active') ? 1 : 0,
        ];
        $errors = Validator::validate($data, [
            'name'     => 'required|max:100',
            'username' => 'required|max:50|unique:users,username,' . $id,
            'email'    => 'email|max:100|unique:users,email,' . $id,
            'role'     => 'required|in:' . implode(',', array_keys(Auth::roleLabels())),
        ]);

        // Jangan sampai admin terakhir kehilangan akses / menonaktifkan dirinya sendiri.
        if ((int) $user['id'] === Auth::id() && (int) $data['is_active'] === 0) {
            $errors['is_active'] = 'Anda tidak dapat menonaktifkan akun sendiri.';
        }
        if ($user['role'] !== $data['role'] && in_array($user['role'], ['admin', 'owner'], true)) {
            $adminCount = (int) \App\Core\Database::fetchValue("SELECT COUNT(*) FROM users WHERE role IN ('admin','owner') AND is_active = 1", [], 0);
            if ($adminCount <= 1) {
                $errors['role'] = 'Tidak dapat mengubah role admin/owner terakhir yang aktif.';
            }
        }
        if ($errors !== []) {
            Response::redirectWithErrors('users', ['edit' => $id], $data, $errors);
        }

        User::updateProfile($id, $data);
        ActivityLogger::log('user.update', 'Ubah pengguna: ' . $data['username']);
        $this->flash('success', 'Data pengguna "' . $data['name'] . '" berhasil diperbarui.');
        $this->redirectRoute('users');
    }

    public function resetPassword(Request $request): void
    {
        $id = $request->int('id');
        $user = User::find($id);
        if (!$user) {
            $this->flash('error', 'Pengguna tidak ditemukan.');
            $this->redirectRoute('users');
        }
        $password = (string) $request->post('new_password', '');
        $errors = Validator::validate(['new_password' => $password], ['new_password' => 'required|min:6']);
        if ($errors !== []) {
            Response::redirectWithErrors('users', ['edit' => $id], [], $errors);
        }
        User::updatePassword($id, password_hash($password, PASSWORD_DEFAULT));
        ActivityLogger::log('user.reset_password', 'Reset password pengguna: ' . $user['username']);
        $this->flash('success', 'Password pengguna "' . $user['name'] . '" berhasil direset.');
        $this->redirectRoute('users');
    }

    /** Pengguna nonaktif tidak bisa dihapus bila punya riwayat; dilarang menghapus diri sendiri. */
    public function delete(Request $request): void
    {
        $id = $request->int('id');
        $user = User::find($id);
        if (!$user) {
            $this->flash('error', 'Pengguna tidak ditemukan.');
            $this->redirectRoute('users');
        }
        if ($id === Auth::id()) {
            $this->flash('error', 'Anda tidak dapat menghapus akun sendiri.');
            $this->redirectRoute('users');
        }
        $refs = (int) \App\Core\Database::fetchValue(
            'SELECT (SELECT COUNT(*) FROM purchases WHERE created_by = ?) + (SELECT COUNT(*) FROM sales WHERE created_by = ?) + (SELECT COUNT(*) FROM payments WHERE created_by = ?)',
            [$id, $id, $id],
            0
        );
        if ($refs > 0) {
            $this->flash('error', 'Pengguna "' . $user['name'] . '" memiliki riwayat transaksi sehingga tidak dapat dihapus. Nonaktifkan saja.');
            $this->redirectRoute('users');
        }
        \App\Core\Database::execute('DELETE FROM users WHERE id = ?', [$id]);
        ActivityLogger::log('user.delete', 'Hapus pengguna: ' . $user['username']);
        $this->flash('success', 'Pengguna "' . $user['name'] . '" berhasil dihapus.');
        $this->redirectRoute('users');
    }
}
