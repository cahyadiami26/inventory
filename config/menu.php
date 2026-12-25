<?php
/**
 * Konfigurasi menu sidebar.
 * Setiap item: label, icon (Material Symbols), route, permission (opsional),
 * enabled (diaktifkan bertahap per batch), badge (nama key badge dinamis opsional).
 */

return [
    [
        'group' => 'Ringkasan',
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'dashboard', 'perm' => 'dashboard.view', 'enabled' => true],
        ],
    ],
    [
        'group' => 'Transaksi & Tagihan',
        'items' => [
            ['label' => 'Purchase Order', 'icon' => 'shopping_cart', 'route' => 'purchases', 'perm' => 'purchases.view', 'enabled' => true, 'badge' => 'po_open', 'badge_color' => 'primary'],
            ['label' => 'Penjualan & Invoice', 'icon' => 'receipt_long', 'route' => 'sales', 'perm' => 'sales.view', 'enabled' => true, 'badge' => 'sale_open', 'badge_color' => 'primary'],
            ['label' => 'Hutang & Piutang', 'icon' => 'account_balance_wallet', 'route' => 'payments', 'perm' => 'payments.view', 'enabled' => true, 'icon_color' => 'warning'],
            ['label' => 'Arus Kas', 'icon' => 'payments', 'route' => 'cash', 'perm' => 'cash.view', 'enabled' => true, 'icon_color' => 'secondary'],
            ['label' => 'Retur', 'icon' => 'assignment_return', 'route' => 'returns', 'perm' => 'returns.view', 'enabled' => true, 'icon_color' => 'warning'],
            ['label' => 'Komisi Sales', 'icon' => 'price_check', 'route' => 'commissions', 'perm' => 'commissions.view', 'enabled' => true, 'icon_color' => 'secondary'],
        ],
    ],
    [
        'group' => 'Pergerakan Barang',
        'items' => [
            ['label' => 'Penerimaan Barang', 'icon' => 'inventory', 'route' => 'receipts', 'perm' => 'receipts.view', 'enabled' => true, 'icon_color' => 'secondary'],
            ['label' => 'Surat Jalan', 'icon' => 'local_shipping', 'route' => 'deliveries', 'perm' => 'deliveries.view', 'enabled' => true, 'icon_color' => 'secondary'],
            ['label' => 'Mutasi & Kartu Stok', 'icon' => 'swap_horiz', 'route' => 'stock-movements', 'perm' => 'stock.view', 'enabled' => true, 'icon_color' => 'variant'],
            ['label' => 'Stock Opname', 'icon' => 'fact_check', 'route' => 'stock-adjustments', 'perm' => 'stock.adjust', 'enabled' => true, 'icon_color' => 'variant'],
        ],
    ],
    [
        'group' => 'Laporan',
        'items' => [
            ['label' => 'Laporan', 'icon' => 'bar_chart', 'route' => 'reports', 'perm' => ['reports.view', 'reports.sales', 'reports.stock'], 'enabled' => true, 'icon_color' => 'variant'],
        ],
    ],
    [
        'group' => 'Master Data',
        'items' => [
            ['label' => 'Barang & Satuan', 'icon' => 'warehouse', 'route' => 'products', 'perm' => 'products.view', 'enabled' => true, 'icon_color' => 'variant'],
            ['label' => 'Supplier', 'icon' => 'storefront', 'route' => 'suppliers', 'perm' => 'master.manage', 'enabled' => true, 'icon_color' => 'variant'],
            ['label' => 'Buyer / Pelanggan', 'icon' => 'groups', 'route' => 'buyers', 'perm' => 'buyers.view', 'enabled' => true, 'icon_color' => 'variant'],
            ['label' => 'Sales Person', 'icon' => 'badge', 'route' => 'sales-persons', 'perm' => 'salespersons.view', 'enabled' => true, 'icon_color' => 'variant'],
            ['label' => 'Pengguna', 'icon' => 'manage_accounts', 'route' => 'users', 'perm' => 'users.manage', 'enabled' => true, 'icon_color' => 'variant'],
            ['label' => 'Pengaturan', 'icon' => 'settings', 'route' => 'settings', 'perm' => 'settings.manage', 'enabled' => true, 'icon_color' => 'variant'],
        ],
    ],
];
