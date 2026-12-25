<?php
/**
 * Cetak Invoice Penjualan (A4).
 *
 * @var array $sale
 * @var array $items
 * @var array $payments
 */
use App\Services\PaymentService;

$company = company_info();
$remaining = max(0.0, (float) $sale['total_amount'] - (float) $sale['paid_amount']);
?>
<article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl print-page flex flex-col gap-gutter-lg">
  <header class="flex flex-wrap items-start justify-between gap-gutter-md border-b-2 border-light-on-surface pb-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-headline text-headline-md text-light-on-surface"><?= e($company['name'] ?? setting('company_name', 'StokFlow')) ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($company['address'] ?? '') ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($company['phone'] ?? '') ?><?= !empty($company['email']) ? ' · ' . e($company['email']) : '' ?></span>
    </div>
    <div class="flex flex-col items-start md:items-end gap-gutter-xs">
      <span class="font-headline text-headline-lg text-light-on-surface uppercase">Invoice</span>
      <span class="font-mono text-mono-md text-light-on-surface">No: <?= e($sale['invoice_no']) ?></span>
      <span class="font-body text-body-md text-light-on-surface">Tanggal: <?= date_id($sale['sale_date']) ?></span>
      <?php if (!empty($sale['due_date'])): ?>
        <span class="font-body text-body-md text-light-on-surface">Jatuh tempo: <?= date_id($sale['due_date']) ?></span>
      <?php endif; ?>
    </div>
  </header>

  <section class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Ditagihkan kepada</span>
      <span class="font-title text-title-md text-light-on-surface"><?= e($sale['buyer_name']) ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant">Kode: <?= e($sale['buyer_code']) ?> · <?= $sale['buyer_type'] === 'grosir' ? 'Grosir' : 'Retail' ?></span>
      <?php if (!empty($sale['buyer_phone'])): ?><span class="font-body text-body-sm text-light-on-surface-variant">Telp: <?= e($sale['buyer_phone']) ?></span><?php endif; ?>
      <?php if (!empty($sale['buyer_address'])): ?><span class="font-body text-body-sm text-light-on-surface-variant">Alamat: <?= e($sale['buyer_address']) ?></span><?php endif; ?>
    </div>
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Info Dokumen</span>
      <span class="font-body text-body-md text-light-on-surface">Tipe harga: <?= $sale['price_type'] === 'grosir' ? 'Grosir' : 'Retail' ?></span>
      <span class="font-body text-body-md text-light-on-surface">Status pembayaran: <?= e(\App\Models\Report::paymentStatusLabel($sale['payment_status'])) ?></span>
      <span class="font-body text-body-md text-light-on-surface">Status pengiriman: <?= e(\App\Models\Report::deliveryStatusLabel($sale['delivery_status'])) ?></span>
    </div>
  </section>

  <div class="overflow-x-auto border border-light-outline-variant rounded-md">
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 40px;">No</th>
          <th>Kode</th>
          <th>Nama Barang</th>
          <th class="text-right">Qty</th>
          <th>Satuan</th>
          <th class="text-right">Harga Satuan</th>
          <th class="text-right">Diskon / Unit</th>
          <th class="text-right">Subtotal</th>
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
            <td class="text-right tabular-nums"><?= rupiah($it['unit_price']) ?></td>
            <?php $unitDiscount = \App\Models\Sale::unitDiscount($it); ?>
            <td class="text-right tabular-nums"><?= $unitDiscount > 0 ? rupiah($unitDiscount) : '-' ?></td>
            <td class="text-right tabular-nums"><?= rupiah($it['subtotal']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <section class="flex flex-col gap-gutter-xs sm:items-end">
    <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-80 font-body text-body-md text-light-on-surface-variant"><span>Subtotal</span><span class="tabular-nums"><?= rupiah($sale['subtotal']) ?></span></div>
    <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-80 font-body text-body-md text-light-on-surface-variant"><span>Diskon Item</span><span class="tabular-nums"><?= rupiah($sale['item_discount'] ?? 0) ?></span></div>
    <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-80 font-body text-body-md text-light-on-surface-variant"><span>Diskon Invoice</span><span class="tabular-nums"><?= rupiah($sale['discount']) ?></span></div>
    <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-80 font-title text-title-lg text-light-on-surface border-t border-light-on-surface pt-gutter-xs"><span>Total Tagihan</span><span class="tabular-nums"><?= rupiah($sale['total_amount']) ?></span></div>
    <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-80 font-body text-body-md text-light-secondary"><span>Sudah Dibayar (DP / Cicilan)</span><span class="tabular-nums"><?= rupiah($sale['paid_amount']) ?></span></div>
    <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-80 font-title text-title-md <?= $remaining > 0 ? 'text-light-error' : 'text-light-secondary' ?> border-t border-light-outline-variant pt-gutter-xs"><span>Sisa Tagihan</span><span class="tabular-nums"><?= rupiah($remaining) ?></span></div>
  </section>

  <?php if ($payments !== []): ?>
    <section class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Riwayat Pembayaran</span>
      <table class="data-table">
        <thead>
          <tr>
            <th>No. Pembayaran</th>
            <th>Tanggal</th>
            <th>Metode</th>
            <th>Tipe</th>
            <th class="text-right">Jumlah</th>
            <th>Catatan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $pay): ?>
            <tr>
              <td class="font-mono text-mono-sm"><?= e($pay['payment_no']) ?></td>
              <td><?= date_id($pay['payment_date']) ?></td>
              <td><?= e(PaymentService::methodLabel($pay['method'])) ?></td>
              <td><?= e(PaymentService::typeLabel($pay['type'])) ?></td>
              <td class="text-right tabular-nums"><?= rupiah($pay['amount']) ?></td>
              <td><?= e($pay['notes'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  <?php endif; ?>

  <?php if (!empty($sale['notes'])): ?>
    <section class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Catatan</span>
      <p class="font-body text-body-md text-light-on-surface whitespace-pre-line"><?= e($sale['notes']) ?></p>
    </section>
  <?php endif; ?>

  <p class="font-body text-body-sm text-light-on-surface-variant">Pembayaran paling lambat pada tanggal jatuh tempo. Terima kasih atas kepercayaan Anda.</p>

  <footer class="grid grid-cols-2 gap-gutter-xl pt-gutter-md text-center">
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Dibuat Oleh</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( <?= e($sale['creator_name'] ?? '................................') ?> )</span>
    </div>
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Penerima / Buyer</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( ................................ )</span>
    </div>
  </footer>
</article>
