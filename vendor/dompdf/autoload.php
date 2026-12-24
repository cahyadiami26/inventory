<?php
/**
 * Autoloader manual untuk dompdf dan dependensinya.
 *
 * Library dipasang manual (tanpa Composer) agar aplikasi bisa di-upload ke
 * shared hosting: seluruh berkas sudah ada di folder ini.
 *
 *   vendor/dompdf/dompdf            -> Dompdf 3.1.6
 *   vendor/dompdf/php-font-lib      -> FontLib (wajib dompdf)
 *   vendor/dompdf/php-svg-lib       -> Svg (wajib dompdf)
 *   vendor/dompdf/php-css-parser    -> Sabberworm\CSS (wajib php-svg-lib)
 *   vendor/dompdf/html5-php         -> Masterminds (parser HTML5 dompdf)
 *
 * Cara pakai: require_once ROOT_PATH . '/vendor/dompdf/autoload.php';
 */

declare(strict_types=1);

if (!defined('DOMPDF_AUTOLOAD_LOADED')) {
    define('DOMPDF_AUTOLOAD_LOADED', true);

    $base = __DIR__;

    // PSR-4: prefix namespace => direktori.
    $prefixes = [
        'Dompdf\\'        => $base . '/dompdf/src/',
        'FontLib\\'       => $base . '/php-font-lib/src/FontLib/',
        'Svg\\'           => $base . '/php-svg-lib/src/Svg/',
        'Sabberworm\\CSS\\' => $base . '/php-css-parser/src/',
        'Masterminds\\'   => $base . '/html5-php/src/',
    ];

    // Kelas dompdf yang berada di luar src/ (classmap di composer.json).
    $classmap = [
        'Dompdf\\Cpdf' => $base . '/dompdf/lib/Cpdf.php',
    ];

    spl_autoload_register(static function (string $class) use ($prefixes, $classmap): void {
        if (isset($classmap[$class])) {
            require_once $classmap[$class];
            return;
        }

        foreach ($prefixes as $prefix => $dir) {
            if (!str_starts_with($class, $prefix)) {
                continue;
            }
            $relative = substr($class, strlen($prefix));
            $file = $dir . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
            return;
        }
    });
}
