-- ---------------------------------------------------------------------
-- Migrasi: diskon per item, retur (supplier & pembeli), sales person,
-- dan komisi sales.
--
-- Aman dijalankan berulang: installer mengabaikan error "duplicate column",
-- "duplicate key name", dan "duplicate foreign key" (lihat install.php).
-- ---------------------------------------------------------------------

-- Diskon per item pada invoice
ALTER TABLE `sale_items` ADD COLUMN `discount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Diskon baris (Rp)' AFTER `unit_price`;
ALTER TABLE `sales` ADD COLUMN `item_discount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Total diskon per item' AFTER `subtotal`;

-- Retur
ALTER TABLE `purchases` ADD COLUMN `return_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Akumulasi nilai retur ke supplier' AFTER `total_amount`;
ALTER TABLE `sales` ADD COLUMN `return_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Akumulasi nilai retur dari pembeli' AFTER `total_amount`;

-- Sales person & snapshot komisi
ALTER TABLE `buyers` ADD COLUMN `sales_person_id` BIGINT UNSIGNED DEFAULT NULL COMMENT 'Sales penanggung jawab pelanggan' AFTER `credit_limit`;
ALTER TABLE `sales` ADD COLUMN `sales_person_id` BIGINT UNSIGNED DEFAULT NULL AFTER `price_type`;
ALTER TABLE `sales` ADD COLUMN `commission_mode` ENUM('cash','accrual','on_paid','per_invoice') DEFAULT NULL AFTER `sales_person_id`;
ALTER TABLE `sales` ADD COLUMN `commission_rate` DECIMAL(5,2) DEFAULT NULL AFTER `commission_mode`;
ALTER TABLE `sales` ADD COLUMN `commission_base` ENUM('net','gross') NOT NULL DEFAULT 'net' AFTER `commission_rate`;
ALTER TABLE `sales` ADD COLUMN `commission_source` ENUM('master','invoice','migration') DEFAULT NULL AFTER `commission_base`;

ALTER TABLE `buyers` ADD KEY `idx_buyers_sales_person` (`sales_person_id`);
ALTER TABLE `sales` ADD KEY `idx_sales_sales_person` (`sales_person_id`);

ALTER TABLE `buyers` ADD CONSTRAINT `fk_buyers_sales_person` FOREIGN KEY (`sales_person_id`) REFERENCES `sales_persons` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `sales` ADD CONSTRAINT `fk_sales_sales_person` FOREIGN KEY (`sales_person_id`) REFERENCES `sales_persons` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- Jenis referensi mutasi stok untuk retur
ALTER TABLE `stock_movements` MODIFY `reference_type` ENUM('goods_receipt','delivery_order','adjustment','opening','sale','purchase_return','sale_return') NOT NULL DEFAULT 'adjustment';

-- Invoice lama: tandai sebagai data migrasi agar rekap komisi konsisten.
UPDATE `sales`
   SET `commission_mode` = 'cash',
       `commission_rate` = 2.00,
       `commission_base` = 'net',
       `commission_source` = 'migration'
 WHERE `commission_mode` IS NULL;

-- Pengaturan komisi default
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('commission_enabled', '1'),
  ('commission_mode', 'cash'),
  ('commission_rate_default', '2.00'),
  ('commission_base', 'net'),
  ('commission_round_to', '0'),
  ('commission_allow_invoice_override', '1'),
  ('commission_min_payout', '0')
ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;
