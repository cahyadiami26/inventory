<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\ActivityLogger;

final class AuthController
{
    public function login(Request $request): void
    {
        // Sudah login? langsung ke dashboard.
        if (Auth::check()) {
            Response::redirectRoute('dashboard');
        }

        if ($request->isPost()) {
            $login = $request->str('username');
            $password = (string) $request->post('password', '');
            $errors = [];

            if ($login === '') {
                $errors['username'] = 'Username atau email wajib diisi.';
            }
            if ($password === '') {
                $errors['password'] = 'Password wajib diisi.';
            }

            if ($errors === []) {
                $user = Auth::attempt($login, $password);
                if ($user === null) {
                    // Pesan sengaja dibuat umum agar tidak membocorkan info akun.
                    $errors['login'] = 'Username atau password salah, atau akun tidak aktif.';
                    Session::flash('error', 'Login gagal. Periksa kembali username dan password Anda.');
                } else {
                    ActivityLogger::log('login', 'Login berhasil: ' . $user['username']);
                    Session::flash('success', 'Selamat datang, ' . $user['name'] . '!');
                    $intended = Session::get('_intended');
                    Session::remove('_intended');
                    if (is_string($intended) && $intended !== '' && !str_starts_with($intended, 'index.php?r=login')) {
                        Response::redirect($intended);
                    }
                    Response::redirectRoute('dashboard');
                }
            } else {
                Session::putOld(['username' => $login]);
            }
        }

        View::render('auth/login', [
            'title' => 'Masuk',
            'errors' => $errors ?? [],
        ], 'layouts/auth');
    }

    public function logout(Request $request): void
    {
        $user = Auth::user();
        ActivityLogger::log('logout', 'Logout: ' . ($user['username'] ?? ''));
        Auth::logout();
        Session::start();
        Csrf::rotate();
        Session::flash('success', 'Anda telah keluar dari sistem.');
        Response::redirectRoute('login');
    }
}
