<?php
/**
 * Detail / bukti penerimaan barang.
 *
 * @var array $receipt
 * @var array $items
 */
$totalQty = 0;
foreach ($items as $it) {
    $totalQty += (int) $it['qty_received'];
}
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <nav class="flex items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant" aria-label="Breadcrumb">
      <a href="<?= url('receipts') ?>" class="hover:text-light-primary">Penerimaan Barang</a>
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
      <span class="text-light-on-surface"><?= e($receipt['receipt_no']) ?></span>
    </nav>
    <h1 class="font-headline text-headline-lg text-light-on-surface"><?= e($receipt['receipt_no']) ?></h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Bukti penerimaan barang dari supplier. Stok sudah bertambah otomatis.</p>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm no-print">
    <a href="<?= url('print.receipt', ['id' => (int) $receipt['id']]) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
      <span class="font-label text-label-lg">Cetak Penerimaan Barang</span>
    </a>
    <a href="<?= url('purchases.show', ['id' => (int) $receipt['purchase_id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">shopping_cart</span>
      <span class="font-label text-label-md">Lihat PO <?= e($receipt['purchase_no']) ?></span>
    </a>
    <a href="<?= url('receipts') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
      <span class="font-label text-label-md">Kembali</span>
    </a>
  </div>
</div>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Tanggal Terima</span>
    <span class="font-body text-body-md text-light-on-surface"><?= date_id($receipt['receipt_date']) ?></span>
  </div>
  <div class="flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Diterima Oleh</span>
    <span class="font-body text-body-md text-light-on-surface"><?= e($receipt['receiver_name'] ?? '-') ?></span>
  </div>
  <div class="flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Supplier</span>
    <span class="font-body text-body-md text-light-on-surface"><?= e($receipt['supplier_name']) ?></span>
  </div>
  <div class="flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Purchase Order</span>
    <span class="font-mono text-mono-md text-light-on-surface"><?= e($receipt['purchase_no']) ?></span>
  </div>
  <?php if (!empty($receipt['notes'])): ?>
    <div class="sm:col-span-2 lg:col-span-4 flex flex-col gap-gutter-xs pt-gutter-sm border-t border-light-outline-variant">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Catatan</span>
      <p class="font-body text-body-md text-light-on-surface whitespace-pre-line"><?= e($receipt['notes']) ?></p>
    </div>
  <?php endif; ?>
</section>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg border-b border-light-outline-variant">
    <h2 class="font-title text-title-lg text-light-on-surface">Barang Diterima</h2>
    <p class="font-body text-body-sm text-light-on-surface-variant">Total <?= num_id($totalQty) ?> unit pada Penerimaan Barang ini</p>
  </div>
  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Barang</th>
          <th class="text-right">Qty Pesan (PO)</th>
          <th class="text-right">Qty Diterima (dokumen ini)</th>
          <th class="text-right">Total Diterima s/d Sekarang</th>
          <th class="text-right">Sisa Pesanan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <?php $remaining = max(0, (int) $it['qty_ordered'] - (int) $it['qty_received_total']); ?>
          <tr>
            <td>
              <div class="flex flex-col">
                <span class="font-body text-body-md text-light-on-surface"><?= e($it['product_name']) ?></span>
                <span class="font-mono text-mono-sm text-light-on-surface-variant"><?= e($it['sku']) ?> · <?= e($it['unit_symbol'] ?? '') ?></span>
              </div>
            </td>
            <td class="text-right tabular-nums"><?= num_id($it['qty_ordered']) ?></td>
            <td class="text-right tabular-nums font-label text-light-secondary"><?= num_id($it['qty_received']) ?></td>
            <td class="text-right tabular-nums"><?= num_id($it['qty_received_total']) ?></td>
            <td class="text-right tabular-nums <?= $remaining > 0 ? 'text-warning font-label' : 'text-light-on-surface-variant' ?>"><?= num_id($remaining) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php if (\App\Core\Auth::can('receipts.manage') && $receipt['receipt_status'] !== 'received'): ?>
  <div class="flex justify-end no-print">
    <a href="<?= url('receipts.create', ['purchase_id' => (int) $receipt['purchase_id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">inventory</span>
      <span class="font-label text-label-lg">Terima Sisa Barang</span>
    </a>
  </div>
<?php endif; ?>
