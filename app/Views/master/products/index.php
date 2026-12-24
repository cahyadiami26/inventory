<?php
/**
 * Master Data — Barang & Satuan.
 *
 * @var array $products
 * @var array $pagination
 * @var array $categories
 * @var array $units
 * @var array $old
 * @var array $errors
 * @var string $search
 * @var int $categoryId
 * @var string $stockFilter
 * @var bool $canManage
 * @var bool $showCost
 */
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing = null;
if ($editId > 0) {
    foreach ($products as $p) {
        if ((int) $p['id'] === $editId) {
            $editing = $p;
            break;
        }
    }
}
$highlight = isset($_GET['highlight']) ? (int) $_GET['highlight'] : 0;
$val = static function (string $key, mixed $default = '') use ($old, $editing): string {
    if (array_key_exists($key, $old)) {
        return e($old[$key]);
    }
    if ($editing !== null) {
        return e($editing[$key] ?? $default);
    }
    return e($default);
};
$selectVal = static function (string $key, mixed $default = '') use ($old, $editing): string {
    if (array_key_exists($key, $old)) {
        return (string) $old[$key];
    }
    if ($editing !== null) {
        return (string) ($editing[$key] ?? '');
    }
    return (string) $default;
};
$stockBadge = static function (array $p): string {
    $stock = (int) $p['current_stock'];
    $min = (int) $p['min_stock'];
    if ($stock <= 0) {
        return status_badge('Habis', 'danger');
    }
    if ($min > 0 && $stock <= $min) {
        return status_badge('Menipis', 'warning');
    }
    return status_badge('Aman', 'success');
};
$filterQuery = array_filter(['q' => $search, 'category_id' => $categoryId > 0 ? $categoryId : null, 'stock' => $stockFilter], static fn ($v) => $v !== null && $v !== '');
$paginationData = ['pagination' => $pagination, 'route' => 'products', 'query' => $filterQuery];
?>

<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Barang &amp; Satuan</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Kelola data master barang, harga, dan stok. Perubahan stok hanya lewat transaksi/opname.</p>
  </div>
</div>

<?= partial('partials/tabs-master', ['active' => 'products']) ?>

<?php if ($canManage): ?>
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
    <div class="flex flex-col gap-gutter-xs">
      <h2 class="font-title text-title-lg text-light-on-surface"><?= $editing ? 'Ubah Barang' : 'Tambah Barang Baru' ?></h2>
      <p class="font-body text-body-sm text-light-on-surface-variant"><?= $editing ? 'Perbarui data master. Stok saat ini: ' . num_id($editing['current_stock']) . ' ' . e($editing['unit_symbol'] ?? '') . ' (ubah lewat Penerimaan Barang/opname).' : 'Isi stok awal hanya bila barang sudah ada di gudang; sistem akan mencatatnya sebagai mutasi "Stok Awal".' ?></p>
    </div>
    <?php if ($editing): ?>
      <a href="<?= url('products') ?>" class="inline-flex items-center gap-gutter-xs font-label text-label-md text-light-primary">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span> Batal ubah
      </a>
    <?php endif; ?>
  </div>

  <form method="post" action="<?= url($editing ? 'products.update' : 'products.store') ?>" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-gutter-md">
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>

    <div>
      <label class="label-base" for="sku">SKU / Kode <span class="text-light-error">*</span></label>
      <input class="input-base font-mono" id="sku" name="sku" value="<?= $val('sku') ?>" maxlength="50" required placeholder="mis. BRS-05">
      <?= form_error($errors, 'sku') ?>
    </div>
    <div class="xl:col-span-2">
      <label class="label-base" for="name">Nama Barang <span class="text-light-error">*</span></label>
      <input class="input-base" id="name" name="name" value="<?= $val('name') ?>" maxlength="150" required placeholder="mis. Beras Premium 5kg">
      <?= form_error($errors, 'name') ?>
    </div>
    <div>
      <label class="label-base" for="is_active">Status</label>
      <select class="select-base" id="is_active" name="is_active">
        <option value="1"<?= selected(1, $selectVal('is_active', 1)) ?>>Aktif</option>
        <option value="0"<?= selected(0, $selectVal('is_active', 1)) ?>>Nonaktif</option>
      </select>
      <?= form_error($errors, 'is_active') ?>
    </div>

    <div>
      <label class="label-base" for="category_id">Kategori</label>
      <select class="select-base" id="category_id" name="category_id">
        <option value="">— Tanpa kategori —</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $selectVal('category_id')) ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= form_error($errors, 'category_id') ?>
    </div>
    <div>
      <label class="label-base" for="unit_id">Satuan</label>
      <select class="select-base" id="unit_id" name="unit_id">
        <option value="">— Tanpa satuan —</option>
        <?php foreach ($units as $u): ?>
          <option value="<?= (int) $u['id'] ?>"<?= selected($u['id'], $selectVal('unit_id')) ?>><?= e($u['name']) ?> (<?= e($u['symbol']) ?>)</option>
        <?php endforeach; ?>
      </select>
      <?= form_error($errors, 'unit_id') ?>
    </div>
    <div>
      <label class="label-base" for="buy_price_last">Harga Beli Terakhir</label>
      <input class="input-base" type="number" min="0" step="1" id="buy_price_last" name="buy_price_last" value="<?= $val('buy_price_last', 0) ?>">
      <?= form_error($errors, 'buy_price_last') ?>
    </div>
    <div>
      <label class="label-base" for="min_stock">Stok Minimum</label>
      <input class="input-base" type="number" min="0" step="1" id="min_stock" name="min_stock" value="<?= $val('min_stock', 0) ?>">
      <?= form_error($errors, 'min_stock') ?>
    </div>

    <div>
      <label class="label-base" for="sell_price_retail">Harga Jual Retail</label>
      <input class="input-base" type="number" min="0" step="1" id="sell_price_retail" name="sell_price_retail" value="<?= $val('sell_price_retail', 0) ?>">
      <?= form_error($errors, 'sell_price_retail') ?>
    </div>
    <div>
      <label class="label-base" for="sell_price_wholesale">Harga Jual Grosir</label>
      <input class="input-base" type="number" min="0" step="1" id="sell_price_wholesale" name="sell_price_wholesale" value="<?= $val('sell_price_wholesale', 0) ?>">
      <?= form_error($errors, 'sell_price_wholesale') ?>
    </div>
    <?php if (!$editing): ?>
      <div>
        <label class="label-base" for="opening_stock">Stok Awal (opsional)</label>
        <input class="input-base" type="number" min="0" step="1" id="opening_stock" name="opening_stock" value="<?= $val('opening_stock', 0) ?>">
        <?= form_error($errors, 'opening_stock') ?>
      </div>
    <?php endif; ?>

    <div class="md:col-span-2 xl:col-span-4 flex items-center justify-end gap-gutter-sm">
      <?php if ($editing): ?>
        <a href="<?= url('products') ?>" class="inline-flex items-center justify-center px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
          <span class="font-label text-label-lg">Batal</span>
        </a>
      <?php endif; ?>
      <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true"><?= $editing ? 'save' : 'add' ?></span>
        <span class="font-label text-label-lg"><?= $editing ? 'Simpan Perubahan' : 'Tambah Barang' ?></span>
      </button>
    </div>
  </form>
</section>
<?php endif; ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg flex flex-col gap-gutter-md border-b border-light-outline-variant">
    <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
      <div>
        <h2 class="font-title text-title-lg text-light-on-surface">Daftar Barang</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($pagination['total']) ?> barang ditemukan</p>
      </div>
    </div>
    <form method="get" action="<?= base_url() ?>/index.php" class="flex flex-wrap items-end gap-gutter-sm">
      <input type="hidden" name="r" value="products">
      <div class="flex-1 min-w-[200px]">
        <label class="label-base" for="filter-q">Cari</label>
        <input class="input-base" type="search" id="filter-q" name="q" value="<?= e($search) ?>" placeholder="Nama atau SKU...">
      </div>
      <div class="min-w-[160px]">
        <label class="label-base" for="filter-category">Kategori</label>
        <select class="select-base" id="filter-category" name="category_id">
          <option value="">Semua kategori</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $categoryId) ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="min-w-[150px]">
        <label class="label-base" for="filter-stock">Stok</label>
        <select class="select-base" id="filter-stock" name="stock">
          <option value="">Semua stok</option>
          <option value="low"<?= selected('low', $stockFilter) ?>>Menipis (≤ minimum)</option>
          <option value="out"<?= selected('out', $stockFilter) ?>>Habis (≤ 0)</option>
        </select>
      </div>
      <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">filter_list</span>
        <span class="font-label text-label-md">Terapkan</span>
      </button>
      <?php if ($filterQuery !== []): ?>
        <a href="<?= url('products') ?>" class="inline-flex items-center px-gutter-sm py-gutter-sm font-label text-label-md text-light-primary">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>SKU</th>
          <th>Nama Barang</th>
          <th>Kategori</th>
          <th>Satuan</th>
          <?php if ($showCost): ?><th class="text-right">Harga Beli</th><?php endif; ?>
          <th class="text-right">Harga Retail</th>
          <th class="text-right">Harga Grosir</th>
          <th class="text-right">Stok</th>
          <th>Status</th>
          <?php if ($canManage): ?><th class="text-right">Aksi</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if ($products === []): ?>
          <tr>
            <td colspan="<?= $canManage ? ($showCost ? 10 : 9) : ($showCost ? 9 : 8) ?>" class="text-center text-light-on-surface-variant py-8">
              <?= $filterQuery !== [] ? 'Tidak ada barang yang cocok dengan filter.' : 'Belum ada data barang. Tambahkan barang pertama Anda di atas.' ?>
            </td>
          </tr>
        <?php endif; ?>
        <?php foreach ($products as $p): ?>
          <tr class="<?= (int) $p['id'] === $highlight ? 'bg-light-secondary-container/40' : '' ?><?= (int) $p['is_active'] === 0 ? ' opacity-60' : '' ?>">
            <td class="font-mono text-mono-md whitespace-nowrap"><?= e($p['sku']) ?></td>
            <td>
              <div class="flex flex-col">
                <span class="font-label text-label-md text-light-on-surface"><?= e($p['name']) ?></span>
                <?php if ((int) $p['is_active'] === 0): ?><span class="font-body text-body-sm text-light-error">Nonaktif</span><?php endif; ?>
              </div>
            </td>
            <td class="text-light-on-surface-variant"><?= e($p['category_name'] ?? '-') ?></td>
            <td class="text-light-on-surface-variant"><?= e($p['unit_name'] ?? '-') ?> <span class="font-mono text-mono-md">(<?= e($p['unit_symbol'] ?? '-') ?>)</span></td>
            <?php if ($showCost): ?><td class="text-right tabular-nums"><?= rupiah($p['buy_price_last']) ?></td><?php endif; ?>
            <td class="text-right tabular-nums"><?= rupiah($p['sell_price_retail']) ?></td>
            <td class="text-right tabular-nums"><?= rupiah($p['sell_price_wholesale']) ?></td>
            <td class="text-right tabular-nums">
              <span class="font-label text-label-lg"><?= num_id($p['current_stock']) ?></span>
              <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($p['unit_symbol'] ?? '') ?></span>
              <?php if ((int) $p['min_stock'] > 0): ?>
                <div class="font-body text-body-sm text-light-on-surface-variant">min <?= num_id($p['min_stock']) ?></div>
              <?php endif; ?>
            </td>
            <td><?= $stockBadge($p) ?></td>
            <?php if ($canManage): ?>
              <td class="text-right whitespace-nowrap">
                <a href="<?= url('products', ['edit' => (int) $p['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Ubah" aria-label="Ubah <?= e($p['name']) ?>">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
                </a>
                <form method="post" action="<?= url('products.delete') ?>" class="inline-flex" onsubmit="return confirm('Hapus barang <?= e(addslashes($p['name'])) ?>? Tindakan ini tidak dapat dibatalkan.');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-error hover:bg-light-error-container transition-colors duration-state-change" title="Hapus" aria-label="Hapus <?= e($p['name']) ?>">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
                  </button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?= partial('partials/pagination', $paginationData) ?>
</section>
