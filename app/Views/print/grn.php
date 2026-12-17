<?php
/**
 * Cetak Bukti Penerimaan Barang (GRN) — A4.
 *
 * @var array $receipt
 * @var array $items
 */
$company = company_info();
$totalQty = 0;
foreach ($items as $it) {
    $totalQty += (int) $it['qty_received'];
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
      <span class="font-headline text-headline-lg text-light-on-surface uppercase">Bukti Penerimaan Barang</span>
      <span class="font-mono text-mono-md text-light-on-surface">No: <?= e($receipt['receipt_no']) ?></span>
      <span class="font-body text-body-md text-light-on-surface">Tanggal Terima: <?= date_id($receipt['receipt_date']) ?></span>
      <span class="font-body text-body-md text-light-on-surface">No. PO: <?= e($receipt['purchase_no']) ?> (<?= date_id($receipt['purchase_date']) ?>)</span>
    </div>
  </header>

  <section class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Supplier / Pengirim</span>
      <span class="font-title text-title-md text-light-on-surface"><?= e($receipt['supplier_name']) ?></span>
      <?php if (!empty($receipt['supplier_code'])): ?><span class="font-body text-body-sm text-light-on-surface-variant">Kode: <?= e($receipt['supplier_code']) ?></span><?php endif; ?>
      <?php if (!empty($receipt['supplier_phone'])): ?><span class="font-body text-body-sm text-light-on-surface-variant">Telp: <?= e($receipt['supplier_phone']) ?></span><?php endif; ?>
      <?php if (!empty($receipt['supplier_address'])): ?><span class="font-body text-body-sm text-light-on-surface-variant">Alamat: <?= e($receipt['supplier_address']) ?></span><?php endif; ?>
    </div>
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Penerimaan</span>
      <span class="font-body text-body-md text-light-on-surface">Diterima oleh: <?= e($receipt['receiver_name'] ?? '-') ?></span>
      <span class="font-body text-body-md text-light-on-surface">Total qty diterima pada GRN ini: <strong><?= num_id($totalQty) ?></strong> unit</span>
      <span class="font-body text-body-md text-light-on-surface">Status PO: <?= e(\App\Models\Report::receiptStatusLabel($receipt['receipt_status'])) ?></span>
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
          <th class="text-right">Qty Dipesan</th>
          <th class="text-right">Qty Diterima Sekarang</th>
          <th class="text-right">Total Diterima s/d Sekarang</th>
          <th>Kondisi / Keterangan</th>
        </tr>
      </thead>
      <tbody>
        <?php $no = 0; foreach ($items as $it): $no++; ?>
          <?php $sisa = max(0, (int) $it['qty_ordered'] - (int) $it['qty_received_total']); ?>
          <tr>
            <td><?= $no ?></td>
            <td class="font-mono text-mono-sm"><?= e($it['sku']) ?></td>
            <td><?= e($it['product_name']) ?></td>
            <td><?= e($it['unit_symbol'] ?? '') ?></td>
            <td class="text-right tabular-nums"><?= num_id($it['qty_ordered']) ?></td>
            <td class="text-right tabular-nums font-label"><?= num_id($it['qty_received']) ?></td>
            <td class="text-right tabular-nums"><?= num_id($it['qty_received_total']) ?></td>
            <td><?= $sisa > 0 ? 'Sisa pesanan ' . num_id($sisa) . ' (menyusul)' : 'Lengkap' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if (!empty($receipt['notes'])): ?>
    <section class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Catatan</span>
      <p class="font-body text-body-md text-light-on-surface whitespace-pre-line"><?= e($receipt['notes']) ?></p>
    </section>
  <?php endif; ?>

  <footer class="grid grid-cols-3 gap-gutter-md pt-gutter-md text-center">
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Pengirim / Kurir</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( ................................ )</span>
    </div>
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Penerima (Staf Gudang)</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( <?= e($receipt['receiver_name'] ?? '................................') ?> )</span>
    </div>
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Mengetahui (Admin/Owner)</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( ................................ )</span>
    </div>
  </footer>
</article>
