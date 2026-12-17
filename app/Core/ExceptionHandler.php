<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Penangkap exception & error global agar pesan tidak bocor ke pengguna.
 */
final class ExceptionHandler
{
    private static bool $debug = false;

    public static function register(bool $debug): void
    {
        self::$debug = $debug;

        set_exception_handler(static function (\Throwable $e): void {
            self::log($e);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n");
                exit(1);
            }
            http_response_code(500);
            if (self::isAjax()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok'    => false,
                    'error' => self::$debug ? $e->getMessage() : 'Terjadi kesalahan pada server.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            self::render(500, 'Terjadi Kesalahan', self::$debug
                ? get_class($e) . ': ' . $e->getMessage() . "\n\n" . $e->getTraceAsString()
                : 'Maaf, terjadi kesalahan pada server. Silakan coba beberapa saat lagi.');
        });

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
    }

    public static function log(\Throwable $e): void
    {
        $line = sprintf(
            "[%s] %s: %s in %s:%d\n%s\n\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );
        $file = ROOT_PATH . '/storage/logs/app-error.log';
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    private static function isAjax(): bool
    {
        return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    }

    public static function render(int $status, string $title, string $message): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $safeMsg = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$safeTitle} — StokFlow</title>
<style>
body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#FAF8FF;color:#1A1B23;margin:0;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:24px}
.card{background:#fff;border:1px solid #C4C5D7;border-radius:16px;padding:32px;max-width:640px;width:100%}
h1{font-size:22px;margin:0 0 8px}p{font-size:14px;color:#434655;line-height:1.6;white-space:pre-wrap}
a{color:#0037B0;font-weight:600;text-decoration:none}
</style></head><body><div class="card">
<h1>{$safeTitle}</h1><p>{$safeMsg}</p>
<p style="margin-top:20px"><a href="index.php">← Kembali ke aplikasi</a></p>
</div></body></html>
HTML;
    }
}
