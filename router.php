<?php
/**
 * Router untuk PHP built-in server (development):
 *   php -S 0.0.0.0:8080 router.php
 *
 * File statis di /public dilayani langsung oleh server bawaan PHP.
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

// Tolak akses folder internal & file tersembunyi.
foreach (['app', 'config', 'resources', 'storage', 'tests', 'docs'] as $blocked) {
    if ($uri === '/' . $blocked || str_starts_with($uri, '/' . $blocked . '/')) {
        http_response_code(403);
        echo 'Forbidden';
        return true;
    }
}
if (preg_match('#/\.#', $uri) && !str_starts_with($uri, '/.well-known')) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}
if (str_starts_with($uri, '/database/') && $uri !== '/database/install.php') {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

// File statis yang ada (bukan .php) -> biarkan server bawaan PHP melayaninya.
if ($uri !== '/') {
    $file = __DIR__ . $uri;
    if (is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}

// Mode path cantik: /dashboard -> index.php?r=dashboard
if ($uri !== '/' && $uri !== '/index.php' && !str_contains(basename($uri), '.')) {
    $_GET['r'] = trim($uri, '/');
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    require __DIR__ . '/index.php';
    return true;
}

if ($uri === '/' || $uri === '/index.php') {
    require __DIR__ . '/index.php';
    return true;
}

if (is_file(__DIR__ . $uri)) {
    require __DIR__ . $uri;
    return true;
}

http_response_code(404);
echo 'Halaman tidak ditemukan.';
return true;
