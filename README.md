# StokFlow — Sistem Inventory & Penjualan Retail/Grosir

Sistem inventory dan penjualan untuk usaha retail & grosir, dibangun dengan **PHP 8 (native, tanpa framework)** dan **MySQL/MariaDB**. Tata letak & gaya visual mengikuti referensi `dashboard.html` (design tokens Material-3: warna, tipografi, radius, spacing). Seluruh modul Batch 1–8b sudah aktif: pembelian, penjualan, retur, diskon invoice, sales person & komisi.

## Fitur (target lengkap)

- **Autentikasi & RBAC**: login berbasis session, `password_hash()` bcrypt, 4 role (`admin`, `owner`, `gudang`, `sales`), audit trail `user_id`.
- **Master data**: barang/SKU, kategori, satuan, supplier, buyer (retail/grosir + limit kredit + sales person default), sales person, pengguna, pengaturan perusahaan & komisi.
- **Pembelian**: Purchase Order (belum menambah stok) → Penerimaan Barang/GRN (bisa parsial) → mutasi stok IN → hutang & pembayaran.
- **Penjualan**: Invoice → Surat Jalan (tanpa harga, bisa parsial) → mutasi stok OUT → piutang & pembayaran.
- **Diskon invoice dua tingkat**: diskon **per item** (barang tertentu saja) dan/atau **global per invoice**; total, cetak, dan laporan mengikuti nilai netto.
- **Retur dua arah**: Retur ke Supplier (RTS, dari PO/GRN) dan Retur dari Pembeli (RTP, dari Invoice/SJ) — draft → posting → void, qty dibatasi sisa, nilai mengurangi hutang/piutang, stok otomatis, penyelesaian kredit atau kas (`cash_refund`), nota cetak A4, dan laporan retur.
- **Sales person & komisi 5 mode**: `cash`, `accrual`, `on_paid`, `per_invoice` (persentase per invoice), dan `per_invoice_fixed` (**nominal Rp per invoice**, global atau manual) — rate/nominal di-snapshot per invoice, rekap & rincian komisi + CSV.
- **Keuangan**: `payments` terpusat (cash/transfer/qris, full/DP/cicilan) + `cash_transactions` (termasuk kas retur `retur_pembelian` / `retur_penjualan`).
- **Stok**: kartu stok `stock_movements` (IN/OUT/adjustment/retur dengan stock_before/after), `stock_adjustments` untuk opname.
- **Dokumen cetak A4**: Invoice, Bukti Penerimaan Barang (GRN), Surat Jalan, Nota Retur ke Supplier, Nota Retur dari Pembeli (`print.invoice`, `print.grn`, `print.delivery`, `print.purchase-return`, `print.sale-return`) dengan layout tanpa sidebar.
- **Laporan**: 8 tab — Pembelian, Penjualan, Hutang, Piutang, Kas, Stok Barang, **Retur**, **Komisi Sales** — filter periode (bulanan/tahunan/rentang/semua) + supplier/buyer/kategori/arah retur/sales person, cetak A4, dan **ekspor CSV**.

## Struktur Proyek

```
├── index.php                # Front controller (semua request: index.php?r=<route>)
├── router.php               # Router untuk PHP built-in server (dev)
├── .htaccess                # Proteksi folder & header keamanan (Apache)
├── app/
│   ├── bootstrap.php        # Autoload, .env, error handling
│   ├── Core/                # Database, Router, Request, Response, Session, Auth, Csrf, View, helpers
│   ├── Controllers/         # AuthController, DashboardController, ...
│   ├── Models/              # User, Product, Sale, SaleReturn, PurchaseReturn, SalesPerson, ...
│   ├── Services/            # ActivityLogger, NumberSequence, StockService, PaymentService, CommissionService
│   └── Views/               # layouts/, auth/, dashboard/, ...
├── config/
│   ├── config.php           # Konfigurasi app & database (env-overridable)
│   ├── app.php              # Tabel route
│   ├── menu.php             # Menu sidebar + permission tiap item
│   └── permissions.php      # Matriks RBAC (admin/owner/gudang/sales)
├── database/
│   ├── schema.sql           # Skema lengkap (26 tabel)
│   ├── seed.sql             # Seed pengaturan
│   ├── migrations/          # Migrasi idempoten (diskon/retur/komisi, komisi nominal)
│   └── install.php          # Installer web/CLI (schema + migrasi + akun default + data contoh)
├── public/assets/           # CSS hasil build Tailwind (offline, tanpa CDN)
├── resources/app.css        # Sumber CSS Tailwind + komponen
├── docs/                    # Dokumentasi (cara kerja, rancangan, progress)
├── storage/                 # logs, sessions, uploads (tidak di-commit isinya)
├── tests/                   # Skrip uji
└── tailwind.config.js       # Design tokens (mengikuti dashboard.html)
```

## Instalasi

1. Pastikan PHP ≥ 8.0 dengan ekstensi `pdo_mysql`, `mbstring`, `session`; dan MySQL/MariaDB berjalan.
2. Salin `.env.example` → `.env` lalu sesuaikan `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.
   (Alternatif: ubah langsung `config/config.php`.)
3. Arahkan document root web server ke folder proyek (atau subfolder — `base_url` terdeteksi otomatis).
4. Buka `http://host/database/install.php` lalu klik **Jalankan Instalasi**.
   Atau via CLI: `php database/install.php --cli`.
   Installer membuat database, menjalankan `schema.sql`, **semua file `database/migrations/*.sql`**, akun default, dan data contoh. Aman dijalankan ulang — objek yang sudah ada dilewati (tidak menghapus data).
5. Login dengan akun default (password: `password`):

   | Username | Role  |
   |----------|-------|
   | admin    | admin |
   | owner    | owner |
   | gudang   | gudang|
   | sales    | sales |

6. **Segera ganti password default** setelah login.

### Troubleshooting instalasi

- **`SQLSTATE[HY000]: General error: 1005 Can't create table ... (errno: 121 "Duplicate key on write or update")`**
  Terjadi bila database tujuan masih menyimpan objek yatim dari percobaan instalasi/migrasi sebelumnya — biasanya tabel temporer `#sql-...` sisa `ALTER TABLE` yang terputus, atau constraint FK dengan nama yang sama (`fk_buyers_sales_person`, `fk_sales_sales_person`, …) masih menempel di tabel lain. InnoDB mewajibkan nama constraint FK unik per database.
  Installer versi terbaru **membersihkan objek tersebut otomatis** sebelum menjalankan `schema.sql` (dan mencoba ulang sekali bila masih bentrok). Cukup **jalankan ulang installer** — data yang sudah ada tidak dihapus.
  Jika masih gagal (mis. objek tidak terlihat di `information_schema`), periksa manual:
  ```sql
  USE stokflow;
  SHOW TABLES LIKE '#sql-%';                       -- hapus sisa tabel temporer
  DROP TABLE IF EXISTS `#sql-xxxx`;
  SELECT TABLE_NAME, CONSTRAINT_NAME
    FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'stokflow' AND CONSTRAINT_TYPE = 'FOREIGN KEY';
  ALTER TABLE nama_tabel_lain DROP FOREIGN KEY fk_buyers_sales_person;
  ```
  atau buat database baru yang masih kosong lalu jalankan installer kembali.
- Instalasi aman dijalankan berulang: objek yang sudah ada dilewati, tidak menghapus data.

### Menjalankan dengan PHP built-in server (development)

```bash
php -S 0.0.0.0:8080 router.php
```

Lalu buka `http://localhost:8080/`. Mode path cantik (`/dashboard`, `/login`) juga didukung oleh `router.php`.

### Build CSS (opsional, bila mengubah kelas Tailwind)

CSS sudah tersedia di `public/assets/css/app.css` (precompiled, tidak butuh internet). Bila menambah kelas Tailwind baru:

```bash
npm install --no-save tailwindcss@3.4.17
npx tailwindcss -c tailwind.config.js -i resources/app.css -o public/assets/css/app.css --minify
```

## Status Pengerjaan

Dikerjakan **per batch**; progres ada di [`docs/progress.md`](docs/progress.md).

- [x] **Batch 1** — Fondasi: skema DB lengkap, bootstrap, router, auth/RBAC, installer + seed, layout referensi, dashboard dinamis.
- [x] **Batch 2** — Master data (barang, kategori, satuan, supplier, buyer, pengguna, pengaturan).
- [x] **Batch 3** — Pembelian, GRN (parsial), mutasi stok IN, hutang & pembayaran.
- [x] **Batch 4** — Penjualan, surat jalan (parsial), mutasi stok OUT, piutang & pembayaran.
- [x] **Batch 5** — Stock opname, kartu stok, arus kas.
- [x] **Batch 6** — Dokumen cetak (Invoice, GRN, Surat Jalan) & laporan + ekspor CSV.
- [x] **Batch 7** — Retur ke Supplier (RTS) & Retur dari Pembeli (RTP) + laporan retur.
- [x] **Batch 7b** — Diskon invoice per item dan/atau global per invoice.
- [x] **Batch 8** — Master sales person & mesin komisi 4 mode persentase + laporan komisi.
- [x] **Batch 8b** — Mode tambahan **nominal per invoice** (global atau manual) untuk komisi.
- [ ] **Batch 9 (opsional)** — Payout komisi ke kas, target/tier sales, approval retur.

## Dokumentasi

- [`docs/cara-kerja-sistem.md`](docs/cara-kerja-sistem.md) — cara kerja sistem, alur bisnis, logika pembayaran, RBAC, keamanan.
- [`docs/rancangan.md`](docs/rancangan.md) — rancangan teknis (arsitektur, skema tabel, route, konvensi kode).
- [`docs/rancangan-sistem.md`](docs/rancangan-sistem.md) — dokumen rancangan awal (referensi dari pemilik).
- [`docs/rancangan-retur-komisi.md`](docs/rancangan-retur-komisi.md) — rancangan retur, diskon invoice, sales person & komisi (termasuk mode nominal).
- [`docs/progress.md`](docs/progress.md) — progres pengerjaan per batch + catatan pengujian.
