<?php
/**
 * Daftar route aplikasi.
 *
 * Format:
 *   'route-key' => [
 *       'methods' => ['GET', 'POST'],   // default: ['GET']
 *       'handler' => [Controller::class, 'method'],
 *       'auth'    => true,              // default: true (wajib login)
 *       'perm'    => 'permission.key',  // opsional
 *       'post_only_token' => true,      // default: true untuk POST (CSRF)
 *   ]
 *
 * URL dibentuk via helper url('route-key') => index.php?r=route-key (atau path cantik).
 */

use App\Controllers\AuthController;
use App\Controllers\BuyerController;
use App\Controllers\CashController;
use App\Controllers\CategoryController;
use App\Controllers\CommissionController;
use App\Controllers\DeliveryController;
use App\Controllers\PaymentController;
use App\Controllers\PrintController;
use App\Controllers\PurchaseReturnController;
use App\Controllers\SaleReturnController;
use App\Controllers\SalesPersonController;
use App\Controllers\PurchaseController;
use App\Controllers\ReportController;
use App\Controllers\ReceiptController;
use App\Controllers\SaleController;
use App\Controllers\StockAdjustmentController;
use App\Controllers\StockMovementController;
use App\Controllers\DashboardController;
use App\Controllers\ProductController;
use App\Controllers\SettingsController;
use App\Controllers\SupplierController;
use App\Controllers\UnitController;
use App\Controllers\UserController;

return [
    // Autentikasi
    'login'  => ['methods' => ['GET', 'POST'], 'handler' => [AuthController::class, 'login'], 'auth' => false],
    'logout' => ['methods' => ['POST'], 'handler' => [AuthController::class, 'logout']],

    // Ringkasan
    'dashboard' => ['methods' => ['GET'], 'handler' => [DashboardController::class, 'index'], 'perm' => 'dashboard.view'],

    // ------------------------------------------------------------------
    // Master Data (Batch 2)
    // ------------------------------------------------------------------
    'products' => ['methods' => ['GET'], 'handler' => [ProductController::class, 'index'], 'perm' => 'products.view'],
    'products.store' => ['methods' => ['POST'], 'handler' => [ProductController::class, 'store'], 'perm' => 'products.manage'],
    'products.update' => ['methods' => ['POST'], 'handler' => [ProductController::class, 'update'], 'perm' => 'products.manage'],
    'products.delete' => ['methods' => ['POST'], 'handler' => [ProductController::class, 'delete'], 'perm' => 'products.manage'],

    'categories' => ['methods' => ['GET'], 'handler' => [CategoryController::class, 'index'], 'perm' => 'master.manage'],
    'categories.store' => ['methods' => ['POST'], 'handler' => [CategoryController::class, 'store'], 'perm' => 'master.manage'],
    'categories.update' => ['methods' => ['POST'], 'handler' => [CategoryController::class, 'update'], 'perm' => 'master.manage'],
    'categories.delete' => ['methods' => ['POST'], 'handler' => [CategoryController::class, 'delete'], 'perm' => 'master.manage'],

    'units' => ['methods' => ['GET'], 'handler' => [UnitController::class, 'index'], 'perm' => 'master.manage'],
    'units.store' => ['methods' => ['POST'], 'handler' => [UnitController::class, 'store'], 'perm' => 'master.manage'],
    'units.update' => ['methods' => ['POST'], 'handler' => [UnitController::class, 'update'], 'perm' => 'master.manage'],
    'units.delete' => ['methods' => ['POST'], 'handler' => [UnitController::class, 'delete'], 'perm' => 'master.manage'],

    'suppliers' => ['methods' => ['GET'], 'handler' => [SupplierController::class, 'index'], 'perm' => 'master.manage'],
    'suppliers.store' => ['methods' => ['POST'], 'handler' => [SupplierController::class, 'store'], 'perm' => 'master.manage'],
    'suppliers.update' => ['methods' => ['POST'], 'handler' => [SupplierController::class, 'update'], 'perm' => 'master.manage'],
    'suppliers.delete' => ['methods' => ['POST'], 'handler' => [SupplierController::class, 'delete'], 'perm' => 'master.manage'],

    'buyers' => ['methods' => ['GET'], 'handler' => [BuyerController::class, 'index'], 'perm' => 'buyers.view'],
    'buyers.store' => ['methods' => ['POST'], 'handler' => [BuyerController::class, 'store'], 'perm' => 'buyers.manage'],
    'buyers.update' => ['methods' => ['POST'], 'handler' => [BuyerController::class, 'update'], 'perm' => 'buyers.manage'],
    'buyers.delete' => ['methods' => ['POST'], 'handler' => [BuyerController::class, 'delete'], 'perm' => 'buyers.manage'],

    'users' => ['methods' => ['GET'], 'handler' => [UserController::class, 'index'], 'perm' => 'users.manage'],
    'users.store' => ['methods' => ['POST'], 'handler' => [UserController::class, 'store'], 'perm' => 'users.manage'],
    'users.update' => ['methods' => ['POST'], 'handler' => [UserController::class, 'update'], 'perm' => 'users.manage'],
    'users.reset-password' => ['methods' => ['POST'], 'handler' => [UserController::class, 'resetPassword'], 'perm' => 'users.manage'],
    'users.delete' => ['methods' => ['POST'], 'handler' => [UserController::class, 'delete'], 'perm' => 'users.manage'],

    'settings' => ['methods' => ['GET'], 'handler' => [SettingsController::class, 'index'], 'perm' => 'settings.manage'],
    'settings.update' => ['methods' => ['POST'], 'handler' => [SettingsController::class, 'update'], 'perm' => 'settings.manage'],
    'settings.company' => ['methods' => ['POST'], 'handler' => [SettingsController::class, 'updateCompany'], 'perm' => 'settings.manage'],
    'settings.commission' => ['methods' => ['POST'], 'handler' => [SettingsController::class, 'updateCommission'], 'perm' => 'settings.manage'],

    // ------------------------------------------------------------------
    // Pembelian, Penerimaan Barang, Hutang & Pembayaran (Batch 3)
    // ------------------------------------------------------------------
    'purchases' => ['methods' => ['GET'], 'handler' => [PurchaseController::class, 'index'], 'perm' => 'purchases.view'],
    'purchases.store' => ['methods' => ['POST'], 'handler' => [PurchaseController::class, 'store'], 'perm' => 'purchases.manage'],
    'purchases.show' => ['methods' => ['GET'], 'handler' => [PurchaseController::class, 'show'], 'perm' => 'purchases.view'],
    'purchases.update' => ['methods' => ['POST'], 'handler' => [PurchaseController::class, 'update'], 'perm' => 'purchases.manage'],
    'purchases.delete' => ['methods' => ['POST'], 'handler' => [PurchaseController::class, 'delete'], 'perm' => 'purchases.manage'],

    'receipts' => ['methods' => ['GET'], 'handler' => [ReceiptController::class, 'index'], 'perm' => 'receipts.view'],
    'receipts.create' => ['methods' => ['GET'], 'handler' => [ReceiptController::class, 'create'], 'perm' => 'receipts.manage'],
    'receipts.store' => ['methods' => ['POST'], 'handler' => [ReceiptController::class, 'store'], 'perm' => 'receipts.manage'],
    'receipts.show' => ['methods' => ['GET'], 'handler' => [ReceiptController::class, 'show'], 'perm' => 'receipts.view'],

    'payments' => ['methods' => ['GET'], 'handler' => [PaymentController::class, 'index'], 'perm' => 'payments.view'],
    'payments.store' => ['methods' => ['POST'], 'handler' => [PaymentController::class, 'store'], 'perm' => 'payments.manage'],

    // ------------------------------------------------------------------
    // Penjualan, Surat Jalan, Piutang & Pembayaran (Batch 4)
    // ------------------------------------------------------------------
    'sales' => ['methods' => ['GET'], 'handler' => [SaleController::class, 'index'], 'perm' => 'sales.view'],
    'sales.store' => ['methods' => ['POST'], 'handler' => [SaleController::class, 'store'], 'perm' => 'sales.manage'],
    'sales.show' => ['methods' => ['GET'], 'handler' => [SaleController::class, 'show'], 'perm' => 'sales.view'],
    'sales.update' => ['methods' => ['POST'], 'handler' => [SaleController::class, 'update'], 'perm' => 'sales.manage'],
    'sales.delete' => ['methods' => ['POST'], 'handler' => [SaleController::class, 'delete'], 'perm' => 'sales.manage'],

    'deliveries' => ['methods' => ['GET'], 'handler' => [DeliveryController::class, 'index'], 'perm' => 'deliveries.view'],
    'deliveries.create' => ['methods' => ['GET'], 'handler' => [DeliveryController::class, 'create'], 'perm' => 'deliveries.manage'],
    'deliveries.store' => ['methods' => ['POST'], 'handler' => [DeliveryController::class, 'store'], 'perm' => 'deliveries.manage'],
    'deliveries.show' => ['methods' => ['GET'], 'handler' => [DeliveryController::class, 'show'], 'perm' => 'deliveries.view'],

    // ------------------------------------------------------------------
    // Mutasi & Kartu Stok, Stock Opname, Arus Kas (Batch 5)
    // ------------------------------------------------------------------
    'stock-movements' => ['methods' => ['GET'], 'handler' => [StockMovementController::class, 'index'], 'perm' => 'stock.view'],
    'stock-movements.card' => ['methods' => ['GET'], 'handler' => [StockMovementController::class, 'card'], 'perm' => 'stock.view'],

    'stock-adjustments' => ['methods' => ['GET'], 'handler' => [StockAdjustmentController::class, 'index'], 'perm' => 'stock.adjust'],
    'stock-adjustments.store' => ['methods' => ['POST'], 'handler' => [StockAdjustmentController::class, 'store'], 'perm' => 'stock.adjust'],
    'stock-adjustments.show' => ['methods' => ['GET'], 'handler' => [StockAdjustmentController::class, 'show'], 'perm' => 'stock.adjust'],

    'cash' => ['methods' => ['GET'], 'handler' => [CashController::class, 'index'], 'perm' => 'cash.view'],
    'cash.store' => ['methods' => ['POST'], 'handler' => [CashController::class, 'store'], 'perm' => 'cash.manage'],
    'cash.delete' => ['methods' => ['POST'], 'handler' => [CashController::class, 'delete'], 'perm' => 'cash.manage'],

    // ------------------------------------------------------------------
    // Dokumen Cetak A4 & Laporan (Batch 6)
    // ------------------------------------------------------------------
    'print.invoice' => ['methods' => ['GET'], 'handler' => [PrintController::class, 'invoice'], 'perm' => 'sales.view'],
    'print.receipt' => ['methods' => ['GET'], 'handler' => [PrintController::class, 'receipt'], 'perm' => 'receipts.view'],
    'print.report' => ['methods' => ['GET'], 'handler' => [ReportController::class, 'printReport']],
    'print.stock-card' => ['methods' => ['GET'], 'handler' => [StockMovementController::class, 'printCard'], 'perm' => 'stock.view'],
    'print.stock-adjustment' => ['methods' => ['GET'], 'handler' => [StockAdjustmentController::class, 'printPdf'], 'perm' => 'stock.view'],
    'print.delivery' => ['methods' => ['GET'], 'handler' => [PrintController::class, 'delivery'], 'perm' => 'deliveries.view'],

    'reports' => ['methods' => ['GET'], 'handler' => [ReportController::class, 'index'], 'perm' => ['reports.view', 'reports.sales', 'reports.stock', 'reports.returns', 'commissions.view']],
    'reports.export' => ['methods' => ['GET'], 'handler' => [ReportController::class, 'export'], 'perm' => ['reports.view', 'reports.sales', 'reports.stock', 'reports.returns', 'commissions.view']],

    // ------------------------------------------------------------------
    // Retur, Sales Person, Komisi & Diskon (Batch 7)
    // ------------------------------------------------------------------
    'returns' => ['methods' => ['GET'], 'handler' => [SaleReturnController::class, 'index'], 'perm' => 'returns.view'],
    'sale-returns.create' => ['methods' => ['GET'], 'handler' => [SaleReturnController::class, 'create'], 'perm' => 'returns.manage'],
    'sale-returns.store' => ['methods' => ['POST'], 'handler' => [SaleReturnController::class, 'store'], 'perm' => 'returns.manage'],
    'sale-returns.show' => ['methods' => ['GET'], 'handler' => [SaleReturnController::class, 'show'], 'perm' => 'returns.view'],
    'sale-returns.post' => ['methods' => ['POST'], 'handler' => [SaleReturnController::class, 'post'], 'perm' => 'returns.post'],
    'sale-returns.void' => ['methods' => ['POST'], 'handler' => [SaleReturnController::class, 'void'], 'perm' => 'returns.post'],
    'sale-returns.settle' => ['methods' => ['POST'], 'handler' => [SaleReturnController::class, 'settle'], 'perm' => 'returns.post'],
    'sale-returns.delete' => ['methods' => ['POST'], 'handler' => [SaleReturnController::class, 'delete'], 'perm' => 'returns.manage'],

    'purchase-returns' => ['methods' => ['GET'], 'handler' => [PurchaseReturnController::class, 'index'], 'perm' => 'returns.view'],
    'purchase-returns.create' => ['methods' => ['GET'], 'handler' => [PurchaseReturnController::class, 'create'], 'perm' => 'returns.manage'],
    'purchase-returns.store' => ['methods' => ['POST'], 'handler' => [PurchaseReturnController::class, 'store'], 'perm' => 'returns.manage'],
    'purchase-returns.show' => ['methods' => ['GET'], 'handler' => [PurchaseReturnController::class, 'show'], 'perm' => 'returns.view'],
    'purchase-returns.post' => ['methods' => ['POST'], 'handler' => [PurchaseReturnController::class, 'post'], 'perm' => 'returns.post'],
    'purchase-returns.void' => ['methods' => ['POST'], 'handler' => [PurchaseReturnController::class, 'void'], 'perm' => 'returns.post'],
    'purchase-returns.settle' => ['methods' => ['POST'], 'handler' => [PurchaseReturnController::class, 'settle'], 'perm' => 'returns.post'],
    'purchase-returns.delete' => ['methods' => ['POST'], 'handler' => [PurchaseReturnController::class, 'delete'], 'perm' => 'returns.manage'],

    'commissions' => ['methods' => ['GET'], 'handler' => [CommissionController::class, 'index'], 'perm' => 'commissions.view'],
    'commissions.create' => ['methods' => ['GET'], 'handler' => [CommissionController::class, 'create'], 'perm' => 'commissions.manage'],
    'commissions.store' => ['methods' => ['POST'], 'handler' => [CommissionController::class, 'store'], 'perm' => 'commissions.manage'],
    'commissions.show' => ['methods' => ['GET'], 'handler' => [CommissionController::class, 'show'], 'perm' => 'commissions.view'],
    'commissions.delete' => ['methods' => ['POST'], 'handler' => [CommissionController::class, 'delete'], 'perm' => 'commissions.manage'],
    'print.commission' => ['methods' => ['GET'], 'handler' => [CommissionController::class, 'printPayout'], 'perm' => 'commissions.view'],

    'sales-persons' => ['methods' => ['GET'], 'handler' => [SalesPersonController::class, 'index'], 'perm' => 'salespersons.view'],
    'sales-persons.store' => ['methods' => ['POST'], 'handler' => [SalesPersonController::class, 'store'], 'perm' => 'salespersons.manage'],
    'sales-persons.update' => ['methods' => ['POST'], 'handler' => [SalesPersonController::class, 'update'], 'perm' => 'salespersons.manage'],
    'sales-persons.delete' => ['methods' => ['POST'], 'handler' => [SalesPersonController::class, 'delete'], 'perm' => 'salespersons.manage'],

    'print.sale-return' => ['methods' => ['GET'], 'handler' => [PrintController::class, 'saleReturn'], 'perm' => 'returns.view'],
    'print.purchase-return' => ['methods' => ['GET'], 'handler' => [PrintController::class, 'purchaseReturn'], 'perm' => 'returns.view'],

    // Halaman placeholder untuk modul yang belum diimplementasikan (dipakai sementara).
    'placeholder' => ['methods' => ['GET'], 'handler' => [DashboardController::class, 'placeholder']],
];
