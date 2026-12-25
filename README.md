# StokFlow — Sistem Inventory & Penjualan Retail/Grosir

Sistem inventory dan penjualan untuk usaha retail & grosir, dibangun dengan **PHP 8 (native, tanpa framework)** dan **MySQL/MariaDB**. Tata letak & gaya visual mengikuti referensi `dashboard.html` (design tokens Material-3: warna, tipografi, radius, spacing). Seluruh modul Batch 1–8b sudah aktif: pembelian, penjualan, retur, diskon invoice, sales person & komisi.

## Fitur (target lengkap)

- **Autentikasi & RBAC**: login berbasis session, `password_hash()` bcrypt, 4 role (`admin`, `owner`, `gudang`, `sales`), audit trail `user_id`.
- **Master data**: barang/SKU, kategori, satuan, supplier, buyer (retail/grosir + limit kredit + sales person default), sales person, pengguna, pengaturan perusahaan & komisi.
- **Pembelian**: Purchase Order (belum menambah stok) → Penerimaan Barang (bisa parsial) → mutasi stok IN → hutang & pembayaran.
- **Penjualan**: Invoice → Surat Jalan (tanpa harga, bisa parsial) → mutasi stok OUT → piutang & pembayaran.
- **Diskon invoice dua tingkat**: diskon **per item** (potongan per satuan — mengurangi harga satuan sebelum dikali qty) dan/atau **global per invoice**; total, cetak, dan laporan mengikuti nilai netto.
- **Retur dua arah**: Retur ke Supplier (RTS, dari PO/Penerimaan Barang) dan Retur dari Pembeli (RTP, dari Invoice/SJ) — draft → posting → void, qty dibatasi sisa, nilai mengurangi hutang/piutang, stok otomatis, penyelesaian kredit atau kas (`cash_refund`), nota cetak A4, dan laporan retur.
- **Sales person & komisi 5 mode**: `cash`, `accrual`, `on_paid`, `per_invoice` (persentase per invoice), dan `per_invoice_fixed` (**nominal Rp per invoice**, global atau manual) — rate/nominal di-snapshot per invoice, rekap & rincian komisi + CSV, serta **pembayaran komisi per invoice** (status belum/sebagian/lunas, sisa komisi, bukti bayar PDF, otomatis kas keluar).
- **Keuangan**: `payments` terpusat (cash/transfer/qris, full/DP/cicilan) + `cash_transactions` (termasuk kas retur `retur_pembelian` / `retur_penjualan`).
- **Stok**: kartu stok `stock_movements` (IN/OUT/adjustment/retur dengan stock_before/after), `stock_adjustments` untuk opname.
- **Dokumen cetak A4 (PDF)**: Invoice, Bukti Penerimaan Barang, Surat Jalan, Nota Retur ke Supplier, Nota Retur dari Pembeli, Bukti Pembayaran Komisi — dirender **dompdf** (dipasang manual di `vendor/dompdf`, tanpa Composer), dengan pratinjau PDF + tombol **Kembali / Cetak / Unduh PDF** yang seragam di seluruh aplikasi.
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
│   ├── schema.sql           # Skema lengkap (28 tabel)
│   ├── seed.sql             # Seed pengaturan
│   ├── migrations/          # Migrasi idempoten (diskon/retur/komisi, komisi nominal, payout)
│   └── install.php          # Installer web/CLI (schema + migrasi + akun default + data contoh)
├── vendor/dompdf/           # dompdf 3.1.6 + dependensi (manual, tanpa Composer)
├── public/assets/           # CSS hasil build Tailwind (offline, tanpa CDN)
├── resources/app.css        # Sumber CSS Tailwind + komponen
├── docs/                    # Dokumentasi (cara kerja, rancangan, progress)
├── storage/                 # logs, sessions, uploads (tidak di-commit isinya)
├── tests/                   # Skrip uji
└── tailwind.config.js       # Design tokens (mengikuti dashboard.html)
```

## Instalasi

1. Pastikan PHP ≥ 8.0 dengan ekstensi `pdo_mysql`, `mbstring`, `dom`, `session` (tambahan `gd` disarankan untuk pemrosesan gambar); dan MySQL/MariaDB berjalan.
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
  Penyebab: database tujuan masih menyimpan objek yatim dari percobaan instalasi/migrasi sebelumnya — tabel temporer `#sql-...` sisa `ALTER TABLE` yang terputus, atau nama constraint FK lama yang bentrok. InnoDB mewajibkan nama constraint FK unik per database.
  Mulai versi ini akar masalahnya dihilangkan: `database/schema.sql` **tidak lagi memakai nama constraint FK literal** (MySQL memberi nama otomatis), dan FK `sales_person_id` pada `buyers`/`sales` ditambahkan oleh migrasi dengan nama unik ber-timestamp. Installer juga tetap membersihkan sisa tabel `#sql-*`/FK lama lalu mencoba ulang sekali.
  Cukup **jalankan ulang installer** — data yang sudah ada tidak dihapus. Bila DB sebelumnya sempat "kotor", installer kini tetap berhasil tanpa perlu drop database.
  Bila masih gagal (mis. sisa file tablespace yatim yang tidak terlihat di `information_schema` sehingga `DROP TABLE` melaporkan `Unknown table`), opsi tercepat adalah memakai database baru yang kosong:
  ```bash
  # buat DB baru, lalu set DB_NAME di .env
  mysql -u root -e "CREATE DATABASE stokflow2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
  # .env: DB_NAME=stokflow2  → buka /install.php (atau php database/install.php)
  ```
  Pemeriksaan manual bila perlu:
  ```sql
  USE stokflow;
  SHOW TABLES LIKE '#sql-%';                       -- hapus sisa tabel temporer
  DROP TABLE IF EXISTS `#sql-xxxx`;
  SELECT TABLE_NAME, CONSTRAINT_NAME
    FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'stokflow' AND CONSTRAINT_TYPE = 'FOREIGN KEY';
  ```
- Instalasi aman dijalankan berulang: objek yang sudah ada dilewati, tidak menghapus data.

### Dokumen cetak & PDF (dompdf)

Seluruh fungsi cetak memakai **dompdf 3.1.6** yang sudah disertakan di repo — **tidak perlu Composer** dan tidak perlu koneksi internet:

```
vendor/dompdf/
├── autoload.php          # autoloader manual (PSR-4 + classmap)
├── dompdf/               # library dompdf + font DejaVu (offline)
├── php-font-lib/         # dependensi dompdf
├── php-svg-lib/          # dependensi dompdf
├── php-css-parser/       # dependensi php-svg-lib
└── html5-php/            # parser HTML5 dompdf
```

- Route cetak: `print.invoice`, `print.receipt`, `print.delivery`, `print.sale-return`, `print.purchase-return`, `print.commission`, `print.report`, `print.stock-card`, `print.stock-adjustment`.
- Halaman route menampilkan **pratinjau PDF** (toolbar Kembali / Cetak / Unduh PDF).
- `?format=pdf` menyajikan PDF inline; tambah `&download=1` untuk mengunduh.
- Template PDF ada di `app/Views/print/pdf/` dan memakai CSS yang kompatibel dengan dompdf (tabel, tanpa flexbox/grid).
- Cache font/sementara dompdf ditulis ke `storage/cache/pdf` (harus writable, isinya tidak di-commit).
- Jika server memblokir `exec`/menonaktifkan ekstensi `dom`, PDF akan menampilkan pesan kesalahan; aktifkan ekstensi tersebut atau gunakan PHP 8.1+.

Upgrade dompdf: unduh rilis dari GitHub (`dompdf/dompdf`, `dompdf/php-font-lib`, `dompdf/php-svg-lib`, `sabberworm/PHP-CSS-Parser`, `Masterminds/html5-php`), ganti isi folder di atas, lalu sesuaikan `vendor/dompdf/autoload.php` bila struktur berubah.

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
- [x] **Batch 3** — Pembelian, Penerimaan Barang (parsial), mutasi stok IN, hutang & pembayaran.
- [x] **Batch 4** — Penjualan, surat jalan (parsial), mutasi stok OUT, piutang & pembayaran.
- [x] **Batch 5** — Stock opname, kartu stok, arus kas.
- [x] **Batch 6** — Dokumen cetak (Invoice, Penerimaan Barang, Surat Jalan) & laporan + ekspor CSV.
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
