<?php
/**
 * Cetak Surat Jalan / Bukti Pengiriman Barang — A4. TANPA harga jual.
 *
 * @var array $delivery
 * @var array $items
 * @var string $deliveryStatus
 */
$company = company_info();
$totalQty = 0;
foreach ($items as $it) {
    $totalQty += (int) $it['qty_delivered'];
}
?>
<article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl print-page flex flex-col gap-gutter-lg">
  <header class="flex flex-wrap items-start justify-between gap-gutter-md border-b-2 border-light-on-surface pb-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-headline text-headline-md text-light-on-surface"><?= e($company['name'] ?? setting('company_name', 'StokFlow')) ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($company['address'] ?? '') ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($company['phone'] ?? '') ?><?= !empty($company['email']) ? ' · ' . e($company['email']) : '' ?></span>
    </div>
    <div class="flex flex-col items-start md:items-end gap-gutter-xs">
      <span class="font-headline text-headline-lg text-light-on-surface uppercase">Surat Jalan</span>
      <span class="font-body text-body-sm text-light-on-surface-variant uppercase tracking-wider">Bukti Pengiriman Barang</span>
      <span class="font-mono text-mono-md text-light-on-surface">No: <?= e($delivery['do_no']) ?></span>
      <span class="font-body text-body-md text-light-on-surface">Tanggal Kirim: <?= date_id($delivery['delivery_date']) ?></span>
    </div>
  </header>

  <section class="grid grid-cols-1 sm:grid-cols-3 gap-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Tujuan / Buyer</span>
      <span class="font-title text-title-md text-light-on-surface"><?= e($delivery['buyer_name']) ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant">Kode: <?= e($delivery['buyer_code']) ?></span>
      <?php if (!empty($delivery['buyer_phone'])): ?><span class="font-body text-body-sm text-light-on-surface-variant">Telp: <?= e($delivery['buyer_phone']) ?></span><?php endif; ?>
      <?php if (!empty($delivery['buyer_address'])): ?><span class="font-body text-body-sm text-light-on-surface-variant">Alamat Kirim: <?= e($delivery['buyer_address']) ?></span><?php endif; ?>
    </div>
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Referensi &amp; Pengiriman</span>
      <span class="font-body text-body-md text-light-on-surface">No. Invoice: <span class="font-mono text-mono-md"><?= e($delivery['invoice_no']) ?></span></span>
      <span class="font-body text-body-md text-light-on-surface">Supir: <?= e($delivery['driver_name'] ?? '-') ?></span>
      <span class="font-body text-body-md text-light-on-surface">No. Kendaraan: <?= e($delivery['vehicle_no'] ?? '-') ?></span>
    </div>
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Ringkasan</span>
      <span class="font-body text-body-md text-light-on-surface">Total qty dikirim: <strong><?= num_id($totalQty) ?></strong> unit</span>
      <span class="font-body text-body-sm text-light-on-surface-variant">Dokumen ini tidak memuat harga jual.</span>
    </div>
  </section>

  <div class="overflow-x-auto border border-light-outline-variant rounded-md">
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 40px;">No</th>
          <th>SKU / Kode</th>
          <th>Nama Barang</th>
          <th>Satuan</th>
          <th class="text-right">Qty Dikirim</th>
          <th>Keterangan / Catatan</th>
        </tr>
      </thead>
      <tbody>
        <?php $no = 0; foreach ($items as $it): $no++; ?>
          <?php $sisa = max(0, (int) $it['qty_ordered'] - (int) $it['qty_delivered_total']); ?>
          <tr>
            <td><?= $no ?></td>
            <td class="font-mono text-mono-sm"><?= e($it['sku']) ?></td>
            <td><?= e($it['product_name']) ?></td>
            <td><?= e($it['unit_symbol'] ?? '') ?></td>
            <td class="text-right tabular-nums font-label"><?= num_id($it['qty_delivered']) ?></td>
            <td><?= $sisa > 0 ? 'Sisa ' . num_id($sisa) . ' menyusul' : 'Lengkap' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if (!empty($delivery['notes'])): ?>
    <section class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Catatan</span>
      <p class="font-body text-body-md text-light-on-surface whitespace-pre-line"><?= e($delivery['notes']) ?></p>
    </section>
  <?php endif; ?>

  <p class="font-body text-body-sm text-light-on-surface-variant">Barang telah diterima dalam kondisi baik dan cukup.</p>

  <footer class="grid grid-cols-3 gap-gutter-md pt-gutter-md text-center">
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Bagian Gudang</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( ................................ )</span>
    </div>
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Supir / Kurir</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( <?= e($delivery['driver_name'] ?? '................................') ?> )</span>
    </div>
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Penerima (Buyer)</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( ................................ )</span>
    </div>
  </footer>
</article>
