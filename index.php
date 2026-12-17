<?php
/**
 * StokFlow — Front Controller.
 * Semua request masuk melalui file ini: index.php?r=<route>
 */

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;

Session::start();

// Jika database belum terpasang (tabel users belum ada), arahkan ke installer.
if (!is_file(ROOT_PATH . '/storage/installed.lock')) {
    header('Location: ' . base_url() . '/database/install.php');
    exit;
}

$request = Request::capture();

try {
    $routes = require ROOT_PATH . '/config/app.php';
    $router = new Router($routes);
    $router->dispatch($request);
} catch (\PDOException $e) {
    if (Database::isConnectivityError($e)) {
        if (is_file(ROOT_PATH . '/database/install.php')) {
            Session::flash('error', 'Koneksi database belum siap. Silakan jalankan instalasi.');
            header('Location: ' . base_url() . '/database/install.php');
            exit;
        }
    }
    throw $e;
}

// Tutup koneksi (opsional, PHP otomatis menutup saat request selesai).
