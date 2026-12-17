# Progres Pengerjaan — StokFlow

Pengerjaan dilakukan per batch. Setiap batch diakhiri dengan commit & push ke branch, lalu menunggu konfirmasi sebelum lanjut.

Status legenda: ✅ selesai · 🚧 sedang berjalan · ⏳ belum mulai

---

## Ringkasan Batch

| Batch | Lingkup | Status |
|---|---|---|
| 1 | Fondasi: skema DB, core, auth/RBAC, installer, layout dashboard | ✅ Selesai |
| 2 | Master data (barang, kategori, satuan, supplier, buyer, pengguna, pengaturan) | ✅ Selesai |
| 3 | Pembelian, GRN parsial, mutasi IN, hutang & pembayaran | ✅ Selesai |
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

## Batch 3 — Pembelian, Penerimaan (GRN), Hutang & Pembayaran ✅

**Tanggal:** 2026-12-17

### Hasil
- **Service inti baru:**
  - `App\Services\StockService::record()` — satu-satunya pintu perubahan stok: kunci baris produk (`SELECT … FOR UPDATE`), validasi stok cukup untuk `out`, update `products.current_stock`, `buy_price_last` bila mutasi `in` dengan harga beli, insert `stock_movements` lengkap dengan `stock_before`/`stock_after`.
  - `App\Services\PaymentService` — logika status pembayaran terpusat untuk `purchase` & `sale`: `totalPaid()`, `statusFromAmounts()`, `recalculate()`, `record()` di dalam `Database::transaction` (kunci dokumen → tolak overpayment & tagihan lunas → tipe otomatis `dp`/`installment`/`full` → nomor `PAY-YYYYMM-XXX` → insert `payments` → hitung ulang `paid_amount`/`payment_status` → insert `cash_transactions` kas keluar untuk pembelian / kas masuk untuk penjualan), `remaining()`, `methodLabel()`, `typeLabel()`.
- **Purchase Order** (`purchases`, `purchases.show`, `purchases.store`, `purchases.update`, `purchases.delete`) — nomor `PO-YYYYMM-XXX`; form dinamis multi-item (tambah/hapus baris, harga beli terisi otomatis dari `buy_price_last`, subtotal/diskon/total realtime di sisi klien); filter cari + supplier + status GRN + status bayar; ubah PO hanya saat `receipt_status = pending` dan total baru tidak boleh lebih kecil dari pembayaran yang sudah masuk; hapus PO hanya bila belum ada GRN & pembayaran; halaman detail menampilkan item (qty pesan/diterima/sisa), riwayat GRN, ringkasan tagihan, form catat pembayaran, dan riwayat pembayaran. **PO tidak mengubah stok.**
- **Penerimaan Barang / GRN** (`receipts`, `receipts.create`, `receipts.store`, `receipts.show`) — nomor `GRN-YYYYMM-XXX`; pilih PO yang masih `pending`/`partial`, isi qty diterima per item (boleh 0, boleh sebagian); `GoodsReceipt::receive()` berjalan dalam satu transaksi: kunci PO & item → tolak qty melebihi sisa pesanan → insert `goods_receipts` + `goods_receipt_items` → `purchase_items.qty_received += qty` → `StockService::record(..., 'in', ..., unitCost: harga beli PO)` → update `purchases.receipt_status` (`pending` → `partial` → `received`). Tombol bantu "Isi semua sesuai sisa (terima penuh)" & "Kosongkan"; PO yang sudah lengkap menampilkan banner khusus, bukan form.
- **Hutang & Piutang** (`payments`, `payments.store`) — halaman bertab: Hutang Usaha (PO belum lunas) dan Piutang Usaha (invoice belum lunas); ringkasan total hutang & piutang; filter cari + status (`unpaid`/`partial`); penanda jatuh tempo terlewati; modal "Catat Pembayaran" (jumlah, metode cash/transfer/qris, tanggal, catatan) + tabel pembayaran terbaru. Pembayaran juga bisa dicatat langsung dari halaman detail PO. Overpayment & pembayaran atas tagihan lunas ditolak dengan pesan jelas; nominal/method/tanggal tervalidasi; error mengembalikan isian form.
- **Model baru:** `Purchase`, `GoodsReceipt`, `Payment`. **Controller baru:** `PurchaseController`, `ReceiptController`, `PaymentController`. **View baru:** `purchases/index`, `purchases/show`, `receipts/index`, `receipts/create`, `receipts/show`, `payments/index`.
- **Route & menu:** 11 route baru di `config/app.php`; menu *Purchase Order*, *Penerimaan (GRN)*, *Hutang & Piutang* diaktifkan (`enabled: true`), badge PO terbuka (`po_open`) kini terhitung untuk PO `pending`/`partial`; CSS Tailwind di-rebuild (18.2 KB).
- **RBAC:** `gudang` mendapat tambahan `payments.view` (hanya melihat daftar hutang usaha yang belum lunas — tanpa tombol bayar; permintaan tab piutang diarahkan ke hutang). `sales` tetap tidak bisa mengakses modul pembelian (403), dan halaman *Hutang & Piutang* bagi `sales` hanya menampilkan sisi piutang. `payments.store` memeriksa sisi dokumen: pembayaran pembelian butuh `purchases.view`, penjualan butuh `sales.view`. Kolom harga satuan/subtotal/total PO, ringkasan tagihan, dan form pembayaran disembunyikan untuk pengguna tanpa `cost.view`/`purchases.manage`/`payments.manage` (gudang melihat qty & status GRN saja).

### Pengujian (PHP 8.3 WASM + MySQL 5.7, database di-reset dari nol)
- Lint AST 66 file PHP → **0 error**. Seluruh halaman baru (purchases, purchases.show, purchases?edit, receipts, receipts.create, receipts.show, payments tab pembelian & penjualan) → **HTTP 200**, HTML valid (0 tag rusak).
- **PO → GRN penuh:** PO 2 item + diskon 50.000 → `PO-202612-003` (subtotal 760.000, total 710.000, status `pending`/`unpaid`; stok belum berubah). GRN penuh → `GRN-202612-003`; mutasi `in` tercatat (`stock_before`→`stock_after`), stok BRS-05 80→90 & ARM-01 0→5, `qty_received = qty_ordered`, PO `received`.
- **GRN parsial:** terima 4 dari 10 → `GRN-202612-002`, stok 80→84, PO `partial`; sisa diterima di GRN berikutnya (6 + 5) → PO `received`, stok 90 & 5. Over-receipt (11 > sisa 10) ditolak "melebihi sisa pesanan (10)" tanpa meninggalkan baris GRN/mutasi (transaksi rollback). GRN setelah PO `received` ditolak "Semua barang pada PO ini sudah diterima"; halaman form menampilkan banner "sudah diterima lengkap".
- **Harga beli terakhir:** GRN ARM-01 @31.000 → `buy_price_last` 28.000 → 31.000.
- **Hutang & pembayaran:** DP 200.000 → `PAY-202612-003` (tipe `dp`), PO `partial`, sisa 510.000, kas keluar 200.000; cicilan 100.000 (`installment`); pelunasan 410.000 (`full`) → PO `paid`, sisa 0; overpayment 600.000 ditolak "melebihi sisa tagihan (Rp 510.000)"; bayar setelah lunas ditolak "Tagihan ini sudah lunas". Semua pembayaran menulis `cash_transactions` (out / kategori `pembelian`) dengan referensi payment. Pembayaran piutang (`reference_type = sale`) dari halaman Hutang & Piutang berhasil melunasi INV-202612-001 & 002 (kas masuk). Setelah semua lunas, tab menampilkan "Tidak ada hutang/piutang usaha yang belum lunas".
- **Edit & hapus PO:** edit PO `pending` (ubah qty, ganti item, ubah supplier & diskon) → total dihitung ulang; form ubah terisi data lama dengan benar; PO `received` → redirect ke detail dengan pesan tidak dapat diubah; hapus PO tanpa GRN/bayar berhasil, hapus PO `received`/berbayar ditolak; edit PO dengan total baru < yang sudah dibayar ditolak, total baru > dibayar → status dihitung ulang menjadi `partial`.
- **Validasi:** supplier tidak ada, jatuh tempo < tanggal PO, diskon non-numerik, produk duplikat dalam satu PO, PO tanpa item, qty 0, GRN negatif, GRN semua 0, nominal 0, metode tidak valid, dokumen referensi tidak ada → semua ditolak dengan pesan; isian lama dikembalikan ke form.
- **Filter & pencarian:** `purchases?q=Agro` (1 hasil), filter `payment_status=unpaid`, `receipts?q=Tahap` (0 hasil), `receipts` (3 GRN), `receipts.create` tanpa parameter menampilkan daftar PO terbuka (pending/partial).
- **RBAC:** `sales` → 403 untuk purchases, purchases.show, receipts, receipts.create, POST purchases.store/receipts.store, POST payments.store (purchase); halaman payments untuk sales hanya menampilkan tab Piutang. `gudang` → 200 untuk purchases (tanpa form, tanpa kolom harga/total), purchases.show (tanpa harga/tagihan/form bayar), receipts, receipts.create, payments (hanya daftar hutang tanpa tombol bayar); 403 untuk POST purchases.store & POST payments.store.
- Lint ulang setelah perubahan terakhir → 0 error; dashboard tetap HTTP 200.

### Catatan
- Nomor urut `PO`/`GRN`/`PAY` memakai `NumberSequence::next()` di dalam transaksi (baris sequence dikunci `FOR UPDATE`), sehingga aman dari duplikasi.
- Stok hanya berubah lewat `StockService`; PO & invoice tidak pernah menyentuh `products.current_stock` secara langsung.
- Form pembayaran di halaman detail PO menampilkan pesan error dari service (mis. overpayment) dan mempertahankan nominal/metode/catatan yang diketik; modal di halaman Hutang & Piutang otomatis terbuka kembali dengan data lama bila validasi gagal.
- Baris form PO tanpa produk dipilih diabaikan (tidak dianggap error) agar baris kosong yang tersisa tidak menghalangi penyimpanan.

## Batch 4 — Penjualan & Surat Jalan ⏳

Rencana: Invoice list/form/detail (harga retail/grosir per tipe buyer), surat jalan penuh & parsial (tanpa harga), validasi stok, mutasi OUT, piutang usaha, pembayaran + kas masuk otomatis.

## Batch 5 — Stock Opname, Kartu Stok, Kas ⏳

Rencana: penyesuaian stok dengan alasan, mutasi/kartu stok per produk, halaman arus kas (otomatis + manual).

## Batch 6 — Dokumen Cetak & Laporan ⏳

Rencana: template cetak Invoice, GRN, Surat Jalan (A4, tombol print); laporan pembelian/penjualan/hutang/piutang/kas/stok dengan filter periode & ekspor CSV.
