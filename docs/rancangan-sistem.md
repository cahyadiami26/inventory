# Rancangan Sistem Inventory Retail & Grosir

Dokumen ini berisi rancangan arsitektur database, alur bisnis (*business flow*), sistem login & hak akses, logika pembayaran (hutang/piutang), dokumen cetak operasional, serta struktur laporan untuk sistem inventory perusahaan kecil yang bergerak di bidang penjualan retail maupun grosir.

## 1. Fitur Login, Autentikasi & Hak Akses (RBAC)

Agar data stok dan keuangan aman serta setiap pergerakan barang memiliki penanggung jawab (*audit trail*), sistem dilengkapi dengan fitur login berbasis **Session** (atau JWT jika menggunakan API/frontend terpisah):

* **Keamanan Password:** Password wajib disimpan menggunakan fungsi *hashing* satu arah seperti `password_hash()` (Bcrypt/Argon2).
* **Log Penanggung Jawab:** Setiap transaksi (pembelian, penerimaan barang, penjualan, surat jalan, koreksi stok, dan pembayaran) otomatis menyimpan `user_id` pengguna yang sedang login.
* **Pembagian Hak Akses (*Role-Based Access Control*):**
  * **`admin` / `owner`**: Akses penuh ke seluruh modul, manajemen user, laporan keuangan, hutang/piutang, dan koreksi stok manual.
  * **`gudang`**: Mengelola penerimaan barang (cetak bukti terima), surat jalan pengiriman (cetak bukti kirim), cek stok, dan usulan *stock opname*. Tidak memiliki akses ke harga beli/laba.
  * **`kasir` / `sales`**: Mengelola data buyer, mencatat penjualan, mencetak invoice, dan mencatat pembayaran masuk.

## 2. Alur Bisnis Utama (*Business Flow*)

Agar data stok dan keuangan selalu sinkron (mencegah *double update*), sistem memisahkan secara tegas antara dokumen **transaksi/tagihan** dan dokumen **pergerakan barang**.

### A. Alur Pembelian & Barang Masuk

1. **Purchase Order / Nota Pembelian (`purchases`):** Mencatat pesanan ke supplier, harga beli, dan status pembayaran awal. *Tahap ini belum menambah stok* (kecuali untuk pembelian tunai langsung terima).
2. **Penerimaan Barang (`goods_receipts`):** Mencatat barang fisik yang benar-benar tiba (bisa sekaligus atau bertahap/parsial dari satu nota pembelian) serta mencetak **Bukti Penerimaan Barang (GRN)**.
3. **Mutasi Stok (`stock_movements`):** Begitu penerimaan barang dikonfirmasi, sistem otomatis mencatat kartu stok tipe `IN` dan menambah `current_stock` pada tabel barang.
4. **Hutang & Pembayaran (`payments`):** Jika belum lunas, sisa tagihan otomatis tercatat sebagai **Hutang Usaha**. Setiap pembayaran DP atau cicilan akan mengurangi sisa hutang hingga status menjadi `LUNAS`.

### B. Alur Penjualan & Pengiriman

1. **Penjualan & Invoice (`sales`):** Mencatat pesanan dari buyer, harga jual, diskon, dan menerbitkan **Invoice Penjualan**.
2. **Surat Jalan (`delivery_orders`):** Mencetak dokumen pengiriman fisik / **Bukti Pengiriman Barang** (tanpa mencantumkan harga jual). Saat surat jalan diproses/dikirim, sistem otomatis mencatat kartu stok tipe `OUT` dan mengurangi `current_stock`.
3. **Piutang & Pembayaran (`payments`):** Sama seperti pembelian, jika bayar bertahap/DP, sisa tagihan otomatis tercatat sebagai **Piutang Usaha**.

### C. Update Stok Manual (*Stock Opname / Adjustment*)

* Untuk koreksi selisih stok, barang rusak, atau hilang, **jangan menimpa langsung** angka stok di tabel barang tanpa catatan.
* Gunakan tabel `stock_adjustments` (mencatat alasan & penyesuaian `+` atau `-`) yang otomatis menulis ke `stock_movements` agar riwayat perubahan tetap bisa diaudit.

## 3. Rancangan Struktur Database (ERD Sederhana)

Berikut adalah tabel-tabel inti yang dibutuhkan (kompatibel dengan MySQL/MariaDB):

### 1. Data Master & Autentikasi

* **`users`**:
  * `id` (`BIGINT UNSIGNED`, Primary Key, Auto Increment)
  * `name` (`VARCHAR(100)`) — Nama lengkap staf
  * `username` (`VARCHAR(50)`, Unique) — Untuk login
  * `email` (`VARCHAR(100)`, Unique, Nullable)
  * `password` (`VARCHAR(255)`) — Hasil hash password
  * `role` (`ENUM('admin', 'gudang', 'sales', 'owner')`)
  * `is_active` (`TINYINT(1)`, Default `1`) — Menonaktifkan staf tanpa menghapus riwayat transaksi
  * `last_login` (`DATETIME`, Nullable)
  * `created_at` (`TIMESTAMP`), `updated_at` (`TIMESTAMP`)
* **`suppliers`**: `id`, `code`, `name`, `phone`, `address`, `notes`.
* **`buyers`**: `id`, `code`, `name`, `type` (`retail`, `grosir`), `phone`, `address`, `credit_limit`.
* **`categories`** & **`units`**: Pengelompokan barang (mis. Sembako, Elektronik) dan satuan (Pcs, Dus, Lusin, Kg).
* **`products`**: `id`, `sku`, `name`, `category_id`, `unit_id`, `buy_price_last`, `sell_price_retail`, `sell_price_wholesale`, `current_stock`, `min_stock`.

### 2. Transaksi Pembelian & Penerimaan

* **`purchases`**: `id`, `purchase_no`, `supplier_id`, `purchase_date`, `due_date`, `subtotal`, `discount`, `total_amount`, `paid_amount`, `payment_status` (`unpaid`, `partial`, `paid`), `receipt_status` (`pending`, `partial`, `received`), `notes`, `created_by`.
* **`purchase_items`**: `id`, `purchase_id`, `product_id`, `qty_ordered`, `qty_received`, `unit_price`, `subtotal`.
* **`goods_receipts`**: `id`, `receipt_no`, `purchase_id`, `receipt_date`, `received_by`, `notes`.
* **`goods_receipt_items`**: `id`, `receipt_id`, `purchase_item_id`, `product_id`, `qty_received`.

### 3. Transaksi Penjualan & Pengiriman

* **`sales`**: `id`, `invoice_no`, `buyer_id`, `sale_date`, `due_date`, `subtotal`, `discount`, `total_amount`, `paid_amount`, `payment_status` (`unpaid`, `partial`, `paid`), `delivery_status` (`pending`, `partial`, `delivered`), `notes`, `created_by`.
* **`sale_items`**: `id`, `sale_id`, `product_id`, `qty`, `qty_delivered`, `unit_price`, `subtotal`.
* **`delivery_orders`**: `id`, `do_no` (No. Surat Jalan), `sale_id`, `delivery_date`, `driver_name`, `vehicle_no`, `notes`, `created_by`.
* **`delivery_order_items`**: `id`, `delivery_order_id`, `sale_item_id`, `product_id`, `qty_delivered`.

### 4. Keuangan & Pergerakan Stok (Kunci Akurasi Laporan)

* **`payments`**: Satu tabel terpusat untuk mencatat semua pembayaran (tunai, DP, maupun cicilan bertahap).
  * `id`, `payment_no`, `reference_type` (`purchase`, `sale`), `reference_id`, `payment_date`, `amount`, `method` (`cash`, `transfer`, `qris`), `type` (`full`, `dp`, `installment`), `notes`, `created_by`.
* **`cash_transactions`**: Mencatat arus kas masuk/keluar otomatis dari tabel `payments`, ditambah transaksi operasional manual (mis. biaya listrik, bensin pengiriman, gaji).
  * `id`, `trx_date`, `type` (`in`, `out`), `category`, `reference_type`, `reference_id`, `amount`, `description`, `created_by`.
* **`stock_adjustments`**:
  * `id`, `adjustment_no`, `adjustment_date`, `product_id`, `type` (`in`, `out`), `qty`, `reason`, `created_by`.
* **`stock_movements`** (Kartu Stok):
  * `id`, `product_id`, `movement_date`, `type` (`in`, `out`, `adjustment`), `qty`, `stock_before`, `stock_after`, `reference_type` (`goods_receipt`, `delivery_order`, `adjustment`), `reference_id`, `notes`.

## 4. Logika Status Pembayaran & Hutang/Piutang

Agar kalkulasi tidak pernah meleset, gunakan logika terpusat setiap kali ada input baru di tabel `payments`:

1. Hitung ulang total pembayaran untuk faktur tersebut:
   $$\text{paid\_amount} = \sum \text{payments.amount}$$

2. Hitung sisa tagihan (Hutang atau Piutang):
   $$\text{remaining} = \text{total\_amount} - \text{paid\_amount}$$

3. Tentukan `payment_status` secara otomatis:
   * Jika `paid_amount == 0` $\rightarrow$ `unpaid` (**Belum Lunas**)
   * Jika `0 < paid_amount < total_amount` $\rightarrow$ `partial` (**Sebagian / DP / Cicilan**)
   * Jika `paid_amount >= total_amount` $\rightarrow$ `paid` (**Lunas**)

## 5. Spesifikasi Dokumen Cetak (PDF / Print)

Sistem menyediakan template cetak terpisah yang dapat langsung dicetak menggunakan library domPDF yang diinstall manual tanpa melalui composer.:

### A. Invoice Penjualan
* Memuat kop perusahaan, No. Invoice, data buyer, daftar barang, harga satuan, diskon, total tagihan, jumlah yang sudah dibayar (DP/cicilan), dan sisa tagihan.

### B. Bukti Penerimaan Barang (*Goods Receipt Note / GRN*)
Diterbitkan setiap kali barang dari supplier tiba (penuh maupun parsial).
* **Sumber Data:** `goods_receipts` + `goods_receipt_items` + `purchases` + `suppliers` + `users` (`received_by`).
* **Isi Dokumen Cetak:**
  * Kop Perusahaan & Judul: **BUKTI PENERIMAAN BARANG**
  * Nomor Bukti Terima (contoh: `GRN-202612-001`), Tanggal Terima, & No. Nota Pembelian Referensi (`PO/Pembelian`)
  * Informasi Supplier (Nama, Alamat, Telp)
  * Tabel Barang: No, SKU/Kode, Nama Barang, Satuan, Qty Dipesan, **Qty Diterima Sekarang**, Kondisi/Keterangan
  * Kolom Tanda Tangan: **Pengirim/Kurir**, **Penerima (Staf Gudang)**, dan **Mengetahui (Admin/Owner)**

### C. Bukti Pengiriman Barang (*Surat Jalan / Delivery Order*)
Diterbitkan saat barang dikirim ke buyer. *Harga jual sengaja tidak ditampilkan* agar dokumen ini hanya berfungsi sebagai bukti serah terima barang fisik.
* **Sumber Data:** `delivery_orders` + `delivery_order_items` + `sales` + `buyers` + `users` (`created_by`).
* **Isi Dokumen Cetak:**
  * Kop Perusahaan & Judul: **SURAT JALAN / BUKTI PENGIRIMAN BARANG**
  * Nomor Surat Jalan (contoh: `SJ-202612-001`), Tanggal Kirim, & No. Invoice Referensi
  * Informasi Tujuan/Buyer (Nama, Alamat Kirim, Telp) & Info Pengiriman (Nama Supir, No. Kendaraan)
  * Tabel Barang: No, SKU/Kode, Nama Barang, Satuan, **Qty Dikirim**, Keterangan/Catatan (mis. *Dus utuh / segel baik*)
  * Kolom Tanda Tangan: **Bagian Gudang**, **Supir/Kurir**, dan **Penerima (Buyer)** *(disertai catatan: "Barang telah diterima dalam kondisi baik dan cukup")*

## 6. Mapping Laporan yang Dihasilkan

| Jenis Laporan | Filter yang Tersedia | Sumber Data Utama | Kolom Penting |
| :--- | :--- | :--- | :--- |
| **Laporan Pembelian** | Bulanan, Tahunan, Per Supplier / Semua | `purchases` + `suppliers` | No. Nota, Tanggal, Supplier, Total, Terbayar, Sisa, Status |
| **Laporan Penjualan** | Bulanan, Tahunan, Per Buyer / Semua | `sales` + `buyers` | No. Invoice, Tanggal, Buyer, Total, Terbayar, Sisa, Status |
| **Laporan Hutang** | Bulanan, Tahunan, Semua | `purchases` (`payment_status != 'paid'`) | Supplier, No. Nota, Jatuh Tempo, Total Tagihan, Sisa Hutang |
| **Laporan Piutang** | Bulanan, Tahunan, Semua | `sales` (`payment_status != 'paid'`) | Buyer, No. Invoice, Jatuh Tempo, Total Tagihan, Sisa Piutang |
| **Laporan Kas** | Harian, Bulanan, Tahunan | `cash_transactions` | Tanggal, Keterangan, Kas Masuk, Kas Keluar, Saldo Akhir |
| **Laporan Stok Barang** | Per Kategori / Semua / Kartu Stok | `products` + `stock_movements` | SKU, Nama Barang, Satuan, Stok Awal, Masuk, Keluar, Koreksi, Stok Akhir |

## 7. Rekomendasi Teknis & Antarmuka

* **Pencegahan Error:** Gunakan *Database Transaction* (`BEGIN` ... `COMMIT` / `ROLLBACK`) saat menyimpan penerimaan barang, surat jalan, dan pembayaran agar tidak terjadi data menggantung jika koneksi terputus di tengah proses.
* **Tech Stack:** Dibangun menggunakan **PHP (Native / tanpa framework) + MySQL** dengan antarmuka responsif agar bisa diakses dari komputer kasir maupun perangkat seluler pemilik toko. 