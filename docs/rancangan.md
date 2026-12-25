# Rancangan Teknis — StokFlow

Dokumen ini melengkapi `docs/rancangan-sistem.md` (rancangan bisnis) dengan keputusan teknis implementasi.

## 1. Arsitektur Aplikasi

- **PHP native (tanpa framework/Composer)**, PSR-4 autoload sederhana khusus namespace `App\`.
- **Front controller tunggal**: `index.php`. Semua route lewat query string `index.php?r=<route-key>` (aman untuk hosting apa pun, termasuk subfolder tanpa mod_rewrite).
- **Routing** didefinisikan di `config/app.php`:
  ```php
  'sales.show' => ['methods' => ['GET'], 'handler' => [SaleController::class, 'show'], 'perm' => 'sales.view'],
  ```
  Router menangani: autentikasi (`auth`), otorisasi (`perm` → RBAC), CSRF (non-GET), lalu memanggil handler.
- **Request/Response** dibungkus class (`App\Core\Request`, `Response::redirect/json/abort`).
- **View** = template PHP di `app/Views`, dirender `App\Core\View::render($template, $data, $layout)`. Layout utama `layouts/app.php` (sidebar + header), login memakai `layouts/auth.php`.
- **Model** = class statis tipis di `app/Models` yang memakai `App\Core\Database` (PDO prepared statement, helper `fetch/fetchAll/fetchValue/insert/update/transaction/lockRow`).
- **Service** untuk logika lintas modul: `ActivityLogger`, `NumberSequence` (penomoran dokumen), `StockService` (satu-satunya pintu perubahan stok + kartu stok, batch 3), `PaymentService` (status pembayaran/hutang/piutang + kas otomatis, batch 3), dan pada batch berikutnya `CashService`. Model `Sale` & `DeliveryOrder` (batch 4) menangani invoice & surat jalan, termasuk transaksi pengiriman yang memanggil `StockService` untuk mutasi `out`.

## 2. Konfigurasi & Lingkungan

- `config/config.php` membaca environment variable (`getenv`) dengan default aman; `.env` di root dimuat oleh `app/bootstrap.php` (tanpa menimpa env yang sudah ada).
- Variabel penting: `APP_DEBUG`, `APP_BASE_URL` (kosong = deteksi otomatis dari `SCRIPT_NAME`), `DB_*`, `SESSION_SAVE_PATH`.
- CSS **precompiled** di `public/assets/css/app.css` (Tailwind CLI build dari `resources/app.css` + `tailwind.config.js`) sehingga aplikasi tetap rapi tanpa internet. Font & ikon memakai Google Fonts/Material Symbols bila online.

## 3. Design System (dari `dashboard.html`)

- Token warna `light-*` (primary `#0037B0`, secondary `#006A61`, surface `#FAF8FF`, outline `#C4C5D7`, error `#BA1A1A`), `warning-container`, dsb.
- Tipografi: `Red Hat Text` (headline/title), `Instrument Sans` (body/label), `Source Code Pro` (mono).
- Skala spacing `gutter-xs..xl`, radius `sm/DEFAULT/md/lg/xl/full`.
- Komponen: sidebar gelap-terang 264px, header utilitas, kartu KPI 4 kolom, grafik batang mutasi 7 hari, panel hutang/piutang, tabel tab (Mutasi / PO-Penerimaan Barang / Invoice-SJ), badge status.

## 4. Skema Database

Skema lengkap ada di `database/schema.sql` — 16 tabel InnoDB `utf8mb4`:

| Kelompok | Tabel |
|---|---|
| Master & auth | `users`, `settings`, `suppliers`, `buyers`, `categories`, `units`, `products` |
| Pembelian | `purchases`, `purchase_items`, `goods_receipts`, `goods_receipt_items` |
| Penjualan | `sales`, `sale_items`, `delivery_orders`, `delivery_order_items` |
| Keuangan & stok | `payments`, `cash_transactions`, `stock_adjustments`, `stock_movements` |
| Pendukung | `number_sequences`, `activity_logs` |

Catatan desain:
- Semua kolom uang `DECIMAL(15,2)`; qty `INT`.
- FK `ON DELETE RESTRICT` untuk data transaksi, `SET NULL` untuk `created_by` agar riwayat tidak hilang saat user dinonaktifkan.
- `stock_movements.reference_type`: `goods_receipt | delivery_order | adjustment | opening | sale`.
- `number_sequences` unik per (`prefix`, `period` YYYYMM) dan dikunci `SELECT ... FOR UPDATE` di dalam transaksi → nomor dokumen berurutan tanpa duplikat.

## 5. Konvensi Penomoran Dokumen

| Dokumen | Prefix | Contoh |
|---|---|---|
| Purchase Order | `PO` | `PO-202612-001` |
| Penerimaan Barang | `PB` | `PB-202612-001` |
| Invoice Penjualan | `INV` | `INV-202612-001` |
| Surat Jalan | `SJ` | `SJ-202612-001` |
| Pembayaran | `PAY` | `PAY-202612-001` |
| Penyesuaian Stok | `ADJ` | `ADJ-202612-001` |
| Retur ke Supplier | `RTS` | `RTS-202612-001` |
| Retur dari Pembeli | `RTP` | `RTP-202612-001` |

## 6. Rencana Route (aktif bertahap)

| Route | Modul | Batch |
|---|---|---|
| `login`, `logout` | Auth | 1 ✅ |
| `dashboard` | Ringkasan | 1 ✅ |
| `products`, `categories`, `units`, `suppliers`, `buyers`, `users`, `settings` (+ `.store/.update/.delete`) | Master data | 2 ✅ |
| `purchases` (+ `.store/.update/.delete/.show`), `receipts` (+ `.create/.store/.show`), `payments` (+ `.store`, tab hutang & piutang) | Pembelian, Penerimaan Barang & Hutang/Piutang | 3 ✅ |
| `sales` (+ `.store/.update/.delete/.show`), `deliveries` (+ `.create/.store/.show`), `payments` (tab piutang) | Penjualan & Surat Jalan | 4 ✅ |
| `stock-movements` (+ `.card`), `stock-adjustments` (+ `.store/.show`), `cash` (+ `.store/.delete`) | Mutasi & Kartu Stok, Stock Opname, Arus Kas | 5 ✅ |
| `print.invoice`, `print.receipt`, `print.delivery`, `print.report`, `print.stock-card`, `print.stock-adjustment`, `reports`, `reports.export` | Dokumen Cetak PDF (dompdf) & Laporan (+CSV) | 6 ✅ |
| `returns`, `sale-returns` (+ `.create/.store/.show/.post/.void/.settle/.delete`), `purchase-returns` (+ `.create/.store/.show/.post/.void/.settle/.delete`), `print.sale-return`, `print.purchase-return`, `reports` tab **Retur** | Retur ke Supplier (RTS) & Retur dari Pembeli (RTP) | 7 ✅ |
| `sales` (diskon per item + diskon invoice), `print.invoice` (kolom diskon per item) | Diskon Invoice: per item **atau** global | 7b ✅ |
| `sales-persons` (+ `.store/.update/.delete`), `settings` (blok komisi), `reports` tab **Komisi Sales**, `reports.export?tab=commissions`, `commissions` (daftar/status), `commissions.create/.store/.show/.delete`, `print.commission` | Master Sales Person, Mesin Komisi (5 mode) & Pembayaran Komisi per Invoice | 8 ✅ |
| `settings` (nominal komisi global), `sales` (input nominal manual), `reports` tab **Komisi Sales** (kolom nominal) | Mode Komisi **Nominal per invoice** (bukan persentase) | 8b ✅ |

Menu di `config/menu.php` sudah memuat semua item; item dengan `enabled: false` menampilkan halaman placeholder sampai batch-nya diaktifkan.

## 7. Keamanan

- Password: `password_hash(PASSWORD_DEFAULT)` (bcrypt) + rehash otomatis saat login.
- Session: cookie `httponly`, `samesite=Lax`, `secure` otomatis di HTTPS, regenerasi ID saat login, destroy saat logout.
- CSRF token per-sesi pada semua form POST (field `_token` / header `X-CSRF-Token`), diverifikasi `hash_equals`.
- Semua query memakai prepared statement (PDO, emulasi dimatikan).
- Output HTML di-escape lewat helper `e()`.
- Error internal ditangkap `ExceptionHandler`, dicatat ke `storage/logs/app-error.log`, pengguna hanya melihat pesan umum (kecuali `APP_DEBUG=true`).
- Proteksi folder internal lewat `.htaccess` (Apache) dan `router.php` (dev server).

## 8. Strategi Pengujian (lingkungan sandbox)

Karena tidak tersedia ekstensi PHP asli di sandbox, pengujian dijalankan dengan:
1. **Lint AST** semua file PHP (`php-parser` via Node) — memastikan tidak ada syntax error.
2. **PHP 8.3 WASM** (`@php-wasm/node`) + **MySQL 5.7** lokal untuk menjalankan installer, login, dashboard, dan skenario transaksi (dengan harness request di `tests/` yang mensimulasikan `$_GET/$_POST/$_SERVER`).
3. Hasil per batch dicatat di `docs/progress.md`.
