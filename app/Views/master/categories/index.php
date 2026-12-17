<?php
/**
 * Master Data — Kategori Barang.
 *
 * @var array $categories
 * @var array $old
 * @var array $errors
 */
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing = null;
foreach ($categories as $c) {
    if ((int) $c['id'] === $editId) {
        $editing = $c;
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
    <h1 class="font-headline text-headline-lg text-light-on-surface">Kategori Barang</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Pengelompokan barang, misal Sembako, Minuman, Elektronik.</p>
  </div>
</div>

<?= partial('partials/tabs-master', ['active' => 'categories']) ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
    <div class="flex flex-col gap-gutter-xs">
      <h2 class="font-title text-title-lg text-light-on-surface"><?= $editing ? 'Ubah Kategori' : 'Tambah Kategori' ?></h2>
    </div>
    <?php if ($editing): ?>
      <a href="<?= url('categories') ?>" class="inline-flex items-center gap-gutter-xs font-label text-label-md text-light-primary">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span> Batal ubah
      </a>
    <?php endif; ?>
  </div>
  <form method="post" action="<?= url($editing ? 'categories.update' : 'categories.store') ?>" class="grid grid-cols-1 md:grid-cols-3 gap-gutter-md">
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
    <div>
      <label class="label-base" for="name">Nama Kategori <span class="text-light-error">*</span></label>
      <input class="input-base" id="name" name="name" value="<?= $val('name') ?>" maxlength="100" required>
      <?= form_error($errors, 'name') ?>
    </div>
    <div class="md:col-span-2">
      <label class="label-base" for="description">Deskripsi</label>
      <input class="input-base" id="description" name="description" value="<?= $val('description') ?>" maxlength="255">
      <?= form_error($errors, 'description') ?>
    </div>
    <div class="md:col-span-3 flex justify-end gap-gutter-sm">
      <?php if ($editing): ?>
        <a href="<?= url('categories') ?>" class="inline-flex items-center justify-center px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
          <span class="font-label text-label-lg">Batal</span>
        </a>
      <?php endif; ?>
      <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true"><?= $editing ? 'save' : 'add' ?></span>
        <span class="font-label text-label-lg"><?= $editing ? 'Simpan Perubahan' : 'Tambah Kategori' ?></span>
      </button>
    </div>
  </form>
</section>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg border-b border-light-outline-variant">
    <h2 class="font-title text-title-lg text-light-on-surface">Daftar Kategori</h2>
    <p class="font-body text-body-sm text-light-on-surface-variant"><?= count($categories) ?> kategori</p>
  </div>
  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama Kategori</th>
          <th>Deskripsi</th>
          <th class="text-right">Jumlah Barang</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($categories === []): ?>
          <tr><td colspan="4" class="text-center text-light-on-surface-variant py-8">Belum ada kategori.</td></tr>
        <?php endif; ?>
        <?php foreach ($categories as $c): ?>
          <tr class="<?= (int) $c['id'] === $highlight ? 'bg-light-secondary-container/40' : '' ?>">
            <td class="font-label text-label-md"><?= e($c['name']) ?></td>
            <td class="text-light-on-surface-variant"><?= e($c['description'] ?? '-') ?></td>
            <td class="text-right tabular-nums"><?= num_id($c['product_count']) ?></td>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('categories', ['edit' => (int) $c['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Ubah" aria-label="Ubah <?= e($c['name']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
              </a>
              <form method="post" action="<?= url('categories.delete') ?>" class="inline-flex" onsubmit="return confirm('Hapus kategori <?= e(addslashes($c['name'])) ?>?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-error hover:bg-light-error-container transition-colors duration-state-change" title="Hapus" aria-label="Hapus <?= e($c['name']) ?>">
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
