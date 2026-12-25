-- ---------------------------------------------------------------------
-- Migrasi: diskon item invoice menjadi potongan PER SATUAN.
--
-- Semula `sale_items.discount` adalah total potongan satu baris dan
-- dikurangkan setelah qty x harga. Sekarang potongan diisi per satuan:
--   subtotal = (unit_price - unit_discount) x qty
--   discount = unit_discount x qty   (tetap disimpan sebagai total baris)
--
-- Data lama tidak diubah nilainya; `unit_discount` diisi turunan agar
-- tampilan & perhitungan retur tetap konsisten.
--
-- Aman dijalankan berulang: error "duplicate column" diabaikan installer.
-- ---------------------------------------------------------------------

ALTER TABLE `sale_items`
  ADD COLUMN `unit_discount` DECIMAL(15,2) NOT NULL DEFAULT 0.00
  COMMENT 'Diskon per satuan (Rp)' AFTER `unit_price`;

UPDATE `sale_items`
   SET `unit_discount` = ROUND(`discount` / `qty`, 2)
 WHERE `unit_discount` = 0
   AND `discount` > 0
   AND `qty` > 0;

ALTER TABLE `sale_items`
  MODIFY COLUMN `discount` DECIMAL(15,2) NOT NULL DEFAULT 0.00
  COMMENT 'Total diskon baris = diskon per satuan x qty';

ALTER TABLE `sale_items`
  MODIFY COLUMN `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00
  COMMENT '(harga satuan - diskon per satuan) x qty';
