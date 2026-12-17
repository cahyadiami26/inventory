<?php
/**
 * Daftar route aplikasi.
 *
 * Format:
 *   'route-key' => [
 *       'methods' => ['GET', 'POST'],   // default: ['GET']
 *       'handler' => [Controller::class, 'method'],
 *       'auth'    => true,              // default: true (wajib login)
 *       'perm'    => 'permission.key',  // opsional
 *       'post_only_token' => true,      // default: true untuk POST (CSRF)
 *   ]
 *
 * URL dibentuk via helper url('route-key') => index.php?r=route-key (atau path cantik).
 */

use App\Controllers\AuthController;
use App\Controllers\DashboardController;

return [
    // Autentikasi
    'login'  => ['methods' => ['GET', 'POST'], 'handler' => [AuthController::class, 'login'], 'auth' => false],
    'logout' => ['methods' => ['POST'], 'handler' => [AuthController::class, 'logout']],

    // Ringkasan
    'dashboard' => ['methods' => ['GET'], 'handler' => [DashboardController::class, 'index'], 'perm' => 'dashboard.view'],

    // Halaman placeholder untuk modul yang belum diimplementasikan (dipakai sementara).
    'placeholder' => ['methods' => ['GET'], 'handler' => [DashboardController::class, 'placeholder']],
];
