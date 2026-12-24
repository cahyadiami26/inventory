<?php
/**
 * Retur ke Supplier — daftar nota retur (RTS).
 *
 * @var array $returns
 * @var array $pagination
 * @var string $search
 * @var string $status
 */
use App\Models\PurchaseReturn;

$query = array_filter(['q' => $search, 'status' => $status], static fn ($v) => $v !== '' && $v !== null);
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Retur</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Retur ke supplier mengurangi stok dan hutang usaha. Barang wajib keluar dari gudang saat posting.</p>
  </div>
  <a href="<?= url('purchases') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change no-print">
    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">shopping_cart</span>
    <span class="font-label text-label-md">Pilih Purchase Order</span>
  </a>
</div>

<?= partial('partials/tabs-returns', ['active' => 'purchase']) ?>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-gutter-md">
  <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Nota</span>
    <span class="font-title text-title-lg text-light-on-surface tabular-nums"><?= num_id($pagination['total']) ?></span>
  </div>
  <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Draft</span>
    <span class="font-title text-title-lg text-light-on-surface tabular-nums"><?= num_id(count(array_filter($returns, static fn ($r) => $r['status'] === 'draft'))) ?></span>
  </div>
  <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Diposting (halaman ini)</span>
    <span class="font-title text-title-lg text-light-secondary tabular-nums"><?= num_id(count(array_filter($returns, static fn ($r) => $r['status'] === 'posted'))) ?></span>
  </div>
  <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Nilai Retur (halaman ini)</span>
    <span class="font-title text-title-lg text-light-on-surface tabular-nums"><?= rupiah(array_sum(array_map(static fn ($r) => (float) $r['total_amount'], $returns))) ?></span>
  </div>
</div>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg flex flex-col gap-gutter-md border-b border-light-outline-variant">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Daftar Retur ke Supplier</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant">Buat retur dari halaman detail PO (tombol <em>Buat Retur</em>) setelah barang pernah diterima.</p>
    </div>
    <form method="get" action="<?= base_url() ?>/index.php" class="flex flex-wrap items-end gap-gutter-sm no-print">
      <input type="hidden" name="r" value="purchase-returns">
      <div class="flex-1 min-w-[200px]">
        <label class="label-base" for="f-q">Cari</label>
        <input class="input-base" type="search" id="f-q" name="q" value="<?= e($search) ?>" placeholder="No. retur / PO / supplier...">
      </div>
      <div class="min-w-[160px]">
        <label class="label-base" for="f-status">Status</label>
        <select class="select-base" id="f-status" name="status">
          <option value="">Semua status</option>
          <option value="draft"<?= selected('draft', $status) ?>>Draft</option>
          <option value="posted"<?= selected('posted', $status) ?>>Diposting</option>
          <option value="void"<?= selected('void', $status) ?>>Dibatalkan</option>
        </select>
      </div>
      <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">filter_list</span>
        <span class="font-label text-label-md">Terapkan</span>
      </button>
    </form>
  </div>

  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>No. Retur</th>
          <th>Tanggal</th>
          <th>No. PO</th>
          <th>Supplier</th>
          <th>Alasan</th>
          <th class="text-right">Nilai Retur</th>
          <th>Status</th>
          <th>Penyelesaian</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($returns === []): ?>
          <tr><td colspan="9" class="text-center text-light-on-surface-variant py-8">Belum ada nota retur ke supplier. Buka detail PO lalu klik “Buat Retur”.</td></tr>
        <?php endif; ?>
        <?php foreach ($returns as $r): ?>
          <tr>
            <td class="font-mono text-mono-sm whitespace-nowrap">
              <a href="<?= url('purchase-returns.show', ['id' => (int) $r['id']]) ?>" class="text-light-primary hover:underline"><?= e($r['return_no']) ?></a>
            </td>
            <td class="whitespace-nowrap"><?= date_id($r['return_date']) ?></td>
            <td class="font-mono text-mono-sm"><?= e($r['purchase_no']) ?></td>
            <td><?= e($r['supplier_name']) ?></td>
            <td><?= e(PurchaseReturn::reasonLabel($r['reason'])) ?></td>
            <td class="text-right tabular-nums"><?= rupiah($r['total_amount']) ?></td>
            <td><?= status_badge(PurchaseReturn::statusLabel($r['status']), PurchaseReturn::statusTone($r['status'])) ?></td>
            <td class="font-body text-body-sm text-light-on-surface-variant"><?= e(PurchaseReturn::settlementLabel($r['settlement'])) ?></td>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('purchase-returns.show', ['id' => (int) $r['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low" title="Detail" aria-label="Detail retur <?= e($r['return_no']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pagination['pages'] > 1): ?>
    <div class="p-gutter-lg border-t border-light-outline-variant">
      <?= partial('partials/pagination', ['pagination' => $pagination, 'route' => 'purchase-returns', 'query' => $query]) ?>
    </div>
  <?php endif; ?>
</section>
