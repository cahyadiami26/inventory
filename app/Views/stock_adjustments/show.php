<?php
/**
 * Detail bukti penyesuaian stok (stock opname).
 *
 * @var array $adjustment
 */
$isIn = $adjustment['type'] === 'in';
// Ambil stok sebelum/sesudah dari kartu stok (stock_movements reference adjustment).
$movement = \App\Core\Database::fetch(
    "SELECT stock_before, stock_after FROM stock_movements WHERE reference_type = 'adjustment' AND reference_id = ? LIMIT 1",
    [(int) $adjustment['id']]
);
$company = company_info();
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md no-print">
  <div class="flex flex-col gap-gutter-xs">
    <nav class="flex items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant" aria-label="Breadcrumb">
      <a href="<?= url('stock-adjustments') ?>" class="hover:text-light-primary">Stock Opname</a>
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
      <span class="text-light-on-surface"><?= e($adjustment['adjustment_no']) ?></span>
    </nav>
    <h1 class="font-headline text-headline-lg text-light-on-surface"><?= e($adjustment['adjustment_no']) ?></h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Bukti penyesuaian stok. Perubahan stok sudah tercatat di kartu stok.</p>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm">
    <a href="<?= url('print.stock-adjustment', ['id' => (int) $adjustment['id']]) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">picture_as_pdf</span>
      <span class="font-label text-label-lg">Cetak PDF</span>
    </a>
    <a href="<?= url('stock-movements.card', ['product_id' => (int) $adjustment['product_id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">menu_book</span>
      <span class="font-label text-label-md">Kartu Stok Barang</span>
    </a>
    <a href="<?= url('stock-adjustments') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
      <span class="font-label text-label-md">Kembali</span>
    </a>
  </div>
</div>

<article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl print-page flex flex-col gap-gutter-lg">
  <header class="flex flex-wrap items-start justify-between gap-gutter-md border-b-2 border-light-on-surface pb-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-headline text-headline-md text-light-on-surface"><?= e($company['name'] ?? setting('company_name', 'StokFlow')) ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($company['address'] ?? '') ?></span>
    </div>
    <div class="flex flex-col items-start md:items-end gap-gutter-xs">
      <span class="font-headline text-headline-lg text-light-on-surface uppercase">Penyesuaian Stok</span>
      <span class="font-mono text-mono-md text-light-on-surface">No: <?= e($adjustment['adjustment_no']) ?></span>
      <span class="font-body text-body-md text-light-on-surface">Tanggal: <?= date_id($adjustment['adjustment_date']) ?></span>
    </div>
  </header>

  <section class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Barang</span>
      <span class="font-title text-title-md text-light-on-surface"><?= e($adjustment['product_name']) ?></span>
      <span class="font-mono text-mono-sm text-light-on-surface-variant"><?= e($adjustment['sku']) ?> · <?= e($adjustment['unit_symbol'] ?? '') ?></span>
    </div>
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Dicatat Oleh</span>
      <span class="font-body text-body-md text-light-on-surface"><?= e($adjustment['creator_name'] ?? '-') ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant"><?= date_id($adjustment['created_at'], true) ?></span>
    </div>
  </section>

  <div class="overflow-x-auto border border-light-outline-variant rounded-md">
    <table class="data-table">
      <thead>
        <tr>
          <th>Jenis Penyesuaian</th>
          <th class="text-right">Qty</th>
          <th class="text-right">Stok Sebelum</th>
          <th class="text-right">Stok Sesudah</th>
          <th>Alasan</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><?= $isIn ? status_badge('Tambah (+ stok)', 'success') : status_badge('Kurangi (− stok)', 'warning') ?></td>
          <td class="text-right tabular-nums font-label <?= $isIn ? 'text-light-secondary' : 'text-warning' ?>"><?= $isIn ? '+' : '−' ?><?= num_id($adjustment['qty']) ?> <?= e($adjustment['unit_symbol'] ?? '') ?></td>
          <td class="text-right tabular-nums"><?= $movement !== null ? num_id($movement['stock_before']) : '-' ?></td>
          <td class="text-right tabular-nums font-label"><?= $movement !== null ? num_id($movement['stock_after']) : '-' ?></td>
          <td class="whitespace-pre-line"><?= e($adjustment['reason'] ?? '-') ?></td>
        </tr>
      </tbody>
    </table>
  </div>

  <footer class="grid grid-cols-2 gap-gutter-xl pt-gutter-lg text-center">
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Petugas Gudang</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( ................................ )</span>
    </div>
    <div class="flex flex-col gap-16">
      <span class="font-body text-body-sm text-light-on-surface">Mengetahui</span>
      <span class="border-t border-light-on-surface pt-gutter-xs font-body text-body-sm text-light-on-surface-variant">( ................................ )</span>
    </div>
  </footer>
</article>
