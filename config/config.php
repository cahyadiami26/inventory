<?php
/**
 * Konfigurasi aplikasi StokFlow.
 *
 * Nilai dapat dioverride lewat environment variable (atau file .env di root project).
 * Lihat .env.example untuk daftar variabel yang tersedia.
 */

return [
    'app' => [
        'name'     => getenv('APP_NAME') ?: 'StokFlow',
        'tagline'  => getenv('APP_TAGLINE') ?: 'Retail & Grosir',
        'env'      => getenv('APP_ENV') ?: 'production',
        'debug'    => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN),
        'timezone' => getenv('APP_TIMEZONE') ?: 'Asia/Jakarta',
        // Kosongkan untuk deteksi otomatis dari SCRIPT_NAME.
        'base_url' => rtrim((string) (getenv('APP_BASE_URL') ?: ''), '/'),
        'session_save_path' => getenv('SESSION_SAVE_PATH') ?: '',
    ],

    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => (int) (getenv('DB_PORT') ?: 3306),
        'name'    => getenv('DB_NAME') ?: 'stokflow',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],

    // Default informasi perusahaan (bisa diubah lewat menu Pengaturan, disimpan di tabel settings).
    'company' => [
        'name'    => 'Toko Sumber Rejeki',
        'address' => 'Jl. Merdeka No. 123, Bandar Lampung',
        'phone'   => '0721-000000',
        'email'   => 'admin@sumberrejeki.local',
    ],
];
