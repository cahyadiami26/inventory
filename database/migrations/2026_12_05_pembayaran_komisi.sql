-- ---------------------------------------------------------------------
-- Migrasi: pencatatan pembayaran komisi sales per invoice.
--
-- Satu pembayaran (commission_payouts) dapat mencakup beberapa invoice;
-- rinciannya disimpan di commission_payout_items beserta snapshot komisi
-- saat dibayarkan dan sisa setelah pembayaran. Aman dijalankan berulang.
-- ---------------------------------------------------------------------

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
