<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\View;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Pembungkus dompdf untuk seluruh dokumen cetak aplikasi.
 *
 * dompdf dipasang manual di `vendor/dompdf` (tanpa Composer), lihat
 * `vendor/dompdf/autoload.php`. Semua route `print.*` memakai service ini
 * sehingga tampilan PDF konsisten di seluruh aplikasi.
 */
final class PdfService
{
    /** Ukuran kertas default dokumen (A4 portrait). */
    private const PAPER = 'A4';

    private static bool $autoloaded = false;

    /** Apakah library dompdf tersedia di server. */
    public static function available(): bool
    {
        try {
            self::boot();
            return class_exists(Dompdf::class);
        } catch (\Throwable) {
            return false;
        }
    }

    private static function boot(): void
    {
        if (self::$autoloaded) {
            return;
        }
        $autoload = ROOT_PATH . '/vendor/dompdf/autoload.php';
        if (!is_file($autoload)) {
            throw new \RuntimeException('Library dompdf belum terpasang di vendor/dompdf.');
        }
        require_once $autoload;
        self::$autoloaded = true;
    }

    /**
     * Render HTML (hasil view PDF) menjadi string PDF.
     *
     * @param array{title?:string,subject?:string,author?:string,creator?:string} $meta
     */
    public static function render(string $html, array $meta = [], string $paper = self::PAPER, string $orientation = 'portrait'): string
    {
        self::boot();

        $tempDir = ROOT_PATH . '/storage/cache/pdf';
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $options = new Options();
        $options->setDefaultFont('DejaVu Sans');
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setIsFontSubsettingEnabled(true);
        $options->setChroot(ROOT_PATH);
        $options->setTempDir($tempDir);
        $options->setAllowedProtocols(['file://']);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        // Nomor halaman di kanan bawah setiap halaman.
        $canvas = $dompdf->getCanvas();
        $canvas->page_text(
            $canvas->get_width() - 70,
            $canvas->get_height() - 34,
            'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $dompdf->getFontMetrics()->getFont('DejaVu Sans'),
            7.5,
            [0.42, 0.45, 0.52]
        );

        return (string) $dompdf->output();
    }

    /**
     * Render view PDF (app/Views/print/pdf/*.php) menjadi PDF.
     *
     * @param array<string,mixed> $data
     * @param array{title?:string,subject?:string,author?:string,creator?:string} $meta
     */
    public static function fromView(string $view, array $data = [], array $meta = [], string $orientation = 'portrait'): string
    {
        return self::render(View::renderToString($view, $data), $meta, self::PAPER, $orientation);
    }

    /** Nama file PDF yang aman (tanpa karakter path). */
    public static function filename(string $name): string
    {
        $clean = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) ?? 'dokumen';
        $clean = trim($clean, '-_.');
        return ($clean === '' ? 'dokumen' : $clean) . '.pdf';
    }

    /**
     * Kirim PDF ke browser. `$download = false` menampilkan inline
     * (dipakai pratinjau/print), `true` memaksa unduhan.
     */
    public static function respond(string $pdf, string $filename, bool $download = false): never
    {
        $filename = self::filename($filename);
        if (!headers_sent()) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($pdf));
            header('Cache-Control: private, no-store, no-cache, must-revalidate');
            header('Pragma: no-cache');
            header('X-Content-Type-Options: nosniff');
        }
        echo $pdf;
        exit;
    }
}
