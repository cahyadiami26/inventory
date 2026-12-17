<?php
/**
 * Master Data — Pengguna.
 *
 * @var array $users
 * @var array $roles
 * @var array $old
 * @var array $errors
 */
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing = null;
foreach ($users as $u) {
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
$roleVal = static function ($default = 'sales') use ($old, $editing): string {
    if (array_key_exists('role', $old)) {
        return (string) $old['role'];
    }
    return (string) ($editing['role'] ?? $default);
};
$activeVal = static function () use ($old, $editing): string {
    if (array_key_exists('is_active', $old)) {
        return (string) $old['is_active'];
    }
    return (string) ($editing['is_active'] ?? 1);
};
$me = \App\Core\Auth::id();
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Pengguna</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Kelola akun staf &amp; hak akses role. Nonaktifkan akun untuk memutus akses tanpa menghapus riwayat transaksi.</p>
  </div>
</div>

<?= partial('partials/tabs-master', ['active' => 'users']) ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
    <h2 class="font-title text-title-lg text-light-on-surface"><?= $editing ? 'Ubah Pengguna' : 'Tambah Pengguna' ?></h2>
    <?php if ($editing): ?>
      <a href="<?= url('users') ?>" class="inline-flex items-center gap-gutter-xs font-label text-label-md text-light-primary">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span> Batal ubah
      </a>
    <?php endif; ?>
  </div>
  <form method="post" action="<?= url($editing ? 'users.update' : 'users.store') ?>" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-gutter-md">
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
    <div>
      <label class="label-base" for="name">Nama Lengkap <span class="text-light-error">*</span></label>
      <input class="input-base" id="name" name="name" value="<?= $val('name') ?>" maxlength="100" required>
      <?= form_error($errors, 'name') ?>
    </div>
    <div>
      <label class="label-base" for="username">Username <span class="text-light-error">*</span></label>
      <input class="input-base font-mono" id="username" name="username" value="<?= $val('username') ?>" maxlength="50" required autocomplete="off">
      <?= form_error($errors, 'username') ?>
    </div>
    <div>
      <label class="label-base" for="email">Email</label>
      <input class="input-base" type="email" id="email" name="email" value="<?= $val('email') ?>" maxlength="100">
      <?= form_error($errors, 'email') ?>
    </div>
    <div>
      <label class="label-base" for="role">Role <span class="text-light-error">*</span></label>
      <select class="select-base" id="role" name="role">
        <?php foreach ($roles as $key => $label): ?>
          <option value="<?= e($key) ?>"<?= selected($key, $roleVal()) ?>><?= e($label) ?> (<?= e($key) ?>)</option>
        <?php endforeach; ?>
      </select>
      <?= form_error($errors, 'role') ?>
    </div>
    <?php if (!$editing): ?>
      <div>
        <label class="label-base" for="password">Password <span class="text-light-error">*</span></label>
        <input class="input-base" type="password" id="password" name="password" minlength="6" required autocomplete="new-password" placeholder="Minimal 6 karakter">
        <?= form_error($errors, 'password') ?>
      </div>
    <?php endif; ?>
    <div>
      <label class="label-base" for="is_active">Status</label>
      <select class="select-base" id="is_active" name="is_active">
        <option value="1"<?= selected(1, $activeVal()) ?>>Aktif</option>
        <option value="0"<?= selected(0, $activeVal()) ?>>Nonaktif</option>
      </select>
      <?= form_error($errors, 'is_active') ?>
    </div>
    <div class="md:col-span-2 xl:col-span-3 flex justify-end gap-gutter-sm">
      <?php if ($editing): ?>
        <a href="<?= url('users') ?>" class="inline-flex items-center justify-center px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
          <span class="font-label text-label-lg">Batal</span>
        </a>
      <?php endif; ?>
      <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true"><?= $editing ? 'save' : 'add' ?></span>
        <span class="font-label text-label-lg"><?= $editing ? 'Simpan Perubahan' : 'Tambah Pengguna' ?></span>
      </button>
    </div>
  </form>

  <?php if ($editing): ?>
    <div class="border-t border-light-outline-variant pt-gutter-md grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <h3 class="font-title text-title-md text-light-on-surface">Reset Password</h3>
        <p class="font-body text-body-sm text-light-on-surface-variant">Tetapkan password baru untuk <strong><?= e($editing['name']) ?></strong> (username: <?= e($editing['username']) ?>).</p>
      </div>
      <form method="post" action="<?= url('users.reset-password') ?>" class="flex items-end gap-gutter-sm">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <div class="flex-1">
          <label class="label-base" for="new_password">Password Baru <span class="text-light-error">*</span></label>
          <input class="input-base" type="password" id="new_password" name="new_password" minlength="6" required autocomplete="new-password" placeholder="Minimal 6 karakter">
        </div>
        <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change" onclick="return confirm('Reset password pengguna ini?');">
          <span class="material-symbols-outlined text-[18px] text-warning" aria-hidden="true">lock_reset</span>
          <span class="font-label text-label-md">Reset</span>
        </button>
      </form>
    </div>
  <?php endif; ?>
</section>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg border-b border-light-outline-variant">
    <h2 class="font-title text-title-lg text-light-on-surface">Daftar Pengguna</h2>
    <p class="font-body text-body-sm text-light-on-surface-variant"><?= count($users) ?> pengguna</p>
  </div>
  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama</th>
          <th>Username</th>
          <th>Email</th>
          <th>Role</th>
          <th>Status</th>
          <th>Login Terakhir</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr class="<?= (int) $u['id'] === $highlight ? 'bg-light-secondary-container/40' : '' ?><?= (int) $u['is_active'] === 0 ? ' opacity-60' : '' ?>">
            <td class="font-label text-label-md">
              <?= e($u['name']) ?>
              <?php if ((int) $u['id'] === $me): ?><span class="ml-1 font-label text-label-sm text-light-primary">(Anda)</span><?php endif; ?>
            </td>
            <td class="font-mono text-mono-md"><?= e($u['username']) ?></td>
            <td class="text-light-on-surface-variant"><?= e($u['email'] ?? '-') ?></td>
            <td>
              <?php
                $roleTone = match ($u['role']) {
                    'admin', 'owner' => 'primary',
                    'gudang' => 'warning',
                    default => 'neutral',
                };
                echo status_badge($u['role'], $roleTone) . ' <span class="font-body text-body-sm text-light-on-surface-variant">' . e($roles[$u['role']] ?? '') . '</span>';
              ?>
            </td>
            <td><?= (int) $u['is_active'] === 1 ? status_badge('Aktif', 'success') : status_badge('Nonaktif', 'danger') ?></td>
            <td class="text-light-on-surface-variant"><?= $u['last_login'] ? date_id($u['last_login'], true) : '-' ?></td>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('users', ['edit' => (int) $u['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Ubah" aria-label="Ubah <?= e($u['name']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
              </a>
              <?php if ((int) $u['id'] !== $me): ?>
                <form method="post" action="<?= url('users.delete') ?>" class="inline-flex" onsubmit="return confirm('Hapus pengguna <?= e(addslashes($u['name'])) ?>? Pengguna dengan riwayat transaksi tidak dapat dihapus.');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-error hover:bg-light-error-container transition-colors duration-state-change" title="Hapus" aria-label="Hapus <?= e($u['name']) ?>">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
                  </button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
