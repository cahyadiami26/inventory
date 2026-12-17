<?php
/**
 * Bootstrap aplikasi: autoload, konfigurasi, helper, dan sesi.
 */

declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

// ---------------------------------------------------------------- .env loader
(function (): void {
    $envFile = ROOT_PATH . '/.env';
    if (!is_file($envFile)) {
        return;
    }
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (strlen($value) >= 2 && (($value[0] === '"' && $value[-1] === '"') || ($value[0] === "'" && $value[-1] === "'"))) {
            $value = substr($value, 1, -1);
        }
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
})();

// ------------------------------------------------------------ error handling
$config = require ROOT_PATH . '/config/config.php';
$appConfig = require ROOT_PATH . '/config/app.php';
$GLOBALS['__config'] = $config;

date_default_timezone_set($config['app']['timezone']);
mb_internal_encoding('UTF-8');

if ($config['app']['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', ROOT_PATH . '/storage/logs/php-error.log');
}

// Simpan log error PHP ke folder storage bila memungkinkan.
if (!is_dir(ROOT_PATH . '/storage/logs')) {
    @mkdir(ROOT_PATH . '/storage/logs', 0775, true);
}

// -------------------------------------------------------------- autoloader
spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'App\\' => ROOT_PATH . '/app/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        if (str_starts_with($class, $prefix)) {
            $relative = substr($class, strlen($prefix));
            $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

require ROOT_PATH . '/app/Core/helpers.php';
require ROOT_PATH . '/app/Core/ExceptionHandler.php';

\App\Core\ExceptionHandler::register($config['app']['debug']);
