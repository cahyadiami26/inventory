<?php
/**
 * Nota Retur dari Pembeli (A4).
 *
 * @var array $return
 * @var array $items
 */
use App\Models\SaleReturn;

$company = company_info();
?>
<article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl print-page flex flex-col gap-gutter-lg">
  <header class="flex flex-wrap items-start justify-between gap-gutter-md border-b-2 border-light-on-surface pb-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-headline text-headline-md text-light-on-surface"><?= e($company['name'] ?? setting('company_name', 'StokFlow')) ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($company['address'] ?? '') ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($company['phone'] ?? '') ?><?= !empty($company['email']) ? ' · ' . e($company['email']) : '' ?></span>
    </div>
    <div class="flex flex-col items-start md:items-end gap-gutter-xs">
      <span class="font-headline text-headline-lg text-light-on-surface uppercase">Nota Retur</span>
      <span class="font-body text-body-sm text-light-on-surface-variant uppercase tracking-wider">Retur dari Pembeli</span>
      <span class="font-mono text-mono-md text-light-on-surface">No: <?= e($return['return_no']) ?></span>
      <span class="font-body text-body-md text-light-on-surface">Tanggal: <?= date_id($return['return_date']) ?></span>
    </div>
  </header>

  <section class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Buyer</span>
      <span class="font-title text-title-md text-light-on-surface"><?= e($return['buyer_name']) ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant">Kode: <?= e($return['buyer_code']) ?><?= $return['buyer_phone'] ? ' · Telp: ' . e($return['buyer_phone']) : '' ?></span>
      <?php if (!empty($return['buyer_address'])): ?><span class="font-body text-body-sm text-light-on-surface-variant">Alamat: <?= e($return['buyer_address']) ?></span><?php endif; ?>
    </div>
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Referensi</span>
      <span class="font-body text-body-md text-light-on-surface">Invoice: <span class="font-mono text-mono-md"><?= e($return['invoice_no']) ?></span> (<?= date_id($return['sale_date']) ?>)</span>
      <span class="font-body text-body-md text-light-on-surface">Alasan: <?= e(SaleReturn::reasonLabel($return['reason'])) ?></span>
      <span class="font-body text-body-md text-light-on-surface">Status: <?= e(SaleReturn::statusLabel($return['status'])) ?></span>
    </div>
  </section>

  <div class="overflow-x-auto border border-light-outline-variant rounded-md">
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 40px;">No</th>
          <th>SKU</th>
          <th>Nama Barang</th>
          <th class="text-right">Qty</th>
          <th>Satuan</th>
          <th>Kondisi</th>
          <th class="text-right">Harga</th>
          <th class="text-right">Nilai Retur</th>
        </tr>
      </thead>
      <tbody>
        <?php $no = 0; foreach ($items as $it): $no++; ?>
          <tr>
            <td><?= $no ?></td>
            <td class="font-mono text-mono-sm"><?= e($it['sku']) ?></td>
            <td><?= e($it['product_name']) ?></td>
            <td class="text-right tabular-nums"><?= num_id($it['qty']) ?></td>
            <td><?= e($it['unit_symbol'] ?? '') ?></td>
            <td><?= $it['condition'] === 'good' ? 'Baik' : 'Rusak' ?></td>
            <td class="text-right tabular-nums"><?= rupiah($it['unit_price']) ?></td>
            <td class="text-right tabular-nums"><?= rupiah($it['subtotal']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <section class="flex flex-col gap-gutter-xs sm:items-end">
    <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-80 font-title text-title-lg text-light-on-surface border-t border-light-on-surface pt-gutter-xs"><span>Total Retur</span><span class="tabular-nums"><?= rupiah($return['total_amount']) ?></span></div>
    <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-80 font-body text-body-sm text-light-on-surface-variant"><span>Nilai masuk stok</span><span class="tabular-nums"><?= rupiah($return['stock_amount']) ?></span></div>
  </section>

  <?php if (!empty($return['notes'])): ?>
    <section class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Catatan</span>
      <p class="font-body text-body-md text-light-on-surface whitespace-pre-line"><?= e($return['notes']) ?></p>
    </section>
  <?php endif; ?>

  <p class="font-body text-body-sm text-light-on-surface-variant">Nilai retur mengurangi tagihan invoice terkait. Dokumen ini sah tanpa tanda tangan basah.</p>

  <footer class="grid grid-cols-3 gap-gutter-md pt-gutter-md text-center">
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Bagian Gudang</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( ................................ )</span>
    </div>
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Sales</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( ................................ )</span>
    </div>
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Penerima (Buyer)</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( ................................ )</span>
    </div>
  </footer>
</article>
