<?php
/**
 * Detail / pratinjau Surat Jalan (SJ) — TANPA harga jual.
 *
 * @var array $delivery
 * @var array $items
 * @var string $deliveryStatus
 */
$totalQty = 0;
foreach ($items as $it) {
    $totalQty += (int) $it['qty_delivered'];
}
$company = company_info();
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md no-print">
  <div class="flex flex-col gap-gutter-xs">
    <nav class="flex items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant" aria-label="Breadcrumb">
      <a href="<?= url('deliveries') ?>" class="hover:text-light-primary">Surat Jalan</a>
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
      <span class="text-light-on-surface"><?= e($delivery['do_no']) ?></span>
    </nav>
    <h1 class="font-headline text-headline-lg text-light-on-surface"><?= e($delivery['do_no']) ?></h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Surat jalan pengiriman barang. Stok sudah berkurang otomatis. <strong>Dokumen ini tidak memuat harga.</strong></p>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm">
    <a href="<?= url('print.delivery', ['id' => (int) $delivery['id']]) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">picture_as_pdf</span>
      <span class="font-label text-label-lg">Cetak / PDF</span>
    </a>
    <a href="<?= url('print.delivery', ['id' => (int) $delivery['id'], 'download' => 1, 'format' => 'pdf']) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
      <span class="font-label text-label-md">Unduh PDF</span>
    </a>
    <a href="<?= url('sales.show', ['id' => (int) $delivery['sale_id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">receipt_long</span>
      <span class="font-label text-label-md">Lihat Invoice <?= e($delivery['invoice_no']) ?></span>
    </a>
    <a href="<?= url('deliveries') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
      <span class="font-label text-label-md">Kembali</span>
    </a>
  </div>
</div>

<!-- Lembar cetak surat jalan -->
<article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl print-page flex flex-col gap-gutter-lg">
  <header class="flex flex-wrap items-start justify-between gap-gutter-md border-b-2 border-light-on-surface pb-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-headline text-headline-md text-light-on-surface"><?= e($company['name'] ?? setting('company_name', 'StokFlow')) ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($company['address'] ?? '') ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($company['phone'] ?? '') ?><?= !empty($company['email']) ? ' · ' . e($company['email']) : '' ?></span>
    </div>
    <div class="flex flex-col items-start md:items-end gap-gutter-xs">
      <span class="font-headline text-headline-lg text-light-on-surface uppercase">Surat Jalan</span>
      <span class="font-mono text-mono-md text-light-on-surface">No: <?= e($delivery['do_no']) ?></span>
      <span class="font-body text-body-md text-light-on-surface">Tanggal: <?= date_id($delivery['delivery_date']) ?></span>
    </div>
  </header>

  <section class="grid grid-cols-1 sm:grid-cols-3 gap-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Ditujukan kepada</span>
      <span class="font-title text-title-md text-light-on-surface"><?= e($delivery['buyer_name']) ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant">Kode: <?= e($delivery['buyer_code']) ?></span>
      <?php if (!empty($delivery['buyer_phone'])): ?><span class="font-body text-body-sm text-light-on-surface-variant">Telp: <?= e($delivery['buyer_phone']) ?></span><?php endif; ?>
      <?php if (!empty($delivery['buyer_address'])): ?><span class="font-body text-body-sm text-light-on-surface-variant">Alamat: <?= e($delivery['buyer_address']) ?></span><?php endif; ?>
    </div>
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Referensi</span>
      <span class="font-body text-body-md text-light-on-surface">Invoice: <span class="font-mono text-mono-md"><?= e($delivery['invoice_no']) ?></span></span>
      <span class="font-body text-body-md text-light-on-surface">Supir: <?= e($delivery['driver_name'] ?? '-') ?></span>
      <span class="font-body text-body-md text-light-on-surface">Kendaraan: <?= e($delivery['vehicle_no'] ?? '-') ?></span>
    </div>
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Status Kirim Invoice</span>
      <?= match ($deliveryStatus) {
          'delivered' => status_badge('Terkirim Lengkap', 'success'),
          'partial'   => status_badge('Terkirim Sebagian', 'warning'),
          default     => status_badge('Menunggu Kirim', 'neutral'),
      } ?>
      <span class="font-body text-body-sm text-light-on-surface-variant">Total qty dikirim: <strong><?= num_id($totalQty) ?></strong> unit</span>
    </div>
  </section>

  <div class="overflow-x-auto border border-light-outline-variant rounded-md">
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 48px;">No</th>
          <th>Kode</th>
          <th>Nama Barang</th>
          <th class="text-right">Qty Invoice</th>
          <th class="text-right">Qty Kirim</th>
          <th class="text-right">Sisa</th>
          <th>Satuan</th>
          <th>Keterangan</th>
        </tr>
      </thead>
      <tbody>
        <?php $no = 0; foreach ($items as $it): $no++; ?>
          <?php $remaining = max(0, (int) $it['qty_ordered'] - (int) $it['qty_delivered_total']); ?>
          <tr>
            <td><?= $no ?></td>
            <td class="font-mono text-mono-sm"><?= e($it['sku']) ?></td>
            <td><?= e($it['product_name']) ?></td>
            <td class="text-right tabular-nums"><?= num_id($it['qty_ordered']) ?></td>
            <td class="text-right tabular-nums font-label"><?= num_id($it['qty_delivered']) ?></td>
            <td class="text-right tabular-nums"><?= num_id($remaining) ?></td>
            <td><?= e($it['unit_symbol'] ?? '') ?></td>
            <td><?= $remaining > 0 ? 'Sisa menyusul' : 'Lengkap' ?></td>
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

  <p class="font-body text-body-sm text-light-on-surface-variant">
    Barang telah diterima dalam kondisi baik dan cukup.
  </p>

  <footer class="grid grid-cols-3 gap-gutter-md pt-gutter-lg text-center">
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Pengirim / Gudang</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( ................................ )</span>
    </div>
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Supir</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( <?= e($delivery['driver_name'] ?? '................................') ?> )</span>
    </div>
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Penerima</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( ................................ )</span>
    </div>
  </footer>
</article>

<?php if (\App\Core\Auth::can('deliveries.manage') && $delivery['delivery_status'] !== 'delivered'): ?>
  <div class="flex justify-end no-print">
    <a href="<?= url('deliveries.create', ['sale_id' => (int) $delivery['sale_id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">local_shipping</span>
      <span class="font-label text-label-lg">Kirim Sisa Barang</span>
    </a>
  </div>
<?php endif; ?>
