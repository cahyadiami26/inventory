<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\View;
use App\Models\DeliveryOrder;
use App\Models\GoodsReceipt;
use App\Models\Payment;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Services\PaymentService;
use App\Services\PrintDocument;

/**
 * Dokumen cetak A4 (dompdf) untuk seluruh aplikasi:
 *   - Invoice Penjualan
 *   - Bukti Penerimaan Barang
 *   - Surat Jalan (tanpa harga jual)
 *   - Nota Retur dari Pembeli
 *   - Nota Retur ke Supplier
 *
 * Setiap route menampilkan pratinjau PDF (toolbar Kembali / Cetak / Unduh)
 * dan menyajikan berkas PDF asli saat `format=pdf` (inline) atau
 * `download=1` (attachment). Semua dokumen memakai service yang sama
 * sehingga tampilan cetak konsisten di seluruh aplikasi.
 */
final class PrintController extends Controller
{
    /** Cetak Invoice Penjualan. */
    public function invoice(Request $request): void
    {
        $id = $request->int('id');
        $sale = Sale::find($id);
        if ($sale === null) {
            $this->flash('error', 'Invoice tidak ditemukan.');
            $this->redirectRoute('sales');
        }

        $this->serveDocument($request, [
            'view' => 'print/pdf/invoice',
            'data' => [
                'sale' => $sale,
                'items' => Sale::items($id),
                'payments' => Payment::forReference(PaymentService::TYPE_SALE, $id),
            ],
            'title' => 'Cetak Invoice ' . $sale['invoice_no'],
            'documentTitle' => 'Invoice Penjualan',
            'filename' => 'Invoice-' . $sale['invoice_no'],
            'previewRoute' => 'print.invoice',
            'backRoute' => 'sales.show',
            'backId' => $id,
        ]);
    }

    /** Cetak Bukti Penerimaan Barang. */
    public function receipt(Request $request): void
    {
        $id = $request->int('id');
        $receipt = GoodsReceipt::find($id);
        if ($receipt === null) {
            $this->flash('error', 'Bukti penerimaan barang tidak ditemukan.');
            $this->redirectRoute('receipts');
        }

        $this->serveDocument($request, [
            'view' => 'print/pdf/receipt',
            'data' => [
                'receipt' => $receipt,
                'items' => GoodsReceipt::items($id),
            ],
            'title' => 'Cetak Penerimaan Barang ' . $receipt['receipt_no'],
            'documentTitle' => 'Bukti Penerimaan Barang',
            'filename' => 'Penerimaan-Barang-' . $receipt['receipt_no'],
            'previewRoute' => 'print.receipt',
            'backRoute' => 'receipts.show',
            'backId' => $id,
        ]);
    }

    /** Cetak Nota Retur dari Pembeli. */
    public function saleReturn(Request $request): void
    {
        $id = $request->int('id');
        $return = SaleReturn::find($id);
        if ($return === null) {
            $this->flash('error', 'Nota retur tidak ditemukan.');
            $this->redirectRoute('returns');
        }

        $this->serveDocument($request, [
            'view' => 'print/pdf/sale-return',
            'data' => [
                'return' => $return,
                'items' => SaleReturn::items($id),
            ],
            'title' => 'Cetak Retur ' . $return['return_no'],
            'documentTitle' => 'Nota Retur Pembeli',
            'filename' => 'Retur-Penjualan-' . $return['return_no'],
            'previewRoute' => 'print.sale-return',
            'backRoute' => 'sale-returns.show',
            'backId' => $id,
        ]);
    }

    /** Cetak Nota Retur ke Supplier. */
    public function purchaseReturn(Request $request): void
    {
        $id = $request->int('id');
        $return = PurchaseReturn::find($id);
        if ($return === null) {
            $this->flash('error', 'Nota retur tidak ditemukan.');
            $this->redirectRoute('purchase-returns');
        }

        $this->serveDocument($request, [
            'view' => 'print/pdf/purchase-return',
            'data' => [
                'return' => $return,
                'items' => PurchaseReturn::items($id),
            ],
            'title' => 'Cetak Retur ' . $return['return_no'],
            'documentTitle' => 'Nota Retur Supplier',
            'filename' => 'Retur-Pembelian-' . $return['return_no'],
            'previewRoute' => 'print.purchase-return',
            'backRoute' => 'purchase-returns.show',
            'backId' => $id,
        ]);
    }

    /** Cetak Surat Jalan (tanpa harga jual). */
    public function delivery(Request $request): void
    {
        $id = $request->int('id');
        $delivery = DeliveryOrder::find($id);
        if ($delivery === null) {
            $this->flash('error', 'Surat jalan tidak ditemukan.');
            $this->redirectRoute('deliveries');
        }

        $this->serveDocument($request, [
            'view' => 'print/pdf/delivery',
            'data' => [
                'delivery' => $delivery,
                'items' => DeliveryOrder::items($id),
                'deliveryStatus' => $delivery['delivery_status'],
            ],
            'title' => 'Cetak Surat Jalan ' . $delivery['do_no'],
            'documentTitle' => 'Surat Jalan',
            'filename' => 'Surat-Jalan-' . $delivery['do_no'],
            'previewRoute' => 'print.delivery',
            'backRoute' => 'deliveries.show',
            'backId' => $id,
        ]);
    }

    /**
     * Render PDF atau tampilkan pratinjau (toolbar + iframe PDF).
     *
     * @param array{
     *   view:string,data:array<string,mixed>,title:string,documentTitle:string,
     *   filename:string,previewRoute:string,backRoute:string,backId:int
     * } $doc
     */
    private function serveDocument(Request $request, array $doc): void
    {
        PrintDocument::serve($request, [
            'view' => $doc['view'],
            'data' => $doc['data'],
            'documentTitle' => $doc['documentTitle'],
            'filename' => $doc['filename'],
            'previewRoute' => $doc['previewRoute'],
            'params' => ['id' => (int) $doc['backId']],
            'backUrl' => url($doc['backRoute'], ['id' => $doc['backId']]),
        ]);
    }
}
