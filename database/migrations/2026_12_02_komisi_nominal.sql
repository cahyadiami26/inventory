-- ---------------------------------------------------------------------
-- Migrasi: mode komisi "nominal per invoice" (bukan persentase).
--
-- Aman dijalankan berulang: installer mengabaikan error "duplicate column",
-- "duplicate key name", dan "duplicate foreign key" (lihat install.php).
-- ---------------------------------------------------------------------

-- Tambah pilihan mode pada snapshot invoice.
ALTER TABLE `sales` MODIFY `commission_mode` ENUM('cash','accrual','on_paid','per_invoice','per_invoice_fixed') DEFAULT NULL COMMENT 'Snapshot mode saat invoice dibuat';

-- Snapshot nominal komisi tetap (Rp) per invoice.
ALTER TABLE `sales` ADD COLUMN `commission_fixed` DECIMAL(15,2) DEFAULT NULL COMMENT 'Snapshot nominal komisi per invoice (Rp)' AFTER `commission_rate`;

-- Nominal default global untuk mode nominal.
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('commission_fixed_default', '0')
ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;
