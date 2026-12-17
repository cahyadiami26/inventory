<?php
/**
 * Master Data — Pengaturan Perusahaan.
 *
 * @var array $settings
 * @var array $old
 * @var array $errors
 */
$val = static function (string $key, mixed $default = '') use ($old, $settings): string {
    if (array_key_exists($key, $old)) {
        return e($old[$key]);
    }
    return e($settings[$key] ?? $default);
};
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Pengaturan</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Informasi perusahaan yang dipakai pada kop dokumen cetak (invoice, GRN, surat jalan).</p>
  </div>
</div>

<?= partial('partials/tabs-master', ['active' => 'settings']) ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md max-w-3xl">
  <h2 class="font-title text-title-lg text-light-on-surface">Identitas Perusahaan</h2>
  <form method="post" action="<?= url('settings.update') ?>" class="flex flex-col gap-gutter-md">
    <?= csrf_field() ?>
    <div>
      <label class="label-base" for="company_name">Nama Perusahaan <span class="text-light-error">*</span></label>
      <input class="input-base" id="company_name" name="company_name" value="<?= $val('company_name') ?>" maxlength="150" required>
      <?= form_error($errors, 'company_name') ?>
    </div>
    <div>
      <label class="label-base" for="company_address">Alamat</label>
      <textarea class="textarea-base" id="company_address" name="company_address" rows="3" maxlength="500"><?= $val('company_address') ?></textarea>
      <?= form_error($errors, 'company_address') ?>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
      <div>
        <label class="label-base" for="company_phone">Telepon</label>
        <input class="input-base" id="company_phone" name="company_phone" value="<?= $val('company_phone') ?>" maxlength="50">
        <?= form_error($errors, 'company_phone') ?>
      </div>
      <div>
        <label class="label-base" for="company_email">Email</label>
        <input class="input-base" type="email" id="company_email" name="company_email" value="<?= $val('company_email') ?>" maxlength="100">
        <?= form_error($errors, 'company_email') ?>
      </div>
    </div>
    <div class="flex justify-end">
      <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>
        <span class="font-label text-label-lg">Simpan Pengaturan</span>
      </button>
    </div>
  </form>
</section>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm max-w-3xl">
  <h2 class="font-title text-title-md text-light-on-surface">Pratinjau Kop Dokumen</h2>
  <div class="p-gutter-md rounded-md bg-light-surface-container-low border border-light-outline-variant">
    <p class="font-headline text-title-lg text-light-on-surface"><?= e($settings['company_name'] ?? '-') ?></p>
    <p class="font-body text-body-sm text-light-on-surface-variant"><?= e($settings['company_address'] ?? '') ?></p>
    <p class="font-body text-body-sm text-light-on-surface-variant">
      <?= e($settings['company_phone'] ?? '') ?><?= !empty($settings['company_email']) ? ' · ' . e($settings['company_email']) : '' ?>
    </p>
  </div>
  <p class="font-body text-body-sm text-light-on-surface-variant">Kop ini akan muncul di dokumen Invoice, Bukti Penerimaan Barang (GRN), dan Surat Jalan.</p>
</section>
