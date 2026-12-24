<?php
/**
 * Daftar Penerimaan Barang (Goods Receipt Note).
 *
 * @var array $receipts
 * @var array $pagination
 * @var string $search
 * @var int $purchaseId
 */
$filterQuery = array_filter([
    'q' => $search,
    'purchase_id' => $purchaseId > 0 ? $purchaseId : null,
], static fn ($v) => $v !== null && $v !== '');
$canReceive = \App\Core\Auth::can('receipts.manage');
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Penerimaan Barang</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Catat barang yang tiba dari supplier. Setiap Penerimaan Barang otomatis menambah stok dan mengubah status PO.</p>
  </div>
  <?php if ($canReceive): ?>
    <a href="<?= url('receipts.create') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change no-print">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
      <span class="font-label text-label-lg">Terima Barang</span>
    </a>
  <?php endif; ?>
</div>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg flex flex-col gap-gutter-md border-b border-light-outline-variant">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Riwayat Penerimaan</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($pagination['total']) ?> Penerimaan Barang ditemukan</p>
    </div>
    <form method="get" action="<?= base_url() ?>/index.php" class="flex flex-wrap items-end gap-gutter-sm">
      <input type="hidden" name="r" value="receipts">
      <div class="flex-1 min-w-[200px]">
        <label class="label-base" for="f-q">Cari</label>
        <input class="input-base" type="search" id="f-q" name="q" value="<?= e($search) ?>" placeholder="No. Penerimaan, No. PO, atau supplier...">
      </div>
      <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
        <span class="font-label text-label-md">Cari</span>
      </button>
      <?php if ($filterQuery !== []): ?>
        <a href="<?= url('receipts') ?>" class="inline-flex items-center px-gutter-sm py-gutter-sm font-label text-label-md text-light-primary">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>No. Penerimaan</th>
          <th>Tanggal Terima</th>
          <th>No. PO</th>
          <th>Supplier</th>
          <th class="text-right">Total Qty</th>
          <th>Diterima Oleh</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($receipts === []): ?>
          <tr><td colspan="7" class="text-center text-light-on-surface-variant py-8"><?= $filterQuery !== [] ? 'Tidak ada Penerimaan Barang yang cocok.' : 'Belum ada penerimaan barang. Klik "Terima Barang" untuk memproses PO.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($receipts as $r): ?>
          <tr>
            <td class="font-mono text-mono-md whitespace-nowrap">
              <a href="<?= url('receipts.show', ['id' => (int) $r['id']]) ?>" class="text-light-primary hover:underline"><?= e($r['receipt_no']) ?></a>
            </td>
            <td class="whitespace-nowrap"><?= date_id($r['receipt_date']) ?></td>
            <td class="font-mono text-mono-sm whitespace-nowrap">
              <a href="<?= url('purchases.show', ['id' => (int) $r['purchase_id']]) ?>" class="text-light-primary hover:underline"><?= e($r['purchase_no']) ?></a>
            </td>
            <td><?= e($r['supplier_name']) ?></td>
            <td class="text-right tabular-nums"><?= num_id($r['total_qty']) ?></td>
            <td><?= e($r['receiver_name'] ?? '-') ?></td>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('receipts.show', ['id' => (int) $r['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Lihat Penerimaan Barang" aria-label="Lihat Penerimaan Barang <?= e($r['receipt_no']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= partial('partials/pagination', ['pagination' => $pagination, 'route' => 'receipts', 'query' => $filterQuery]) ?>
</section>
