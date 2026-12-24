<?php
/**
 * Matriks hak akses (RBAC).
 * Role mengikuti dokumen rancangan: admin, owner, gudang, sales.
 */

return [
    'roles' => [
        'admin'  => 'Administrator',
        'owner'  => 'Owner',
        'gudang' => 'Staf Gudang',
        'sales'  => 'Kasir / Sales',
    ],

    // '*' berarti seluruh permission.
    'role_permissions' => [
        'admin' => ['*'],
        'owner' => ['*'],
        'gudang' => [
            'dashboard.view',
            'products.view',
            'purchases.view',
            'payments.view',
            'receipts.view', 'receipts.manage',
            'deliveries.view', 'deliveries.manage',
            'stock.view', 'stock.adjust',
            'returns.view', 'returns.manage', 'returns.post',
            'salespersons.view',
            'reports.stock', 'reports.returns',
        ],
        'sales' => [
            'dashboard.view',
            'products.view',
            'buyers.view', 'buyers.manage',
            'sales.view', 'sales.manage',
            'deliveries.view',
            'payments.view', 'payments.manage',
            'cash.view',
            'returns.view', 'returns.manage',
            'salespersons.view',
            'commissions.view',
            'reports.sales', 'reports.returns',
        ],
    ],

    // Label permission (untuk ditampilkan di halaman manajemen user, bila diperlukan).
    'labels' => [
        'dashboard.view'     => 'Lihat dashboard',
        'users.manage'       => 'Kelola pengguna',
        'settings.manage'    => 'Kelola pengaturan',
        'master.manage'      => 'Kelola data master',
        'products.view'      => 'Lihat barang',
        'products.manage'    => 'Kelola barang',
        'purchases.view'     => 'Lihat pembelian',
        'purchases.manage'   => 'Kelola pembelian',
        'receipts.view'      => 'Lihat penerimaan barang (GRN)',
        'receipts.manage'    => 'Proses penerimaan barang (GRN)',
        'sales.view'         => 'Lihat penjualan',
        'sales.manage'       => 'Kelola penjualan',
        'deliveries.view'    => 'Lihat surat jalan',
        'deliveries.manage'  => 'Proses surat jalan',
        'payments.view'      => 'Lihat pembayaran',
        'payments.manage'    => 'Catat pembayaran',
        'cash.view'          => 'Lihat kas',
        'cash.manage'        => 'Kelola kas',
        'stock.view'         => 'Lihat mutasi stok',
        'stock.adjust'       => 'Stock opname / koreksi stok',
        'reports.view'       => 'Lihat semua laporan',
        'reports.stock'      => 'Laporan stok',
        'reports.sales'      => 'Laporan penjualan',
        'reports.returns'    => 'Laporan retur',
        'returns.view'       => 'Lihat retur',
        'returns.manage'     => 'Buat / ubah draft retur',
        'returns.post'       => 'Posting / batalkan / selesaikan retur',
        'salespersons.view'  => 'Lihat sales person & komisi',
        'salespersons.manage'=> 'Kelola master sales person',
        'commissions.view'   => 'Lihat rekap komisi sales',
        'commissions.manage' => 'Kelola pengaturan & payout komisi',
        'cost.view'          => 'Lihat harga beli & laba',
    ],
];
