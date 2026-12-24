<?php
/**
 * Mutasi & Kartu Stok — daftar seluruh pergerakan stok barang.
 *
 * @var array $movements
 * @var array $pagination
 * @var array $summary
 * @var array $filters
 * @var array $products
 */
use App\Models\StockMovement;

$filterQuery = array_filter([
    'product_id' => $filters['product_id'] > 0 ? $filters['product_id'] : null,
    'type' => $filters['type'],
    'reference_type' => $filters['reference_type'],
    'date_from' => $filters['date_from'],
    'date_to' => $filters['date_to'],
    'q' => $filters['search'],
], static fn ($v) => $v !== null && $v !== '');
$productName = '';
foreach ($products as $p) {
    if ((int) $p['id'] === (int) $filters['product_id']) {
        $productName = $p['name'];
        break;
    }
}
$typeBadge = static function (string $type): string {
    return match ($type) {
        'in'         => status_badge('Masuk', 'success'),
        'out'        => status_badge('Keluar', 'warning'),
        'adjustment' => status_badge('Penyesuaian', 'primary'),
        default      => status_badge(ucfirst($type)),
    };
};
$hasFilter = $filterQuery !== [];
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Mutasi &amp; Kartu Stok</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Riwayat seluruh pergerakan stok: penerimaan, pengiriman (surat jalan), penyesuaian (stock opname), dan stok awal. Setiap baris mencatat stok sebelum &amp; sesudah.</p>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm">
    <a href="<?= url('stock-movements.card', $filters['product_id'] > 0 ? ['product_id' => (int) $filters['product_id']] : []) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">menu_book</span>
      <span class="font-label text-label-lg">Kartu Stok<?= $productName !== '' ? ': ' . e($productName) : '' ?></span>
    </a>
    <?php if (\App\Core\Auth::can('stock.adjust')): ?>
      <a href="<?= url('stock-adjustments') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">fact_check</span>
        <span class="font-label text-label-md">Stock Opname</span>
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- Ringkasan sesuai filter -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-gutter-md">
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-md flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Qty Masuk</span>
    <span class="font-display text-headline-lg text-light-secondary tabular-nums"><?= num_id($summary['total_in']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant">Penerimaan Barang + penyesuaian masuk</span>
  </section>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-md flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Qty Keluar</span>
    <span class="font-display text-headline-lg text-warning tabular-nums"><?= num_id($summary['total_out']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant">Surat jalan + penyesuaian keluar</span>
  </section>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-md flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Jumlah Mutasi</span>
    <span class="font-display text-headline-lg text-light-on-surface tabular-nums"><?= num_id($summary['movement_count']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant">baris mutasi sesuai filter</span>
  </section>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-md flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Barang Terdampak</span>
    <span class="font-display text-headline-lg text-light-on-surface tabular-nums"><?= num_id($summary['product_count']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant">SKU berbeda dalam mutasi</span>
  </section>
</div>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg border-b border-light-outline-variant flex flex-col gap-gutter-md">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Riwayat Mutasi Stok</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($pagination['total']) ?> mutasi ditemukan</p>
    </div>
    <form method="get" action="<?= base_url() ?>/index.php" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-6 gap-gutter-sm items-end">
      <input type="hidden" name="r" value="stock-movements">
      <div class="xl:col-span-2">
        <label class="label-base" for="f-q">Cari</label>
        <input class="input-base" type="search" id="f-q" name="q" value="<?= e($filters['search']) ?>" placeholder="SKU, nama barang, catatan...">
      </div>
      <div>
        <label class="label-base" for="f-prod">Barang</label>
        <select class="select-base" id="f-prod" name="product_id">
          <option value="">Semua barang</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= (int) $p['id'] ?>"<?= selected($p['id'], $filters['product_id']) ?>><?= e($p['sku']) ?> — <?= e($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="label-base" for="f-type">Tipe</label>
        <select class="select-base" id="f-type" name="type">
          <option value="">Semua tipe</option>
          <option value="in"<?= selected('in', $filters['type']) ?>>Masuk</option>
          <option value="out"<?= selected('out', $filters['type']) ?>>Keluar</option>
          <option value="adjustment"<?= selected('adjustment', $filters['type']) ?>>Penyesuaian</option>
        </select>
      </div>
      <div>
        <label class="label-base" for="f-ref">Sumber</label>
        <select class="select-base" id="f-ref" name="reference_type">
          <option value="">Semua sumber</option>
          <option value="goods_receipt"<?= selected('goods_receipt', $filters['reference_type']) ?>>Penerimaan Barang</option>
          <option value="delivery_order"<?= selected('delivery_order', $filters['reference_type']) ?>>Surat Jalan</option>
          <option value="adjustment"<?= selected('adjustment', $filters['reference_type']) ?>>Stock Opname</option>
          <option value="opening"<?= selected('opening', $filters['reference_type']) ?>>Stok Awal</option>
          <option value="purchase_return"<?= selected('purchase_return', $filters['reference_type']) ?>>Retur ke Supplier</option>
          <option value="sale_return"<?= selected('sale_return', $filters['reference_type']) ?>>Retur dari Pembeli</option>
        </select>
      </div>
      <div class="grid grid-cols-2 gap-gutter-xs">
        <div>
          <label class="label-base" for="f-from">Dari</label>
          <input class="input-base" type="date" id="f-from" name="date_from" value="<?= e($filters['date_from']) ?>">
        </div>
        <div>
          <label class="label-base" for="f-to">Sampai</label>
          <input class="input-base" type="date" id="f-to" name="date_to" value="<?= e($filters['date_to']) ?>">
        </div>
      </div>
      <div class="sm:col-span-2 xl:col-span-6 flex flex-wrap items-center gap-gutter-sm">
        <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">filter_list</span>
          <span class="font-label text-label-md">Terapkan Filter</span>
        </button>
        <?php if ($hasFilter): ?>
          <a href="<?= url('stock-movements') ?>" class="inline-flex items-center px-gutter-sm py-gutter-sm font-label text-label-md text-light-primary">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Barang</th>
          <th>Tipe</th>
          <th class="text-right">Qty</th>
          <th class="text-right">Stok Sebelum</th>
          <th class="text-right">Stok Sesudah</th>
          <th>Sumber / Dokumen</th>
          <th>Catatan</th>
          <th>User</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($movements === []): ?>
          <tr><td colspan="10" class="text-center text-light-on-surface-variant py-8"><?= $hasFilter ? 'Tidak ada mutasi yang cocok dengan filter.' : 'Belum ada mutasi stok.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($movements as $m): ?>
          <tr>
            <td class="whitespace-nowrap"><?= date_id($m['movement_date'], true) ?></td>
            <td>
              <div class="flex flex-col">
                <span class="font-body text-body-md text-light-on-surface"><?= e($m['product_name']) ?></span>
                <span class="font-mono text-mono-sm text-light-on-surface-variant"><?= e($m['sku']) ?></span>
              </div>
            </td>
            <td><?= $typeBadge($m['type']) ?></td>
            <td class="text-right tabular-nums font-label <?= $m['type'] === 'out' ? 'text-warning' : 'text-light-secondary' ?>">
              <?= $m['type'] === 'out' ? '−' : '+' ?><?= num_id($m['qty']) ?> <?= e($m['unit_symbol'] ?? '') ?>
            </td>
            <td class="text-right tabular-nums"><?= num_id($m['stock_before']) ?></td>
            <td class="text-right tabular-nums font-label"><?= num_id($m['stock_after']) ?></td>
            <td>
              <div class="flex flex-col gap-gutter-xs items-start">
                <span class="font-body text-body-sm text-light-on-surface"><?= e(StockMovement::referenceLabel($m['reference_type'])) ?></span>
                <?php if (!empty($m['doc_no'])): ?>
                  <span class="font-mono text-mono-sm text-light-primary"><?= e($m['doc_no']) ?><?= !empty($m['ref_no']) ? ' · ' . e($m['ref_no']) : '' ?></span>
                <?php endif; ?>
              </div>
            </td>
            <td class="font-body text-body-sm text-light-on-surface-variant max-w-[240px]"><?= e($m['notes'] ?? '-') ?></td>
            <td class="font-body text-body-sm"><?= e($m['creator_name'] ?? '-') ?></td>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('stock-movements.card', ['product_id' => (int) $m['product_id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Kartu stok barang" aria-label="Kartu stok <?= e($m['sku']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">menu_book</span>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= partial('partials/pagination', ['pagination' => $pagination, 'route' => 'stock-movements', 'query' => $filterQuery]) ?>
</section>
