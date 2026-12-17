<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Router sederhana berbasis query string: index.php?r=nama.route
 */
final class Router
{
    /** @var array<string,array<string,mixed>> */
    private array $routes;

    public function __construct(array $routes)
    {
        $this->routes = $routes;
    }

    public function dispatch(Request $request): void
    {
        $route = (string) ($request->query('r') ?? 'dashboard');
        if ($route === '') {
            $route = 'dashboard';
        }

        $def = $this->routes[$route] ?? null;
        if ($def === null) {
            // Route belum terdaftar: jika modul di menu belum enabled -> halaman placeholder.
            if (self::isMenuRoute($route)) {
                $def = $this->routes['placeholder'] ?? null;
                $_GET['route'] = $route;
                $request = new Request();
            }
            if ($def === null) {
                Response::abort(404, 'Halaman yang Anda cari tidak ditemukan.');
            }
        }

        $methods = $def['methods'] ?? ['GET'];
        if (!in_array($request->method(), $methods, true)) {
            Response::abort(405, 'Metode HTTP tidak diizinkan untuk halaman ini.');
        }

        // Autentikasi
        $requireAuth = $def['auth'] ?? true;
        if ($requireAuth && !Auth::check()) {
            if ($request->wantsJson()) {
                Response::json(['ok' => false, 'error' => 'Sesi tidak valid. Silakan login kembali.'], 401);
            }
            Session::set('_intended', $request->currentRelativeUrl());
            Session::flash('warning', 'Silakan login terlebih dahulu.');
            Response::redirect(url('login'));
        }

        // Otorisasi
        $permission = $def['perm'] ?? null;
        $allowed = $permission === null
            || (is_array($permission) ? Auth::canAny($permission) : Auth::can((string) $permission));
        if (!$allowed) {
            if ($request->wantsJson()) {
                Response::json(['ok' => false, 'error' => 'Anda tidak memiliki akses ke fitur ini.'], 403);
            }
            Response::abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        // CSRF untuk request non-GET
        if ($request->isPost() && ($def['csrf'] ?? true)) {
            if (!Csrf::verify()) {
                if ($request->wantsJson()) {
                    Response::json(['ok' => false, 'error' => 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.'], 419);
                }
                Session::flash('error', 'Sesi formulir kedaluwarsa. Silakan coba lagi.');
                Response::back();
            }
        }

        // Panggil handler
        [$class, $method] = $def['handler'];
        if (!class_exists($class) || !method_exists($class, $method)) {
            throw new \RuntimeException("Handler tidak ditemukan untuk route '{$route}'.");
        }
        $controller = new $class();
        $controller->$method($request, $route);
    }

    private static function isMenuRoute(string $route): bool
    {
        foreach (require ROOT_PATH . '/config/menu.php' as $group) {
            foreach ($group['items'] as $item) {
                if ($item['route'] === $route && !($item['enabled'] ?? false)) {
                    return true;
                }
            }
        }
        return false;
    }
}
