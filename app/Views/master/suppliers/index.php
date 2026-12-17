<?php
/**
 * Master Data — Supplier.
 *
 * @var array $suppliers
 * @var array $pagination
 * @var array $old
 * @var array $errors
 * @var string $search
 */
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing = null;
foreach ($suppliers as $s) {
    if ((int) $s['id'] === $editId) {
        $editing = $s;
    }
}
$highlight = isset($_GET['highlight']) ? (int) $_GET['highlight'] : 0;
$val = static function (string $key, mixed $default = '') use ($old, $editing): string {
    if (array_key_exists($key, $old)) {
        return e($old[$key]);
    }
    return e($editing[$key] ?? $default);
};
$activeVal = static function () use ($old, $editing): string {
    if (array_key_exists('is_active', $old)) {
        return (string) $old['is_active'];
    }
    return (string) ($editing['is_active'] ?? 1);
};
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Supplier</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Data pemasok barang untuk Purchase Order dan penerimaan barang.</p>
  </div>
</div>

<?= partial('partials/tabs-master', ['active' => 'suppliers']) ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
    <h2 class="font-title text-title-lg text-light-on-surface"><?= $editing ? 'Ubah Supplier' : 'Tambah Supplier' ?></h2>
    <?php if ($editing): ?>
      <a href="<?= url('suppliers') ?>" class="inline-flex items-center gap-gutter-xs font-label text-label-md text-light-primary">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span> Batal ubah
      </a>
    <?php endif; ?>
  </div>
  <form method="post" action="<?= url($editing ? 'suppliers.update' : 'suppliers.store') ?>" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-gutter-md">
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
    <div>
      <label class="label-base" for="code">Kode <span class="text-light-error">*</span></label>
      <input class="input-base font-mono" id="code" name="code" value="<?= $val('code') ?>" maxlength="30" required placeholder="mis. SUP-004">
      <?= form_error($errors, 'code') ?>
    </div>
    <div>
      <label class="label-base" for="name">Nama Supplier <span class="text-light-error">*</span></label>
      <input class="input-base" id="name" name="name" value="<?= $val('name') ?>" maxlength="150" required>
      <?= form_error($errors, 'name') ?>
    </div>
    <div>
      <label class="label-base" for="phone">Telepon</label>
      <input class="input-base" id="phone" name="phone" value="<?= $val('phone') ?>" maxlength="30">
      <?= form_error($errors, 'phone') ?>
    </div>
    <div>
      <label class="label-base" for="is_active">Status</label>
      <select class="select-base" id="is_active" name="is_active">
        <option value="1"<?= selected(1, $activeVal()) ?>>Aktif</option>
        <option value="0"<?= selected(0, $activeVal()) ?>>Nonaktif</option>
      </select>
    </div>
    <div class="md:col-span-2">
      <label class="label-base" for="address">Alamat</label>
      <textarea class="textarea-base" id="address" name="address" rows="2" maxlength="2000"><?= $val('address') ?></textarea>
      <?= form_error($errors, 'address') ?>
    </div>
    <div class="md:col-span-2">
      <label class="label-base" for="notes">Catatan</label>
      <textarea class="textarea-base" id="notes" name="notes" rows="2" maxlength="2000"><?= $val('notes') ?></textarea>
      <?= form_error($errors, 'notes') ?>
    </div>
    <div class="md:col-span-2 xl:col-span-4 flex justify-end gap-gutter-sm">
      <?php if ($editing): ?>
        <a href="<?= url('suppliers') ?>" class="inline-flex items-center justify-center px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
          <span class="font-label text-label-lg">Batal</span>
        </a>
      <?php endif; ?>
      <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true"><?= $editing ? 'save' : 'add' ?></span>
        <span class="font-label text-label-lg"><?= $editing ? 'Simpan Perubahan' : 'Tambah Supplier' ?></span>
      </button>
    </div>
  </form>
</section>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg flex flex-wrap items-center justify-between gap-gutter-sm border-b border-light-outline-variant">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Daftar Supplier</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($pagination['total']) ?> supplier</p>
    </div>
    <form method="get" action="<?= base_url() ?>/index.php" class="flex items-end gap-gutter-xs">
      <input type="hidden" name="r" value="suppliers">
      <input class="input-base" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nama/kode/telepon..." aria-label="Cari supplier">
      <button type="submit" class="inline-flex items-center justify-center px-gutter-sm py-gutter-sm rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change" aria-label="Cari">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
      </button>
    </form>
  </div>
  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama Supplier</th>
          <th>Telepon</th>
          <th>Alamat</th>
          <th class="text-right">Total PO</th>
          <th class="text-right">Sisa Hutang</th>
          <th>Status</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($suppliers === []): ?>
          <tr><td colspan="8" class="text-center text-light-on-surface-variant py-8"><?= $search !== '' ? 'Tidak ada supplier yang cocok.' : 'Belum ada supplier.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($suppliers as $s): ?>
          <tr class="<?= (int) $s['id'] === $highlight ? 'bg-light-secondary-container/40' : '' ?><?= (int) $s['is_active'] === 0 ? ' opacity-60' : '' ?>">
            <td class="font-mono text-mono-md whitespace-nowrap"><?= e($s['code']) ?></td>
            <td class="font-label text-label-md"><?= e($s['name']) ?></td>
            <td class="text-light-on-surface-variant"><?= e($s['phone'] ?? '-') ?></td>
            <td class="text-light-on-surface-variant"><?= e($s['address'] ?? '-') ?></td>
            <td class="text-right tabular-nums"><?= num_id($s['purchase_count']) ?></td>
            <td class="text-right tabular-nums <?= (float) $s['outstanding'] > 0 ? 'text-light-error font-label' : '' ?>"><?= rupiah($s['outstanding']) ?></td>
            <td><?= (int) $s['is_active'] === 1 ? status_badge('Aktif', 'success') : status_badge('Nonaktif', 'neutral') ?></td>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('suppliers', ['edit' => (int) $s['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Ubah" aria-label="Ubah <?= e($s['name']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
              </a>
              <form method="post" action="<?= url('suppliers.delete') ?>" class="inline-flex" onsubmit="return confirm('Hapus supplier <?= e(addslashes($s['name'])) ?>?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-error hover:bg-light-error-container transition-colors duration-state-change" title="Hapus" aria-label="Hapus <?= e($s['name']) ?>">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= partial('partials/pagination', ['pagination' => $pagination, 'route' => 'suppliers', 'query' => $search !== '' ? ['q' => $search] : []]) ?>
</section>
