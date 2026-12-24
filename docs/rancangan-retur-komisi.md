# Rancangan Fitur: Retur (Supplier & Pembeli), Sales Person, dan Komisi Sales

> Status: **usulan / menunggu persetujuan** · Disusun 2026-12-17 · Melanjutkan Batch 6
> Dokumen ini menjelaskan mekanisme yang **umum dipakai** di aplikasi retail/grosir, disesuaikan dengan arsitektur StokFlow yang sudah ada (PO → Penerimaan Barang → Invoice → Surat Jalan → Pembayaran → Kas).

---

## 1. Prinsip dasar yang dipakai

1. **Retur selalu berbasis dokumen sumber.** Tidak ada retur "liar" tanpa referensi. Retur ke supplier → referensi **Penerimaan Barang/PO**; retur dari pembeli → referensi **Invoice/Surat Jalan**. Ini yang membuat stok, hutang, piutang, dan komisi bisa direkonsiliasi.
2. **Retur adalah dokumen bernomor sendiri**, bukan mengedit dokumen asli. Nomor:
   - `RTS-YYYYMM-###` → **R**etur ke **S**upplier (purchase return / RTV)
   - `RTP-YYYYMM-###` → **R**etur dari **P**embeli (sales return)
3. **Dokumen asli tidak dihapus/diubah.** Total asli tetap, ditambah akumulasi `return_amount`. Nilai efektif = `total_amount − return_amount`. Ini penting untuk audit dan supaya nomor invoice/PO tidak berubah.
4. **Nilai retur memakai harga saat transaksi** (`sale_items.unit_price` / `purchase_items.unit_price`), bukan harga sekarang, dan **diskon header dialokasikan proporsional** ke baris yang diretur.
5. **Retur memakai alur `draft → posted`.** Draft boleh diedit/dihapus dan belum menyentuh stok/keuangan. `posted` = final, memicu mutasi stok + koreksi keuangan + log aktivitas. Pembatalan dokumen posted memakai `void` + alasan (bukan hapus), dan membalik semua efeknya.
6. **Semua efek berjalan dalam satu transaksi database** (`Database::transaction`) dengan penguncian baris produk (`lockRow`) agar stok tidak minus saat dua orang posting bersamaan — pola yang sudah dipakai `StockService`/`PaymentService`.

---

## 2. Retur ke Supplier (RTS)

### 2.1 Kapan boleh dibuat
- PO berstatus **received** atau **partial** (barang sudah pernah diterima).
- Qty retur per item **≤ qty diterima − qty sudah diretur**. Contoh: PO 100 sak, Penerimaan Barang 60 sak, sudah diretur 10 → sisa yang bisa diretur 50 sak.
- Tidak boleh retur barang yang belum pernah diterima (belum ada Penerimaan Barang).

### 2.2 Alur

```
PO (received/partial)
   └─ Pilih "Buat Retur"  →  Form RTS
        ├─ pilih item + qty (maks = diterima − sudah diretur)
        ├─ alasan: rusak / salah kirim / kadaluarsa / kualitas / lainnya
        ├─ kondisi barang: baik (masuk stok supplier) / rusak (tidak menambah stok)
        ├─ nilai retur otomatis (harga beli saat PO, diskon proporsional)
        └─ simpan DRAFT
              └─ Posting  →  efek atomik:
                   1. stok KELUAR  (StockService::record  type=out, reference_type='purchase_return')
                   2. purchases.return_amount += nilai retur
                   3. sisa hutang dihitung ulang (PaymentService::recalculate → net total)
                   4. jika PO sudah lunas & retur melebihi sisa → timbul SALDO KREDIT supplier
                   5. ActivityLogger: 'purchase_return.post'
```

### 2.3 Efek keuangan — tiga skenario (yang umum)

Rumus: **Sisa hutang = (total PO − total retur) − total dibayar**.

| Kondisi | Contoh | Perlakuan |
|---|---|---|
| **Belum dibayar / DP** | PO 10.000.000, DP 4.000.000, retur 2.000.000 | Sisa hutang jadi 4.000.000. Tidak ada kas keluar/masuk. |
| **Sudah lunas, supplier kembalikan uang** | PO lunas 10.000.000, retur 2.000.000, supplier transfer balik | Catat **kas masuk** `category='retur_pembelian'` sebesar 2.000.000, `reference_type='purchase_return'`. Sisa hutang 0. |
| **Sudah lunas, dipakai sebagai kredit** | sama, tapi supplier bilang "dipotong PO berikutnya" | Tidak ada kas. Sisa = **−2.000.000** ditampilkan sebagai **Kredit Supplier** (bisa dipakai saat bayar PO berikutnya). |

**Rekomendasi default:** dukung ketiganya, tapi jangan paksa kas masuk otomatis. Setelah retur posted, halaman retur menampilkan dua tombol: **Catat Uang Kembali** (kas masuk) atau **Jadikan Kredit Supplier**. Ini menghindari kas fiktif saat supplier belum benar-benar mengembalikan uang.

### 2.4 Dampak stok
- Barang **wajib keluar** dari gudang (dikirim balik ke supplier) → `type='out'`.
- Validasi stok: `current_stock >= qty retur`, kalau tidak → tolak dengan pesan jelas (sama seperti surat jalan).
- Kartu stok menampilkan baris **"Retur ke supplier RTS-…"** sehingga jejaknya jelas.
- Kolom `condition` (`good` / `damaged`) tetap dicatat untuk laporan, tapi **tidak** mengubah arah mutasi (retur ke supplier selalu keluar).

### 2.5 Nota Retur (cetak A4)
Nomor RTS, tanggal, referensi PO + Penerimaan Barang, data supplier, tabel item (SKU, nama, qty diterima, qty retur, harga, nilai), alasan & kondisi, total nilai retur, kolom tanda tangan (Gudang / Pengirim / Supplier).

---

## 3. Retur dari Pembeli (RTP)

### 3.1 Kapan boleh dibuat
- Invoice berstatus terkirim sebagian/penuh (`delivery_status = partial|delivered`) — barang sudah keluar.
- Qty retur per item **≤ qty dikirim − qty sudah diretur**.
- Boleh juga untuk penjualan tunai tanpa surat jalan bila `qty_delivered > 0`; kalau belum pernah dikirim, retur ditolak (tidak ada barang yang keluar).

### 3.2 Alur

```
Invoice / Surat Jalan
   └─ "Buat Retur"  →  Form RTP
        ├─ item + qty (maks = dikirim − sudah diretur)
        ├─ alasan: rusak / salah kirim / kadaluarsa / kelebihan kirim / lainnya
        ├─ kondisi: BAIK (layak jual → stok masuk) / RUSAK (tidak dijual lagi)
        ├─ nilai retur otomatis (harga jual saat invoice, diskon proporsional)
        └─ simpan DRAFT
              └─ Posting  →  efek atomik:
                   1. jika kondisi BAIK → stok MASUK (reference_type='sale_return')
                      jika RUSAK → tidak menambah stok jual, dicatat di laporan retur
                   2. sales.return_amount += nilai retur
                   3. piutang dihitung ulang: sisa = (total − retur) − dibayar
                   4. invoice lunas & uang dikembalikan → kas KELUAR 'retur_penjualan'
                      atau jadi KREDIT BUYER (dipakai untuk invoice berikutnya)
                   5. komisi sales otomatis berkurang (basis komisi pakai netto, §6)
                   6. ActivityLogger: 'sale_return.post'
```

### 3.3 Kondisi barang — keputusan penting
Dua kebijakan yang umum:

| Kebijakan | Perilaku | Cocok untuk |
|---|---|---|
| **A. Semua retur masuk stok** | Barang kembali dianggap layak jual, koreksi stok rusak dilakukan terpisah lewat Stock Opname | Toko kecil, tim gudang disiplin |
| **B. Pisahkan kondisi** *(rekomendasi)* | `good` → stok masuk; `damaged` → tidak masuk stok jual, tercatat di laporan retur sebagai kerugian | Grosir dengan barang mudah rusak |

Rekomendasi: **B**, dengan `condition` per item. Barang rusak tetap punya nilai retur (mengurangi tagihan pembeli) tapi tidak menambah stok — selisihnya otomatis terlihat sebagai kerugian retur di laporan.

### 3.4 Efek keuangan

| Kondisi | Contoh | Perlakuan |
|---|---|---|
| Invoice belum lunas | Invoice 2.900.000, DP 1.450.000, retur 300.000 | Piutang jadi 1.150.000. Tanpa kas. |
| Invoice lunas, kita kembalikan uang | 2.900.000 lunas, retur 300.000, transfer balik | Kas keluar 300.000, kategori `retur_penjualan`. |
| Invoice lunas, jadi kredit buyer | sama | Sisa = −300.000 → **Kredit Buyer** (dipakai di invoice berikutnya). |

### 3.5 Nota Retur (cetak A4)
Nomor RTP, tanggal, referensi invoice + surat jalan, data buyer, tabel item (qty dikirim, qty retur, harga, nilai, kondisi), alasan, total, tanda tangan (Gudang / Sales / Buyer).

---

## 4. Skema data baru — Retur

```sql
-- Nota retur (satu tabel untuk dua arah, dibedakan kolom `direction`)
CREATE TABLE purchase_returns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  return_no VARCHAR(40) NOT NULL UNIQUE,          -- RTS-YYYYMM-###
  purchase_id BIGINT UNSIGNED NOT NULL,
  receipt_id BIGINT UNSIGNED NULL,                -- Penerimaan Barang sumber (opsional, info)
  return_date DATE NOT NULL,
  reason ENUM('damaged','wrong_item','expired','quality','other') NOT NULL,
  total_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
  status ENUM('draft','posted','void') NOT NULL DEFAULT 'draft',
  settlement ENUM('none','cash_refund','supplier_credit') NOT NULL DEFAULT 'none',
  notes TEXT NULL, void_reason VARCHAR(255) NULL,
  created_by BIGINT UNSIGNED NULL, posted_by BIGINT UNSIGNED NULL, posted_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE RESTRICT,
  KEY idx_pr_date (return_date), KEY idx_pr_status (status)
);

CREATE TABLE purchase_return_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  return_id BIGINT UNSIGNED NOT NULL,
  purchase_item_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  qty INT NOT NULL, qty_received INT NOT NULL,    -- snapshot saat retur dibuat
  unit_price DECIMAL(15,2) NOT NULL,
  discount_share DECIMAL(15,2) NOT NULL DEFAULT 0,
  subtotal DECIMAL(15,2) NOT NULL,                -- qty*price - discount_share
  condition ENUM('good','damaged') NOT NULL DEFAULT 'good',
  FOREIGN KEY (return_id) REFERENCES purchase_returns(id) ON DELETE CASCADE
);

CREATE TABLE sale_returns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  return_no VARCHAR(40) NOT NULL UNIQUE,          -- RTP-YYYYMM-###
  sale_id BIGINT UNSIGNED NOT NULL,
  delivery_id BIGINT UNSIGNED NULL,
  return_date DATE NOT NULL,
  reason ENUM('damaged','wrong_item','expired','quality','over_delivery','other') NOT NULL,
  total_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
  stock_amount DECIMAL(15,2) NOT NULL DEFAULT 0,  -- porsi barang yang masuk stok (good)
  status ENUM('draft','posted','void') NOT NULL DEFAULT 'draft',
  settlement ENUM('none','cash_refund','buyer_credit') NOT NULL DEFAULT 'none',
  notes TEXT NULL, void_reason VARCHAR(255) NULL,
  created_by BIGINT UNSIGNED NULL, posted_by BIGINT UNSIGNED NULL, posted_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE RESTRICT,
  KEY idx_sr_date (return_date), KEY idx_sr_status (status)
);

CREATE TABLE sale_return_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  return_id BIGINT UNSIGNED NOT NULL,
  sale_item_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  qty INT NOT NULL, qty_delivered INT NOT NULL,
  unit_price DECIMAL(15,2) NOT NULL,
  discount_share DECIMAL(15,2) NOT NULL DEFAULT 0,
  subtotal DECIMAL(15,2) NOT NULL,
  condition ENUM('good','damaged') NOT NULL DEFAULT 'good',
  FOREIGN KEY (return_id) REFERENCES sale_returns(id) ON DELETE CASCADE
);
```

**Perubahan tabel existing (migration idempoten):**

```sql
ALTER TABLE purchases ADD COLUMN return_amount DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER total_amount;
ALTER TABLE sales     ADD COLUMN return_amount DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER total_amount;
ALTER TABLE sales     ADD COLUMN sales_person_id BIGINT UNSIGNED NULL AFTER buyer_id;
ALTER TABLE sales     ADD COLUMN commission_mode ENUM('cash','accrual','on_paid','per_invoice','per_invoice_fixed') NULL AFTER sales_person_id;
ALTER TABLE sales     ADD COLUMN commission_fixed DECIMAL(15,2) NULL AFTER commission_rate; -- snapshot nominal (mode per_invoice_fixed)
ALTER TABLE sales     ADD COLUMN commission_rate DECIMAL(5,2) NULL AFTER commission_mode;      -- snapshot rate (%)
ALTER TABLE sales     ADD COLUMN commission_base ENUM('net','gross') NOT NULL DEFAULT 'net' AFTER commission_rate;
ALTER TABLE sales     ADD COLUMN commission_source ENUM('master','invoice','migration') NULL AFTER commission_base;
ALTER TABLE stock_movements MODIFY reference_type
  ENUM('goods_receipt','delivery_order','adjustment','opening','sale','purchase_return','sale_return')
  NOT NULL DEFAULT 'adjustment';
```

> Catatan: `install.php` saat ini hanya `CREATE TABLE IF NOT EXISTS`. Untuk kolom/enum baru saya sarankan menambahkan folder `database/migrations/` + runner kecil yang dijalankan installer (idempoten: cek `information_schema`), supaya instalasi lama tidak perlu drop database.

> **Status implementasi (2026-12-17):** §2–§5, Batch 7b (diskon item) dan §6 (komisi 4 mode) sudah diimplementasikan, ditambah **mode ke-5 `per_invoice_fixed`** (komisi nominal Rp per invoice: global dari Pengaturan atau manual di invoice, snapshot di `sales.commission_fixed`). Nama field form diskon global adalah `invoice_discount` (kolom DB tetap `sales.discount`) agar tidak bentrok dengan array `discount[]` per item. Porsi diskon **item** ikut dialokasikan proporsional per unit yang diretur, di samping porsi diskon global; alokasi memakai nilai baris setelah diskon item. Detail bukti uji ada di `docs/progress.md` Batch 7/7b/8.

### 4.1 Validasi & rumus inti (dipakai bersama)

```
dpp_kotor_baris      = qty_retur × unit_price
diskon_proporsional  = header_discount × (subtotal_baris / header_subtotal)
nilai_baris          = dpp_kotor_baris − diskon_proporsional
total_retur          = Σ nilai_baris
sisa_dokumen         = (total_amount − return_amount) − paid_amount
```

Aturan tambahan:
- Qty retur minimal 1, bilangan bulat, tidak boleh melebihi batas.
- Minimal satu item, item duplikat digabung.
- Retur tidak boleh membuat `return_amount > total_amount` (retur melebihi nilai dokumen ditolak).
- Jika dokumen sudah punya pembayaran dan retur membuat `paid > net total`, selisihnya menjadi saldo kredit (tidak otomatis jadi kas).

---

## 5. Dampak ke modul yang sudah ada

| Modul | Perubahan |
|---|---|
| **Stok** | Mutasi `purchase_return` (out) & `sale_return` (in, hanya kondisi `good`). Kartu stok & laporan stok menampilkan kolom **Retur** terpisah. |
| **Hutang/Piutang** | Sisa = (total − retur) − dibayar. Status `unpaid/partial/paid` dihitung terhadap nilai netto. |
| **Arus Kas** | Kategori baru: `retur_pembelian` (in), `retur_penjualan` (out). Muncul di ledger & laporan kas. |
| **Laporan** | Tab **Retur** baru (per periode, supplier/buyer, alasan, kondisi). Laporan Pembelian/Penjualan dapat kolom **Retur** & **Netto**. |
| **Dashboard** | Kartu ringkas "Retur bulan ini" (nilai & jumlah nota) + daftar retur terbaru. |
| **Cetak** | Nota Retur A4 (`print.purchase-return`, `print.sale-return`) meniru gaya Invoice/Penerimaan Barang Batch 6. |
| **Activity log** | `purchase_return.create/post/void`, `sale_return.create/post/void`. |

---

## 6. Sales Person & Komisi

### 6.1 Master Sales Person
Tabel `sales_persons`: `code` (SP-001), `name`, `phone`, `email`, `user_id` (opsional — kalau sales juga punya akun login), `default_rate` (% komisi), `is_active`, `joined_at`, `notes`.

- Relasi opsional ke `users`: satu sales person boleh tanpa akun (sales lapangan yang tidak login), atau terhubung ke user role `sales` agar bisa melihat komisinya sendiri.
- **Pemilik pelanggan**: `buyers.sales_person_id` (opsional). Saat membuat invoice, sales person otomatis terisi dari buyer, tapi bisa diganti (mis. sales lain yang closing).
- **Override per invoice**: `sales.sales_person_id` + `sales.commission_rate` (nullable, override per invoice). Prioritas rate: override invoice → rate sales person → rate default setting.

### 6.2 Dasar perhitungan (ini yang paling sering jadi pertanyaan)

Lima mode yang didukung (semuanya bisa dipilih di Pengaturan, §6.6):

| Mode (`commission_mode`) | Rate dari | Dasar nilai | Kapan diakui | Kelebihan | Kekurangan |
|---|---|---|---|---|---|
| **`cash` — Cash basis** *(default)* | sales person → global | **nilai yang sudah dibayar** buyer | setiap pembayaran masuk | tidak boncos saat piutang macet, DP langsung dihitung | rekap menghitung ulang tiap ada pembayaran |
| **`accrual` — Saat invoice** | sales person → global | total invoice netto (setelah diskon) | saat invoice terbit | sederhana, sales langsung lihat hasil | komisi bisa dibayar untuk tagihan tak tertagih |
| **`on_paid` — Saat lunas** | sales person → global | invoice netto | saat invoice lunas | komisi penuh di akhir, aman | sales menunggu lama, tidak cocok untuk DP |
| **`per_invoice` — Persentase per invoice** | **wajib dari masing-masing invoice** | nilai **netto invoice** (setelah diskon & retur) | mengikuti pembayaran (cash basis) | tiap deal bisa beda rate tanpa mengubah master sales; tetap aman terhadap piutang macet | admin harus mengisi rate di setiap invoice |
| **`per_invoice_fixed` — Nominal per invoice** | **nominal Rp** dari Pengaturan (global) atau input manual invoice | **nominal tetap** (bukan persentase) | saat invoice terbit | sederhana untuk komisi flat/bonus per nota; tidak perlu menghitung persen | nominal tetap bisa terasa mahal untuk nota kecil; tidak otomatis menyesuaikan retur |

**Kapan memakai `per_invoice`?** Saat persentase komisi **dinegosiasikan per transaksi** — mis. grosir besar 1,5%, retail 3%, atau bonus khusus untuk satu invoice — sehingga tidak perlu membuat banyak sales person hanya demi beda rate. Pada mode ini kolom **Komisi (%)** di form invoice **wajib diisi** (0–100, 2 desimal) dan tidak lagi memakai rate sales person/global sebagai nilai final (hanya sebagai *saran* isian awal).

**Rumus per mode** (semua memakai nilai **netto** = `total_amount − return_amount` dan dibatasi agar tidak melebihi netto):

```
cash         : komisi = paid_amount_neto × rate
accrual      : komisi = netto × rate
on_paid      : komisi = netto × rate, hanya bila payment_status = 'paid' (jika belum, 0)
per_invoice  : komisi = paid_amount_neto × rate_invoice   (rate_invoice wajib, snapshot di invoice)
```

Untuk mode `per_invoice`, bila owner ingin pengakuan penuh di muka (bukan mengikuti pembayaran), gunakan mode `accrual` — kolom override rate per invoice tetap tersedia di sana. Jadi tidak ada data yang “hilang” saat berganti mode; mode cukup menentukan **kapan** dan **rate mana** yang dipakai, dan setiap invoice menyimpan snapshot-nya sendiri.

Rumus cash basis (berlaku juga untuk `per_invoice`):

```
basis_komisi_invoice = (total_amount − return_amount) × (paid_amount / (total_amount − return_amount))
                     = paid_amount  (dibatasi maksimum net total)
komisi_invoice       = basis_komisi_invoice × rate
```

Sifatnya: DP 50% → komisi 50% langsung; pelunasan → sisa komisi; retur → basis & komisi otomatis turun; piutang macet → komisi tidak pernah dibayar penuh. Ini perilaku yang paling aman untuk pemilik usaha dan paling mudah dijelaskan ke sales.

Rate default: **2%** (bisa diubah di Pengaturan), dengan opsi per sales person dan override per invoice.

### 6.3 Lifecycle komisi

```
Invoice + pembayaran ──► Estimasi komisi (dihitung on-the-fly, selalu akurat)
                              │
                              ▼
                    Rekap periode (bulanan)
                              │  "Buat Payout" (pilih sales + periode)
                              ▼
                    commission_payouts (status draft, snapshot nilai)
                              │  "Bayar"  →  kas keluar kategori 'komisi'
                              ▼
                    commission_payouts (status paid) + slip komisi (cetak)
```

- **Estimasi tidak disimpan** — dihitung langsung dari invoice/pembayaran/retur, jadi tidak pernah basi saat ada retur atau pelunasan.
- **Payout menyimpan snapshot** (`commission_payout_items`) supaya angka yang dibayar tidak berubah walau ada transaksi susulan di periode itu. Selisih (jika ada) muncul sebagai "belum dibayar" di rekap periode berikutnya.
- Payout yang sudah `paid` tidak bisa diedit; koreksi lewat pembayaran komisi berikutnya (positif/negatif), jejaknya jelas.

### 6.4 Tabel komisi

```sql
CREATE TABLE sales_persons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) NULL, email VARCHAR(100) NULL,
  user_id BIGINT UNSIGNED NULL,
  default_rate DECIMAL(5,2) NOT NULL DEFAULT 2.00,   -- persen
  joined_at DATE NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE commission_payouts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payout_no VARCHAR(40) NOT NULL UNIQUE,             -- KOM-YYYYMM-###
  sales_person_id BIGINT UNSIGNED NOT NULL,
  period_start DATE NOT NULL, period_end DATE NOT NULL,
  total_base DECIMAL(15,2) NOT NULL DEFAULT 0,       -- total nilai terbayar (netto)
  total_amount DECIMAL(15,2) NOT NULL DEFAULT 0,     -- total komisi
  status ENUM('draft','paid','void') NOT NULL DEFAULT 'draft',
  paid_date DATE NULL, method ENUM('cash','transfer','qris') NULL,
  notes TEXT NULL, created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cp_sales (sales_person_id), KEY idx_cp_period (period_start, period_end)
);

CREATE TABLE commission_payout_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payout_id BIGINT UNSIGNED NOT NULL,
  sale_id BIGINT UNSIGNED NOT NULL,
  invoice_no VARCHAR(40) NOT NULL,     -- snapshot
  sale_date DATE NOT NULL,
  net_total DECIMAL(15,2) NOT NULL,    -- total − retur (snapshot)
  paid_amount DECIMAL(15,2) NOT NULL,  -- terbayar (snapshot)
  base_amount DECIMAL(15,2) NOT NULL,  -- dasar komisi
  rate DECIMAL(5,2) NOT NULL,
  commission_amount DECIMAL(15,2) NOT NULL,
  FOREIGN KEY (payout_id) REFERENCES commission_payouts(id) ON DELETE CASCADE
);
```

### 6.5 Contoh perhitungan (angka nyata dari data uji)

Invoice INV-202612-001 · Toko Grosir Sejahtera · sales **Budi** (rate 2%):

| Kejadian | Total | Retur | Net | Dibayar | Dasar komisi | Komisi |
|---|---|---|---|---|---|---|
| Invoice terbit (DP 50%) | 2.900.000 | 0 | 2.900.000 | 1.450.000 | 1.450.000 | **29.000** |
| Retur 1 item 300.000 | 2.900.000 | 300.000 | 2.600.000 | 1.450.000 | 1.450.000 | **29.000** |
| Pelunasan 1.150.000 | 2.900.000 | 300.000 | 2.600.000 | 2.600.000 | 2.600.000 | **52.000** |

Kalau memakai mode `on_paid` (saat lunas), komisi baru muncul di baris terakhir — sales tidak dapat apa-apa saat DP. Itulah alasan rekomendasi `cash`.

**Contoh mode `per_invoice`** — invoice INV-202612-001 disepakati rate khusus **1,5%** (bukan 2% milik sales Budi), karena harga sudah dipotong:

| Kejadian | Net | Dibayar | Rate invoice | Komisi |
|---|---|---|---|---|
| DP 50% | 2.900.000 | 1.450.000 | 1,5% | **21.750** |
| Retur 300.000 | 2.600.000 | 1.450.000 | 1,5% | **21.750** (basis masih 1.450.000) |
| Pelunasan 1.150.000 | 2.600.000 | 2.600.000 | 1,5% | **39.000** |

Rate 1,5% hanya berlaku untuk invoice ini; invoice lain milik Budi tetap 2% — tanpa perlu menggandakan master sales person.

### 6.6 Konfigurasi di Pengaturan aplikasi *(jawaban: ya, bisa)*

Halaman **Pengaturan** (`settings`) saat ini sudah memakai tabel `settings` key–value (`Setting::get()` / `Setting::putMany()`), jadi menambah blok **"Komisi Sales"** tidak butuh tabel baru — cukup key baru + satu section di form. Yang diusulkan:

| Key | Label di UI | Tipe / nilai | Default | Fungsi |
|---|---|---|---|---|
| `commission_enabled` | Aktifkan modul komisi | `1` / `0` | `1` | Master switch; jika 0, menu & perhitungan komisi disembunyikan |
| `commission_mode` | Dasar perhitungan | `cash` \| `accrual` \| `on_paid` \| `per_invoice` \| `per_invoice_fixed` | `cash` | Cash basis / saat invoice terbit / saat lunas / persentase per invoice / **nominal per invoice** |
| `commission_rate_default` | Persentase komisi default | desimal 0–100 (%) | `2.00` | Dipakai bila sales person & invoice tidak punya rate sendiri |
| `commission_fixed_default` | Nominal komisi default per invoice | rupiah (≥ 0) | `0` | Dipakai pada mode `per_invoice_fixed` bila invoice tidak mengisi nominal manual |
| `commission_base` | Dasar nilai | `net` \| `gross` | `net` | `net` = setelah diskon & retur (disarankan); `gross` = subtotal sebelum diskon |
| `commission_round_to` | Pembulatan komisi | `0` / `1` / `100` / `500` / `1000` (Rp) | `0` | Memudahkan payout tunai, mis. bulatkan ke Rp 100 |
| `commission_allow_invoice_override` | Izinkan rate/nominal per invoice | `1` / `0` | `1` | Menampilkan kolom "Komisi (%)" / "Komisi Nominal (Rp)" di form invoice; **otomatis dianggap aktif & wajib** saat mode `per_invoice` |
| `commission_min_payout` | Minimum payout | rupiah | `0` | Payout di bawah nilai ini ditahan ke periode berikutnya |

**Urutan prioritas rate (waterfall)** — yang pertama terisi dipakai:

```
1) sales.commission_rate          → diisi manual per invoice (jika diizinkan setting)
2) sales_persons.default_rate     → rate milik sales person yang ditugaskan
3) commission_rate_default        → rate global di Pengaturan
```

Pada mode **`per_invoice`**, langkah 2 & 3 hanya menjadi **nilai saran** saat form invoice dibuka. Saat disimpan:
- `sales.commission_rate` **wajib** diisi (0–100, 2 desimal) → jika kosong, validasi menolak dengan pesan “Persentase komisi invoice wajib diisi pada mode persentase per invoice.”
- `sales.commission_source` diset `'invoice'`; rate & mode ikut di-snapshot (`commission_mode='per_invoice'`, `commission_base='net'`).
- Invoice **wajib punya sales person** (jika modul komisi aktif), karena komisi harus bisa diatribusikan; jika transaksi memang tanpa sales, rate diisi `0`.
- Rate `0` sah (mis. invoice internal / bonus non-komisi) dan menghasilkan komisi 0 tanpa error.

**"Persentase per invoice"** didukung lewat dua lapis:
- **Rate default** di Pengaturan (global) dan **rate per sales person** di master.
- **Kolom override di invoice** (`sales.commission_rate`, kosong = ikut aturan di atas). Contoh: sales A rate 2%, tapi untuk invoice tertentu disepakati 1,5% karena harga sudah dipotong — isi 1,5% di invoice itu saja.

**Snapshot supaya histori tidak berubah** — ini bagian penting:
- Saat invoice **dibuat**, sistem menyimpan `sales.commission_mode`, `sales.commission_rate`, `sales.commission_base`, dan `sales.commission_source` (`master` \| `invoice` \| `migration`) — hasil resolve dari waterfall di atas.
- Mengubah setting global atau rate sales person **hanya memengaruhi invoice baru**; invoice lama tetap memakai nilai snapshot-nya. Jadi laporan bulan lalu tidak berubah angkanya saat owner menaikkan rate bulan ini.
- Invoice yang belum ada pembayaran masih boleh diubah rate/mode-nya (mis. salah input); setelah ada pembayaran, nilainya dikunci (koreksi lewat payout berikutnya).
- `commission_payouts` & item-nya menyimpan snapshot lagi (`rate`, `base_amount`, `commission_amount`) → angka yang sudah dibayar permanen.

**Invoice lama (sebelum fitur ini ada):** saat migrasi, kolom snapshot diisi dari setting saat itu (`commission_mode='cash'`, rate default) dan ditandai `commission_source='migration'`, sehingga rekap historis tetap konsisten dan bisa diaudit.

**Tampilan di halaman Pengaturan** (satu kartu baru di bawah "Informasi Perusahaan"):

```
┌ Komisi Sales ─────────────────────────────────────────────┐
│ [x] Aktifkan modul komisi                                 │
│ Dasar perhitungan   (•) Cash basis   ( ) Saat invoice     │
│                     ( ) Saat lunas   ( ) Persentase per    │
│                                        invoice             │
│ Persentase default  [ 2.00 ] %                            │
│ Dasar nilai         (•) Netto (setelah diskon & retur)    │
│                     ( ) Bruto (sebelum diskon)            │
│ Pembulatan          [ Tanpa pembulatan ▾ ]                │
│ [x] Izinkan rate khusus per invoice                       │
│     (otomatis wajib bila mode Persentase per invoice)     │
│ Minimum payout      [ 0 ]                                 │
│ ℹ Perubahan berlaku untuk invoice baru; invoice lama      │
│   memakai nilai yang tersimpan saat dibuat.               │
└───────────────────────────────────────────────────────────┘
```

Perubahan setting dicatat di `activity_logs` (`settings.update`) seperti pengaturan lain, dan hanya bisa diubah role `admin`/`owner` (`settings.manage`).

### 6.7 Rekapitulasi komisi (yang ditampilkan)

1. **Dashboard Komisi** — kartu: omzet netto periode, komisi terestimasi, sudah dibayar (payout), belum dibayar; grafik tren 6 bulan; top 5 sales.
2. **Tabel Rekap per Sales per Bulan**: jumlah invoice, omzet bruto, retur, omzet netto, terbayar, dasar komisi, **rate efektif** (rata-rata tertimbang — pada mode `per_invoice` ini otomatis mencerminkan campuran rate tiap invoice), komisi, payout, sisa komisi. Drill-down per invoice menampilkan rate & mode yang benar-benar dipakai (snapshot).
3. **Detail per invoice** (drill-down) dari rekap: nomor invoice, tanggal, buyer, netto, dibayar, dasar, rate, komisi, status payout.
4. **Slip / Rekap Komisi A4** + **Ekspor CSV** (mengikuti pola `reports.export` Batch 6).
5. **Filter**: periode (bulan/tahun/rentang/semua), sales person, status payout.

### 6.8 Tujuan/target (opsional, fase lanjutan)
`commission_targets` (sales, periode, target omzet, rate bila target tercapai) → komisi berjenjang. **Tidak** masuk MVP; struktur rate per invoice sudah cukup, target bisa ditambahkan tanpa mengubah data historis.

---

## 7. RBAC yang diusulkan

| Permission | admin/owner | gudang | sales |
|---|---|---|---|
| `returns.view` | ✅ | ✅ | ✅ |
| `returns.manage` (buat/edit/hapus draft) | ✅ | ✅ (RTS & RTP) | ✅ (RTP) |
| `returns.post` (posting/void) | ✅ | ✅ | ❌ (hindari sales membatalkan retur sendiri) |
| `salespersons.view` | ✅ | ❌ | ✅ (lihat rekap sendiri) |
| `salespersons.manage` | ✅ | ❌ | ❌ |
| `commissions.view` | ✅ | ❌ | ✅ (hanya miliknya) |
| `commissions.manage` (payout) | ✅ | ❌ | ❌ |

Menu baru: grup **Transaksi** → *Retur* (satu halaman dengan tab Retur Supplier / Retur Pembeli); grup **Master Data** → *Sales Person*; grup **Laporan** → *Komisi Sales*.

---

## 8. Rencana batch berikutnya

| Batch | Isi | Perkiraan |
|---|---|---|
| **7** | Migrasi skema + `PurchaseReturn`/`SaleReturn` model & service, CRUD retur (draft/post/void), integrasi stok & hutang/piutang, kas refund/kredit, Nota Retur A4, laporan Retur, menu & RBAC, dokumen | ± sama dengan Batch 4–5 |
| **8** | Master Sales Person, assignment di invoice (+ default dari buyer), **blok pengaturan komisi** (mode/rate/dasar/pembulatan/override), snapshot rate per invoice, mesin komisi **4 mode** (`cash`, `accrual`, `on_paid`, `per_invoice`), dashboard & rekap komisi, drill-down, CSV & cetak slip | ± sama dengan Batch 6 |
| **9 (opsional)** | Payout komisi ke kas + histori, target/tier, komisi per kategori produk, persetujuan retur (approval), pengaturan rate di halaman Pengaturan | lanjutan |

Setiap batch tetap: lint 0 error, uji HTTP + angka vs DB, docs diperbarui, commit & push.

---

## 9. Keputusan yang perlu Anda konfirmasi

| # | Pertanyaan | Rekomendasi saya |
|---|---|---|
| 1 | Dasar komisi | **Dapat diatur di Pengaturan**; default **cash basis proporsional**. Tersedia 4 mode: cash basis, saat invoice, saat lunas, dan **persentase per invoice** (rate wajib diisi tiap invoice). |
| 2 | Barang retur rusak | **Tidak menambah stok jual**; nilai retur tetap mengurangi tagihan, kerugian terlihat di laporan |
| 3 | Retur saat dokumen sudah lunas | **Tidak otomatis kas**; pilih *uang kembali* (kas) atau *kredit* (supplier/buyer) |
| 4 | Pembayaran komisi | Dibuat di **Batch 9** (draft/payout + kas keluar), Batch 8 fokus hitung & rekap |
| 5 | Sales person = user login? | **Opsional** — master berdiri sendiri, bisa ditautkan ke akun |

Kalau setuju, saya mulai **Batch 7 (Retur)** sekarang dan Batch 8 menyusul setelah Anda konfirmasi hasilnya.
