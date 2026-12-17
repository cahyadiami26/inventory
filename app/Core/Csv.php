<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Pembuat berkas CSV sederhana (UTF-8 + BOM agar rapi dibuka di Excel).
 */
final class Csv
{
    /**
     * Susun CSV dari header + baris.
     *
     * @param array<int,string>        $headers
     * @param array<int,array<int,mixed>> $rows
     */
    public static function build(array $headers, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new \RuntimeException('Gagal menyiapkan buffer CSV.');
        }
        // BOM UTF-8 supaya karakter Indonesia tampil benar di Microsoft Excel.
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers, ';');
        foreach ($rows as $row) {
            fputcsv($handle, array_map([self::class, 'safeCell'], $row), ';');
        }
        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);
        return $content;
    }

    /**
     * Kirim CSV sebagai unduhan.
     *
     * @param array<int,string>        $headers
     * @param array<int,array<int,mixed>> $rows
     */
    public static function download(string $filename, array $headers, array $rows): never
    {
        Response::download($filename, self::build($headers, $rows));
    }

    /** Cegah CSV/formula injection (sel diawali =, +, -, @ diberi apostrof). */
    private static function safeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_float($value)) {
            // Angka desimal pakai titik agar terbaca sebagai angka oleh Excel.
            return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
        }
        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            // Angka negatif wajar dibiarkan; hanya teks berbahaya yang dinetralkan.
            if (!is_numeric($str)) {
                return "'" . $str;
            }
        }
        return $str;
    }
}
