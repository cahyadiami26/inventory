<?php
/**
 * Helper fungsi global.
 */

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;

/** Mengambil nilai konfigurasi dengan dot notation, misal config('db.host'). */
function config(string $key, mixed $default = null): mixed
{
    $cfg = $GLOBALS['__config'] ?? [];
    $segments = explode('.', $key);
    $value = $cfg;
    foreach ($segments as $seg) {
        if (!is_array($value) || !array_key_exists($seg, $value)) {
            return $default;
        }
        $value = $value[$seg];
    }
    return $value;
}

/** HTML escape. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Membentuk URL internal.
 * - url('dashboard')             => index.php?r=dashboard
 * - url('sales.show', ['id'=>5]) => index.php?r=sales.show&id=5
 */
function url(string $route = 'dashboard', array $params = []): string
{
    $base = base_url();
    if ($params === []) {
        return $base . '/index.php?r=' . rawurlencode($route);
    }
    return $base . '/index.php?r=' . rawurlencode($route) . '&' . http_build_query($params);
}

function asset(string $path): string
{
    return base_url() . '/public/' . ltrim($path, '/');
}

function base_url(): string
{
    $configured = (string) config('app.base_url', '');
    if ($configured !== '') {
        return rtrim($configured, '/');
    }
    // Jika dijalankan via CLI (cron/instalasi), kembalikan string kosong.
    if (PHP_SAPI === 'cli') {
        return '';
    }
    $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    $dir = str_replace('\\', '/', dirname($scriptName));
    if ($dir === '/' || $dir === '.' || $dir === '') {
        return '';
    }
    return rtrim($dir, '/');
}

/** URL untuk aset/aksi relatif langsung (tanpa index.php). */
function base_path_url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return Csrf::field();
}

/** Nilai input lama (setelah validasi gagal), sudah di-escape. */
function old(string $key, mixed $default = ''): string
{
    $old = $GLOBALS['__old_input'] ?? [];
    return e(array_key_exists($key, $old) ? $old[$key] : $default);
}

/** Pesan error validasi untuk field tertentu (sudah di-escape), atau string kosong. */
function form_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<p class="mt-1 font-body text-body-sm text-light-error">' . e($errors[$field]) . '</p>' : '';
}

/** Pesan error validasi untuk field tertentu tanpa HTML. */
function error_text(array $errors, string $field): string
{
    return (string) ($errors[$field] ?? '');
}

/** Nilai terpilih untuk <select> (old input atau data model). */
function selected(mixed $value, mixed $current): string
{
    return (string) $value === (string) $current ? ' selected' : '';
}

/** Atribut checked untuk checkbox. */
function checked(mixed $value, mixed $current = 1): string
{
    return (string) $value === (string) $current ? ' checked' : '';
}

/** Format angka rupiah: Rp 1.234.500 */
function rupiah(float|int|string|null $amount, bool $symbol = true): string
{
    $num = (float) ($amount ?? 0);
    $formatted = number_format($num, 0, ',', '.');
    return $symbol ? 'Rp ' . $formatted : $formatted;
}

/** Format angka dengan pemisah ribuan. */
function num_id(float|int|string|null $number, int $decimals = 0): string
{
    return number_format((float) ($number ?? 0), $decimals, ',', '.');
}

/** Format tanggal untuk tampilan: 17 Des 2026 */
function date_id(?string $date, bool $withTime = false): string
{
    if ($date === null || $date === '' || str_starts_with($date, '0000')) {
        return '-';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return e($date);
    }
    $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $out = date('d', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    if ($withTime) {
        $out .= ' ' . date('H:i', $ts);
    }
    return $out;
}

/** Label status pembayaran (badge). */
function payment_status_badge(?string $status): string
{
    $map = [
        'unpaid'  => ['Belum Lunas', 'bg-light-error-container text-light-on-error-container'],
        'partial' => ['Sebagian / DP', 'bg-warning-container text-on-warning-container'],
        'paid'    => ['LUNAS', 'bg-light-secondary-container text-light-on-secondary-container'],
    ];
    [$label, $class] = $map[$status] ?? [ucfirst((string) $status), 'bg-light-surface-container text-light-on-surface'];
    return '<span class="inline-flex items-center px-2 py-0.5 rounded-full font-label text-label-sm ' . $class . '">' . e($label) . '</span>';
}

function status_badge(string $label, string $tone = 'neutral'): string
{
    $classes = match ($tone) {
        'success' => 'bg-light-secondary-container text-light-on-secondary-container',
        'warning' => 'bg-warning-container text-on-warning-container',
        'danger'  => 'bg-light-error-container text-light-on-error-container',
        'primary' => 'bg-light-primary-container text-light-on-primary-container',
        default   => 'bg-light-surface-container text-light-on-surface',
    };
    return '<span class="inline-flex items-center px-2 py-0.5 rounded-full font-label text-label-sm ' . $classes . '">' . e($label) . '</span>';
}

/** Tanggal hari ini (Y-m-d). */
function today(): string
{
    return date('Y-m-d');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

/** Ambil pesan flash & bersihkan. */
function take_flashes(): array
{
    return Session::takeFlash();
}

function e_json(mixed $value): string
{
    return e(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/** Render partial dengan data. */
function partial(string $template, array $data = []): string
{
    return \App\Core\View::partial($template, $data);
}

function db(): \PDO
{
    return Database::pdo();
}

/** Ambil nilai setting dari tabel settings (dengan cache per request). */
function setting(string $key, mixed $default = null): mixed
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (Database::fetchAll('SELECT setting_key, setting_value FROM settings') as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (\Throwable) {
            $cache = [];
        }
    }
    return $cache[$key] ?? $default;
}

function company_info(): array
{
    $defaults = config('company', []);
    return [
        'name'    => (string) (setting('company_name', $defaults['name'] ?? 'StokFlow')),
        'address' => (string) (setting('company_address', $defaults['address'] ?? '')),
        'phone'   => (string) (setting('company_phone', $defaults['phone'] ?? '')),
        'email'   => (string) (setting('company_email', $defaults['email'] ?? '')),
    ];
}

/** Cek permission untuk template. */
function can(string $permission): bool
{
    return Auth::can($permission);
}

/** Nama route yang sedang aktif (dari query string r=...). */
function current_route(): string
{
    $route = $_GET['r'] ?? $_POST['r'] ?? 'dashboard';
    return is_string($route) && $route !== '' ? $route : 'dashboard';
}

/** Label hari singkat bahasa Indonesia: Sen, Sel, Rab, ... */
function day_label(string $date): string
{
    $map = [
        'Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam',
        'Fri' => 'Jum', 'Sat' => 'Sab', 'Sun' => 'Min',
    ];
    $d = date('D', strtotime($date));
    return $map[$d] ?? $d;
}

/** Redirect ke installer bila database belum terpasang. */
function redirect_to_installer(\Throwable $e): never
{
    if (is_file(ROOT_PATH . '/database/install.php')) {
        header('Location: ' . base_url() . '/database/install.php');
        exit;
    }
    throw $e;
}

/** Apakah route/modul aktif (enabled) di config/menu.php. */
function module_enabled(string $route): bool
{
    static $enabledMap = null;
    if ($enabledMap === null) {
        $enabledMap = [];
        foreach (require ROOT_PATH . '/config/menu.php' as $group) {
            foreach ($group['items'] as $item) {
                $enabledMap[$item['route']] = (bool) ($item['enabled'] ?? false);
            }
        }
    }
    return $enabledMap[$route] ?? false;
}
