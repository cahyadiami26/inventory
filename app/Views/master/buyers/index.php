<?php
/**
 * Master Data — Buyer / Pelanggan.
 *
 * @var array $buyers
 * @var array $pagination
 * @var array $old
 * @var array $errors
 * @var string $search
 * @var string $type
 */
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing = null;
foreach ($buyers as $b) {
    if ((int) $b['id'] === $editId) {
        $editing = $b;
    }
}
$highlight = isset($_GET['highlight']) ? (int) $_GET['highlight'] : 0;
$val = static function (string $key, mixed $default = '') use ($old, $editing): string {
    if (array_key_exists($key, $old)) {
        return e($old[$key]);
    }
    return e($editing[$key] ?? $default);
};
$typeVal = static function () use ($old, $editing): string {
    if (array_key_exists('type', $old)) {
        return (string) $old['type'];
    }
    return (string) ($editing['type'] ?? 'retail');
};
$activeVal = static function () use ($old, $editing): string {
    if (array_key_exists('is_active', $old)) {
        return (string) $old['is_active'];
    }
    return (string) ($editing['is_active'] ?? 1);
};
$filterQuery = array_filter(['q' => $search, 'type' => $type], static fn ($v) => $v !== '');
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Buyer / Pelanggan</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Data pembeli retail &amp; grosir. Tipe buyer menentukan harga jual default serta limit kredit piutang.</p>
  </div>
</div>

<?= partial('partials/tabs-master', ['active' => 'buyers']) ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
    <h2 class="font-title text-title-lg text-light-on-surface"><?= $editing ? 'Ubah Buyer' : 'Tambah Buyer' ?></h2>
    <?php if ($editing): ?>
      <a href="<?= url('buyers') ?>" class="inline-flex items-center gap-gutter-xs font-label text-label-md text-light-primary">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span> Batal ubah
      </a>
    <?php endif; ?>
  </div>
  <form method="post" action="<?= url($editing ? 'buyers.update' : 'buyers.store') ?>" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-gutter-md">
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
    <div>
      <label class="label-base" for="code">Kode <span class="text-light-error">*</span></label>
      <input class="input-base font-mono" id="code" name="code" value="<?= $val('code') ?>" maxlength="30" required placeholder="mis. BYR-004">
      <?= form_error($errors, 'code') ?>
    </div>
    <div>
      <label class="label-base" for="name">Nama Buyer <span class="text-light-error">*</span></label>
      <input class="input-base" id="name" name="name" value="<?= $val('name') ?>" maxlength="150" required>
      <?= form_error($errors, 'name') ?>
    </div>
    <div>
      <label class="label-base" for="type">Tipe <span class="text-light-error">*</span></label>
      <select class="select-base" id="type" name="type">
        <option value="retail"<?= selected('retail', $typeVal()) ?>>Retail (harga retail)</option>
        <option value="grosir"<?= selected('grosir', $typeVal()) ?>>Grosir (harga grosir)</option>
      </select>
      <?= form_error($errors, 'type') ?>
    </div>
    <div>
      <label class="label-base" for="phone">Telepon</label>
      <input class="input-base" id="phone" name="phone" value="<?= $val('phone') ?>" maxlength="30">
      <?= form_error($errors, 'phone') ?>
    </div>
    <div>
      <label class="label-base" for="credit_limit">Limit Kredit (Rp)</label>
      <input class="input-base" type="number" min="0" step="1" id="credit_limit" name="credit_limit" value="<?= $val('credit_limit', 0) ?>">
      <?= form_error($errors, 'credit_limit') ?>
    </div>
    <div>
      <label class="label-base" for="sales_person_id">Sales Penanggung Jawab</label>
      <select class="select-base" id="sales_person_id" name="sales_person_id">
        <option value="">— Tanpa sales —</option>
        <?php foreach (($salesPersons ?? []) as $sp): ?>
          <option value="<?= (int) $sp['id'] ?>"<?= selected($sp['id'], $val('sales_person_id')) ?>><?= e($sp['name']) ?> (<?= e($sp['code']) ?>)</option>
        <?php endforeach; ?>
      </select>
      <?= form_error($errors, 'sales_person_id') ?>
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
    <div class="md:col-span-2 xl:col-span-4 flex justify-end gap-gutter-sm">
      <?php if ($editing): ?>
        <a href="<?= url('buyers') ?>" class="inline-flex items-center justify-center px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
          <span class="font-label text-label-lg">Batal</span>
        </a>
      <?php endif; ?>
      <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true"><?= $editing ? 'save' : 'add' ?></span>
        <span class="font-label text-label-lg"><?= $editing ? 'Simpan Perubahan' : 'Tambah Buyer' ?></span>
      </button>
    </div>
  </form>
</section>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg flex flex-wrap items-center justify-between gap-gutter-sm border-b border-light-outline-variant">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Daftar Buyer</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($pagination['total']) ?> buyer</p>
    </div>
    <form method="get" action="<?= base_url() ?>/index.php" class="flex flex-wrap items-end gap-gutter-xs">
      <input type="hidden" name="r" value="buyers">
      <input class="input-base" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nama/kode/telepon..." aria-label="Cari buyer">
      <select class="select-base w-auto" name="type" aria-label="Filter tipe">
        <option value="">Semua tipe</option>
        <option value="retail"<?= selected('retail', $type) ?>>Retail</option>
        <option value="grosir"<?= selected('grosir', $type) ?>>Grosir</option>
      </select>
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
          <th>Nama Buyer</th>
          <th>Tipe</th>
          <th>Telepon</th>
          <th class="text-right">Limit Kredit</th>
          <th class="text-right">Piutang</th>
          <th>Status</th>
          <th>Sales</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($buyers === []): ?>
          <tr><td colspan="9" class="text-center text-light-on-surface-variant py-8"><?= $filterQuery !== [] ? 'Tidak ada buyer yang cocok.' : 'Belum ada buyer.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($buyers as $b): ?>
          <tr class="<?= (int) $b['id'] === $highlight ? 'bg-light-secondary-container/40' : '' ?><?= (int) $b['is_active'] === 0 ? ' opacity-60' : '' ?>">
            <td class="font-mono text-mono-md whitespace-nowrap"><?= e($b['code']) ?></td>
            <td class="font-label text-label-md"><?= e($b['name']) ?></td>
            <td><?= $b['type'] === 'grosir' ? status_badge('Grosir', 'primary') : status_badge('Retail', 'neutral') ?></td>
            <td class="text-light-on-surface-variant"><?= e($b['phone'] ?? '-') ?></td>
            <td class="text-right tabular-nums"><?= rupiah($b['credit_limit']) ?></td>
            <td class="text-right tabular-nums <?= (float) $b['receivable'] > 0 ? 'text-light-error font-label' : '' ?>"><?= rupiah($b['receivable']) ?></td>
            <td><?= (int) $b['is_active'] === 1 ? status_badge('Aktif', 'success') : status_badge('Nonaktif', 'neutral') ?></td>
            <td class="font-body text-body-sm"><?= e($b['sales_person_name'] ?? '—') ?></td>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('buyers', ['edit' => (int) $b['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Ubah" aria-label="Ubah <?= e($b['name']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
              </a>
              <form method="post" action="<?= url('buyers.delete') ?>" class="inline-flex" onsubmit="return confirm('Hapus buyer <?= e(addslashes($b['name'])) ?>?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-error hover:bg-light-error-container transition-colors duration-state-change" title="Hapus" aria-label="Hapus <?= e($b['name']) ?>">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= partial('partials/pagination', ['pagination' => $pagination, 'route' => 'buyers', 'query' => $filterQuery]) ?>
</section>
