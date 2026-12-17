<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Helper response (redirect, JSON, HTML).
 */
final class Response
{
    public static function redirect(string $to, int $status = 302): never
    {
        if (!headers_sent()) {
            header('Location: ' . $to, true, $status);
        }
        exit;
    }

    public static function redirectRoute(string $route, array $params = []): never
    {
        self::redirect(url($route, $params));
    }

    public static function back(string $fallback = ''): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($ref !== '' && $host !== '' && str_contains($ref, $host)) {
            self::redirect($ref);
        }
        self::redirect($fallback !== '' ? $fallback : url('dashboard'));
    }

    /** Redirect ke route dengan membawa input lama & error validasi. */
    public static function redirectWithErrors(string $route, array $params, array $old, array $errors, string $flash = ''): never
    {
        Session::putOld($old);
        Session::putErrors($errors);
        if ($flash !== '') {
            Session::flash('error', $flash);
        }
        self::redirect(url($route, $params));
    }

    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function html(string $content, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo $content;
        exit;
    }

    /** Kirim file unduhan (mis. ekspor CSV) dengan header Content-Disposition. */
    public static function download(string $filename, string $content, string $contentType = 'text/csv; charset=UTF-8'): never
    {
        if (!headers_sent()) {
            header('Content-Type: ' . $contentType);
            header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
            header('Content-Length: ' . strlen($content));
            header('Cache-Control: no-store, no-cache, must-revalidate');
        }
        echo $content;
        exit;
    }

    public static function abort(int $status, string $message = ''): never
    {
        $titles = [
            400 => 'Permintaan Tidak Valid',
            403 => 'Akses Ditolak',
            404 => 'Halaman Tidak Ditemukan',
            405 => 'Metode Tidak Diizinkan',
            419 => 'Sesi Kedaluwarsa',
            500 => 'Terjadi Kesalahan',
        ];
        ExceptionHandler::render($status, $titles[$status] ?? 'Error', $message !== '' ? $message : ($titles[$status] ?? 'Error'));
        exit;
    }
}
