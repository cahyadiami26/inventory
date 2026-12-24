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

/**
 * Dokumen cetak siap-print A4 (Batch 6):
 *   - Invoice Penjualan
 *   - Bukti Penerimaan Barang (GRN)
 *   - Surat Jalan (tanpa harga jual)
 *
 * Memakai layout khusus `layouts/print` (tanpa sidebar/header aplikasi) sehingga
 * seluruh halaman A4 hanya berisi dokumen + tombol Cetak/Kembali yang tidak ikut tercetak.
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

        View::render('print/invoice', [
            'title' => 'Cetak Invoice ' . $sale['invoice_no'],
            'sale' => $sale,
            'items' => Sale::items($id),
            'payments' => Payment::forReference(PaymentService::TYPE_SALE, $id),
            'backRoute' => 'sales.show',
            'backId' => $id,
        ], 'layouts/print');
    }

    /** Cetak Bukti Penerimaan Barang (GRN). */
    public function grn(Request $request): void
    {
        $id = $request->int('id');
        $receipt = GoodsReceipt::find($id);
        if ($receipt === null) {
            $this->flash('error', 'Bukti penerimaan barang tidak ditemukan.');
            $this->redirectRoute('receipts');
        }

        View::render('print/grn', [
            'title' => 'Cetak GRN ' . $receipt['receipt_no'],
            'receipt' => $receipt,
            'items' => GoodsReceipt::items($id),
            'backRoute' => 'receipts.show',
            'backId' => $id,
        ], 'layouts/print');
    }

    /** Cetak Nota Retur dari Pembeli (RTP). */
    public function saleReturn(Request $request): void
    {
        $id = $request->int('id');
        $return = SaleReturn::find($id);
        if ($return === null) {
            $this->flash('error', 'Nota retur tidak ditemukan.');
            $this->redirectRoute('returns');
        }

        View::render('print/sale-return', [
            'title' => 'Cetak Retur ' . $return['return_no'],
            'return' => $return,
            'items' => SaleReturn::items($id),
            'backRoute' => 'sale-returns.show',
            'backId' => $id,
        ], 'layouts/print');
    }

    /** Cetak Nota Retur ke Supplier (RTS). */
    public function purchaseReturn(Request $request): void
    {
        $id = $request->int('id');
        $return = PurchaseReturn::find($id);
        if ($return === null) {
            $this->flash('error', 'Nota retur tidak ditemukan.');
            $this->redirectRoute('purchase-returns');
        }

        View::render('print/purchase-return', [
            'title' => 'Cetak Retur ' . $return['return_no'],
            'return' => $return,
            'items' => PurchaseReturn::items($id),
            'backRoute' => 'purchase-returns.show',
            'backId' => $id,
        ], 'layouts/print');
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

        View::render('print/delivery', [
            'title' => 'Cetak Surat Jalan ' . $delivery['do_no'],
            'delivery' => $delivery,
            'items' => DeliveryOrder::items($id),
            'deliveryStatus' => $delivery['delivery_status'],
            'backRoute' => 'deliveries.show',
            'backId' => $id,
        ], 'layouts/print');
    }
}
