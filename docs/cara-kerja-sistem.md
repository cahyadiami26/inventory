# Cara Kerja Sistem — StokFlow

Dokumen ini menjelaskan cara kerja sistem dari sisi pengguna dan logika bisnis di baliknya. Untuk rancangan teknis, lihat `docs/rancangan.md`; untuk rancangan awal dari pemilik, lihat `docs/rancangan-sistem.md`.

## 1. Konsep Inti: Pemisahan Dokumen

Sistem memisahkan secara tegas **dokumen transaksi/tagihan** (uang) dari **pergerakan fisik barang** (stok):

| Kejadian | Dokumen | Efek ke Stok | Efek ke Uang |
|---|---|---|---|
| Pesan barang ke supplier | Purchase Order (`purchases`) | ❌ belum | Hutang usaha (bila belum lunas) |
| Barang dari supplier tiba | Penerimaan Barang (`goods_receipts`) | ✅ **+ stok** (mutasi `IN`) | — |
| Bayar DP/cicilan PO | Pembayaran (`payments`) | — | ↓ hutang |
| Pesan barang ke buyer | Invoice (`sales`) | ❌ belum | Piutang usaha (bila belum lunas) |
| Barang dikirim ke buyer | Surat Jalan (`delivery_orders`) | ✅ **− stok** (mutasi `OUT`) | — |
| Terima DP/cicilan invoice | Pembayaran (`payments`) | — | ↓ piutang |
| Koreksi/selisih stok | Stock Opname (`stock_adjustments`) | ✅ ± stok (mutasi `adjustment`) | — |

Prinsip ini mencegah *double update*: stok hanya berubah lewat Penerimaan Barang, Surat Jalan, dan Stock Opname — semuanya tercatat di kartu stok.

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
| Penerimaan barang | ✅ | ✅ | ❌ |
| Penjualan & Invoice | ✅ | ❌ | ✅ |
| Surat Jalan | ✅ | ✅ | lihat |
| Pembayaran / Hutang & Piutang | ✅ | lihat hutang (tanpa catat bayar) | ✅ (piutang) |
| Stock Opname | ✅ | ✅ | ❌ |
| Laporan keuangan & harga beli/laba | ✅ | ❌ | ❌ |
| Manajemen pengguna & pengaturan | ✅ | ❌ | ❌ |

Role `gudang` sengaja tidak mendapat akses harga beli/laba (permission `cost.view`) sehingga di daftar/detail PO ia hanya melihat qty & status penerimaan, dan di menu *Hutang & Piutang* hanya melihat daftar hutang usaha tanpa tombol bayar. Role `sales` hanya melihat sisi piutang pada menu tersebut.

## 3. Alur Pembelian & Barang Masuk

1. **Buat Purchase Order** (`purchases` + `purchase_items`): pilih supplier, tanggal, jatuh tempo, isi barang & qty & harga beli. Status awal `receipt_status = pending`, `payment_status = unpaid`. **Stok belum berubah.**
2. **Terima barang** di menu *Penerimaan Barang*: pilih PO, isi qty yang benar-benar tiba (boleh sebagian → status PO `partial`, penuh → `received`).
   - Sistem membuat `goods_receipts` + `goods_receipt_items` (nomor `PB-YYYYMM-XXX`).
   - Untuk tiap item: `stock_movements` tipe `in` (menyimpan `stock_before` dan `stock_after`), `products.current_stock += qty`, `purchase_items.qty_received += qty`.
   - `products.buy_price_last` diperbarui ke harga beli terakhir.
   - Semua dalam satu transaksi database (`BEGIN … COMMIT`), baris produk dikunci (`SELECT … FOR UPDATE`).
3. **Bayar hutang** (menu *Hutang & Piutang* / form *Catat Pembayaran* di detail PO): nominal penuh/DP/cicilan, metode cash/transfer/qris.
   - `payments` dicatat dengan `reference_type = purchase` (nomor `PAY-YYYYMM-XXX`, tipe otomatis `dp` → `installment` → `full`).
   - Status pembayaran PO dihitung ulang (lihat bagian 5) dan `cash_transactions` tipe `out` otomatis dibuat.
   - Pembayaran melebihi sisa tagihan atau untuk tagihan yang sudah lunas ditolak.
4. **Ubah / hapus PO**: hanya boleh saat `receipt_status = pending` (belum ada Penerimaan Barang). PO yang sudah punya pembayaran tidak bisa diubah ke total yang lebih kecil dari yang sudah dibayar. PO yang sudah punya Penerimaan Barang atau pembayaran tidak bisa dihapus.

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
net_total     = total_amount − return_amount      (return_amount = retur posted)
remaining     = max(0, net_total − paid_amount)
payment_status:
    paid_amount = 0                          → unpaid   (Belum Lunas)
    0 < paid_amount < net_total              → partial  (Sebagian / DP / Cicilan)
    paid_amount ≥ net_total                  → paid     (LUNAS)
```

`PaymentService::recalculate()` menulis ulang `paid_amount` & `payment_status` setiap ada pembayaran, retur diposting/di-void, atau dokumen diedit. `paid_amount` tidak pernah melebihi `net_total`; kelebihan bayar akibat retur menjadi saldo kredit (tidak otomatis menjadi kas) kecuali user memilih penyelesaian `cash_refund` / `buyer_credit` pada nota retur.

- **Hutang Usaha** = `purchases` dengan `payment_status ≠ paid`; **Piutang Usaha** = `sales` dengan `payment_status ≠ paid`.
- Pembayaran tidak boleh melebihi sisa tagihan (validasi di service).
- Bila PO/invoice diedit setelah ada pembayaran, status dihitung ulang dari total baru (sisa bisa berubah).

## 6. Stock Opname & Kartu Stok

- Koreksi stok **tidak pernah** menimpa `current_stock` langsung tanpa catatan.
- Menu *Stock Opname* (`stock-adjustments`) mencatat `stock_adjustments` (nomor `ADJ-YYYYMM-XXX`, tipe `in`/`out`, qty, alasan) → dalam satu transaksi: kunci produk → nomor ADJ → insert penyesuaian → `StockService::record(..., 'adjustment')` → `stock_movements` (reference `adjustment`, `stock_before`/`stock_after`) → memperbarui `current_stock`. Bila `out` melebihi stok, seluruh transaksi dibatalkan (rollback).
- Detail penyesuaian (`stock-adjustments.show`) adalah bukti cetak A4 berisi barang, jenis, qty, stok sebelum → sesudah, alasan, user, dan kolom tanda tangan.
- **Mutasi Stok** (menu *Mutasi & Kartu Stok*, `stock-movements`) menampilkan seluruh pergerakan (Penerimaan Barang, surat jalan, penyesuaian, stok awal) dengan ringkasan total masuk/keluar, filter barang/tipe/sumber/tanggal, stok sebelum & sesudah, nomor dokumen referensi, dan user.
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
| **Bukti Penerimaan Barang** | `print.receipt&id=` | detail Penerimaan Barang (`receipts.show`) | judul **BUKTI PENERIMAAN BARANG**, No. Penerimaan, tanggal terima, No. PO referensi, data supplier, tabel Qty Dipesan vs **Qty Diterima Sekarang** + total diterima s/d sekarang, kondisi ("Sisa pesanan N (menyusul)" / "Lengkap"), tanda tangan Pengirim/Kurir – Penerima (Staf Gudang) – Mengetahui (Admin/Owner) |
| **Surat Jalan** | `print.delivery&id=` | detail surat jalan (`deliveries.show`) | judul **SURAT JALAN / BUKTI PENGIRIMAN BARANG**, No. SJ, tanggal kirim, invoice referensi, buyer & alamat kirim, supir & kendaraan, tabel **qty dikirim tanpa harga jual**, catatan "Barang telah diterima dalam kondisi baik dan cukup", tanda tangan Bagian Gudang – Supir/Kurir – Penerima (Buyer) |
| **Bukti Pembayaran Komisi** | `print.commission&id=` | detail pembayaran komisi (`commissions.show`) | kop perusahaan, No. `KOM-…`, tanggal bayar, sales person, rincian komisi per invoice (komisi, dibayar sebelumnya, dibayar ini, sisa), total dibayar, sisa komisi, catatan, tanda tangan Admin/Keuangan & Sales Person |

Selain halaman cetak khusus, halaman detail (invoice, Penerimaan Barang, surat jalan, penyesuaian stok, kartu stok) juga bisa dicetak langsung lewat `window.print()` — sidebar & header aplikasi disembunyikan otomatis saat dicetak.

## 9. Laporan & Ekspor CSV

Menu *Laporan* (`reports`) memiliki 6 tab dengan **filter periode global** (Bulanan / Tahunan / Rentang tanggal / Semua periode) + filter pihak:

| Tab | Filter tambahan | Sumber | Kolom / ringkasan |
|---|---|---|---|
| **Pembelian** | supplier | `purchases` + `suppliers` | No. Nota, Tanggal, Supplier, Total, Terbayar, Sisa, Status Bayar, Status Penerimaan + 4 kartu (jumlah dokumen, total, terbayar, belum terbayar) + TOTAL |
| **Penjualan** | buyer | `sales` + `buyers` | No. Invoice, Tanggal, Buyer, Tipe (Retail/Grosir), Total, Terbayar, Sisa, Status Bayar, Status Kirim + kartu + TOTAL |
| **Hutang** | supplier | `purchases` (`payment_status <> 'paid'`) | Supplier, No. Nota, Tanggal PO, Jatuh Tempo (ditandai "(lewat)"), Total Tagihan, Sisa Hutang, Status + TOTAL |
| **Piutang** | buyer | `sales` (`payment_status <> 'paid'`) | Buyer, No. Invoice, Tanggal Invoice, Jatuh Tempo, Total Tagihan, Sisa Piutang, Status + TOTAL |
| **Kas** | — (periode) | `cash_transactions` | Saldo Awal Periode (saldo sebelum tanggal awal), tiap transaksi: Tanggal, Keterangan, Kategori, Kas Masuk, Kas Keluar, **Saldo Akhir** berjalan; kartu Saldo Awal / Kas Masuk / Kas Keluar / Saldo Akhir + TOTAL PERIODE |
| **Stok Barang** | kategori, cari SKU/nama | `products` + `stock_movements` | SKU, Nama, Kategori, Satuan, **Stok Awal** (mutasi sebelum tanggal awal), **Masuk** (Penerimaan Barang/stok awal), **Keluar** (surat jalan), **Koreksi (+)** & **Koreksi (−)** (opname), **Stok Akhir** = awal + masuk − keluar + koreksi; tautan Kartu Stok per barang; kartu ringkasan + TOTAL |
| **Retur** | arah retur (`purchase`/`sale`) | `purchase_returns` + `sale_returns` | Arah (Ke Supplier / Dari Pembeli), No. Retur, Tanggal, Dokumen sumber (PO/Invoice), Pihak (supplier/buyer), Alasan, Nilai Retur, Status; kartu jumlah retur / total nilai / nilai HPP + TOTAL |
| **Komisi Sales** | sales person | `sales` + `sales_persons` | Kode, Nama, Jumlah Invoice, Omzet Bruto, Retur, Omzet Netto, Dibayar, Dasar Komisi, Rata² Rate, Komisi + TOTAL; bila filter sales person dipilih muncul **rincian per invoice** (Nilai Netto, Dibayar, Dasar, Rate, Komisi) + ringkasan pengaturan komisi aktif |

- Laporan **tidak** dibatasi jumlah baris (seluruh data pada periode/filter ditampilkan agar cocok untuk dicetak), dilengkapi kop *Laporan … / Periode … / Dicetak: …*, tombol **Cetak** (A4) dan tautan **Semua periode**.
- **Ekspor CSV** (`reports.export`) mengikuti tab & filter aktif → berkas `laporan-<tab>-<periode>.csv` (mis. `laporan-sales-2026-12.csv`, `laporan-stock-semua.csv`), dipisah titik-koma (`;`), BOM UTF-8 agar rapi di Excel, nilai berisi `;`/kutip di-escape, dan sel teks berawalan `= + - @` dinetralkan (anti formula injection).
- **Hak akses laporan:** `admin`/`owner` (semua tab via `reports.view`), `gudang` (tab *Stok Barang* via `reports.stock` + *Retur* via `reports.returns`), `sales` (tab *Penjualan*, *Piutang*, *Retur* via `reports.sales` + *Komisi Sales* via `commissions.view`). Tab yang tidak diizinkan → 403; menu & tab menyesuaikan role.
- **Validasi filter:** format bulan (`YYYY-MM`), tahun (`YYYY`), tanggal (`YYYY-MM-DD`) tidak valid → diganti default aman; rentang tanggal terbalik ditukar otomatis.

## 10. Dashboard

- **Nilai Persediaan** = Σ(`current_stock` × `buy_price_last`) produk aktif.
- **PO Menunggu Penerimaan** = jumlah PO berstatus `pending`/`partial` + berapa yang parsial.
- **Siap Surat Jalan** = jumlah invoice berstatus `pending`/`partial`.
- **Sisa Piutang & Hutang** = Σ sisa tagihan netto (`total − retur − dibayar`) penjualan + pembelian belum lunas, plus jumlah jatuh tempo ≤ 7 hari.
- **Retur Bulan Ini** = jumlah nota retur posted (RTS + RTP) & nilainya pada bulan berjalan, dengan tautan ke laporan retur.
- **Grafik Mutasi 7 Hari** = total qty `in` vs `out` per hari dari `stock_movements`.
- **Tabel antrean**: 5 mutasi terakhir, PO yang menunggu Penerimaan Barang, invoice yang menunggu SJ/pelunasan.

## 11. Retur (RTS & RTP)

Dua arah retur memakai pola yang sama: **draft → posted → (opsional) void**, nomor `RTS-YYYYMM-###` / `RTP-YYYYMM-###`, dan **baru mengubah stok/tagihan setelah diposting**.

| Aspek | Retur ke Supplier (RTS) | Retur dari Pembeli (RTP) |
|---|---|---|
| Menu | *Retur* → tab **Ke Supplier** (`purchase-returns`) | *Retur* → tab **Dari Pembeli** (`returns`, detail `sale-returns.show`) |
| Sumber | PO yang sudah diterima | Invoice yang sudah dikirim (SJ) |
| Batas qty | qty diterima − qty sudah diretur (posted) | qty dikirim − qty sudah diretur (posted) |
| Nilai baris | `qty × harga beli` (diskon header PO proporsional) | `qty × (harga jual − diskon per unit) − porsi diskon invoice` |
| Stok saat posting | **keluar** (`purchase_return`) | **masuk** hanya kondisi `good` (`sale_return`); `damaged` tidak menambah stok |
| Dampak tagihan | `purchases.return_amount` naik → hutang netto turun | `sales.return_amount` naik → piutang netto turun |
| Penyelesaian | `supplier_credit` (kredit) atau `cash_refund` (kas **masuk** `retur_pembelian`) | `buyer_credit` (kredit) atau `cash_refund` (kas **keluar** `retur_penjualan`) |
| Cetak | `print.purchase-return&id=` | `print.sale-return&id=` |

- Validasi: minimal satu baris, qty bulat ≥ 1 dan tidak melebihi sisa, alasan wajib (`damaged`, `wrong_item`, `expired`, `quality`, `over_delivery`, `other` untuk RTP; tanpa `over_delivery` untuk RTS), retur tidak boleh membuat `return_amount > total_amount`.
- **Void** hanya untuk nota posted: stok dikembalikan ke posisi semula (mutasi balik), `return_amount` dokumen dihitung ulang dari retur posted lain, pembayaran/status dihitung ulang; draft bisa dihapus.
- Penyelesaian hanya bisa dilakukan sekali (`settlement ≠ none` ditolak) dan hanya untuk nota posted.
- Tombol **Buat Retur** tersedia di detail invoice & detail PO, lengkap dengan daftar retur terkait. Laporan **Retur** ada di `reports&tab=returns` (filter arah), CSV `reports.export?tab=returns`, dan dashboard menampilkan kartu *Retur Bulan Ini*.

## 12. Diskon Invoice (per Item & Global)

Invoice mendukung **dua tingkat diskon** yang bisa dipakai bersamaan:

1. **Diskon per item (per satuan)** — kolom `Diskon / Unit (Rp)` di setiap baris form invoice. Nilai ini **mengurangi harga satuan lebih dulu**, baru dikalikan qty: `(harga satuan − diskon per unit) × qty`. Baris lain boleh 0, jadi sebagian barang saja bisa didiskon.
2. **Diskon invoice/global** — satu nilai `Rp` untuk seluruh invoice (`sales.discount`, input form bernama `invoice_discount` agar tidak bentrok dengan array `discount[]`).

```
harga efektif   = harga satuan − diskon per unit      (diskon ≤ harga satuan)
subtotal        = Σ (qty × harga satuan)
item_discount   = Σ (qty × diskon per unit)
discount        = diskon invoice/global               (maksimal subtotal − item_discount)
total_amount    = subtotal − item_discount − discount
```

Contoh: harga Rp 10.000, qty 5, diskon per unit Rp 1.000 → `(10.000 − 1.000) × 5 = 45.000` (bukan `50.000 − 1.000`).

- `Sale::calculateTotals()` adalah satu-satunya tempat rumus ini; dipakai saat create, update, dan uji.
- Validasi: diskon per item tidak boleh melebihi **harga satuan**; diskon global dibatasi sisa setelah diskon item (tidak pernah membuat total negatif).
- Penyimpanan: `sale_items.unit_discount` = diskon per satuan, `sale_items.discount` = total diskon baris (`unit_discount × qty`), `sale_items.subtotal` = `(unit_price − unit_discount) × qty`; ringkasan di `sales.item_discount` & `sales.discount`.
- **Retur** memakai `unit_discount × qty retur` sebagai porsi diskon item (bukan lagi membagi total diskon baris), lalu porsi diskon global dialokasikan proporsional.
- Data invoice lama tetap aman: migrasi `2026_12_04_diskon_per_unit.sql` mengisi `unit_discount` dari `discount / qty` tanpa mengubah total historis.
- Tampil di form invoice (ringkasan Subtotal / Diskon Item / Diskon Invoice / Total), detail invoice, cetak invoice, laporan penjualan/piutang (nilai netto setelah retur), dan CSV.

## 13. Sales Person & Komisi (5 Mode)

- Master **Sales Person** (`sales-persons`): kode (`SP-001`), nama, telepon/email, `default_rate` (%), status aktif, opsional terhubung ke akun user. Buyer bisa punya sales person default (`buyers.sales_person_id`); invoice memakai sales person dari buyer bila form tidak memilih.
- **Waterfall rate** saat invoice dibuat: rate khusus invoice (bila diizinkan) → `sales_persons.default_rate` → `commission_rate_default` di Pengaturan. Semua snapshot disimpan di invoice (`commission_mode`, `commission_rate`, `commission_base`, `commission_source`) sehingga perubahan setting **tidak** mengubah invoice lama.
- **Lima mode** (dipilih di *Pengaturan → Komisi Sales*):

| Mode | Dasar komisi | Kapan diakui |
|---|---|---|
| `cash` | yang sudah dibayar buyer (maksimum netto) | setiap pembayaran (DP langsung dihitung) |
| `accrual` | netto invoice | saat invoice terbit |
| `on_paid` | netto invoice | hanya setelah invoice lunas |
| `per_invoice` | yang sudah dibayar buyer | setiap pembayaran, memakai **rate wajib per invoice** |
| `per_invoice_fixed` | **nominal Rp tetap per invoice** (bukan persentase) | saat invoice terbit, tidak tergantung pembayaran |

- `netto = total_amount − return_amount`; `commission_base` (`net`/`gross`) menentukan apakah nilai dasar memakai netto setelah diskon & retur atau bruto. Komisi dibulatkan sesuai `commission_round_to` (0/1/100/500/1000).
- **Mode nominal per invoice** memakai nominal global `commission_fixed_default`; bila `commission_allow_invoice_override` aktif, form invoice menampilkan kolom **Komisi Nominal Invoice (Rp)** yang boleh diisi manual (kosong = nominal global). Snapshot nominal disimpan di `sales.commission_fixed` dan komisi langsung diakui penuh saat invoice terbit (tidak menunggu pembayaran, tidak dikurangi retur). Nominal 0 berarti tanpa komisi; pembulatan `commission_round_to` tetap berlaku.
- **Pengaturan komisi** (8 key): `commission_enabled`, `commission_mode`, `commission_rate_default`, `commission_fixed_default`, `commission_base`, `commission_round_to`, `commission_allow_invoice_override`, `commission_min_payout` — bisa diubah tanpa mengubah kode.
- `CommissionService` menyediakan `recap()` (rekap per sales), `detail()` (rincian invoice), `earnedForSale()`, `baseForSale()`, `netTotal()`. Laporan **Komisi Sales** (`reports&tab=commissions`, CSV `reports.export?tab=commissions`) memakai service yang sama dengan blok komisi di detail invoice.

### Pembayaran komisi sales

- Menu **Komisi Sales** (`commissions`, permission `commissions.view`) menampilkan:
  - ringkasan total komisi, sudah dibayar, sisa komisi, dan invoice kelebihan bayar;
  - **status komisi per invoice**: `Belum Dibayar`, `Dibayar Sebagian`, `Sudah Dibayar`, atau `Kelebihan Bayar` (bila retur membuat komisi lebih kecil dari yang sudah dibayar);
  - **sisa komisi per invoice** = `komisi invoice − Σ pembayaran komisi invoice tersebut`;
  - riwayat pembayaran beserta tautan struk.
- Form **Catat Pembayaran Komisi** (`commissions.create`, permission `commissions.manage`):
  1. pilih sales person → daftar invoice yang masih punya sisa komisi;
  2. isi tanggal, catatan, dan nominal per invoice (default = sisa; 0/kosong = tidak dibayar sekarang);
  3. simpan → satu dokumen `KOM-YYYYMM-###` berisi banyak invoice.
- Tabel: `commission_payouts` (header: nomor, sales person, tanggal, total, catatan) dan `commission_payout_items` (per invoice: komisi saat bayar, dibayar sebelumnya, nominal bayar, sisa setelah).
- Validasi: invoice harus milik sales person terpilih, nominal ≤ sisa komisi, minimal satu invoice, dan total memenuhi `commission_min_payout` bila diisi.
- Setiap pembayaran otomatis membuat **kas keluar** kategori `komisi` (`cash_transactions`, reference `commission_payout`). Menghapus pembayaran (koreksi, `commissions.manage`) juga menghapus kas keluar terkait.
- Invoice yang sudah memiliki pembayaran komisi **tidak dapat diubah/dihapus** agar snapshot komisi tetap konsisten.
- **Cetak struk/bukti**: `print.commission&id=` → PDF A4 *Bukti Pembayaran Komisi* (kop perusahaan, sales person, rincian invoice, komisi, dibayar sebelumnya, dibayar ini, sisa, total, catatan, tanda tangan). Pratinjau memakai toolbar PDF standar (`format=pdf`, `download=1`).

## 14. Keamanan Singkat

- Password bcrypt; tidak pernah disimpan/ ditampilkan plaintext.
- Semua form POST memakai token CSRF; request tanpa token valid ditolak.
- Semua query prepared statement; output HTML di-escape.
- Role `gudang` dan `sales` dibatasi sesuai matriks di bagian 2.
- Logout menghapus sesi; cookie sesi `httponly` + `samesite=Lax`.
