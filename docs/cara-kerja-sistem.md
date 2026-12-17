# Cara Kerja Sistem — StokFlow

Dokumen ini menjelaskan cara kerja sistem dari sisi pengguna dan logika bisnis di baliknya. Untuk rancangan teknis, lihat `docs/rancangan.md`; untuk rancangan awal dari pemilik, lihat `docs/rancangan-sistem.md`.

## 1. Konsep Inti: Pemisahan Dokumen

Sistem memisahkan secara tegas **dokumen transaksi/tagihan** (uang) dari **pergerakan fisik barang** (stok):

| Kejadian | Dokumen | Efek ke Stok | Efek ke Uang |
|---|---|---|---|
| Pesan barang ke supplier | Purchase Order (`purchases`) | ❌ belum | Hutang usaha (bila belum lunas) |
| Barang dari supplier tiba | Penerimaan Barang / GRN (`goods_receipts`) | ✅ **+ stok** (mutasi `IN`) | — |
| Bayar DP/cicilan PO | Pembayaran (`payments`) | — | ↓ hutang |
| Pesan barang ke buyer | Invoice (`sales`) | ❌ belum | Piutang usaha (bila belum lunas) |
| Barang dikirim ke buyer | Surat Jalan (`delivery_orders`) | ✅ **− stok** (mutasi `OUT`) | — |
| Terima DP/cicilan invoice | Pembayaran (`payments`) | — | ↓ piutang |
| Koreksi/selisih stok | Stock Opname (`stock_adjustments`) | ✅ ± stok (mutasi `adjustment`) | — |

Prinsip ini mencegah *double update*: stok hanya berubah lewat GRN, Surat Jalan, dan Stock Opname — semuanya tercatat di kartu stok.

## 2. Login, Session & Hak Akses (RBAC)

1. Pengguna membuka aplikasi → bila belum login diarahkan ke halaman **Masuk**.
2. Kredensial diverifikasi terhadap tabel `users` (password di-hash bcrypt via `password_hash()`; verifikasi `password_verify()`; rehash otomatis bila perlu).
3. Akun nonaktif (`is_active = 0`) tidak bisa login; riwayat transaksinya tetap ada.
4. Setelah login, sesi menyimpan `user_id`; setiap transaksi otomatis mencatat `created_by`/`received_by` dari sesi (audit trail).
5. Hak akses per role (lihat `config/permissions.php`):

| Fitur | admin/owner | gudang | sales |
|---|:---:|:---:|:---:|
| Dashboard | ✅ | ✅ | ✅ |
| Lihat barang | ✅ | ✅ | ✅ |
| Kelola barang/supplier/kategori/satuan | ✅ | ❌ | ❌ |
| Buyer | ✅ | ❌ | ✅ |
| Purchase Order | ✅ | lihat | ❌ |
| Penerimaan barang (GRN) | ✅ | ✅ | ❌ |
| Penjualan & Invoice | ✅ | ❌ | ✅ |
| Surat Jalan | ✅ | ✅ | lihat |
| Pembayaran / Hutang & Piutang | ✅ | lihat hutang (tanpa catat bayar) | ✅ (piutang) |
| Stock Opname | ✅ | ✅ | ❌ |
| Laporan keuangan & harga beli/laba | ✅ | ❌ | ❌ |
| Manajemen pengguna & pengaturan | ✅ | ❌ | ❌ |

Role `gudang` sengaja tidak mendapat akses harga beli/laba (permission `cost.view`) sehingga di daftar/detail PO ia hanya melihat qty & status penerimaan, dan di menu *Hutang & Piutang* hanya melihat daftar hutang usaha tanpa tombol bayar. Role `sales` hanya melihat sisi piutang pada menu tersebut.

## 3. Alur Pembelian & Barang Masuk

1. **Buat Purchase Order** (`purchases` + `purchase_items`): pilih supplier, tanggal, jatuh tempo, isi barang & qty & harga beli. Status awal `receipt_status = pending`, `payment_status = unpaid`. **Stok belum berubah.**
2. **Terima barang** di menu *Penerimaan (GRN)*: pilih PO, isi qty yang benar-benar tiba (boleh sebagian → status PO `partial`, penuh → `received`).
   - Sistem membuat `goods_receipts` + `goods_receipt_items` (nomor `GRN-YYYYMM-XXX`).
   - Untuk tiap item: `stock_movements` tipe `in` (menyimpan `stock_before` dan `stock_after`), `products.current_stock += qty`, `purchase_items.qty_received += qty`.
   - `products.buy_price_last` diperbarui ke harga beli terakhir.
   - Semua dalam satu transaksi database (`BEGIN … COMMIT`), baris produk dikunci (`SELECT … FOR UPDATE`).
3. **Bayar hutang** (menu *Hutang & Piutang* / form *Catat Pembayaran* di detail PO): nominal penuh/DP/cicilan, metode cash/transfer/qris.
   - `payments` dicatat dengan `reference_type = purchase` (nomor `PAY-YYYYMM-XXX`, tipe otomatis `dp` → `installment` → `full`).
   - Status pembayaran PO dihitung ulang (lihat bagian 5) dan `cash_transactions` tipe `out` otomatis dibuat.
   - Pembayaran melebihi sisa tagihan atau untuk tagihan yang sudah lunas ditolak.
4. **Ubah / hapus PO**: hanya boleh saat `receipt_status = pending` (belum ada GRN). PO yang sudah punya pembayaran tidak bisa diubah ke total yang lebih kecil dari yang sudah dibayar. PO yang sudah punya GRN atau pembayaran tidak bisa dihapus.

## 4. Alur Penjualan & Pengiriman

1. **Buat Invoice** (`sales` + `sale_items`): pilih buyer (tipe buyer menentukan harga default: `retail` → `sell_price_retail`, `grosir` → `sell_price_wholesale`, tetap bisa diubah manual), diskon, jatuh tempo. Status awal `delivery_status = pending`, `payment_status = unpaid`. **Stok belum berubah.**
2. **Cetak Surat Jalan** di menu *Surat Jalan*: pilih invoice, isi qty kirim (boleh parsial), data supir & kendaraan.
   - Sistem membuat `delivery_orders` + `delivery_order_items` (nomor `SJ-YYYYMM-XXX`).
   - Untuk tiap item: validasi stok cukup → `stock_movements` tipe `out` (`stock_before/after`), `products.current_stock -= qty`, `sale_items.qty_delivered += qty`.
   - Status invoice: `delivered` bila semua item terkirim penuh, `partial` bila sebagian.
   - **Surat jalan tidak pernah menampilkan harga jual** — hanya qty & keterangan.
3. **Terima pembayaran** (DP/cicilan/pelunasan): `payments` dengan `reference_type = sale` (nomor `PAY-YYYYMM-XXX`, tipe otomatis `dp` → `installment` → `full`), status invoice dihitung ulang, `cash_transactions` tipe `in` dibuat otomatis. Pembayaran bisa dicatat dari detail invoice maupun dari halaman *Hutang & Piutang* (tab Piutang Usaha).
4. **Ubah / hapus invoice**: hanya boleh saat `delivery_status = pending` (belum ada surat jalan). Invoice yang sudah punya pembayaran tidak bisa diubah ke total yang lebih kecil dari yang sudah dibayar. Invoice yang sudah punya surat jalan atau pembayaran tidak bisa dihapus.
5. **Validasi stok saat kirim**: bila stok tidak cukup, pengiriman ditolak seluruhnya (transaksi rollback) — surat jalan tidak terbentuk dan stok tidak berubah.

## 5. Logika Status Pembayaran & Hutang/Piutang

Terpusat di `PaymentService` (batch 3–4), berlaku untuk `purchases` dan `sales`:

```
paid_amount   = SUM(payments.amount WHERE reference = faktur)
remaining     = total_amount − paid_amount
payment_status:
    paid_amount = 0                          → unpaid   (Belum Lunas)
    0 < paid_amount < total_amount           → partial  (Sebagian / DP / Cicilan)
    paid_amount ≥ total_amount               → paid     (LUNAS)
```

- **Hutang Usaha** = `purchases` dengan `payment_status ≠ paid`; **Piutang Usaha** = `sales` dengan `payment_status ≠ paid`.
- Pembayaran tidak boleh melebihi sisa tagihan (validasi di service).
- Bila PO/invoice diedit setelah ada pembayaran, status dihitung ulang dari total baru (sisa bisa berubah).

## 6. Stock Opname & Kartu Stok

- Koreksi stok **tidak pernah** menimpa `current_stock` langsung tanpa catatan.
- Menu *Stock Opname* (`stock-adjustments`) mencatat `stock_adjustments` (nomor `ADJ-YYYYMM-XXX`, tipe `in`/`out`, qty, alasan) → dalam satu transaksi: kunci produk → nomor ADJ → insert penyesuaian → `StockService::record(..., 'adjustment')` → `stock_movements` (reference `adjustment`, `stock_before`/`stock_after`) → memperbarui `current_stock`. Bila `out` melebihi stok, seluruh transaksi dibatalkan (rollback).
- Detail penyesuaian (`stock-adjustments.show`) adalah bukti cetak A4 berisi barang, jenis, qty, stok sebelum → sesudah, alasan, user, dan kolom tanda tangan.
- **Mutasi Stok** (menu *Mutasi & Kartu Stok*, `stock-movements`) menampilkan seluruh pergerakan (GRN, surat jalan, penyesuaian, stok awal) dengan ringkasan total masuk/keluar, filter barang/tipe/sumber/tanggal, stok sebelum & sesudah, nomor dokumen referensi, dan user.
- **Kartu Stok** (`stock-movements.card`) menampilkan riwayat kronologis satu barang: baris **Saldo Awal** (akumulasi mutasi sebelum `date_from`), kolom Masuk / Keluar / **Saldo berjalan** (dihitung ulang dari saldo awal — arah `adjustment` dihitung sebagai masuk), dan baris **Saldo Akhir**, siap dicetak A4.

## 7. Kas (Arus Kas)

- `cash_transactions` mencatat seluruh uang masuk/keluar: otomatis dari `payments` (`in` kategori `penjualan` untuk penjualan, `out` kategori `pembelian` untuk pembelian; `reference_type='payment'`) + transaksi manual (`reference_type='manual'`) dengan kategori `operasional`, `gaji`, `transport`, `modal`, `lainnya` (tipe `in` atau `out`).
- Halaman *Arus Kas* (`cash`) menampilkan 3 kartu ringkasan keseluruhan (total masuk, total keluar, saldo kas) dan buku kas: Tanggal, Keterangan, Kategori, Jenis, Kas Masuk, Kas Keluar, **Saldo berjalan**, Sumber (Otomatis + nomor `PAY-…` / Manual), dan user pencatat; dilengkapi filter cari/jenis/kategori/sumber/rentang tanggal.
- Transaksi manual diinput lewat form di halaman kas (butuh `cash.manage`). Hanya transaksi manual yang bisa dihapus; transaksi otomatis dari pembayaran dilindungi dan harus dibatalkan lewat modul pembayaran terkait.
- Hak akses: `cash.view` (lihat halaman kas — admin, owner, sales) dan `cash.manage` (input/hapus transaksi manual — admin, owner); mutasi/kartu stok butuh `stock.view`, stock opname butuh `stock.adjust` (admin, owner, gudang).

## 8. Dokumen Cetak (A4)

Semua dokumen memakai **CSS print A4** (tombol Cetak / Ctrl+P, tanpa library PDF berat). Halaman cetak khusus memakai **layout `layouts/print`** (tanpa sidebar/header aplikasi) sehingga lembar A4 hanya berisi dokumen; tombol *Cetak / Simpan PDF* dan *Kembali* tidak ikut tercetak (`.no-print`).

| Dokumen | Route | Dibuka dari | Isi utama |
|---|---|---|---|
| **Invoice Penjualan** | `print.invoice&id=` | detail invoice (`sales.show`) | kop perusahaan, No. Invoice, tanggal & jatuh tempo, data buyer, tipe harga, status bayar/kirim, tabel item + harga satuan + subtotal, Subtotal / Diskon / Total Tagihan / Sudah Dibayar / **Sisa Tagihan**, riwayat pembayaran (`PAY-…`), catatan, tanda tangan |
| **Bukti Penerimaan Barang (GRN)** | `print.grn&id=` | detail GRN (`receipts.show`) | judul **BUKTI PENERIMAAN BARANG**, No. GRN, tanggal terima, No. PO referensi, data supplier, tabel Qty Dipesan vs **Qty Diterima Sekarang** + total diterima s/d sekarang, kondisi ("Sisa pesanan N (menyusul)" / "Lengkap"), tanda tangan Pengirim/Kurir – Penerima (Staf Gudang) – Mengetahui (Admin/Owner) |
| **Surat Jalan** | `print.delivery&id=` | detail surat jalan (`deliveries.show`) | judul **SURAT JALAN / BUKTI PENGIRIMAN BARANG**, No. SJ, tanggal kirim, invoice referensi, buyer & alamat kirim, supir & kendaraan, tabel **qty dikirim tanpa harga jual**, catatan "Barang telah diterima dalam kondisi baik dan cukup", tanda tangan Bagian Gudang – Supir/Kurir – Penerima (Buyer) |

Selain halaman cetak khusus, halaman detail (invoice, GRN, surat jalan, penyesuaian stok, kartu stok) juga bisa dicetak langsung lewat `window.print()` — sidebar & header aplikasi disembunyikan otomatis saat dicetak.

## 9. Laporan & Ekspor CSV

Menu *Laporan* (`reports`) memiliki 6 tab dengan **filter periode global** (Bulanan / Tahunan / Rentang tanggal / Semua periode) + filter pihak:

| Tab | Filter tambahan | Sumber | Kolom / ringkasan |
|---|---|---|---|
| **Pembelian** | supplier | `purchases` + `suppliers` | No. Nota, Tanggal, Supplier, Total, Terbayar, Sisa, Status Bayar, Status Penerimaan + 4 kartu (jumlah dokumen, total, terbayar, belum terbayar) + TOTAL |
| **Penjualan** | buyer | `sales` + `buyers` | No. Invoice, Tanggal, Buyer, Tipe (Retail/Grosir), Total, Terbayar, Sisa, Status Bayar, Status Kirim + kartu + TOTAL |
| **Hutang** | supplier | `purchases` (`payment_status <> 'paid'`) | Supplier, No. Nota, Tanggal PO, Jatuh Tempo (ditandai "(lewat)"), Total Tagihan, Sisa Hutang, Status + TOTAL |
| **Piutang** | buyer | `sales` (`payment_status <> 'paid'`) | Buyer, No. Invoice, Tanggal Invoice, Jatuh Tempo, Total Tagihan, Sisa Piutang, Status + TOTAL |
| **Kas** | — (periode) | `cash_transactions` | Saldo Awal Periode (saldo sebelum tanggal awal), tiap transaksi: Tanggal, Keterangan, Kategori, Kas Masuk, Kas Keluar, **Saldo Akhir** berjalan; kartu Saldo Awal / Kas Masuk / Kas Keluar / Saldo Akhir + TOTAL PERIODE |
| **Stok Barang** | kategori, cari SKU/nama | `products` + `stock_movements` | SKU, Nama, Kategori, Satuan, **Stok Awal** (mutasi sebelum tanggal awal), **Masuk** (GRN/stok awal), **Keluar** (surat jalan), **Koreksi (+)** & **Koreksi (−)** (opname), **Stok Akhir** = awal + masuk − keluar + koreksi; tautan Kartu Stok per barang; kartu ringkasan + TOTAL |

- Laporan **tidak** dibatasi jumlah baris (seluruh data pada periode/filter ditampilkan agar cocok untuk dicetak), dilengkapi kop *Laporan … / Periode … / Dicetak: …*, tombol **Cetak** (A4) dan tautan **Semua periode**.
- **Ekspor CSV** (`reports.export`) mengikuti tab & filter aktif → berkas `laporan-<tab>-<periode>.csv` (mis. `laporan-sales-2026-12.csv`, `laporan-stock-semua.csv`), dipisah titik-koma (`;`), BOM UTF-8 agar rapi di Excel, nilai berisi `;`/kutip di-escape, dan sel teks berawalan `= + - @` dinetralkan (anti formula injection).
- **Hak akses laporan:** `admin`/`owner` (semua tab via `reports.view`), `gudang` (hanya tab *Stok Barang* via `reports.stock`), `sales` (hanya tab *Penjualan* & *Piutang* via `reports.sales`). Tab yang tidak diizinkan → 403; menu & tab menyesuaikan role.
- **Validasi filter:** format bulan (`YYYY-MM`), tahun (`YYYY`), tanggal (`YYYY-MM-DD`) tidak valid → diganti default aman; rentang tanggal terbalik ditukar otomatis.

## 10. Dashboard

- **Nilai Persediaan** = Σ(`current_stock` × `buy_price_last`) produk aktif.
- **PO Menunggu GRN** = jumlah PO berstatus `pending`/`partial` + berapa yang parsial.
- **Siap Surat Jalan** = jumlah invoice berstatus `pending`/`partial`.
- **Sisa Piutang & Hutang** = Σ sisa tagihan penjualan + pembelian belum lunas, plus jumlah jatuh tempo ≤ 7 hari.
- **Grafik Mutasi 7 Hari** = total qty `in` vs `out` per hari dari `stock_movements`.
- **Tabel antrean**: 5 mutasi terakhir, PO yang menunggu GRN, invoice yang menunggu SJ/pelunasan.

## 11. Keamanan Singkat

- Password bcrypt; tidak pernah disimpan/ ditampilkan plaintext.
- Semua form POST memakai token CSRF; request tanpa token valid ditolak.
- Semua query prepared statement; output HTML di-escape.
- Role `gudang` dan `sales` dibatasi sesuai matriks di bagian 2.
- Logout menghapus sesi; cookie sesi `httponly` + `samesite=Lax`.
