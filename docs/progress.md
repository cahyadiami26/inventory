# Progres Pengerjaan — StokFlow

Pengerjaan dilakukan per batch. Setiap batch diakhiri dengan commit & push ke branch, lalu menunggu konfirmasi sebelum lanjut.

Status legenda: ✅ selesai · 🚧 sedang berjalan · ⏳ belum mulai

---

## Ringkasan Batch

| Batch | Lingkup | Status |
|---|---|---|
| 1 | Fondasi: skema DB, core, auth/RBAC, installer, layout dashboard | ✅ Selesai |
| 2 | Master data (barang, kategori, satuan, supplier, buyer, pengguna, pengaturan) | ✅ Selesai |
| 3 | Pembelian, GRN parsial, mutasi IN, hutang & pembayaran | ⏳ Menunggu konfirmasi |
| 4 | Penjualan, surat jalan parsial, mutasi OUT, piutang & pembayaran | ⏳ |
| 5 | Stock opname, kartu stok, arus kas | ⏳ |
| 6 | Dokumen cetak (Invoice, GRN, Surat Jalan) & laporan | ⏳ |

---

## Batch 1 — Fondasi & Autentikasi ✅

**Tanggal:** 2026-12-17

### Hasil
- `database/schema.sql`: 16 tabel lengkap sesuai rancangan (users, settings, suppliers, buyers, categories, units, products, purchases, purchase_items, goods_receipts, goods_receipt_items, sales, sale_items, delivery_orders, delivery_order_items, payments, cash_transactions, stock_adjustments, stock_movements, number_sequences, activity_logs) — InnoDB `utf8mb4`, FK & index.
- `database/install.php`: installer web/CLI — membuat database, menjalankan schema, membuat 4 akun default (`admin/owner/gudang/sales`, password `password`), seed master + contoh transaksi (1 PO lunas+GRN penuh, 1 PO pending, 1 invoice grosir terkirim+DP 50%, 1 invoice retail pending).
- Core: `Database` (PDO singleton + transaksi + lock), `Request`, `Response`, `Router` (auth/perm/CSRF), `Session`, `Auth` (RBAC), `Csrf`, `View`, `ExceptionHandler`, `helpers`.
- Halaman **Login** (POST + CSRF + pesan error umum) dan **Logout**.
- Layout utama sesuai `dashboard.html`: sidebar 264px dengan menu bergrup, header utilitas, badge dinamis, avatar & role; CSS Tailwind **precompiled** (`public/assets/css/app.css`) memakai design token referensi (tanpa CDN Tailwind).
- **Dashboard dinamis** sepenuhnya dari database: 4 kartu KPI (nilai persediaan, PO menunggu GRN, siap surat jalan, sisa piutang & hutang), grafik batang mutasi 7 hari, ringkasan hutang/piutang, tabel tab (mutasi stok, PO & GRN parsial, invoice & surat jalan).
- Halaman placeholder untuk menu modul yang belum aktif (menampilkan info modul & link dokumentasi).
- Keamanan: bcrypt, CSRF, session httponly/samesite, prepared statement, proteksi folder internal (`.htaccess` + `router.php`), `.gitignore`, `.env.example`.
- Dokumentasi: `README.md`, `docs/cara-kerja-sistem.md`, `docs/rancangan.md`, `docs/rancangan-sistem.md`, `docs/progress.md`.

### Pengujian
- Lint AST seluruh file PHP (`php-parser`): **OK, 0 error**.
- PHP 8.3 WASM + MySQL 5.7: installer sukses; verifikasi data seed (4 users, 6 produk, 2 PO, 2 sales, 2 payments, 5 mutasi stok, stok sesuai hitungan); login POST dengan CSRF → redirect dashboard; GET dashboard → HTTP 200 dengan data nyata (nilai persediaan, PO/INV, mutasi).
- Halaman login tanpa sesi → redirect ke login; akses dashboard tanpa login → redirect login.

### Catatan / Batasan
- Modul selain dashboard/login masih placeholder (diaktifkan di batch berikutnya).
- Font Google/Material Symbols dimuat dari internet bila tersedia; tanpa internet layout tetap berfungsi (fallback font sistem).
- Produk dengan stok 0 dan `min_stock > 0` akan muncul di hitungan "stok menipis"; perilaku ini akan dilengkapi di modul laporan stok.

---

## Batch 2 — Master Data ✅

**Tanggal:** 2026-12-17

### Hasil
- **Barang & Satuan** (`products`): daftar dengan pencarian (nama/SKU), filter kategori & status stok (menipis/habis), pagination 15/hari, badge status stok (Aman/Menipis/Habis), form tambah/ubah/hapus inline.
  - Stok awal opsional saat tambah barang → dicatat sebagai mutasi `opening` di `stock_movements` agar kartu stok konsisten; `current_stock` **tidak** bisa diubah langsung dari form edit barang.
  - Harga beli hanya ditampilkan untuk role yang punya `cost.view` (admin/owner); role `gudang` & `sales` tidak melihat kolom harga beli (sesuai rancangan).
  - Hapus barang ditolak bila sudah dipakai transaksi/mutasi (menyarankan nonaktifkan).
- **Kategori** (`categories`) & **Satuan** (`units`): CRUD sederhana + jumlah barang per kategori/satuan + proteksi hapus bila masih dipakai barang. Diakses lewat tab di halaman Barang & Satuan.
- **Supplier** (`suppliers`): CRUD + pencarian + kolom total PO & sisa hutang per supplier + proteksi hapus bila ada riwayat pembelian.
- **Buyer / Pelanggan** (`buyers`): CRUD + filter tipe (retail/grosir) + pencarian + limit kredit + kolom piutang berjalan + proteksi hapus bila ada riwayat penjualan.
- **Pengguna** (`users`): CRUD + reset password terpisah + role & status aktif/nonaktif; guard: tidak bisa menonaktifkan/menghapus akun sendiri, tidak bisa mengubah role admin/owner aktif terakhir, tidak bisa hapus pengguna yang punya riwayat transaksi.
- **Pengaturan** (`settings`): nama/alamat/telepon/email perusahaan (upsert ke tabel `settings`) + pratinjau kop dokumen; nilai ini dibaca `company_info()` untuk kop cetak & header.
- Infrastruktur baru: `App\Core\Controller` (base: render, redirect, flash, form state), `App\Core\Validator` (required/max/min/int/numeric/decimal/email/date/in/unique/exists), helper `form_error()`, `old()`, `selected()`, `checked()`, `Response::redirectWithErrors()`, `Session::putErrors/takeErrors`, model `Product`, `Category`, `Unit`, `Supplier`, `Buyer`, `Setting`, partial `pagination` & `tabs-master`.
- Menu sidebar: item Barang & Satuan, Supplier, Buyer, Pengguna, Pengaturan diaktifkan (`enabled: true`) sesuai role.

### Pengujian (PHP 8.3 WASM + MySQL 5.7, database di-reset dari nol)
- Lint AST 52 file PHP → **0 error**.
- Semua halaman master (products, categories, units, suppliers, buyers, users, settings) → **HTTP 200**, data seed tampil, HTML valid (tanpa tag rusak).
- Buat barang dengan stok awal 25 → produk tersimpan + 1 mutasi `opening` (stock_before 0 → after 25).
- Validasi SKU duplikat → ditolak, redirect dengan pesan "sudah digunakan" & old input tetap terisi.
- Update barang, kategori, satuan, supplier, buyer, pengguna, settings → tersimpan; reset password → `password_verify()` cocok; checkbox/select `is_active=0` → tersimpan nonaktif.
- Proteksi hapus: barang dengan mutasi ditolak; kategori/satuan dipakai barang ditolak; supplier dengan PO ditolak; buyer dengan penjualan ditolak; pengguna dengan riwayat ditolak; hapus diri sendiri ditolak; nonaktifkan diri sendiri ditolak; ubah role admin/owner aktif terakhir ditolak.
- Pencarian, filter stok habis/menipis, filter kategori, filter tipe buyer, pagination (17 data → 2 halaman: 1–15, 16–17) → sesuai.
- RBAC: `sales` bisa lihat barang (tanpa form tambah) & kelola buyer; 403 untuk suppliers/users/settings/categories; `gudang` hanya lihat barang (tanpa kolom harga beli & tanpa form) + 403 untuk buyers/suppliers/users; POST `users.store` oleh sales → 403.
- Flash message sukses tampil setelah redirect.

### Catatan
- `POST` untuk update/hapus memakai route terpisah (mis. `products.update`) agar seragam dengan pola form HTML + CSRF.
- Validasi `is_active` memakai `Request::bool()` sehingga nilai `"0"` dari select terbaca nonaktif dengan benar.

## Batch 3 — Pembelian & Penerimaan ⏳

Rencana: PO list/form/detail, GRN penuh & parsial, mutasi stok IN otomatis (transaksi DB + lock), hutang usaha, catat pembayaran + update status, kas keluar otomatis.

## Batch 4 — Penjualan & Surat Jalan ⏳

Rencana: Invoice list/form/detail (harga retail/grosir per tipe buyer), surat jalan penuh & parsial (tanpa harga), validasi stok, mutasi OUT, piutang usaha, pembayaran + kas masuk otomatis.

## Batch 5 — Stock Opname, Kartu Stok, Kas ⏳

Rencana: penyesuaian stok dengan alasan, mutasi/kartu stok per produk, halaman arus kas (otomatis + manual).

## Batch 6 — Dokumen Cetak & Laporan ⏳

Rencana: template cetak Invoice, GRN, Surat Jalan (A4, tombol print); laporan pembelian/penjualan/hutang/piutang/kas/stok dengan filter periode & ekspor CSV.
