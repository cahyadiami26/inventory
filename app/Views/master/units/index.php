<?php
/**
 * Master Data — Satuan Barang.
 *
 * @var array $units
 * @var array $old
 * @var array $errors
 */
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing = null;
foreach ($units as $u) {
    if ((int) $u['id'] === $editId) {
        $editing = $u;
    }
}
$highlight = isset($_GET['highlight']) ? (int) $_GET['highlight'] : 0;
$val = static function (string $key, mixed $default = '') use ($old, $editing): string {
    if (array_key_exists($key, $old)) {
        return e($old[$key]);
    }
    return e($editing[$key] ?? $default);
};
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Satuan Barang</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Satuan pengukuran barang, misal Pcs, Dus, Sak, Kg, Karton.</p>
  </div>
</div>

<?= partial('partials/tabs-master', ['active' => 'units']) ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
    <h2 class="font-title text-title-lg text-light-on-surface"><?= $editing ? 'Ubah Satuan' : 'Tambah Satuan' ?></h2>
    <?php if ($editing): ?>
      <a href="<?= url('units') ?>" class="inline-flex items-center gap-gutter-xs font-label text-label-md text-light-primary">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span> Batal ubah
      </a>
    <?php endif; ?>
  </div>
  <form method="post" action="<?= url($editing ? 'units.update' : 'units.store') ?>" class="grid grid-cols-1 md:grid-cols-3 gap-gutter-md">
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
    <div>
      <label class="label-base" for="name">Nama Satuan <span class="text-light-error">*</span></label>
      <input class="input-base" id="name" name="name" value="<?= $val('name') ?>" maxlength="50" required placeholder="mis. Karton">
      <?= form_error($errors, 'name') ?>
    </div>
    <div>
      <label class="label-base" for="symbol">Simbol <span class="text-light-error">*</span></label>
      <input class="input-base font-mono" id="symbol" name="symbol" value="<?= $val('symbol') ?>" maxlength="20" required placeholder="mis. ktn">
      <?= form_error($errors, 'symbol') ?>
    </div>
    <div class="flex items-end justify-end gap-gutter-sm">
      <?php if ($editing): ?>
        <a href="<?= url('units') ?>" class="inline-flex items-center justify-center px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
          <span class="font-label text-label-lg">Batal</span>
        </a>
      <?php endif; ?>
      <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true"><?= $editing ? 'save' : 'add' ?></span>
        <span class="font-label text-label-lg"><?= $editing ? 'Simpan Perubahan' : 'Tambah Satuan' ?></span>
      </button>
    </div>
  </form>
</section>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg border-b border-light-outline-variant">
    <h2 class="font-title text-title-lg text-light-on-surface">Daftar Satuan</h2>
    <p class="font-body text-body-sm text-light-on-surface-variant"><?= count($units) ?> satuan</p>
  </div>
  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama Satuan</th>
          <th>Simbol</th>
          <th class="text-right">Jumlah Barang</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($units === []): ?>
          <tr><td colspan="4" class="text-center text-light-on-surface-variant py-8">Belum ada satuan.</td></tr>
        <?php endif; ?>
        <?php foreach ($units as $u): ?>
          <tr class="<?= (int) $u['id'] === $highlight ? 'bg-light-secondary-container/40' : '' ?>">
            <td class="font-label text-label-md"><?= e($u['name']) ?></td>
            <td class="font-mono text-mono-md"><?= e($u['symbol']) ?></td>
            <td class="text-right tabular-nums"><?= num_id($u['product_count']) ?></td>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('units', ['edit' => (int) $u['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Ubah" aria-label="Ubah <?= e($u['name']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
              </a>
              <form method="post" action="<?= url('units.delete') ?>" class="inline-flex" onsubmit="return confirm('Hapus satuan <?= e(addslashes($u['name'])) ?>?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-error hover:bg-light-error-container transition-colors duration-state-change" title="Hapus" aria-label="Hapus <?= e($u['name']) ?>">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
