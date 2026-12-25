# Progres Pengerjaan — StokFlow

Pengerjaan dilakukan per batch. Setiap batch diakhiri dengan commit & push ke branch, lalu menunggu konfirmasi sebelum lanjut.

Status legenda: ✅ selesai · 🚧 sedang berjalan · ⏳ belum mulai

---

## Ringkasan Batch

| Batch | Lingkup | Status |
|---|---|---|
| 1 | Fondasi: skema DB, core, auth/RBAC, installer, layout dashboard | ✅ Selesai |
| 2 | Master data (barang, kategori, satuan, supplier, buyer, pengguna, pengaturan) | ✅ Selesai |
| 3 | Pembelian, Penerimaan Barang parsial, mutasi IN, hutang & pembayaran | ✅ Selesai |
| 4 | Penjualan, surat jalan parsial, mutasi OUT, piutang & pembayaran | ✅ Selesai |
| 5 | Stock opname, kartu stok, arus kas | ⏳ |
| 6 | Dokumen cetak (Invoice, Penerimaan Barang, Surat Jalan) & laporan | ⏳ |

---

## Batch 1 — Fondasi & Autentikasi ✅

**Tanggal:** 2026-12-17

### Hasil
- `database/schema.sql`: 16 tabel lengkap sesuai rancangan (users, settings, suppliers, buyers, categories, units, products, purchases, purchase_items, goods_receipts, goods_receipt_items, sales, sale_items, delivery_orders, delivery_order_items, payments, cash_transactions, stock_adjustments, stock_movements, number_sequences, activity_logs) — InnoDB `utf8mb4`, FK & index.
- `database/install.php`: installer web/CLI — membuat database, menjalankan schema, membuat 4 akun default (`admin/owner/gudang/sales`, password `password`), seed master + contoh transaksi (1 PO lunas+Penerimaan Barang penuh, 1 PO pending, 1 invoice grosir terkirim+DP 50%, 1 invoice retail pending).
- Core: `Database` (PDO singleton + transaksi + lock), `Request`, `Response`, `Router` (auth/perm/CSRF), `Session`, `Auth` (RBAC), `Csrf`, `View`, `ExceptionHandler`, `helpers`.
- Halaman **Login** (POST + CSRF + pesan error umum) dan **Logout**.
- Layout utama sesuai `dashboard.html`: sidebar 264px dengan menu bergrup, header utilitas, badge dinamis, avatar & role; CSS Tailwind **precompiled** (`public/assets/css/app.css`) memakai design token referensi (tanpa CDN Tailwind).
- **Dashboard dinamis** sepenuhnya dari database: 4 kartu KPI (nilai persediaan, PO menunggu Penerimaan Barang, siap surat jalan, sisa piutang & hutang), grafik batang mutasi 7 hari, ringkasan hutang/piutang, tabel tab (mutasi stok, PO & Penerimaan parsial, invoice & surat jalan).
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

## Batch 3 — Pembelian, Penerimaan Barang, Hutang & Pembayaran ✅

**Tanggal:** 2026-12-17

### Hasil
- **Service inti baru:**
  - `App\Services\StockService::record()` — satu-satunya pintu perubahan stok: kunci baris produk (`SELECT … FOR UPDATE`), validasi stok cukup untuk `out`, update `products.current_stock`, `buy_price_last` bila mutasi `in` dengan harga beli, insert `stock_movements` lengkap dengan `stock_before`/`stock_after`.
  - `App\Services\PaymentService` — logika status pembayaran terpusat untuk `purchase` & `sale`: `totalPaid()`, `statusFromAmounts()`, `recalculate()`, `record()` di dalam `Database::transaction` (kunci dokumen → tolak overpayment & tagihan lunas → tipe otomatis `dp`/`installment`/`full` → nomor `PAY-YYYYMM-XXX` → insert `payments` → hitung ulang `paid_amount`/`payment_status` → insert `cash_transactions` kas keluar untuk pembelian / kas masuk untuk penjualan), `remaining()`, `methodLabel()`, `typeLabel()`.
- **Purchase Order** (`purchases`, `purchases.show`, `purchases.store`, `purchases.update`, `purchases.delete`) — nomor `PO-YYYYMM-XXX`; form dinamis multi-item (tambah/hapus baris, harga beli terisi otomatis dari `buy_price_last`, subtotal/diskon/total realtime di sisi klien); filter cari + supplier + status Penerimaan Barang + status bayar; ubah PO hanya saat `receipt_status = pending` dan total baru tidak boleh lebih kecil dari pembayaran yang sudah masuk; hapus PO hanya bila belum ada Penerimaan Barang & pembayaran; halaman detail menampilkan item (qty pesan/diterima/sisa), riwayat Penerimaan Barang, ringkasan tagihan, form catat pembayaran, dan riwayat pembayaran. **PO tidak mengubah stok.**
- **Penerimaan Barang** (`receipts`, `receipts.create`, `receipts.store`, `receipts.show`) — nomor `PB-YYYYMM-XXX`; pilih PO yang masih `pending`/`partial`, isi qty diterima per item (boleh 0, boleh sebagian); `GoodsReceipt::receive()` berjalan dalam satu transaksi: kunci PO & item → tolak qty melebihi sisa pesanan → insert `goods_receipts` + `goods_receipt_items` → `purchase_items.qty_received += qty` → `StockService::record(..., 'in', ..., unitCost: harga beli PO)` → update `purchases.receipt_status` (`pending` → `partial` → `received`). Tombol bantu "Isi semua sesuai sisa (terima penuh)" & "Kosongkan"; PO yang sudah lengkap menampilkan banner khusus, bukan form.
- **Hutang & Piutang** (`payments`, `payments.store`) — halaman bertab: Hutang Usaha (PO belum lunas) dan Piutang Usaha (invoice belum lunas); ringkasan total hutang & piutang; filter cari + status (`unpaid`/`partial`); penanda jatuh tempo terlewati; modal "Catat Pembayaran" (jumlah, metode cash/transfer/qris, tanggal, catatan) + tabel pembayaran terbaru. Pembayaran juga bisa dicatat langsung dari halaman detail PO. Overpayment & pembayaran atas tagihan lunas ditolak dengan pesan jelas; nominal/method/tanggal tervalidasi; error mengembalikan isian form.
- **Model baru:** `Purchase`, `GoodsReceipt`, `Payment`. **Controller baru:** `PurchaseController`, `ReceiptController`, `PaymentController`. **View baru:** `purchases/index`, `purchases/show`, `receipts/index`, `receipts/create`, `receipts/show`, `payments/index`.
- **Route & menu:** 11 route baru di `config/app.php`; menu *Purchase Order*, *Penerimaan Barang*, *Hutang & Piutang* diaktifkan (`enabled: true`), badge PO terbuka (`po_open`) kini terhitung untuk PO `pending`/`partial`; CSS Tailwind di-rebuild (18.2 KB).
- **RBAC:** `gudang` mendapat tambahan `payments.view` (hanya melihat daftar hutang usaha yang belum lunas — tanpa tombol bayar; permintaan tab piutang diarahkan ke hutang). `sales` tetap tidak bisa mengakses modul pembelian (403), dan halaman *Hutang & Piutang* bagi `sales` hanya menampilkan sisi piutang. `payments.store` memeriksa sisi dokumen: pembayaran pembelian butuh `purchases.view`, penjualan butuh `sales.view`. Kolom harga satuan/subtotal/total PO, ringkasan tagihan, dan form pembayaran disembunyikan untuk pengguna tanpa `cost.view`/`purchases.manage`/`payments.manage` (gudang melihat qty & status Penerimaan Barang saja).

### Pengujian (PHP 8.3 WASM + MySQL 5.7, database di-reset dari nol)
- Lint AST 66 file PHP → **0 error**. Seluruh halaman baru (purchases, purchases.show, purchases?edit, receipts, receipts.create, receipts.show, payments tab pembelian & penjualan) → **HTTP 200**, HTML valid (0 tag rusak).
- **PO → Penerimaan Barang penuh:** PO 2 item + diskon 50.000 → `PO-202612-003` (subtotal 760.000, total 710.000, status `pending`/`unpaid`; stok belum berubah). Penerimaan Barang penuh → `PB-202612-003`; mutasi `in` tercatat (`stock_before`→`stock_after`), stok BRS-05 80→90 & ARM-01 0→5, `qty_received = qty_ordered`, PO `received`.
- **Penerimaan Barang parsial:** terima 4 dari 10 → `PB-202612-002`, stok 80→84, PO `partial`; sisa diterima di Penerimaan Barang berikutnya (6 + 5) → PO `received`, stok 90 & 5. Over-receipt (11 > sisa 10) ditolak "melebihi sisa pesanan (10)" tanpa meninggalkan baris Penerimaan Barang/mutasi (transaksi rollback). Penerimaan Barang setelah PO `received` ditolak "Semua barang pada PO ini sudah diterima"; halaman form menampilkan banner "sudah diterima lengkap".
- **Harga beli terakhir:** Penerimaan Barang ARM-01 @31.000 → `buy_price_last` 28.000 → 31.000.
- **Hutang & pembayaran:** DP 200.000 → `PAY-202612-003` (tipe `dp`), PO `partial`, sisa 510.000, kas keluar 200.000; cicilan 100.000 (`installment`); pelunasan 410.000 (`full`) → PO `paid`, sisa 0; overpayment 600.000 ditolak "melebihi sisa tagihan (Rp 510.000)"; bayar setelah lunas ditolak "Tagihan ini sudah lunas". Semua pembayaran menulis `cash_transactions` (out / kategori `pembelian`) dengan referensi payment. Pembayaran piutang (`reference_type = sale`) dari halaman Hutang & Piutang berhasil melunasi INV-202612-001 & 002 (kas masuk). Setelah semua lunas, tab menampilkan "Tidak ada hutang/piutang usaha yang belum lunas".
- **Edit & hapus PO:** edit PO `pending` (ubah qty, ganti item, ubah supplier & diskon) → total dihitung ulang; form ubah terisi data lama dengan benar; PO `received` → redirect ke detail dengan pesan tidak dapat diubah; hapus PO tanpa Penerimaan Barang/bayar berhasil, hapus PO `received`/berbayar ditolak; edit PO dengan total baru < yang sudah dibayar ditolak, total baru > dibayar → status dihitung ulang menjadi `partial`.
- **Validasi:** supplier tidak ada, jatuh tempo < tanggal PO, diskon non-numerik, produk duplikat dalam satu PO, PO tanpa item, qty 0, Penerimaan Barang negatif, Penerimaan Barang semua 0, nominal 0, metode tidak valid, dokumen referensi tidak ada → semua ditolak dengan pesan; isian lama dikembalikan ke form.
- **Filter & pencarian:** `purchases?q=Agro` (1 hasil), filter `payment_status=unpaid`, `receipts?q=Tahap` (0 hasil), `receipts` (3 Penerimaan Barang), `receipts.create` tanpa parameter menampilkan daftar PO terbuka (pending/partial).
- **RBAC:** `sales` → 403 untuk purchases, purchases.show, receipts, receipts.create, POST purchases.store/receipts.store, POST payments.store (purchase); halaman payments untuk sales hanya menampilkan tab Piutang. `gudang` → 200 untuk purchases (tanpa form, tanpa kolom harga/total), purchases.show (tanpa harga/tagihan/form bayar), receipts, receipts.create, payments (hanya daftar hutang tanpa tombol bayar); 403 untuk POST purchases.store & POST payments.store.
- Lint ulang setelah perubahan terakhir → 0 error; dashboard tetap HTTP 200.

### Catatan
- Nomor urut `PO`/`Penerimaan Barang`/`PAY` memakai `NumberSequence::next()` di dalam transaksi (baris sequence dikunci `FOR UPDATE`), sehingga aman dari duplikasi.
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
- **Mutasi & Kartu Stok** (`stock-movements`, `stock-movements.card`) — daftar seluruh mutasi stok (Penerimaan Barang, surat jalan, penyesuaian, stok awal) dengan 4 kartu ringkasan sesuai filter (total qty masuk = `in` + `adjustment`, total qty keluar = `out`, jumlah mutasi, jumlah barang terdampak); filter cari + barang + tipe + sumber + rentang tanggal; pagination 20/hal; tiap baris menampilkan stok sebelum/sesudah, badge tipe, sumber + nomor dokumen (Penerimaan Barang / SJ / ADJ / no. PO / no. invoice), catatan, user, dan tautan kartu stok barang. **Kartu Stok** per barang: pilih barang + rentang tanggal (tanggal terbalik ditukar otomatis; default barang pertama), baris Saldo Awal, mutasi kronologis dengan kolom Masuk/Keluar/Saldo berjalan (dihitung ulang dari saldo awal), baris Saldo Akhir, ringkasan total masuk/keluar/saldo akhir, tombol Cetak A4.
- **Arus Kas** (`cash`, `cash.store`, `cash.delete`) — 3 kartu ringkasan keseluruhan (total kas masuk, total kas keluar, saldo kas) + buku kas dengan saldo berjalan (`running_before`/`running_after` per baris, urutan terbaru di atas, pagination 25/hal) dan ringkasan masuk/keluar/saldo sesuai filter; filter cari + jenis + kategori + sumber (otomatis/manual) + rentang tanggal (tanggal terbalik ditukar); badge sumber **Otomatis** (dengan nomor `PAY-…`) vs **Manual**. Form **Catat Transaksi Manual** (tanggal, jenis `in`/`out`, kategori manual `operasional`/`gaji`/`transport`/`modal`/`lainnya`, jumlah, keterangan) — `reference_type = 'manual'`; hanya transaksi manual yang bisa dihapus, transaksi otomatis dari pembayaran ditolak dengan pesan. Transaksi otomatis dari `PaymentService` kini mencantumkan nomor pembayaran di keterangan (`Pembayaran penjualan INV-… (PAY-…)` / `Pembayaran pembelian PO-… (PAY-…)`).
- **Controller baru:** `StockMovementController`, `StockAdjustmentController`, `CashController`. **View baru:** `stock_movements/{index,card}`, `stock_adjustments/{index,show}`, `cash/index`.
- **Route & menu:** 8 route baru (`stock-movements`, `stock-movements.card`, `stock-adjustments` + `.store/.show`, `cash` + `.store/.delete`); menu *Arus Kas*, *Mutasi & Kartu Stok*, *Stock Opname* diaktifkan (`enabled: true`).
- **RBAC:** `gudang` mendapat akses penuh mutasi/kartu stok dan stock opname (`stock.view`, `stock.adjust` — 200 untuk daftar, kartu, form, simpan, detail) dan 403 untuk halaman kas. `sales` mendapat `cash.view` → bisa melihat halaman Arus Kas (tanpa form transaksi manual & tanpa tombol hapus), 403 untuk mutasi/kartu stok/stock opname. Hapus transaksi kas butuh `cash.manage` (hanya admin/owner).
- CSS Tailwind di-rebuild (19.1 KB); aturan cetak `@media print` (`.no-print`, `.print-page`, A4) sudah tersedia sejak Batch 1.

### Pengujian (PHP 8.3 WASM + MySQL 5.7, database di-reset dari nol)
- Lint AST 86 file PHP → **0 error**. Semua halaman baru (stock-movements, stock-movements.card, stock-adjustments, stock-adjustments.show, cash) → **HTTP 200**, HTML valid (0 tag rusak / 0 tag tak tertutup).
- **Stock opname:** BRS-05 stok 80 → penyesuaian `out` qty 5 (alasan "Rusak kena air") → `ADJ-202612-001`, stok 80 → 75, mutasi `out` reference `adjustment` (`stock_before 80 → stock_after 75`), flash "Stok Beras Premium 5kg dikurangi 5 unit: 80 → 75"; MYK-02 50 → `in` 12 → `ADJ-202612-002`, stok 62, kartu stok menampilkan urutan kronologis dengan saldo berjalan benar. Detail `stock-adjustments.show` menampilkan stok sebelum 80 & sesudah 75, alasan, user, dan tombol kartu stok.
- **Validasi stock opname:** produk kosong, tanggal tidak valid, jenis tidak valid, qty 0, alasan kosong → semua ditolak dengan pesan field masing-masing & isian lama kembali; qty 999999 → "Stok tidak cukup untuk Beras Premium 5kg (BRS-05). Tersedia: 75, dibutuhkan: 999999." tanpa meninggalkan penyesuaian/mutasi (rollback).
- **Kartu stok:** BRS-05 sebelum penyesuaian → Saldo Awal 0, Penerimaan Barang +100, SJ −20, Saldo Akhir 80; setelah penyesuaian → Saldo Akhir 75; filter tanggal `date_from=2026-12-17&date_to=2026-12-17` → saldo awal dihitung dari mutasi sebelumnya, saldo akhir 75; tanggal terbalik ditukar otomatis; produk tanpa parameter → default barang pertama; `product_id=999999` → halaman tetap 200.
- **Mutasi & filter:** daftar memuat Penerimaan Barang (Masuk), SJ (Keluar), ADJ; filter `type=in` hanya baris masuk (+ penyesuaian masuk), `type=out` hanya keluar, `reference_type=adjustment|goods_receipt`, `product_id=1`, `q=…`, `date_from`/`date_to` → hasil sesuai; ringkasan total masuk/keluar/mutasi/barang mengikuti filter.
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

## Batch 6 — Dokumen Cetak A4 & Laporan + Ekspor CSV ✅

**Tanggal:** 2026-12-17

### Hasil
- **Dokumen cetak A4 khusus** (route `print.invoice`, `print.receipt`, `print.delivery`) dengan **layout khusus `layouts/print`**. Sejak revisi dompdf, halaman ini berisi **pratinjau PDF** + tombol *Cetak*, *Unduh PDF*, dan *Kembali* (lihat bagian **Revisi cetak (dompdf)** di bawah):
  - **Cetak Invoice Penjualan** (`app/Views/print/pdf/invoice.php`): kop perusahaan, No. Invoice, tanggal & jatuh tempo, data buyer (kode, tipe, telp, alamat), tipe harga, status bayar/kirim, tabel item (No, SKU, nama, qty, satuan, harga satuan, subtotal), ringkasan Subtotal / Diskon / **Total Tagihan** / **Sudah Dibayar** / **Sisa Tagihan**, tabel riwayat pembayaran (`PAY-…`, tanggal, metode, tipe, jumlah, catatan), catatan & kolom tanda tangan (Dibuat Oleh / Penerima).
  - **Cetak Bukti Penerimaan Barang** (`app/Views/print/pdf/receipt.php`): kop, judul **BUKTI PENERIMAAN BARANG**, No. Penerimaan, tanggal terima, No. PO + tanggal PO, data supplier (kode, telp, alamat), penerimaan (diterima oleh, total qty, status PO), tabel barang (No, SKU, nama, satuan, **Qty Dipesan**, **Qty Diterima Sekarang**, total diterima s/d sekarang, kondisi/keterangan "Sisa pesanan N (menyusul)" / "Lengkap"), catatan, tanda tangan **Pengirim/Kurir – Penerima (Staf Gudang) – Mengetahui (Admin/Owner)**.
  - **Cetak Surat Jalan** (`app/Views/print/pdf/delivery.php`): judul **SURAT JALAN / BUKTI PENGIRIMAN BARANG**, No. SJ, tanggal kirim, buyer + alamat kirim, info invoice referensi, supir & kendaraan, tabel **qty dikirim tanpa harga** (No, SKU, nama, satuan, Qty Dikirim, keterangan "Sisa N menyusul" / "Lengkap"), catatan "Barang telah diterima dalam kondisi baik dan cukup", tanda tangan **Bagian Gudang – Supir/Kurir – Penerima (Buyer)**. Tidak ada harga jual (hanya teks "tidak memuat harga jual").
  - Tombol **Cetak Invoice** ditambahkan di detail invoice (`sales.show`), **Cetak Penerimaan Barang** di detail Penerimaan Barang (`receipts.show`), dan **Cetak Halaman A4** + *Cetak Cepat* di detail surat jalan (`deliveries.show`); semuanya membuka tab baru.
  - Layout aplikasi utama: sidebar & header diberi `no-print`, `<main>` diberi `print:p-0` sehingga cetak cepat dari halaman detail pun bersih.
- **Modul Laporan** (`reports`) — 6 tab: **Pembelian**, **Penjualan**, **Hutang**, **Piutang**, **Kas**, **Stok Barang**; filter periode global (**Bulanan** `month`, **Tahunan** `year`, **Rentang tanggal** `custom`, **Semua periode** `all`) + filter pihak: supplier (Pembelian/Hutang), buyer (Penjualan/Piutang), kategori + cari barang (Stok). Validasi input periode: format bulan/tahun/tanggal tidak valid → fallback aman; rentang tanggal terbalik ditukar otomatis.
  - **Pembelian**: No. Nota, Tanggal, Supplier, Total, Terbayar, Sisa, Status Bayar, Status Penerimaan + kartu ringkasan (jumlah dokumen, total nilai, terbayar, belum terbayar) + baris TOTAL.
  - **Penjualan**: No. Invoice, Tanggal, Buyer, Tipe (Retail/Grosir), Total, Terbayar, Sisa, Status Bayar, Status Kirim + kartu ringkasan + TOTAL.
  - **Hutang**: PO belum lunas — Supplier, No. Nota, Tanggal PO, Jatuh Tempo (ditandai merah "(lewat)" bila lewat), Total Tagihan, Sisa Hutang, Status + TOTAL.
  - **Piutang**: Invoice belum lunas — Buyer, No. Invoice, Tanggal Invoice, Jatuh Tempo, Total Tagihan, Sisa Piutang, Status + TOTAL.
  - **Kas**: buku kas periode — kartu Saldo Awal Periode / Kas Masuk / Kas Keluar / Saldo Akhir, baris saldo awal, transaksi dengan Kategori + Kas Masuk/Keluar + **Saldo Akhir** berjalan, baris TOTAL PERIODE.
  - **Stok Barang**: per barang — SKU, Nama, Kategori, Satuan, **Stok Awal** (mutasi sebelum tanggal awal), **Masuk** (Penerimaan Barang/stok awal), **Keluar** (surat jalan), **Koreksi (+)** & **Koreksi (−)** (stock opname), **Stok Akhir** (saldo awal + masuk − keluar + koreksi), tautan **Kartu Stok** per barang (membawa rentang tanggal laporan); kartu ringkasan & baris TOTAL.
  - Laporan punya kop tercetak (Laporan …, Periode …, tanggal cetak), tombol **Cetak** (`window.print()`) dan **Tautan "Semua periode"**; tab hanya menampilkan laporan yang boleh diakses role.
- **Ekspor CSV** (`reports.export`) — mengikuti tab & filter aktif; nama file `laporan-<tab>-<periode>.csv` (mis. `laporan-sales-semua.csv`), header `Content-Type: text/csv; charset=UTF-8` + `Content-Disposition: attachment`, dipisah `;`, ber-BOM UTF-8 (rapi di Excel), escaping `fputcsv` (quote/kompresi) dan proteksi formula injection (sel teks berawalan `=`, `+`, `-`, `@` diberi apostrof). Kolom CSV: status diterjemahkan ke label Indonesia, angka desimal pakai titik.
- **Infrastruktur baru:** `App\Core\Csv` (`build`, `download`, `safeCell`), `Response::download()` (header unduhan), `App\Models\Report` (resolveRange, purchases, sales, payables, receivables, cash, stock, label status), `App\Controllers\PrintController`, `App\Controllers\ReportController`, layout `app/Views/layouts/print.php`, view `app/Views/print/pdf/{invoice,receipt,delivery}.php`, view `app/Views/reports/index.php`. Router & menu mendukung `perm` berupa **array** (`Auth::canAny`) — dipakai route `reports`, `reports.export`, dan item menu *Laporan*.
- **Route & menu:** 5 route baru (`print.invoice`, `print.receipt`, `print.delivery`, `reports`, `reports.export`); menu *Laporan* diaktifkan (`enabled: true`, perm `['reports.view','reports.sales','reports.stock']`); CSS Tailwind di-rebuild (19.3 KB, termasuk utilitas `print:*`).

### Pengujian (PHP 8.3 WASM + MySQL 5.7, database di-reset dari nol)
- Lint AST 95 file PHP → **0 error**.
- **Cetak A4:** `print.invoice` (id 1 & 2), `print.receipt` (id 1), `print.delivery` (id 1) → **HTTP 200** pada revisi awal; kini seluruh route tersebut menyajikan pratinjau PDF dompdf (diuji ulang di bagian **Revisi cetak (dompdf)**). Tombol cetak muncul di `sales.show` (`print.invoice&id=1`), `receipts.show` (`print.receipt&id=1`), `deliveries.show` (`print.delivery&id=1`).
- **Laporan — angka vs data seed:** Pembelian (semua) → 2 PO, total 35.620.000, terbayar 27.500.000, sisa 8.120.000; Penjualan → 2 invoice, total 2.975.000, terbayar 1.525.000, sisa 1.450.000; Hutang → 1 PO (CV Agro Makmur, 8.120.000); Piutang → 1 invoice (Toko Grosir Sejahtera, sisa 1.450.000); Kas → saldo awal 0, masuk 2.525.000, keluar 27.500.000, saldo akhir −24.975.000, saldo berjalan per baris benar; Stok → BRS-05 (masuk +100, keluar −20, koreksi −5, akhir 75), GLP-01 (masuk +400, keluar −100, koreksi +1, akhir 301), MYK-02 (+50, koreksi +12, akhir 62), total akhir 438. Setelah gudang membuat penyesuaian baru (+5 KOP-01 → stok 5), laporan stok langsung menampilkan KOP-01 koreksi +5 / akhir 5 dan total koreksi ±23 / stok akhir 443.
- **Laporan — periode & filter:** `period=month&month=2026-12` menampilkan seluruh transaksi Desember; `period=month&month=2026-11` → kosong (0 transaksi, saldo/stok 0); `period=month&month=2027-01` → Stok Awal 438 (membawa seluruh mutasi sebelumnya), Masuk/Keluar 0, Stok Akhir 438; `period=year&year=2026` dan `period=custom&date_from=2026-12-01&date_to=2026-12-17` → 200; rentang tanggal terbalik (`date_from=2026-12-31&date_to=2026-12-01`) ditukar otomatis; `period=all`; filter `buyer_id=2` (penjualan), `supplier_id=1` (hutang), `category_id=1` & `q=TPG` (stok) → hasil terfilter sesuai; input tidak valid (`month=bogus`, `year=abc`, `date_from=xx`, `period=zzz`) → 200 fallback aman; `tab=nope` → 403.
- **Ekspor CSV:** ke-6 tab → HTTP 200 dengan header `Content-Type: text/csv; charset=UTF-8` dan `Content-Disposition: attachment; filename="laporan-<tab>-<periode>.csv"` (mis. `laporan-purchases-semua.csv`, `laporan-stock-semua.csv`); isi CSV benar (`SKU;"Nama Barang";...`, baris data & angka sesuai laporan, status berlabel Indonesia); CSV builder diuji terpisah: nilai mengandung `;` & kutip di-quote/escape benar, sel `=SUM(A1)` / `+cmd` dinetralkan menjadi `'=SUM(A1)` / `'+cmd`, angka desimal tetap angka. Tautan ekspor di halaman membawa seluruh filter aktif (`tab=sales&period=year&…&buyer_id=2`).
- **RBAC:** `gudang` → 200 untuk `reports` (default & `tab=stock`), `reports.export?tab=stock`, `print.receipt`, `print.delivery`; 403 untuk tab purchases/sales/payables/receivables/cash serta `print.invoice`. `sales` → 200 untuk `reports` (tab Penjualan & Piutang saja — tab yang dirender: sales, receivables), `reports.export?tab=sales`, `print.invoice`, `print.delivery`; 403 untuk tab purchases/payables/cash/stock, `reports.export?tab=stock`, `print.receipt`. `owner` → 200 untuk seluruh tab, ekspor, dan cetak. Menu *Laporan* tampil untuk `admin`, `owner`, `gudang`, `sales` (mengikuti perm array). Dashboard tetap **HTTP 200**.
- **HTML valid:** 12 halaman (6 tab laporan, 3 halaman cetak, 3 halaman detail dengan tombol cetak) → **0 tag rusak / 0 tag tak tertutup**.

### Catatan
- Dokumen cetak memakai layout terpisah `layouts/print` sehingga tidak pernah membawa sidebar/header aplikasi; tombol aksi diberi `.no-print` dan aturan `@media print` (A4, margin 14 mm) sudah ada sejak Batch 1.
- Laporan memakai ulang logika yang sudah teruji: stok dari `stock_movements` (sama seperti kartu stok), kas dari `CashTransaction::ledger()` (saldo berjalan identik dengan halaman Arus Kas), status dari `Report::*StatusLabel()` agar tampilan & CSV konsisten.
- `reports.export` adalah GET dengan permission sama seperti `reports` dan per-tab dicek di controller — role hanya bisa mengekspor tab yang boleh dilihatnya.
- Tidak ada perubahan skema database pada batch ini.

## Batch 7 — Retur ke Supplier (RTS) & Retur dari Pembeli (RTP) ✅

**Tanggal:** 2026-12-17

### Hasil
- **Skema & migrasi** (`database/migrations/2026_12_01_diskon_retur_komisi.sql`, sudah ikut di `schema.sql` + installer): tabel `sale_returns`, `sale_return_items`, `purchase_returns`, `purchase_return_items`, `sales_persons`; kolom `return_amount` di `sales`/`purchases`, `sale_items.discount`, `sales.item_discount`, snapshot komisi di `sales`, `buyers.sales_person_id`; enum `stock_movements.reference_type` ditambah `purchase_return`/`sale_return`. Installer mengabaikan error 1022 saat `ADD CONSTRAINT` (MySQL 5.7 melaporkan FK yang sudah ada sebagai *duplicate key in table `#sql-…`*) sehingga instalasi ulang tetap idempoten.
- **Model:** `SaleReturn` (create/post/void/settle/deleteDraft, `availableItems`, `paginate`, `REASONS`, label status), `PurchaseReturn` (padanan RTS + `reasonLabel`, `forPurchase`). `Sale::returns()` & `PurchaseReturn::forPurchase()` untuk daftar retur di detail dokumen.
- **Rumus nilai retur:** `qty × harga − porsi diskon item − porsi diskon global`; porsi diskon global dialokasikan proporsional terhadap nilai baris setelah diskon item. Total retur mengurangi `sales.return_amount` / `purchases.return_amount`; `PaymentService::recalculate()` memakai netto `(total − retur)` untuk sisa & status.
- **Dampak stok & kas:** posting RTS → mutasi `out` (`purchase_return`); posting RTP → mutasi `in` hanya kondisi `good`. Void mengembalikan stok & menghitung ulang `return_amount`. Penyelesaian `cash_refund` mencatat kas masuk `retur_pembelian` (RTS) / kas keluar `retur_penjualan` (RTP); `supplier_credit`/`buyer_credit` hanya kredit tanpa kas.
- **Controller & route:** `SaleReturnController`, `PurchaseReturnController` (index/create/store/show/post/void/settle/delete). Route: `returns` (index RTP, nama lama dipertahankan agar menu sederhana), `sale-returns.{create,store,show,post,void,settle,delete}`, `purchase-returns{,.create,.store,.show,.post,.void,.settle,.delete}`, `print.sale-return`, `print.purchase-return`.
- **View:** `partials/tabs-returns.php`, `sale_returns/{index,create,show}`, `purchase_returns/{index,create,show}`, `print/{sale-return,purchase-return}`, tombol **Buat Retur** + tabel retur terkait di `sales/show` & `purchases/show`, menu *Retur* (`assignment_return`) setelah *Arus Kas*.
- **Laporan Retur (wajib):** tab **Retur** di `reports` (filter arah `purchase`/`sale`, periode global), `Report::returns()` mengembalikan baris RTS+RTP non-void + total nilai & nilai HPP; CSV `reports.export?tab=returns` (`csvReturns`). Dashboard mendapat kartu **Retur Bulan Ini** (jumlah nota + nilai retur posted bulan berjalan).
- **RBAC:** `gudang` → `returns.view/manage/post`, `reports.returns`; `sales` → `returns.view/manage`, `reports.returns` (tanpa posting); `admin`/`owner` semua.

### Pengujian (PHP 8.3 WASM + MySQL 5.7, database di-reset dari nol)
- Lint AST **113 file PHP → 0 error**.
- **RTP end-to-end:** invoice baru `INV-202612-003` (2 × BRS-05 @100.000 diskon item 10.000 + 1 × GLP-01 @50.000, diskon global 5.000) → total 235.000; surat jalan kirim 1 unit BRS-05; RTP `RTP-202612-001` qty 1 kondisi `good` → draft, posting → nilai **93.020,83** (diskon item 5.000 + porsi global 1.979,17), stok BRS-05 79 → 80, `sales.return_amount` 93.020,83, piutang netto 141.979,17; penyelesaian `buyer_credit` diterima tanpa membuat baris kas (hanya menandai settlement).
- **RTS end-to-end:** dari PO `PO-202612-001` qty 1 → `RTS-202612-001` nilai 62.000; posting → stok BRS-05 80 → 79, `purchases.return_amount` 62.000, sisa hutang netto 0 (dokumen sudah lunas); penyelesaian `cash_refund` → kas masuk 62.000 kategori `retur_pembelian` (`reference_type=purchase_return`). Mutasi `out` `purchase_return` & `in` `sale_return` tampil di Mutasi/Kartu Stok; filter sumber `Retur ke Supplier`/`Retur dari Pembeli` tersedia.
- **Halaman & cetak:** `returns`, `purchase-returns`, kedua halaman `show`, `print.sale-return`, `print.purchase-return`, detail invoice/PO dengan daftar retur → **HTTP 200** dan memuat nomor retur + nilai yang benar.
- **Laporan Retur:** tab `returns` (semua) → 2 nota, total **155.020,83** (62.000 + 93.020,83), arah & status berlabel, filter `direction=sale` hanya RTP; CSV `laporan-returns-2026-12.csv` memuat header `No. Retur;Tanggal;Arah;Dokumen Sumber;Pihak;Alasan;Nilai Retur;Status;Penyelesaian` + 2 baris data.
- **Validasi:** qty melebihi sisa, tanpa baris, alasan kosong/tidak dikenal, dan penyelesaian ganda → ditolak dengan pesan & isian lama kembali; retur pada invoice tanpa surat jalan → diarahkan ke detail invoice dengan pesan "Tidak ada barang yang masih bisa diretur".
- **Void & hapus:** RTS `RTS-202612-002` (qty 2) diposting lalu di-void dengan alasan "salah input" → status `void`, stok BRS-05 kembali (mutasi balik `in` 2 unit), `purchases.return_amount` tetap 62.000 (hanya retur posted lain), sisa/status dihitung ulang; draft baru dihapus lewat `.delete` → baris hilang dari tabel. Alasan void kosong ditolak.
- Dashboard tetap **HTTP 200**; kartu retur menampilkan 2 nota senilai 155.021.

### Catatan
- Nama menu/route index RTP tetap `returns` (bukan `sale-returns`) agar tautan lama tidak berubah; detail tetap `sale-returns.show`.
- Diskon item ikut dialokasikan per unit retur (bukan hanya diskon global seperti draft awal) — lihat Batch 7b.
- Setelah retur posted, invoice tetap tidak bisa diedit (aturan lama: hanya invoice tanpa surat jalan); koreksi dilakukan lewat void retur.

## Batch 7b — Diskon Invoice per Item & Global ✅

**Tanggal:** 2026-12-17

### Hasil
- **Dua mode diskon sekaligus:** `sale_items.discount` (per baris, boleh 0 untuk barang tanpa diskon) + `sales.discount` (global invoice). Input global bernama **`invoice_discount`** karena nama `discount` sudah dipakai array `discount[]` item (kalau sama, PHP menimpa nilai global menjadi array dan diskon global hilang — bug ini ditemukan & diperbaiki saat uji).
- **Rumus** di `Sale::calculateTotals()` (public static, dipakai create & update): `subtotal = Σ(qty × harga)`, `item_discount = Σ diskon baris`, `discount = min(input, subtotal − item_discount)`, `total = subtotal − item_discount − discount`. Diskon baris divalidasi tidak melebihi `qty × harga`.
- **Form invoice:** kolom **Diskon Item (Rp)** per baris, ringkasan Subtotal / **Diskon Item** / Diskon Invoice / Total yang dihitung ulang live di JavaScript; input diskon item dibatasi otomatis pada subtotal baris. Nilai tersimpan saat validasi gagal tetap membawa diskon item.
- **Tampilan:** detail invoice (kolom Diskon Item + baris Diskon Item / Diskon Invoice / Total + Netto setelah retur), cetak invoice (kolom diskon per item + dua baris diskon), laporan penjualan/piutang memakai nilai netto setelah retur.
- **Dampak retur:** porsi diskon item + global dialokasikan proporsional per unit yang diretur sehingga nilai retur mencerminkan harga bersih yang benar-benar dibayar.

### Pengujian
- Invoice uji: subtotal **250.000**, diskon item **10.000** (hanya baris BRS-05), diskon global **5.000**, total **235.000** — cocok dengan hitungan tangan dan DB (`sales.subtotal/item_discount/discount/total_amount`).
- `sale_items.subtotal` baris = qty × harga; diskon tersimpan per baris (10.000 / 0).
- Validasi: diskon item > subtotal baris ditolak; diskon global > sisa otomatis dibatasi (total tidak negatif).
- Retur 1 unit baris berdiskon → porsi diskon item 5.000 + porsi global 1.979,17 → nilai retur 93.020,83 (bukan 95.000/100.000).
- Cetak invoice & detail invoice menampilkan kedua baris diskon dan total yang sama dengan DB.
- Lint AST 113 file → 0 error.

## Batch 8 — Master Sales Person & Mesin Komisi (4 Mode) ✅

**Tanggal:** 2026-12-17

### Hasil
- **Master Sales Person** (`sales-persons`): kode unik (`SP-001`), nama, telepon, email, `default_rate` (%), tanggal bergabung, status aktif, catatan, opsional `user_id`. CRUD lewat `SalesPersonController` + `master/sales_persons/index.php` (tabel + form tambah/ubah inline `?edit=`). Seed: SP-001 Budi Santoso 2,00%, SP-002 Siti Rahmawati 1,50%.
- **Buyer → sales person:** kolom `buyers.sales_person_id` + select di master buyer dan kolom **Sales** di tabel; invoice otomatis memakai sales person buyer bila form tidak memilih.
- **7 setting komisi** di *Pengaturan → Komisi Sales*: `commission_enabled`, `commission_mode` (`cash`/`accrual`/`on_paid`/`per_invoice`), `commission_rate_default`, `commission_base` (`net`/`gross`), `commission_round_to`, `commission_allow_invoice_override`, `commission_min_payout`. Form punya kartu penjelasan tiap mode dan menyimpan tanpa mengubah data perusahaan (field `company_*` dikirim tersembunyi).
- **Waterfall & snapshot:** `CommissionService::resolveRate()` memilih rate invoice (bila `allow_override`) → `sales_persons.default_rate` → setting; hasil disimpan sebagai snapshot di `sales` (`commission_mode/rate/base/source`) sehingga invoice lama tidak berubah ketika setting diubah. Mode `per_invoice` mewajibkan rate di form invoice (validasi server + atribut `required` di UI).
- **Mesin 4 mode** (`CommissionService::earnedForSale/baseForSale/netTotal`): `cash` = dibayar × rate; `accrual` = netto × rate saat terbit; `on_paid` = netto × rate hanya bila lunas; `per_invoice` = dibayar × rate invoice. Dasar `net` memakai `total − return_amount` (setelah diskon item/global & retur), `gross` memakai nilai sebelum diskon; pembulatan mengikuti `commission_round_to`.
- **Tampilan:** form invoice (Sales Person + Komisi Invoice %), detail invoice (blok **Komisi Sales**: sales, mode, rate, dasar, netto, komisi, catatan mode `on_paid`), daftar invoice (kolom **Sales**).
- **Laporan Komisi Sales (wajib):** tab `reports&tab=commissions` dengan filter sales person, kartu Invoice Ber-sales / Dasar Komisi / Dibayar / Total Komisi, tabel rekap (Kode, Nama, Invoice, Bruto, Retur, Netto, Dibayar, Dasar, Rata² Rate, Komisi) + TOTAL, rincian per invoice saat sales person dipilih, dan ringkasan setting aktif. CSV `reports.export?tab=commissions` (`csvCommissions`).

### Pengujian (setelah reset DB)
- **Mode cash (default):** SP-001 — INV-001 netto 2.900.000 dibayar 1.450.000 × 2,00% = **29.000**; INV-003 netto 141.979,17 dibayar 100.000 × rate khusus 3,00% = **3.000** → total **32.000**, `avg_rate` 2,06%; SP-002 — INV-002 belum dibayar → komisi 0. Cocok dengan rekap & rincian di halaman laporan.
- **Mode accrual (rate default 2,50%):** invoice baru tanpa rate → snapshot `mode=accrual`, `rate=1,50` (default sales person), `source=master`; komisi **1.500** meski belum dibayar (`netto 100.000`, `base 100.000`).
- **Mode per_invoice:** invoice tanpa rate → ditolak dan kembali ke form dengan pesan validasi; invoice dengan rate 4,00% → snapshot `source=invoice`, `rate=4,00`; sebelum pembayaran komisi **0** (dasar = dibayar).
- **Mode on_paid:** invoice 100.000 dengan rate 1,50% → komisi 0 saat belum lunas; setelah pembayaran penuh 100.000 → status `paid`, komisi **1.500**.
- **Batas & filter:** setting dikembalikan ke `cash`/2,00% setelah uji; laporan `sales_person_id=1` menampilkan 2 invoice pada detail; CSV memuat header `Kode Sales;Nama Sales;Jumlah Invoice;Omzet Bruto;Retur;Omzet Netto;Terbayar;Dasar Komisi;Rate Efektif (%);Komisi` + baris SP-001/SP-002.
- **Halaman:** form invoice (select Sales Person + input komisi + kolom diskon item), detail invoice (blok komisi), master sales person, settings, laporan komisi & CSV → **HTTP 200**; lint AST 113 file → **0 error**.
- **Konsistensi angka:** `PaymentService`, `Report`, `CommissionService`, dan view memakai netto `total − return_amount` yang sama; dashboard *Sisa Piutang & Hutang* juga diperbaiki memakai netto (sebelumnya mengabaikan retur).

### Catatan
- Payout komisi ke kas, target/tier sales, dan approval retur **belum** dikerjakan (Batch 9 opsional).
- `commission_min_payout` tersimpan & tampil di ringkasan laporan, tetapi belum memblokir payout (karena modul payout belum ada).

## Batch 8b — Mode Komisi Nominal per Invoice ✅

**Tanggal:** 2026-12-17

### Hasil
- **Mode ke-5 `per_invoice_fixed`** (*Nominal per invoice*): komisi berupa **nominal Rp tetap per invoice**, bukan persentase. Nilai diambil dari **nominal global di Pengaturan** (`commission_fixed_default`) atau **input manual di form invoice** bila override diizinkan; input kosong berarti memakai nominal global.
- **Snapshot baru `sales.commission_fixed`** (DECIMAL 15,2) + enum `commission_mode` diperluas. Migrasi baru `database/migrations/2026_12_02_komisi_nominal.sql` (idempoten: `MODIFY` enum, `ADD COLUMN`, insert setting `ON DUPLICATE KEY`), `schema.sql` dan seed installer ikut diperbarui (`commission_fixed_default = 0`).
- **Aturan hitung:** nominal diakui **penuh saat invoice terbit** (tidak menunggu pembayaran, seperti flat fee per nota), tidak dipengaruhi retur, dan tetap mengikuti pembulatan `commission_round_to`. Nominal 0 = tanpa komisi. `commission_rate` disimpan `NULL` untuk mode ini; `commission_source` bernilai `invoice` (manual) atau `master` (global).
- **UI Pengaturan:** pilihan mode baru + field **Nominal Default / Invoice (Rp)**; form invoice menampilkan **Komisi Nominal Invoice (Rp)** (placeholder nominal global) saat mode aktif; detail invoice menampilkan baris **Nominal** dengan penanda `(manual)`/`(global)` menggantikan Rate & Dasar.
- **Laporan Komisi:** rekap menambahkan agregat `fixed` dan kolom **Rate / Nominal** (menampilkan nominal bila baris memakai komisi tetap), rincian invoice menampilkan nominal pada kolom yang sama, ringkasan pengaturan menampilkan **Nominal default**, dan CSV mendapat kolom **Nominal per Invoice** (11 kolom). `avg_rate` tidak dihitung dari baris nominal agar tidak menyesatkan.
- **Validasi:** nominal manual harus angka ≥ 0 (negatif ditolak dengan pesan `commission_fixed`); mode lain mengabaikan field nominal dan menyimpan `commission_fixed = NULL`.

### Pengujian (PHP 8.3 WASM + MySQL 5.7, database di-reset dari nol)
- Installer + migrasi baru berhasil pada instalasi bersih (kolom `commission_fixed` ada, setting `commission_fixed_default` terisi `0`); lint AST **112 file PHP → 0 error**.
- Pengaturan mode `per_invoice_fixed`, nominal global **7.500**, override aktif:
  - Invoice tanpa nominal manual (sales SP-001) → snapshot `mode=per_invoice_fixed`, `rate=NULL`, `fixed=7.500`, `source=master`, komisi **7.500** meski `unpaid`.
  - Invoice dengan nominal manual **12.000** (SP-002) → `fixed=12.000`, `source=invoice`, komisi **12.000**.
  - Nominal manual **−500** → ditolak, kembali ke form dengan error.
  - Override dinonaktifkan lalu invoice mengirim nominal 99.000 → snapshot tetap **7.500** (`source=master`), input manual diabaikan.
- **Rekap:** SP-001 `count=3`, `fixed=15.000`, `commission=44.000` (29.000 dari invoice seed + 7.500 + 7.500); SP-002 `fixed=12.000`, `commission=12.000`; total `fixed=27.000`, `commission=56.000`. Kolom **Rate / Nominal** menampilkan nominal, bukan persentase palsu.
- **Halaman:** settings, form invoice, detail invoice (id 3 & 4), laporan komisi, rincian per sales → **HTTP 200**; CSV header `…;Dasar Komisi;Nominal per Invoice;Rate Efektif (%);Komisi` dengan baris `SP-001;…;15000;3.03;44000`.
- Setting dikembalikan ke mode `cash` setelah uji agar data contoh tetap konsisten.

### Catatan
- Mode nominal sengaja **tidak** mengurangi komisi saat retur dan **tidak** menunggu pelunasan — ini definisi flat fee per nota. Bila ingin komisi mengikuti nilai/pembayaran, gunakan empat mode persentase yang sudah ada.
- Belum ada payout komisi ke kas (Batch 9 opsional); `commission_fixed` hanya snapshot nilai hak sales.

## Perbaikan — Installer gagal `errno: 121` pada tabel `buyers` ✅

**Tanggal:** 2026-12-17

### Masalah
- `SQLSTATE[HY000]: General error: 1005 Can't create table 'stokflow.buyers' (errno: 121 "Duplicate key on write or update")` saat menjalankan installer pada database yang sudah pernah dicoba diinstal/dimigrasi.
- Penyebab: InnoDB mewajibkan **nama constraint FK unik per database**. Sisa percobaan sebelumnya (tabel temporer `#sql-...` dari `ALTER TABLE` yang terputus, atau constraint `fk_buyers_sales_person` yang masih menempel di tabel lain) membuat `CREATE TABLE buyers` gagal walau tabel `buyers` sendiri belum ada. Di MySQL 5.7 gejalanya bisa muncul sebagai error **1022** (“Can't write; duplicate key in table …”) saat `CREATE TABLE`/`ADD CONSTRAINT`.

### Perbaikan
- `database/install.php` mendapat `installer_cleanup_orphans()` yang berjalan **sebelum** `schema.sql`:
  1. Menghapus tabel temporer `#sql-%` (dengan `FOREIGN_KEY_CHECKS=0`, aman diulang).
  2. Membaca semua nama constraint FK dari `schema.sql` + `database/migrations/*.sql`, lalu melepas constraint bernama sama yang menempel pada tabel **di luar** daftar tabel yang dibuat schema.
- `installer_run_sql_file()` kini menangkap error konflik nama FK (errno 121 / 1005 / 1022) → menjalankan pembersihan → **mencoba statement sekali lagi**; error lain tetap dilempar.
- Perbaikan tahap ini hanya di jalur instalasi (tanpa perubahan skema). README mendapat bagian **Troubleshooting instalasi** dengan langkah manual bila objek yatim tidak terdeteksi.

### Pengujian
- Reproduksi: database berisi `buyers_old` dengan `CONSTRAINT fk_buyers_sales_person` + `buyers` belum ada → `CREATE TABLE buyers` gagal (`1022` di MySQL 5.7) sebelum perbaikan; setelah perbaikan installer melepas constraint dari `buyers_old`, membuat `buyers` lengkap dengan FK, lalu melanjutkan instalasi.
- Reproduksi tabel temporer: database berisi `` `#sql-test` `` dengan constraint `fk_buyers_sales_person` → installer menghapus tabel temporer, `buyers` berhasil dibuat, tidak ada sisa `#sql-%`.
- **Instalasi bersih** pada database kosong → “Instalasi berhasil”; **instalasi ulang** pada database yang sama → “Instalasi berhasil” (idempoten, data lama utuh).
- Lint AST 113 file PHP → **0 error**.

### Perbaikan lanjutan — akar masalah di level skema
- Laporan pengguna: error **tetap terjadi** di database `stokflow` walau pembersihan di atas sudah ada. Pembersihan berbasis `information_schema` tidak selalu melihat objek yatim, sehingga pendekatan “deteksi lalu bersihkan” tidak cukup andal.
- Solusi definitif: **berhenti memakai nama constraint FK literal**.
  - `database/schema.sql`: seluruh `CONSTRAINT \`fk_*\`` (40 buah) dihapus → FK dinamai otomatis oleh MySQL (`<tabel>_ibfk_N`), sehingga tidak ada nama yang bisa bentrok dengan sisa objek mana pun.
  - FK `sales_person_id` pada `buyers` dan `sales` dikeluarkan dari `CREATE TABLE` (kolom + index tetap ada) dan kini dibuat oleh migrasi `2026_12_01_diskon_retur_komisi.sql` melalui prepared statement ber-guard `information_schema.KEY_COLUMN_USAGE` dengan nama unik `fk_buyers_sales_person_<UNIX_TIMESTAMP()>` / `fk_sales_sales_person_<UNIX_TIMESTAMP()>`.
  - `installer_apply_migrations()` menoleransi kegagalan penambahan FK karena konflik nama (`installer_is_fk_name_conflict`) agar migrasi tidak menggagalkan instalasi; FK dapat disusulkan pada run berikutnya tanpa efek samping (fitur `sales_person_id` opsional).
  - Retry `CREATE TABLE` pada `installer_run_sql_file()` kini menjalankan `DROP TABLE IF EXISTS <tabel>` (dengan `FOREIGN_KEY_CHECKS=0`) sebelum percobaan kedua, menangani kasus tabel yatim yang tidak terdeteksi.
  - Bila konflik tetap muncul, halaman installer menampilkan **petunjuk** (jalankan ulang / pakai database baru) alih-alih hanya pesan SQL mentah.
- README diperbarui: penjelasan akar masalah baru, langkah cepat memakai database kosong, dan pemeriksaan manual.

### Pengujian lanjutan
- Database bersih (`stokflow_test` di-drop lebih dulu) → **“Instalasi berhasil”**; FK hasil: `buyers` = `fk_buyers_sales_person_<ts>`, `sales` = `fk_sales_sales_person_<ts>` + `sales_ibfk_1/2`.
- Instalasi ulang pada DB yang sama (tanpa drop) → **“Instalasi berhasil”**, idempoten.
- DB “kotor” (`sim_install` berisi `junk_child` dengan `CONSTRAINT fk_buyers_sales_person`) → **“Instalasi berhasil”** tanpa intervensi manual.
- Regresi HTTP (`flow.mjs`): **15/15 PASS** (termasuk CSV retur & komisi; sebelumnya 2 FAIL karena marker uji memakai nama kolom internal `return_no`/`commission`, padahal CSV memakai header `No. Retur`/`Komisi` — marker diperbaiki di harness).
- Lint AST 113 file PHP → **0 error**.


## Revisi — terminologi, pengaturan identitas & cetak PDF global ✅

**Tanggal:** 2026-12-24

### 1. Istilah lama dokumen penerimaan dihapus
- Seluruh teks aplikasi, dokumentasi, dan data contoh tidak lagi memakai singkatan istilah lama. Istilah resmi: **Penerimaan Barang**.
- Prefix nomor dokumen berubah dari singkatan lama menjadi **`PB-YYYYMM-XXX`** (`GoodsReceipt::receive()` → `NumberSequence::next('PB', …)`, seed installer ikut memakai `PB`).
- Route cetak dokumen penerimaan diganti **`print.receipt`**; view HTML lamanya dihapus dan digantikan template PDF `print/pdf/receipt.php`.
- Migrasi `2026_12_03_istilah_penerimaan.sql` merapikan data lama: nomor penerimaan berprefix lama diganti `PB-` (dilewati otomatis bila bentrok dengan nomor `PB-` yang sudah ada), catatan mutasi ikut disesuaikan, dan sequence lama digabung ke `PB`.
- Label dashboard, menu, filter status, placeholder pencarian, riwayat PO, kartu stok, laporan, dan pesan flash ikut diperbarui (mis. “Menunggu Penerimaan”, “Daftar Penerimaan”, “Riwayat Penerimaan Barang”).
- RBAC: tidak ada perubahan permission; `receipts.*` tetap dipakai.

### 2. Form identitas perusahaan
- Penyebab utama data tidak konsisten: form **Identitas Perusahaan** dan form **Komisi Sales** sebelumnya memakai route yang sama (`settings.update`) dan controller menulis **semua** key setiap kali submit. Menyimpan identitas otomatis mengembalikan pengaturan komisi ke default (dan sebaliknya bila field tersembunyi tidak lengkap).
- Perbaikan:
  - Route terpisah **`settings.company`** (hanya `company_*`) dan **`settings.commission`** (hanya `commission_*`). `settings.update` dipertahankan sebagai alias identitas untuk kompatibilitas.
  - Field tersembunyi identitas di form komisi dihapus (tidak ada lagi saling menimpa).
  - Kegagalan tulis database ditangkap, dicatat ke log, dan ditampilkan sebagai pesan validasi yang jelas (bukan halaman error).
  - Validasi email tetap opsional (kosong diperbolehkan); isian lama dikembalikan bila validasi gagal.
- Pengujian: set mode `per_invoice_fixed` + nominal 7.500 → simpan identitas “CV Sinar Jaya” → nama/alamat/telepon/email tersimpan, mode & nominal komisi **tidak berubah**; email tidak valid ditolak dengan pesan dan isian lama dipertahankan.

### 3. Cetak global memakai dompdf
- **dompdf 3.1.6 dipasang manual** di `vendor/dompdf` (tanpa Composer): `dompdf`, `php-font-lib`, `php-svg-lib`, `php-css-parser`, `html5-php`, plus `vendor/dompdf/autoload.php` (PSR-4 + classmap `Dompdf\Cpdf`). Font DejaVu ikut disertakan agar tetap offline.
- Service baru:
  - `App\Services\PdfService` — render HTML → PDF (A4, font DejaVu, nomor halaman otomatis, cache di `storage/cache/pdf`).
  - `App\Services\PrintDocument` — penyaji seragam: pratinjau (`layouts/print`) dengan toolbar **Kembali / Cetak / Unduh PDF**, atau PDF inline (`format=pdf`) / unduhan (`download=1`).
- Template PDF profesional di `app/Views/print/pdf/` (CSS tabel khusus dompdf, kop perusahaan, pita info, tabel item zebra, ringkasan total, catatan, blok tanda tangan, footer):
  `invoice`, `receipt`, `delivery`, `sale-return`, `purchase-return`, `report`, `stock-card`, `stock-adjustment`.
- **Seluruh fungsi cetak kini lewat dompdf** — tidak ada lagi `window.print()`:
  - Invoice, Bukti Penerimaan Barang, Surat Jalan, Nota Retur Pembeli, Nota Retur Supplier (`print.*`).
  - Laporan 8 tab (`print.report`, portrait/landscape otomatis) — memakai data & filter yang sama dengan tampilan/CSV.
  - Kartu Stok (`print.stock-card`) dan Bukti Penyesuaian Stok (`print.stock-adjustment`).
- Pratinjau surat jalan diperbaiki: layout baru **self-contained** (tanpa Tailwind/Google Fonts/Material Symbols) dengan **ikon SVG inline** untuk tombol Cetak & Kembali, sehingga tombol/ikon selalu tampil walau offline. Tombol Cetak memanggil dialog cetak PDF (fallback membuka PDF di tab baru); pintasan Ctrl/Cmd+P diarahkan ke PDF.
- README mendapat bagian **Dokumen cetak & PDF (dompdf)** (struktur vendor, route, format PDF, cache, upgrade manual) dan daftar ekstensi PHP (`dom`, `mbstring`).

### Pengujian revisi
- Instalasi ulang database kosong → “Instalasi berhasil”; nomor penerimaan contoh **`PB-202612-001`**; catatan mutasi “Penerimaan Barang PB-202612-001”.
- Regresi HTTP `flow.mjs` → **15/15 PASS** (marker halaman cetak disesuaikan ke pratinjau PDF).
- Semua route cetak diuji: pratinjau **HTTP 200** + tombol Kembali/Cetak/Unduh; `format=pdf` → `application/pdf`, header `%PDF-`, ukuran ±26–34 KB; `download=1` → `Content-Disposition: attachment` (mis. `Penerimaan-Barang-PB-202612-001.pdf`).
- PDF invoice, penerimaan barang, surat jalan, retur pembeli/supplier, laporan pembelian/komisi, kartu stok, dan penyesuaian stok diperiksa secara visual (render halaman) — layout konsisten, tidak ada kolom terpotong, surat jalan tetap **tanpa harga**.
- Lint PHP 124 file (termasuk vendor) → **0 error**.

## Revisi — diskon per item menjadi potongan per satuan ✅

**Tanggal:** 2026-12-17

- Kolom form invoice berubah menjadi **Diskon / Unit (Rp)**; nilai dibaca sebagai potongan **per satuan**, bukan total baris.
- Rumus baru: `subtotal = Σ(qty × harga satuan)`, `item_discount = Σ(qty × diskon per unit)`, `subtotal baris = (harga satuan − diskon per unit) × qty`, lalu diskon invoice/global dikurangkan dari total.
- Contoh: harga Rp 10.000, qty 5, diskon Rp 1.000 → subtotal baris **Rp 45.000** (sebelumnya Rp 49.000).
- Penyimpanan: kolom baru `sale_items.unit_discount` (per satuan); `sale_items.discount` tetap menyimpan total diskon baris (`unit_discount × qty`) agar laporan/PDF/retur lama tetap kompatibel. Migrasi `2026_12_04_diskon_per_unit.sql` mengisi `unit_discount` data lama dari `discount / qty` tanpa mengubah total historis.
- Validasi: diskon per item maksimal sebesar harga satuan; baris yang ditolak tetap ditampilkan kembali di form (tidak hilang).
- Retur pembeli memakai `qty retur × unit_discount` untuk porsi diskon item; porsi diskon global tetap proporsional.
- Detail invoice & PDF invoice menampilkan kolom **Diskon / Unit**; ringkasan tetap menampilkan total **Diskon Item**.
- Pengujian: invoice 5 × Rp 10.000 diskon Rp 1.000 + global Rp 500 → `subtotal 50.000`, `item_discount 5.000`, `total 44.500`; edit menjadi qty 4 diskon Rp 1.500 → total Rp 34.000; retur 2 unit → nilai Rp 17.000; diskon 10.001 > harga 10.000 ditolak dengan pesan dan isian dipertahankan; migrasi data lama 5.000/5 → `unit_discount` 1.000.

## Fitur baru — pembayaran komisi sales per invoice ✅

**Tanggal:** 2026-12-17

- Tabel baru `commission_payouts` + `commission_payout_items` (migrasi `2026_12_05_pembayaran_komisi.sql`, aman diulang).
- Halaman **Komisi Sales** (`commissions`): kartu ringkasan (total komisi, sudah dibayar, sisa, kelebihan bayar), filter sales/status/periode/pencarian, **status komisi per invoice**, **sisa per invoice**, dan riwayat pembayaran.
- Form **Catat Pembayaran Komisi** (`commissions.create/store`, permission `commissions.manage`): pilih sales person, daftar invoice dengan sisa komisi, nominal default sisa (bisa diubah untuk pembayaran sebagian), tanggal, catatan, total live.
- Nomor dokumen `KOM-YYYYMM-###`; satu dokumen dapat mencakup banyak invoice. Validasi kepemilikan invoice, nominal ≤ sisa, minimal satu invoice, dan minimum payout dari Pengaturan.
- Pembayaran otomatis menjadi **kas keluar** kategori `komisi`; hapus pembayaran mengoreksi kas. Invoice dengan pembayaran komisi tidak bisa diubah/dihapus.
- Struk PDF **Bukti Pembayaran Komisi** (`print.commission`) memakai dompdf + toolbar pratinjau PDF; berisi rincian komisi invoice, pembayaran sebelumnya, pembayaran ini, sisa, total, dan tanda tangan.
- Menu sidebar baru **Komisi Sales**; permission `commissions.view` (lihat/cetak) dan `commissions.manage` (catat/hapus).
- Pengujian: invoice cash 2% (komisi 29.000) dibayar sebagian 10.000 + invoice nominal 5.000 → `KOM-202612-001` total 15.000, status invoice *Dibayar Sebagian* dengan sisa 19.000, kas keluar 15.000; pelunasan 19.000 → status *Sudah Dibayar*; hapus pembayaran mengembalikan status & kas; nominal 30.000 > sisa ditolak; sales role dapat melihat/mencetak tetapi form bayar 403; PDF 1 halaman berhasil dirender.
