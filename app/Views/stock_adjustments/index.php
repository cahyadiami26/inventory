<?php
/**
 * Stock Opname — form penyesuaian stok (tambah/kurang) + daftar penyesuaian.
 *
 * @var array $adjustments
 * @var array $pagination
 * @var string $search
 * @var int $productId
 * @var string $type
 * @var array $products
 * @var array $old
 * @var array $errors
 * @var bool $canManage
 */
$filterQuery = array_filter([
    'q' => $search,
    'product_id' => $productId > 0 ? $productId : null,
    'type' => $type,
], static fn ($v) => $v !== null && $v !== '');
$val = static function (string $key, mixed $default = '') use ($old): string {
    return e($old[$key] ?? $default);
};
$selectedType = (string) ($old['type'] ?? 'out');
$selectedProduct = (string) ($old['product_id'] ?? '');
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Stock Opname</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Koreksi selisih stok (barang rusak, hilang, atau kelebihan hitung). Penyesuaian selalu tercatat di <strong>kartu stok</strong> — stok tidak pernah ditimpa langsung tanpa jejak.</p>
  </div>
  <a href="<?= url('stock-movements') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change no-print">
    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">swap_horiz</span>
    <span class="font-label text-label-md">Mutasi &amp; Kartu Stok</span>
  </a>
</div>

<?php if ($canManage): ?>
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md no-print">
  <div class="flex flex-col gap-gutter-xs">
    <h2 class="font-title text-title-lg text-light-on-surface">Catat Penyesuaian Stok</h2>
    <p class="font-body text-body-sm text-light-on-surface-variant">No. penyesuaian dibuat otomatis (format ADJ-YYYYMM-XXX). Pilih <strong>Kurangi</strong> untuk barang rusak/hilang atau <strong>Tambah</strong> untuk kelebihan stok.</p>
  </div>

  <?php if (($errors['qty'] ?? '') !== '' && !isset($errors['reason'], $errors['product_id'])): ?>
    <div class="px-gutter-md py-gutter-sm rounded-md bg-light-error-container text-light-on-error-container font-body text-body-md" role="alert"><?= e($errors['qty']) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= url('stock-adjustments.store') ?>" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12 gap-gutter-md items-end">
    <?= csrf_field() ?>
    <div class="xl:col-span-4">
      <label class="label-base" for="product_id">Barang <span class="text-light-error">*</span></label>
      <select class="select-base" id="product_id" name="product_id" required>
        <option value="">— Pilih barang —</option>
        <?php foreach ($products as $p): ?>
          <option value="<?= (int) $p['id'] ?>" data-stock="<?= (int) $p['current_stock'] ?>" data-unit="<?= e($p['unit_symbol'] ?? '') ?>"<?= selected($p['id'], $selectedProduct) ?>>
            <?= e($p['sku']) ?> — <?= e($p['name']) ?> (stok <?= num_id($p['current_stock']) ?> <?= e($p['unit_symbol'] ?? '') ?>)
          </option>
        <?php endforeach; ?>
      </select>
      <?= form_error($errors, 'product_id') ?>
      <p class="mt-1 font-body text-body-sm text-light-on-surface-variant" id="stock-hint">Stok saat ini: <strong id="stock-now">-</strong></p>
    </div>
    <div>
      <label class="label-base" for="adjustment_date">Tanggal <span class="text-light-error">*</span></label>
      <input class="input-base" type="date" id="adjustment_date" name="adjustment_date" value="<?= $val('adjustment_date', today()) ?>" required>
      <?= form_error($errors, 'adjustment_date') ?>
    </div>
    <div>
      <label class="label-base" for="type">Jenis Penyesuaian <span class="text-light-error">*</span></label>
      <select class="select-base" id="type" name="type">
        <option value="out"<?= selected('out', $selectedType) ?>>Kurangi (− stok)</option>
        <option value="in"<?= selected('in', $selectedType) ?>>Tambah (+ stok)</option>
      </select>
      <?= form_error($errors, 'type') ?>
    </div>
    <div class="xl:col-span-2">
      <label class="label-base" for="qty">Qty <span class="text-light-error">*</span></label>
      <input class="input-base" type="number" id="qty" name="qty" min="1" step="1" value="<?= $val('qty', '1') ?>" required>
      <?= form_error($errors, 'qty') ?>
    </div>
    <div class="xl:col-span-3">
      <label class="label-base" for="reason">Alasan <span class="text-light-error">*</span></label>
      <input class="input-base" type="text" id="reason" name="reason" maxlength="255" value="<?= $val('reason') ?>" placeholder="Misal: barang rusak / selisih hitung opname" required>
      <?= form_error($errors, 'reason') ?>
    </div>
    <div class="xl:col-span-12 flex flex-wrap items-center justify-between gap-gutter-sm pt-gutter-xs">
      <span class="font-body text-body-sm text-light-on-surface-variant" id="preview-text">Pilih barang dan isi qty untuk melihat hasil akhir stok.</span>
      <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">fact_check</span>
        <span class="font-label text-label-lg">Simpan Penyesuaian</span>
      </button>
    </div>
  </form>
</section>

<script>
(function () {
  var productSelect = document.getElementById('product_id');
  var typeSelect = document.getElementById('type');
  var qtyInput = document.getElementById('qty');
  var stockNow = document.getElementById('stock-now');
  var preview = document.getElementById('preview-text');
  if (!productSelect || !typeSelect || !qtyInput) return;

  function update() {
    var opt = productSelect.options[productSelect.selectedIndex];
    var hasProduct = opt && opt.value;
    var stock = hasProduct ? parseInt(opt.getAttribute('data-stock') || '0', 10) : null;
    var unit = hasProduct ? (opt.getAttribute('data-unit') || '') : '';
    var qty = parseInt(qtyInput.value || '0', 10) || 0;
    stockNow.textContent = hasProduct ? (stock + ' ' + unit).trim() : '-';
    if (!hasProduct) {
      preview.textContent = 'Pilih barang dan isi qty untuk melihat hasil akhir stok.';
      return;
    }
    var after = typeSelect.value === 'in' ? stock + qty : stock - qty;
    if (after < 0) {
      preview.textContent = 'Stok tidak cukup: stok ' + stock + ', dikurangi ' + qty + '.';
      preview.className = 'font-label text-label-md text-light-error';
    } else {
      preview.textContent = 'Stok setelah penyesuaian: ' + stock + ' → ' + after + ' ' + unit;
      preview.className = 'font-body text-body-sm text-light-on-surface-variant';
    }
  }
  productSelect.addEventListener('change', update);
  typeSelect.addEventListener('change', update);
  qtyInput.addEventListener('input', update);
  update();
})();
</script>
<?php endif; ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg flex flex-col gap-gutter-md border-b border-light-outline-variant">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Riwayat Penyesuaian Stok</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($pagination['total']) ?> penyesuaian ditemukan</p>
    </div>
    <form method="get" action="<?= base_url() ?>/index.php" class="flex flex-wrap items-end gap-gutter-sm">
      <input type="hidden" name="r" value="stock-adjustments">
      <div class="flex-1 min-w-[180px]">
        <label class="label-base" for="f-q">Cari</label>
        <input class="input-base" type="search" id="f-q" name="q" value="<?= e($search) ?>" placeholder="No. ADJ, SKU, nama barang, alasan...">
      </div>
      <div class="min-w-[170px]">
        <label class="label-base" for="f-prod">Barang</label>
        <select class="select-base" id="f-prod" name="product_id">
          <option value="">Semua barang</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= (int) $p['id'] ?>"<?= selected($p['id'], $productId) ?>><?= e($p['sku']) ?> — <?= e($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="min-w-[130px]">
        <label class="label-base" for="f-type">Jenis</label>
        <select class="select-base" id="f-type" name="type">
          <option value="">Semua</option>
          <option value="in"<?= selected('in', $type) ?>>Tambah</option>
          <option value="out"<?= selected('out', $type) ?>>Kurangi</option>
        </select>
      </div>
      <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">filter_list</span>
        <span class="font-label text-label-md">Terapkan</span>
      </button>
      <?php if ($filterQuery !== []): ?>
        <a href="<?= url('stock-adjustments') ?>" class="inline-flex items-center px-gutter-sm py-gutter-sm font-label text-label-md text-light-primary">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>No. Penyesuaian</th>
          <th>Tanggal</th>
          <th>Barang</th>
          <th>Jenis</th>
          <th class="text-right">Qty</th>
          <th class="text-right">Stok Sebelum</th>
          <th class="text-right">Stok Sesudah</th>
          <th>Alasan</th>
          <th>Dicatat Oleh</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($adjustments === []): ?>
          <tr><td colspan="10" class="text-center text-light-on-surface-variant py-8"><?= $filterQuery !== [] ? 'Tidak ada penyesuaian yang cocok dengan filter.' : 'Belum ada penyesuaian stok.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($adjustments as $a): ?>
          <tr>
            <td class="font-mono text-mono-md whitespace-nowrap">
              <a href="<?= url('stock-adjustments.show', ['id' => (int) $a['id']]) ?>" class="text-light-primary hover:underline"><?= e($a['adjustment_no']) ?></a>
            </td>
            <td class="whitespace-nowrap"><?= date_id($a['adjustment_date']) ?></td>
            <td>
              <div class="flex flex-col">
                <span class="font-body text-body-md text-light-on-surface"><?= e($a['product_name']) ?></span>
                <span class="font-mono text-mono-sm text-light-on-surface-variant"><?= e($a['sku']) ?></span>
              </div>
            </td>
            <td><?= $a['type'] === 'in' ? status_badge('Tambah', 'success') : status_badge('Kurangi', 'warning') ?></td>
            <td class="text-right tabular-nums font-label <?= $a['type'] === 'in' ? 'text-light-secondary' : 'text-warning' ?>"><?= $a['type'] === 'in' ? '+' : '−' ?><?= num_id($a['qty']) ?> <?= e($a['unit_symbol'] ?? '') ?></td>
            <td class="text-right tabular-nums"><?= $a['stock_before'] !== null ? num_id($a['stock_before']) : '-' ?></td>
            <td class="text-right tabular-nums font-label"><?= $a['stock_after'] !== null ? num_id($a['stock_after']) : '-' ?></td>
            <td class="font-body text-body-sm text-light-on-surface-variant max-w-[240px]"><?= e($a['reason'] ?? '-') ?></td>
            <td class="font-body text-body-sm"><?= e($a['creator_name'] ?? '-') ?></td>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('stock-adjustments.show', ['id' => (int) $a['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Detail" aria-label="Detail penyesuaian <?= e($a['adjustment_no']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
              </a>
              <a href="<?= url('stock-movements.card', ['product_id' => (int) $a['product_id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-secondary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Kartu stok barang" aria-label="Kartu stok <?= e($a['sku']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">menu_book</span>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= partial('partials/pagination', ['pagination' => $pagination, 'route' => 'stock-adjustments', 'query' => $filterQuery]) ?>
</section>
