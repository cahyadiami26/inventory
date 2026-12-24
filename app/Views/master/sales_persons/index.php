<?php
/**
 * Master Data — Sales Person.
 *
 * @var array $salesPersons
 * @var array $pagination
 * @var array $users
 * @var array $old
 * @var array $errors
 * @var string $search
 */
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing = null;
foreach ($salesPersons as $sp) {
    if ((int) $sp['id'] === $editId) {
        $editing = $sp;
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
$userVal = static function () use ($old, $editing): string {
    if (array_key_exists('user_id', $old)) {
        return (string) $old['user_id'];
    }
    return (string) ($editing['user_id'] ?? '');
};
$filterQuery = array_filter(['q' => $search], static fn ($v) => $v !== '');
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Sales Person</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Data sales, rate komisi default, dan tautan ke akun login (opsional). Rate di sini dipakai bila invoice tidak punya rate khusus.</p>
  </div>
  <a href="<?= url('reports', ['tab' => 'commissions']) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low no-print">
    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">bar_chart</span>
    <span class="font-label text-label-md">Rekap Komisi</span>
  </a>
</div>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
    <h2 class="font-title text-title-lg text-light-on-surface"><?= $editing ? 'Ubah Sales Person' : 'Tambah Sales Person' ?></h2>
    <?php if ($editing): ?>
      <a href="<?= url('sales-persons') ?>" class="inline-flex items-center gap-gutter-xs font-label text-label-md text-light-primary">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span> Batal ubah
      </a>
    <?php endif; ?>
  </div>
  <form method="post" action="<?= url($editing ? 'sales-persons.update' : 'sales-persons.store') ?>" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-gutter-md">
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
    <div>
      <label class="label-base" for="code">Kode <span class="text-light-error">*</span></label>
      <input class="input-base font-mono" id="code" name="code" value="<?= $val('code') ?>" maxlength="20" required placeholder="mis. SP-003">
      <?= form_error($errors, 'code') ?>
    </div>
    <div>
      <label class="label-base" for="name">Nama Sales <span class="text-light-error">*</span></label>
      <input class="input-base" id="name" name="name" value="<?= $val('name') ?>" maxlength="100" required>
      <?= form_error($errors, 'name') ?>
    </div>
    <div>
      <label class="label-base" for="phone">Telepon</label>
      <input class="input-base" id="phone" name="phone" value="<?= $val('phone') ?>" maxlength="30">
      <?= form_error($errors, 'phone') ?>
    </div>
    <div>
      <label class="label-base" for="email">Email</label>
      <input class="input-base" type="email" id="email" name="email" value="<?= $val('email') ?>" maxlength="100">
      <?= form_error($errors, 'email') ?>
    </div>
    <div>
      <label class="label-base" for="default_rate">Komisi Default (%)</label>
      <input class="input-base" type="number" min="0" max="100" step="0.01" id="default_rate" name="default_rate" value="<?= $val('default_rate', '2.00') ?>">
      <?= form_error($errors, 'default_rate') ?>
    </div>
    <div>
      <label class="label-base" for="joined_at">Tanggal Bergabung</label>
      <input class="input-base" type="date" id="joined_at" name="joined_at" value="<?= $val('joined_at') ?>">
      <?= form_error($errors, 'joined_at') ?>
    </div>
    <div>
      <label class="label-base" for="user_id">Akun Login (opsional)</label>
      <select class="select-base" id="user_id" name="user_id">
        <option value="">— Tanpa akun —</option>
        <?php foreach ($users as $u): ?>
          <option value="<?= (int) $u['id'] ?>"<?= selected($u['id'], $userVal()) ?>><?= e($u['name']) ?> (<?= e($u['username']) ?>)</option>
        <?php endforeach; ?>
      </select>
      <?= form_error($errors, 'user_id') ?>
    </div>
    <div>
      <label class="label-base" for="is_active">Status</label>
      <select class="select-base" id="is_active" name="is_active">
        <option value="1"<?= selected('1', $activeVal()) ?>>Aktif</option>
        <option value="0"<?= selected('0', $activeVal()) ?>>Nonaktif</option>
      </select>
    </div>
    <div class="md:col-span-2 xl:col-span-3">
      <label class="label-base" for="notes">Catatan</label>
      <input class="input-base" id="notes" name="notes" value="<?= $val('notes') ?>" maxlength="2000">
      <?= form_error($errors, 'notes') ?>
    </div>
    <div class="flex items-end">
      <button type="submit" class="w-full inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true"><?= $editing ? 'save' : 'add' ?></span>
        <span class="font-label text-label-lg"><?= $editing ? 'Simpan Perubahan' : 'Tambah Sales' ?></span>
      </button>
    </div>
  </form>
</section>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg flex flex-wrap items-end justify-between gap-gutter-md border-b border-light-outline-variant">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Daftar Sales Person</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($pagination['total']) ?> sales person</p>
    </div>
    <form method="get" action="<?= base_url() ?>/index.php" class="flex flex-wrap items-end gap-gutter-xs">
      <input type="hidden" name="r" value="sales-persons">
      <div class="min-w-[220px]">
        <label class="label-base" for="f-q">Cari</label>
        <input class="input-base" type="search" id="f-q" name="q" value="<?= e($search) ?>" placeholder="Kode, nama, atau telepon...">
      </div>
      <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
        <span class="font-label text-label-md">Cari</span>
      </button>
    </form>
  </div>

  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama</th>
          <th>Telepon / Email</th>
          <th class="text-right">Rate Default</th>
          <th class="text-right">Invoice</th>
          <th class="text-right">Omzet Netto</th>
          <th class="text-right">Buyer</th>
          <th>Status</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($salesPersons === []): ?>
          <tr><td colspan="9" class="text-center text-light-on-surface-variant py-8">Belum ada sales person. Tambahkan sales pertama di atas.</td></tr>
        <?php endif; ?>
        <?php foreach ($salesPersons as $sp): ?>
          <tr class="<?= (int) $sp['id'] === $highlight ? 'bg-light-secondary-container/40' : '' ?>">
            <td class="font-mono text-mono-sm"><?= e($sp['code']) ?></td>
            <td><?= e($sp['name']) ?></td>
            <td class="font-body text-body-sm text-light-on-surface-variant">
              <?= e($sp['phone'] ?? '-') ?><?= !empty($sp['email']) ? ' · ' . e($sp['email']) : '' ?>
            </td>
            <td class="text-right tabular-nums"><?= num_id($sp['default_rate'], 2) ?>%</td>
            <td class="text-right tabular-nums"><?= num_id($sp['invoice_count']) ?></td>
            <td class="text-right tabular-nums"><?= rupiah($sp['omzet']) ?></td>
            <td class="text-right tabular-nums"><?= num_id($sp['buyer_count']) ?></td>
            <td><?= status_badge($sp['is_active'] ? 'Aktif' : 'Nonaktif', $sp['is_active'] ? 'success' : 'neutral') ?></td>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('sales-persons', ['edit' => (int) $sp['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low" title="Ubah" aria-label="Ubah <?= e($sp['name']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
              </a>
              <?php if (\App\Core\Auth::can('salespersons.manage')): ?>
                <form method="post" action="<?= url('sales-persons.delete') ?>" class="inline-flex" onsubmit="return confirm('Hapus sales <?= e(addslashes($sp['name'])) ?>?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $sp['id'] ?>">
                  <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-error hover:bg-light-error-container" title="Hapus" aria-label="Hapus <?= e($sp['name']) ?>">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
                  </button>
                </form>
              <?php endif; ?>
              <a href="<?= url('reports', ['tab' => 'commissions', 'sales_person_id' => (int) $sp['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-secondary hover:bg-light-secondary-container" title="Rekap komisi" aria-label="Rekap komisi <?= e($sp['name']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">bar_chart</span>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pagination['pages'] > 1): ?>
    <?= partial('partials/pagination', ['pagination' => $pagination, 'route' => 'sales-persons', 'query' => $filterQuery]) ?>
  <?php endif; ?>
</section>
