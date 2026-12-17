# StokFlow — Sistem Inventory & Penjualan Retail/Grosir

Sistem inventory dan penjualan untuk usaha retail & grosir, dibangun dengan **PHP 8 (native, tanpa framework)** dan **MySQL/MariaDB**. Tata letak & gaya visual mengikuti referensi `dashboard.html` (design tokens Material-3: warna, tipografi, radius, spacing), dengan status modul yang diaktifkan bertahap per batch.

## Fitur (target lengkap)

- **Autentikasi & RBAC**: login berbasis session, `password_hash()` bcrypt, 4 role (`admin`, `owner`, `gudang`, `sales`), audit trail `user_id`.
- **Master data**: barang/SKU, kategori, satuan, supplier, buyer (retail/grosir + limit kredit), pengguna, pengaturan perusahaan.
- **Pembelian**: Purchase Order (belum menambah stok) → Penerimaan Barang/GRN (bisa parsial) → mutasi stok IN → hutang & pembayaran.
- **Penjualan**: Invoice → Surat Jalan (tanpa harga, bisa parsial) → mutasi stok OUT → piutang & pembayaran.
- **Keuangan**: `payments` terpusat (cash/transfer/qris, full/DP/cicilan) + `cash_transactions`.
- **Stok**: kartu stok `stock_movements` (IN/OUT/adjustment dengan stock_before/after), `stock_adjustments` untuk opname.
- **Dokumen cetak**: Invoice, Bukti Penerimaan Barang (GRN), Surat Jalan — halaman cetak A4 khusus (`print.invoice`, `print.grn`, `print.delivery`) dengan layout tanpa sidebar.
- **Laporan**: Pembelian, Penjualan, Hutang, Piutang, Kas, Stok Barang — filter periode (bulanan/tahunan/rentang/semua) + supplier/buyer/kategori, cetak A4, dan **ekspor CSV**.

## Struktur Proyek

```
├── index.php                # Front controller (semua request: index.php?r=<route>)
├── router.php               # Router untuk PHP built-in server (dev)
├── .htaccess                # Proteksi folder & header keamanan (Apache)
├── app/
│   ├── bootstrap.php        # Autoload, .env, error handling
│   ├── Core/                # Database, Router, Request, Response, Session, Auth, Csrf, View, helpers
│   ├── Controllers/         # AuthController, DashboardController, ...
│   ├── Models/              # User, ...
│   ├── Services/            # ActivityLogger, NumberSequence, ...
│   └── Views/               # layouts/, auth/, dashboard/, ...
├── config/
│   ├── config.php           # Konfigurasi app & database (env-overridable)
│   ├── app.php              # Tabel route
│   ├── menu.php             # Menu sidebar (enabled per batch)
│   └── permissions.php      # Matriks RBAC
├── database/
│   ├── schema.sql           # Skema lengkap (16 tabel)
│   ├── seed.sql             # Seed pengaturan
│   └── install.php          # Installer web/CLI (schema + akun default + data contoh)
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
5. Login dengan akun default (password: `password`):

   | Username | Role  |
   |----------|-------|
   | admin    | admin |
   | owner    | owner |
   | gudang   | gudang|
   | sales    | sales |

6. **Segera ganti password default** setelah login.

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
- [ ] **Batch 2** — Master data (barang, kategori, satuan, supplier, buyer, pengguna).
- [ ] **Batch 3** — Pembelian, GRN (parsial), mutasi stok IN, hutang & pembayaran.
- [ ] **Batch 4** — Penjualan, surat jalan (parsial), mutasi stok OUT, piutang & pembayaran.
- [ ] **Batch 5** — Stock opname, kartu stok, arus kas.
- [ ] **Batch 6** — Dokumen cetak (Invoice, GRN, Surat Jalan) & laporan.

## Dokumentasi

- [`docs/cara-kerja-sistem.md`](docs/cara-kerja-sistem.md) — cara kerja sistem, alur bisnis, logika pembayaran, RBAC, keamanan.
- [`docs/rancangan.md`](docs/rancangan.md) — rancangan teknis (arsitektur, skema tabel, route, konvensi kode).
- [`docs/rancangan-sistem.md`](docs/rancangan-sistem.md) — dokumen rancangan awal (referensi dari pemilik).
- [`docs/progress.md`](docs/progress.md) — progres pengerjaan per batch.
