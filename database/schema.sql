-- =====================================================================
-- StokFlow — Skema Database Inventory Retail & Grosir
-- Target: MySQL 5.7+ / MariaDB 10.4+  (InnoDB, utf8mb4)
-- Dibuat mengacu pada dokumen rancangan sistem (ERD & business flow).
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. DATA MASTER & AUTENTIKASI
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','owner','gudang','sales') NOT NULL DEFAULT 'sales',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `suppliers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_suppliers_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sales_persons` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `user_id` BIGINT UNSIGNED DEFAULT NULL COMMENT 'Opsional: akun login milik sales',
  `default_rate` DECIMAL(5,2) NOT NULL DEFAULT 2.00 COMMENT 'Persentase komisi default (%)',
  `joined_at` DATE DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sales_persons_code` (`code`),
  KEY `idx_sales_persons_user` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `buyers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `type` ENUM('retail','grosir') NOT NULL DEFAULT 'retail',
  `phone` VARCHAR(30) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `credit_limit` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `sales_person_id` BIGINT UNSIGNED DEFAULT NULL COMMENT 'Sales penanggung jawab pelanggan',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_buyers_code` (`code`),
  KEY `idx_buyers_sales_person` (`sales_person_id`)
  -- FK sales_person ditambahkan oleh migrasi (nama unik) agar CREATE TABLE tidak
  -- bentrok dengan nama constraint yatim dari percobaan instalasi sebelumnya.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `units` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  `symbol` VARCHAR(20) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_units_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sku` VARCHAR(50) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `category_id` BIGINT UNSIGNED DEFAULT NULL,
  `unit_id` BIGINT UNSIGNED DEFAULT NULL,
  `buy_price_last` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `sell_price_retail` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `sell_price_wholesale` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `current_stock` INT NOT NULL DEFAULT 0,
  `min_stock` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_sku` (`sku`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_unit` (`unit_id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. TRANSAKSI PEMBELIAN & PENERIMAAN
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `purchases` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_no` VARCHAR(40) NOT NULL,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `purchase_date` DATE NOT NULL,
  `due_date` DATE DEFAULT NULL,
  `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `discount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `return_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Akumulasi nilai retur ke supplier',
  `paid_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `payment_status` ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  `receipt_status` ENUM('pending','partial','received') NOT NULL DEFAULT 'pending',
  `notes` TEXT DEFAULT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_purchases_no` (`purchase_no`),
  KEY `idx_purchases_supplier` (`supplier_id`),
  KEY `idx_purchases_date` (`purchase_date`),
  KEY `idx_purchases_payment_status` (`payment_status`),
  KEY `idx_purchases_receipt_status` (`receipt_status`),
  FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `qty_ordered` INT NOT NULL DEFAULT 0,
  `qty_received` INT NOT NULL DEFAULT 0,
  `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_purchase_items_purchase` (`purchase_id`),
  KEY `idx_purchase_items_product` (`product_id`),
  FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `goods_receipts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `receipt_no` VARCHAR(40) NOT NULL,
  `purchase_id` BIGINT UNSIGNED NOT NULL,
  `receipt_date` DATE NOT NULL,
  `received_by` BIGINT UNSIGNED DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_goods_receipts_no` (`receipt_no`),
  KEY `idx_goods_receipts_purchase` (`purchase_id`),
  FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `goods_receipt_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `receipt_id` BIGINT UNSIGNED NOT NULL,
  `purchase_item_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `qty_received` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_penerimaan_items_receipt` (`receipt_id`),
  KEY `idx_penerimaan_items_purchase_item` (`purchase_item_id`),
  FOREIGN KEY (`receipt_id`) REFERENCES `goods_receipts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`purchase_item_id`) REFERENCES `purchase_items` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. TRANSAKSI PENJUALAN & PENGIRIMAN
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `sales` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_no` VARCHAR(40) NOT NULL,
  `buyer_id` BIGINT UNSIGNED NOT NULL,
  `sale_date` DATE NOT NULL,
  `due_date` DATE DEFAULT NULL,
  `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Jumlah qty x harga sebelum diskon',
  `item_discount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Total diskon per item',
  `discount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Diskon global per invoice',
  `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `return_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Akumulasi nilai retur dari pembeli',
  `paid_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `payment_status` ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  `delivery_status` ENUM('pending','partial','delivered') NOT NULL DEFAULT 'pending',
  `price_type` ENUM('retail','grosir') NOT NULL DEFAULT 'retail',
  `sales_person_id` BIGINT UNSIGNED DEFAULT NULL,
  `commission_mode` ENUM('cash','accrual','on_paid','per_invoice','per_invoice_fixed') DEFAULT NULL COMMENT 'Snapshot mode saat invoice dibuat',
  `commission_rate` DECIMAL(5,2) DEFAULT NULL COMMENT 'Snapshot persentase komisi (%)',
  `commission_fixed` DECIMAL(15,2) DEFAULT NULL COMMENT 'Snapshot nominal komisi per invoice (Rp)',
  `commission_base` ENUM('net','gross') NOT NULL DEFAULT 'net',
  `commission_source` ENUM('master','invoice','migration') DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sales_invoice_no` (`invoice_no`),
  KEY `idx_sales_buyer` (`buyer_id`),
  KEY `idx_sales_date` (`sale_date`),
  KEY `idx_sales_payment_status` (`payment_status`),
  KEY `idx_sales_delivery_status` (`delivery_status`),
  KEY `idx_sales_sales_person` (`sales_person_id`),
  FOREIGN KEY (`buyer_id`) REFERENCES `buyers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  -- FK sales_person ditambahkan oleh migrasi (lihat buyers).
  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `qty` INT NOT NULL DEFAULT 0,
  `qty_delivered` INT NOT NULL DEFAULT 0,
  `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `unit_discount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Diskon per satuan (Rp)',
  `discount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Total diskon baris = diskon per satuan x qty',
  `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT '(harga satuan - diskon per satuan) x qty',
  PRIMARY KEY (`id`),
  KEY `idx_sale_items_sale` (`sale_id`),
  KEY `idx_sale_items_product` (`product_id`),
  FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `delivery_orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `do_no` VARCHAR(40) NOT NULL,
  `sale_id` BIGINT UNSIGNED NOT NULL,
  `delivery_date` DATE NOT NULL,
  `driver_name` VARCHAR(100) DEFAULT NULL,
  `vehicle_no` VARCHAR(30) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_delivery_orders_no` (`do_no`),
  KEY `idx_delivery_orders_sale` (`sale_id`),
  FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `delivery_order_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `delivery_order_id` BIGINT UNSIGNED NOT NULL,
  `sale_item_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `qty_delivered` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_do_items_do` (`delivery_order_id`),
  KEY `idx_do_items_sale_item` (`sale_item_id`),
  FOREIGN KEY (`delivery_order_id`) REFERENCES `delivery_orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `commission_payouts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payout_no` VARCHAR(40) NOT NULL,
  `sales_person_id` BIGINT UNSIGNED NOT NULL,
  `payout_date` DATE NOT NULL,
  `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `notes` TEXT DEFAULT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_commission_payouts_no` (`payout_no`),
  KEY `idx_commission_payouts_sp` (`sales_person_id`, `payout_date`),
  FOREIGN KEY (`sales_person_id`) REFERENCES `sales_persons` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `commission_payout_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payout_id` BIGINT UNSIGNED NOT NULL,
  `sale_id` BIGINT UNSIGNED NOT NULL,
  `commission_earned` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Komisi invoice saat dibayarkan',
  `paid_before` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Komisi yang sudah dibayar sebelum transaksi ini',
  `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Komisi yang dibayarkan pada transaksi ini',
  `remaining_after` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Sisa komisi invoice setelah pembayaran ini',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_commission_items_payout` (`payout_id`),
  KEY `idx_commission_items_sale` (`sale_id`),
  FOREIGN KEY (`payout_id`) REFERENCES `commission_payouts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- 4. KEUANGAN & PERGERAKAN STOK
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_no` VARCHAR(40) NOT NULL,
  `reference_type` ENUM('purchase','sale') NOT NULL,
  `reference_id` BIGINT UNSIGNED NOT NULL,
  `payment_date` DATE NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `method` ENUM('cash','transfer','qris') NOT NULL DEFAULT 'cash',
  `type` ENUM('full','dp','installment') NOT NULL DEFAULT 'full',
  `notes` TEXT DEFAULT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payments_no` (`payment_no`),
  KEY `idx_payments_reference` (`reference_type`, `reference_id`),
  KEY `idx_payments_date` (`payment_date`),
  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cash_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `trx_date` DATE NOT NULL,
  `type` ENUM('in','out') NOT NULL,
  `category` VARCHAR(60) NOT NULL DEFAULT 'operasional',
  `reference_type` VARCHAR(30) DEFAULT NULL,
  `reference_id` BIGINT UNSIGNED DEFAULT NULL,
  `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cash_date` (`trx_date`),
  KEY `idx_cash_reference` (`reference_type`, `reference_id`),
  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_adjustments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `adjustment_no` VARCHAR(40) NOT NULL,
  `adjustment_date` DATE NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `type` ENUM('in','out') NOT NULL,
  `qty` INT NOT NULL DEFAULT 0,
  `reason` VARCHAR(255) DEFAULT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stock_adjustments_no` (`adjustment_no`),
  KEY `idx_stock_adjustments_product` (`product_id`),
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `movement_date` DATETIME NOT NULL,
  `type` ENUM('in','out','adjustment') NOT NULL,
  `qty` INT NOT NULL DEFAULT 0,
  `stock_before` INT NOT NULL DEFAULT 0,
  `stock_after` INT NOT NULL DEFAULT 0,
  `reference_type` ENUM('goods_receipt','delivery_order','adjustment','opening','sale','purchase_return','sale_return') NOT NULL DEFAULT 'adjustment',
  `reference_id` BIGINT UNSIGNED DEFAULT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_stock_movements_product_date` (`product_id`, `movement_date`),
  KEY `idx_stock_movements_reference` (`reference_type`, `reference_id`),
  KEY `idx_stock_movements_date` (`movement_date`),
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4b. RETUR PEMBELIAN (ke supplier) & RETUR PENJUALAN (dari pembeli)
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `purchase_returns` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `return_no` VARCHAR(40) NOT NULL,
  `purchase_id` BIGINT UNSIGNED NOT NULL,
  `return_date` DATE NOT NULL,
  `reason` ENUM('damaged','wrong_item','expired','quality','other') NOT NULL DEFAULT 'other',
  `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('draft','posted','void') NOT NULL DEFAULT 'draft',
  `settlement` ENUM('none','cash_refund','supplier_credit') NOT NULL DEFAULT 'none',
  `settled_at` DATETIME DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `void_reason` VARCHAR(255) DEFAULT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `posted_by` BIGINT UNSIGNED DEFAULT NULL,
  `posted_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_purchase_returns_no` (`return_no`),
  KEY `idx_purchase_returns_purchase` (`purchase_id`),
  KEY `idx_purchase_returns_date` (`return_date`),
  KEY `idx_purchase_returns_status` (`status`),
  FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_return_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `return_id` BIGINT UNSIGNED NOT NULL,
  `purchase_item_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `qty` INT NOT NULL DEFAULT 0,
  `qty_received` INT NOT NULL DEFAULT 0 COMMENT 'Snapshot qty diterima saat retur',
  `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `discount_share` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `condition` ENUM('good','damaged') NOT NULL DEFAULT 'good',
  PRIMARY KEY (`id`),
  KEY `idx_purchase_return_items_return` (`return_id`),
  KEY `idx_purchase_return_items_item` (`purchase_item_id`),
  FOREIGN KEY (`return_id`) REFERENCES `purchase_returns` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`purchase_item_id`) REFERENCES `purchase_items` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_returns` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `return_no` VARCHAR(40) NOT NULL,
  `sale_id` BIGINT UNSIGNED NOT NULL,
  `return_date` DATE NOT NULL,
  `reason` ENUM('damaged','wrong_item','expired','quality','over_delivery','other') NOT NULL DEFAULT 'other',
  `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `stock_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Nilai barang kondisi baik yang masuk stok',
  `status` ENUM('draft','posted','void') NOT NULL DEFAULT 'draft',
  `settlement` ENUM('none','cash_refund','buyer_credit') NOT NULL DEFAULT 'none',
  `settled_at` DATETIME DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `void_reason` VARCHAR(255) DEFAULT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `posted_by` BIGINT UNSIGNED DEFAULT NULL,
  `posted_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sale_returns_no` (`return_no`),
  KEY `idx_sale_returns_sale` (`sale_id`),
  KEY `idx_sale_returns_date` (`return_date`),
  KEY `idx_sale_returns_status` (`status`),
  FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_return_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `return_id` BIGINT UNSIGNED NOT NULL,
  `sale_item_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `qty` INT NOT NULL DEFAULT 0,
  `qty_delivered` INT NOT NULL DEFAULT 0 COMMENT 'Snapshot qty terkirim saat retur',
  `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `discount_share` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `condition` ENUM('good','damaged') NOT NULL DEFAULT 'good',
  PRIMARY KEY (`id`),
  KEY `idx_sale_return_items_return` (`return_id`),
  KEY `idx_sale_return_items_item` (`sale_item_id`),
  FOREIGN KEY (`return_id`) REFERENCES `sale_returns` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. PENOMORAN DOKUMEN & AUDIT
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `number_sequences` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prefix` VARCHAR(20) NOT NULL,
  `period` VARCHAR(10) NOT NULL COMMENT 'Format YYYYMM',
  `last_number` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sequence_prefix_period` (`prefix`, `period`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(60) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_logs_user` (`user_id`),
  KEY `idx_activity_logs_created` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
