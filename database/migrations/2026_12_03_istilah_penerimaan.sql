-- ---------------------------------------------------------------------
-- Migrasi: penyeragaman istilah dokumen penerimaan barang.
--
-- Nomor dokumen penerimaan yang dibuat versi lama memakai prefix lama.
-- Migrasi ini mengganti prefix tersebut menjadi `PB-` agar seluruh
-- dokumen (termasuk data historis) konsisten memakai istilah
-- "Penerimaan Barang".
--
-- Aman dijalankan berulang:
--   * hanya menyentuh baris dengan prefix lama,
--   * dilewati bila penggantian akan menabrak nomor `PB-` yang sudah ada
--     (menjaga UNIQUE KEY receipt_no).
-- ---------------------------------------------------------------------

-- 1) Ganti nomor bukti penerimaan bila tidak ada tabrakan dengan nomor PB yang sudah ada.
SET @rename_collision := (
  SELECT COUNT(*)
    FROM `goods_receipts` gr
    JOIN `goods_receipts` pb
      ON pb.receipt_no = REPLACE(gr.receipt_no, 'GRN-', 'PB-')
   WHERE gr.receipt_no LIKE 'GRN-%'
);

UPDATE `goods_receipts`
   SET receipt_no = REPLACE(receipt_no, 'GRN-', 'PB-')
 WHERE receipt_no LIKE 'GRN-%'
   AND @rename_collision = 0;

-- 2) Samakan catatan mutasi stok yang menyebut nomor dokumen lama.
UPDATE `stock_movements`
   SET notes = REPLACE(notes, 'GRN-', 'PB-')
 WHERE notes LIKE '%GRN-%'
   AND @rename_collision = 0;

-- 3) Gabungkan sequence lama ke prefix PB (jangan sampai nomor berikutnya mundur).
UPDATE `number_sequences` pb
  JOIN `number_sequences` gr
    ON gr.prefix = 'GRN' AND gr.period = pb.period
   SET pb.last_number = GREATEST(pb.last_number, gr.last_number)
 WHERE pb.prefix = 'PB';

INSERT INTO `number_sequences` (`prefix`, `period`, `last_number`)
SELECT 'PB', gr.period, gr.last_number
  FROM `number_sequences` gr
 WHERE gr.prefix = 'GRN'
   AND NOT EXISTS (
     SELECT 1 FROM `number_sequences` pb
      WHERE pb.prefix = 'PB' AND pb.period = gr.period
   );

DELETE FROM `number_sequences` WHERE prefix = 'GRN';
