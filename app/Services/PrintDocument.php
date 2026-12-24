<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;

/**
 * Penyaji dokumen cetak global: PDF (dompdf) + halaman pratinjau dengan
 * toolbar Kembali / Cetak / Unduh PDF.
 *
 * Dipakai oleh semua modul yang punya fungsi cetak (invoice, penerimaan
 * barang, surat jalan, retur, laporan, kartu stok, penyesuaian stok) agar
 * tampilan dan perilakunya seragam.
 */
final class PrintDocument
{
    /**
     * @param array{
     *   view:string,
     *   data:array<string,mixed>,
     *   documentTitle:string,
     *   filename:string,
     *   previewRoute:string,
     *   params?:array<string,mixed>,
     *   backUrl:string,
     *   orientation?:string
     * } $doc
     */
    public static function serve(Request $request, array $doc): void
    {
        $params = $doc['params'] ?? [];
        $pdfParams = array_merge($params, ['format' => 'pdf']);
        $downloadParams = array_merge($pdfParams, ['download' => '1']);
        $download = $request->str('download') === '1';
        $isPdf = $request->str('format') === 'pdf' || $download;

        if ($isPdf) {
            try {
                $pdf = PdfService::fromView(
                    $doc['view'],
                    $doc['data'],
                    [
                        'title' => $doc['documentTitle'],
                        'creator' => (string) config('app.name'),
                    ],
                    $doc['orientation'] ?? 'portrait'
                );
            } catch (\Throwable $e) {
                error_log('[print] Gagal membuat PDF: ' . $e->getMessage());
                $message = config('app.debug')
                    ? e($e->getMessage())
                    : 'Dokumen PDF gagal dibuat. Periksa log aplikasi.';
                Response::html(
                    '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Gagal membuat PDF</title>'
                    . '<style>body{font-family:sans-serif;padding:40px;color:#1a1b23}h1{color:#ba1a1a}'
                    . 'pre{background:#f3f2fe;padding:16px;border-radius:8px;white-space:pre-wrap}</style>'
                    . '</head><body><h1>Gagal membuat PDF</h1><p>' . $message . '</p>'
                    . '<p><a href="' . e($doc['backUrl']) . '">&larr; Kembali</a></p>'
                    . '</body></html>',
                    500
                );
            }

            PdfService::respond($pdf, $doc['filename'], $download);
        }

        View::render('layouts/print', [
            'title' => 'Cetak ' . $doc['documentTitle'],
            'documentTitle' => $doc['documentTitle'],
            'pdfUrl' => url($doc['previewRoute'], $pdfParams),
            'downloadUrl' => url($doc['previewRoute'], $downloadParams),
            'backUrl' => $doc['backUrl'],
        ], null);
    }
}
