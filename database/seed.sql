-- =====================================================================
-- StokFlow — Seed data awal (master & demo transaksi)
-- Password default semua user: "password" (hash bcrypt dibuat oleh installer).
-- File ini dijalankan oleh database/install.php setelah schema.sql.
-- =====================================================================

-- Pengaturan perusahaan
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('company_name', 'Toko Sumber Rejeki'),
  ('company_address', 'Jl. Merdeka No. 123, Bandar Lampung'),
  ('company_phone', '0721-000000'),
  ('company_email', 'admin@sumberrejeki.local')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);
