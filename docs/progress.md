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
| 4 | Penjualan, surat jalan parsial, mutasi OUT, piutang & pembayaran | ✅ Selesai |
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

## Batch 4 — Penjualan, Surat Jalan, Piutang & Pembayaran ✅

**Tanggal:** 2026-12-17

### Hasil
- **Model baru:** `Sale` (paginate/find/items/create/update/delete/deliveries) dan `DeliveryOrder` (paginate/find/items/`deliver()`).
- **Invoice Penjualan** (`sales`, `sales.show`, `sales.store`, `sales.update`, `sales.delete`) — nomor `INV-YYYYMM-XXX`; form multi-item dinamis dengan default harga otomatis sesuai tipe buyer (`retail` → `sell_price_retail`, `grosir` → `sell_price_wholesale`), pilihan tipe harga manual (retail/grosir) yang mengisi ulang harga baris, diskon, jatuh tempo, catatan; total realtime di sisi klien; filter cari + buyer + status kirim + status bayar; halaman detail menampilkan item (qty/terkirim/sisa), riwayat surat jalan, ringkasan tagihan, form terima pembayaran, dan riwayat pembayaran. **Invoice tidak mengubah stok.** Ubah invoice hanya saat `delivery_status = pending` dan total baru tidak boleh lebih kecil dari pembayaran yang sudah masuk; hapus invoice hanya bila belum ada surat jalan & pembayaran.
- **Surat Jalan / Delivery Order** (`deliveries`, `deliveries.create`, `deliveries.store`, `deliveries.show`) — nomor `SJ-YYYYMM-XXX`; pilih invoice yang masih `pending`/`partial`, isi qty kirim per item (boleh sebagian), nama supir, nomor kendaraan, catatan; `DeliveryOrder::deliver()` berjalan dalam satu transaksi: kunci invoice & item → tolak qty melebihi sisa pesanan → insert `delivery_orders` + `delivery_order_items` → `StockService::record(..., 'out', ...)` (validasi stok cukup + kurangi `current_stock` + kartu stok OUT) → `sale_items.qty_delivered += qty` → update `sales.delivery_status` (`pending` → `partial` → `delivered`). Bila stok kurang, seluruh transaksi dibatalkan (rollback) tanpa meninggalkan surat jalan/mutasi. Halaman detail surat jalan berbentuk **lembar cetak A4** (kop perusahaan, buyer & alamat, referensi invoice, supir & kendaraan, tabel qty tanpa harga, tanda tangan Pengirim/Supir/Penerima, catatan "Barang telah diterima dalam kondisi baik dan cukup") dengan tombol Cetak (`window.print()`). **Tidak ada harga jual di surat jalan** (tidak ada kolom harga, tidak ada teks "Rp").
- **Piutang & Pembayaran** — memakai kembali halaman *Hutang & Piutang* (`payments`, tab `sale`) dan `PaymentService` dari Batch 3: `reference_type = sale`, tipe otomatis `dp`/`installment`/`full`, nomor `PAY-YYYYMM-XXX`, overpayment & pembayaran atas tagihan lunas ditolak, `cash_transactions` tipe `in` kategori `penjualan` otomatis. Form pembayaran tersedia di detail invoice maupun modal di halaman Piutang.
- **Controller baru:** `SaleController`, `DeliveryController`; **View baru:** `sales/index`, `sales/show`, `deliveries/index`, `deliveries/create`, `deliveries/show`.
- **Route & menu:** 9 route baru (`sales` + `.store/.show/.update/.delete`, `deliveries` + `.create/.store/.show`); menu *Penjualan & Invoice* dan *Surat Jalan* diaktifkan (`enabled: true`), badge `sale_open` menghitung invoice `pending`/`partial`; CSS Tailwind di-rebuild.
- **RBAC:** `sales` dapat membuat/mengubah/menghapus invoice, melihat surat jalan (`deliveries`, `deliveries.show`), dan mencatat pembayaran piutang; 403 untuk `deliveries.create`/`deliveries.store` (butuh `deliveries.manage`) serta seluruh modul pembelian. `gudang` dapat melihat & memproses surat jalan (`deliveries`, `deliveries.create`, `deliveries.store`, `deliveries.show`) tanpa akses ke halaman invoice (403) dan tanpa harga di form surat jalan; 403 untuk POST `sales.store`. Di detail invoice, tombol *Kirim Barang* hanya muncul bagi `deliveries.manage`, tombol *Ubah Invoice* hanya bagi `sales.manage`, form pembayaran hanya bagi `payments.manage`.

### Pengujian (PHP 8.3 WASM + MySQL 5.7, database di-reset dari nol)
- Lint AST 75 file PHP → **0 error**. Semua halaman baru (sales, sales?edit, sales.show id 1/2/3/5, deliveries, deliveries.create kosong & dengan sale_id 1/2/3/5, deliveries.show) → **HTTP 200**, HTML valid (0 tag rusak).
- **Invoice → Surat Jalan penuh:** invoice 2 item (grosir) + diskon 10.000 → `INV-202612-003` (subtotal 930.000, total 920.000, `pending`/`unpaid`; stok belum berubah). Pengiriman penuh (2 tahap: 2+1 lalu 3+1) → `SJ-202612-002` & `SJ-202612-003`, stok BRS-05 90→88→85, MYK-02 50→49→48, `qty_delivered = qty`, invoice `delivered`.
- **Pengiriman parsial:** `SJ-202612-002` qty 2 & 1 → invoice `partial`, `qty_delivered` 2 & 1; detail SJ menampilkan "Sisa menyusul" dan tidak memuat "Rp" sama sekali (0 kemunculan).
- **Over-delivery** (kirim 6 > sisa 5) ditolak "Qty kirim untuk Beras Premium 5kg (BRS-05) melebihi sisa pesanan (5)" dengan input supir/kendaraan/catatan dipertahankan.
- **Validasi stok kurang:** invoice KOP-01 (stok 0) qty 3 → kirim 1 ditolak "Stok tidak cukup untuk Kopi Bubuk 200g (KOP-01). Tersedia: 0, dibutuhkan: 1." tanpa row SJ/mutasi (rollback, status invoice tetap `pending`, stok tetap 0). Invoice MYK-02 qty 60 → kirim 50 ditolak (tersedia 48), lalu kirim 48 → `SJ-202612-004`, stok 48→0, invoice `partial` (sisa 12), mutasi OUT `stock_before 48 → stock_after 0`.
- **Pembayaran piutang:** DP 300.000 (`dp`) → `PAY-202612-010`, sisa 620.000, `partial`; overpayment 700.000 ditolak "melebihi sisa tagihan (Rp 620.000)"; cicilan 120.000 (`installment`, `PAY-202612-011`); pelunasan 500.000 (`full`, `PAY-202612-012`) → invoice `paid`, sisa 0; 3 baris kas masuk (kategori `penjualan`) terbentuk. Pembayaran invoice 4 (45.000) dari halaman Piutang → `PAY-202612-013` (`full`, `paid`). Halaman Piutang setelahnya tidak lagi menampilkan invoice lunas.
- **Edit & hapus invoice:** edit invoice `pending` total < yang sudah dibayar ditolak; total baru > dibayar → status dihitung ulang menjadi `partial`; invoice `delivered` → redirect dengan pesan tidak dapat diubah; hapus invoice tanpa SJ/bayar berhasil (`INV-202612-006`), hapus invoice berbayar/bersurat jalan ditolak.
- **Validasi form:** buyer tidak ada, jatuh tempo < tanggal penjualan, diskon non-numerik, produk duplikat, tanpa item, qty 0, qty kirim negatif, semua qty 0, nama supir > 100 karakter, tanggal tidak valid → semua ditolak dengan pesan; isian lama dikembalikan ke form.
- **Filter & pencarian:** `sales?delivery_status=partial` (1 invoice), `sales?payment_status=paid` (3 invoice), `sales?q=Grosir` (3 invoice), `deliveries?q=Budi` (0 setelah data berubah) & daftar SJ 4 baris, `sales?highlight=3` menyorot baris. Badge sidebar `sale_open` sesuai jumlah invoice belum terkirim lengkap.
- **RBAC:** `sales` → 200 untuk sales, sales.show, deliveries, deliveries.show; 403 untuk deliveries.create, POST deliveries.store, purchases, receipts; POST sales.store → 302 (boleh), POST deliveries.store → 403. `gudang` → 200 untuk deliveries, deliveries.create, deliveries.show (form surat jalan tanpa "Rp"), POST deliveries.store (stok kurang → pesan & rollback); 403 untuk sales, sales.show, POST sales.store; menu tidak menampilkan Penjualan & Invoice bagi gudang.
- Dashboard tetap HTTP 200.

### Catatan
- Surat jalan memakai `StockService::record(..., 'out', ...)` sehingga validasi stok cukup, pengurangan `current_stock`, dan kartu stok (`stock_before`/`stock_after`) dijamin konsisten dan atomik bersama insert surat jalan.
- Tidak ada perubahan skema database pada batch ini — tabel `sales`, `sale_items`, `delivery_orders`, `delivery_order_items` sudah ada sejak Batch 1.
- Harga default baris di form invoice mengikuti tipe buyer; pengguna tetap bisa mengubah tipe harga (retail/grosir) atau mengetik harga manual — harga manual yang sudah diisi tidak ditimpa saat ganti barang.

## Batch 5 — Stock Opname, Kartu Stok, Kas ✅

**Tanggal:** 2026-12-17

### Hasil
- **Model baru:** `StockMovement` (`paginate`, `summary`, `card`, `recentForProduct`, `typeLabel`, `referenceLabel`, `referenceTone`), `StockAdjustment` (`find`, `paginate`, `create`), `CashTransaction` (`ledger`, `overallSummary`, `createManual`, `deleteManual`, `find`, `categories`, `categoryLabel`, `categoryTone`, konstanta `AUTO_CATEGORIES`/`MANUAL_CATEGORIES`).
- **Stock Opname** (`stock-adjustments`, `stock-adjustments.store`, `stock-adjustments.show`) — nomor `ADJ-YYYYMM-XXX`; form pilih barang (menampilkan stok saat ini), tanggal, jenis `out` (kurangi) / `in` (tambah), qty, alasan wajib; pratinjau JS live stok setelah penyesuaian + peringatan "Stok tidak cukup" sebelum submit. `StockAdjustment::create()` berjalan dalam satu transaksi: kunci baris produk → nomor ADJ → insert `stock_adjustments` → `StockService::record(type in/out, reference_type 'adjustment', notes 'Penyesuaian ADJ-… — alasan', movement_date = tanggal penyesuaian)` → update `current_stock`. Stok kurang / qty melebihi stok → transaksi rollback, error dikembalikan ke field qty + flash, isian lama dipertahankan. Detail penyesuaian (`stock-adjustments.show`) berbentuk lembar bukti A4 (kop perusahaan, barang, jenis, qty, stok sebelum → sesudah, alasan, user, kolom tanda tangan, tombol Cetak `window.print()`). Daftar riwayat: filter cari (No. ADJ / SKU / nama / alasan) + barang + jenis, pagination 15/hal, kolom stok sebelum/sesudah diambil dari `stock_movements` referensi penyesuaian.
- **Mutasi & Kartu Stok** (`stock-movements`, `stock-movements.card`) — daftar seluruh mutasi stok (GRN, surat jalan, penyesuaian, stok awal) dengan 4 kartu ringkasan sesuai filter (total qty masuk = `in` + `adjustment`, total qty keluar = `out`, jumlah mutasi, jumlah barang terdampak); filter cari + barang + tipe + sumber + rentang tanggal; pagination 20/hal; tiap baris menampilkan stok sebelum/sesudah, badge tipe, sumber + nomor dokumen (GRN / SJ / ADJ / no. PO / no. invoice), catatan, user, dan tautan kartu stok barang. **Kartu Stok** per barang: pilih barang + rentang tanggal (tanggal terbalik ditukar otomatis; default barang pertama), baris Saldo Awal, mutasi kronologis dengan kolom Masuk/Keluar/Saldo berjalan (dihitung ulang dari saldo awal), baris Saldo Akhir, ringkasan total masuk/keluar/saldo akhir, tombol Cetak A4.
- **Arus Kas** (`cash`, `cash.store`, `cash.delete`) — 3 kartu ringkasan keseluruhan (total kas masuk, total kas keluar, saldo kas) + buku kas dengan saldo berjalan (`running_before`/`running_after` per baris, urutan terbaru di atas, pagination 25/hal) dan ringkasan masuk/keluar/saldo sesuai filter; filter cari + jenis + kategori + sumber (otomatis/manual) + rentang tanggal (tanggal terbalik ditukar); badge sumber **Otomatis** (dengan nomor `PAY-…`) vs **Manual**. Form **Catat Transaksi Manual** (tanggal, jenis `in`/`out`, kategori manual `operasional`/`gaji`/`transport`/`modal`/`lainnya`, jumlah, keterangan) — `reference_type = 'manual'`; hanya transaksi manual yang bisa dihapus, transaksi otomatis dari pembayaran ditolak dengan pesan. Transaksi otomatis dari `PaymentService` kini mencantumkan nomor pembayaran di keterangan (`Pembayaran penjualan INV-… (PAY-…)` / `Pembayaran pembelian PO-… (PAY-…)`).
- **Controller baru:** `StockMovementController`, `StockAdjustmentController`, `CashController`. **View baru:** `stock_movements/{index,card}`, `stock_adjustments/{index,show}`, `cash/index`.
- **Route & menu:** 8 route baru (`stock-movements`, `stock-movements.card`, `stock-adjustments` + `.store/.show`, `cash` + `.store/.delete`); menu *Arus Kas*, *Mutasi & Kartu Stok*, *Stock Opname* diaktifkan (`enabled: true`).
- **RBAC:** `gudang` mendapat akses penuh mutasi/kartu stok dan stock opname (`stock.view`, `stock.adjust` — 200 untuk daftar, kartu, form, simpan, detail) dan 403 untuk halaman kas. `sales` mendapat `cash.view` → bisa melihat halaman Arus Kas (tanpa form transaksi manual & tanpa tombol hapus), 403 untuk mutasi/kartu stok/stock opname. Hapus transaksi kas butuh `cash.manage` (hanya admin/owner).
- CSS Tailwind di-rebuild (19.1 KB); aturan cetak `@media print` (`.no-print`, `.print-page`, A4) sudah tersedia sejak Batch 1.

### Pengujian (PHP 8.3 WASM + MySQL 5.7, database di-reset dari nol)
- Lint AST 86 file PHP → **0 error**. Semua halaman baru (stock-movements, stock-movements.card, stock-adjustments, stock-adjustments.show, cash) → **HTTP 200**, HTML valid (0 tag rusak / 0 tag tak tertutup).
- **Stock opname:** BRS-05 stok 80 → penyesuaian `out` qty 5 (alasan "Rusak kena air") → `ADJ-202612-001`, stok 80 → 75, mutasi `out` reference `adjustment` (`stock_before 80 → stock_after 75`), flash "Stok Beras Premium 5kg dikurangi 5 unit: 80 → 75"; MYK-02 50 → `in` 12 → `ADJ-202612-002`, stok 62, kartu stok menampilkan urutan kronologis dengan saldo berjalan benar. Detail `stock-adjustments.show` menampilkan stok sebelum 80 & sesudah 75, alasan, user, dan tombol kartu stok.
- **Validasi stock opname:** produk kosong, tanggal tidak valid, jenis tidak valid, qty 0, alasan kosong → semua ditolak dengan pesan field masing-masing & isian lama kembali; qty 999999 → "Stok tidak cukup untuk Beras Premium 5kg (BRS-05). Tersedia: 75, dibutuhkan: 999999." tanpa meninggalkan penyesuaian/mutasi (rollback).
- **Kartu stok:** BRS-05 sebelum penyesuaian → Saldo Awal 0, GRN +100, SJ −20, Saldo Akhir 80; setelah penyesuaian → Saldo Akhir 75; filter tanggal `date_from=2026-12-17&date_to=2026-12-17` → saldo awal dihitung dari mutasi sebelumnya, saldo akhir 75; tanggal terbalik ditukar otomatis; produk tanpa parameter → default barang pertama; `product_id=999999` → halaman tetap 200.
- **Mutasi & filter:** daftar memuat GRN (Masuk), SJ (Keluar), ADJ; filter `type=in` hanya baris masuk (+ penyesuaian masuk), `type=out` hanya keluar, `reference_type=adjustment|goods_receipt`, `product_id=1`, `q=…`, `date_from`/`date_to` → hasil sesuai; ringkasan total masuk/keluar/mutasi/barang mengikuti filter.
- **Kas — transaksi manual:** keluar 250.000 (operasional, "Bayar listrik toko") → tercatat `reference_type=manual`, highlight baris; masuk 1.000.000 (modal) → saldo berjalan naik; ringkasan total masuk/keluar/saldo & ringkasan filter cocok dengan hitungan tangan. Validasi: tanggal kosong, kategori otomatis (`penjualan`) ditolak untuk transaksi manual, jumlah 0, keterangan kosong → semua ditolak dengan pesan & isian kembali.
- **Kas — perlindungan transaksi otomatis:** hapus transaksi otomatis (dari payment) ditolak "Transaksi kas otomatis dari pembayaran tidak dapat dihapus…"; hapus transaksi manual berhasil dan saldo dihitung ulang. Pembayaran baru atas `INV-202612-002` lewat `payments.store` → baris kas masuk baru `Pembayaran penjualan INV-202612-002 (PAY-202612-003)`.
- **Filter kas:** `type=in`, `type=out`, `source=manual`, `source=auto`, `category=modal`, `q=modal`, rentang tanggal, `page=2` → hasil dan ringkasan filter sesuai; `date_from`/`date_to` terbalik ditukar.
- **RBAC:** `gudang` → 200 untuk stock-movements, stock-movements.card, stock-adjustments, POST stock-adjustments.store (berhasil simpan); 403 untuk cash & POST cash.store. `sales` → 200 untuk cash (form manual & tombol hapus tidak dirender), 403 untuk stock-movements, stock-movements.card, stock-adjustments, stock-adjustments.show, POST stock-adjustments.store, POST cash.store. Menu sidebar menyesuaikan role.
- Dashboard tetap HTTP 200.

### Catatan
- Arah mutasi penyesuaian mengikuti `stock_movements.type` (`in`/`out`) dengan `reference_type = 'adjustment'`; ringkasan mutasi & kartu stok menghitung `type IN ('in','adjustment')` sebagai masuk (konsisten dengan dashboard).
- Saldo berjalan kartu stok dihitung ulang dari saldo awal tiap periode (bukan sekadar membaca `stock_before` tersimpan), sehingga tetap akurat meski mutasi dicatat dengan tanggal mundur (seperti penyesuaian bertanggal lampau).
- Nomor urut `ADJ` memakai `NumberSequence::next('ADJ', tanggalPenyesuaian)` di dalam transaksi yang sama dengan mutasi stok.
- Tidak ada perubahan skema database pada batch ini — tabel `stock_adjustments`, `stock_movements`, `cash_transactions` sudah ada sejak Batch 1.

## Batch 6 — Dokumen Cetak & Laporan ⏳

Rencana: template cetak Invoice, GRN, Surat Jalan (A4, tombol print); laporan pembelian/penjualan/hutang/piutang/kas/stok dengan filter periode & ekspor CSV.
