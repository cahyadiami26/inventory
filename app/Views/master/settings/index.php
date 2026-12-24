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

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md max-w-3xl" id="komisi">
  <div class="flex flex-col gap-gutter-xs">
    <h2 class="font-title text-title-lg text-light-on-surface">Komisi Sales</h2>
    <p class="font-body text-body-sm text-light-on-surface-variant">Pengaturan ini menentukan <strong>kapan</strong> dan <strong>rate mana</strong> yang dipakai untuk menghitung komisi. Setiap invoice menyimpan snapshot saat dibuat, sehingga perubahan hanya berlaku untuk invoice baru.</p>
  </div>
  <form method="post" action="<?= url('settings.update') ?>" class="flex flex-col gap-gutter-md">
    <?= csrf_field() ?>
    <input type="hidden" name="company_name" value="<?= $val('company_name') ?>">
    <input type="hidden" name="company_address" value="<?= $val('company_address') ?>">
    <input type="hidden" name="company_phone" value="<?= $val('company_phone') ?>">
    <input type="hidden" name="company_email" value="<?= $val('company_email') ?>">

    <label class="inline-flex items-center gap-gutter-sm font-body text-body-md text-light-on-surface">
      <input type="checkbox" name="commission_enabled" value="1" class="rounded border-light-outline"<?= ($settings['commission_enabled'] ?? '1') === '1' ? ' checked' : '' ?>>
      Aktifkan modul komisi sales
    </label>

    <div>
      <span class="label-base">Dasar perhitungan komisi</span>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-sm">
        <?php
        $modes = [
            'cash'        => ['Cash basis', 'Rate × nilai yang sudah dibayar buyer (DP langsung dihitung).'],
            'accrual'     => ['Saat invoice', 'Rate × nilai netto invoice, diakui saat invoice terbit.'],
            'on_paid'     => ['Saat lunas', 'Rate × nilai netto, baru muncul setelah invoice lunas.'],
            'per_invoice' => ['Persentase per invoice', 'Rate wajib diisi di setiap invoice, dihitung dari pembayaran.'],
            'per_invoice_fixed' => ['Nominal per invoice', 'Nominal Rp tetap per invoice (bukan persentase), diakui saat invoice terbit; bisa nominal global atau input manual di invoice.'],
        ];
        $currentMode = (string) ($settings['commission_mode'] ?? 'cash');
        foreach ($modes as $key => [$label, $desc]): ?>
          <label class="flex items-start gap-gutter-sm p-gutter-sm rounded-md border border-light-outline-variant bg-light-surface-container-lowest cursor-pointer">
            <input type="radio" name="commission_mode" value="<?= e($key) ?>" class="mt-1"<?= $currentMode === $key ? ' checked' : '' ?>>
            <span class="flex flex-col gap-0.5">
              <span class="font-label text-label-md text-light-on-surface"><?= e($label) ?></span>
              <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($desc) ?></span>
            </span>
          </label>
        <?php endforeach; ?>
      </div>
      <?= form_error($errors, 'commission_mode') ?>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-gutter-md">
      <div>
        <label class="label-base" for="commission_rate_default">Persentase Default (%)</label>
        <input class="input-base" type="number" min="0" max="100" step="0.01" id="commission_rate_default" name="commission_rate_default" value="<?= $val('commission_rate_default', '2.00') ?>">
        <?= form_error($errors, 'commission_rate_default') ?>
      </div>
      <div>
        <label class="label-base" for="commission_fixed_default">Nominal Default / Invoice (Rp)</label>
        <input class="input-base" type="number" min="0" step="1" id="commission_fixed_default" name="commission_fixed_default" value="<?= $val('commission_fixed_default', '0') ?>">
        <p class="font-body text-body-sm text-light-on-surface-variant mt-1">Dipakai pada mode <em>Nominal per invoice</em> bila invoice tidak mengisi nominal manual.</p>
        <?= form_error($errors, 'commission_fixed_default') ?>
      </div>
      <div>
        <label class="label-base" for="commission_round_to">Pembulatan Komisi (Rp)</label>
        <select class="select-base" id="commission_round_to" name="commission_round_to">
          <?php foreach (['0' => 'Tanpa pembulatan', '1' => 'Ke rupiah terdekat', '100' => 'Ke Rp 100', '500' => 'Ke Rp 500', '1000' => 'Ke Rp 1.000'] as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= selected($value, (string) ($settings['commission_round_to'] ?? '0')) ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <?= form_error($errors, 'commission_round_to') ?>
      </div>
      <div>
        <label class="label-base" for="commission_min_payout">Minimum Payout (Rp)</label>
        <input class="input-base" type="number" min="0" step="1" id="commission_min_payout" name="commission_min_payout" value="<?= $val('commission_min_payout', '0') ?>">
        <?= form_error($errors, 'commission_min_payout') ?>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
      <div>
        <span class="label-base">Dasar nilai</span>
        <div class="flex flex-col gap-gutter-xs">
          <label class="inline-flex items-center gap-gutter-sm font-body text-body-md text-light-on-surface">
            <input type="radio" name="commission_base" value="net"<?= ($settings['commission_base'] ?? 'net') === 'net' ? ' checked' : '' ?>>
            Netto (setelah diskon item, diskon invoice & retur)
          </label>
          <label class="inline-flex items-center gap-gutter-sm font-body text-body-md text-light-on-surface">
            <input type="radio" name="commission_base" value="gross"<?= ($settings['commission_base'] ?? 'net') === 'gross' ? ' checked' : '' ?>>
            Bruto (sebelum diskon)
          </label>
        </div>
        <?= form_error($errors, 'commission_base') ?>
      </div>
      <label class="flex items-start gap-gutter-sm font-body text-body-md text-light-on-surface">
        <input type="checkbox" name="commission_allow_invoice_override" value="1" class="mt-1"<?= ($settings['commission_allow_invoice_override'] ?? '1') === '1' ? ' checked' : '' ?>>
        <span class="flex flex-col gap-0.5">
          <span>Izinkan rate khusus per invoice</span>
          <span class="font-body text-body-sm text-light-on-surface-variant">Otomatis wajib bila mode “Persentase per invoice” dipilih.</span>
        </span>
      </label>
    </div>

    <p class="font-body text-body-sm text-light-on-surface-variant bg-light-surface-container-low border border-light-outline-variant rounded-md p-gutter-sm">
      Perubahan berlaku untuk invoice baru; invoice lama memakai nilai yang tersimpan saat dibuat. Untuk mode <em>Persentase per invoice</em>, kolom Komisi (%) di form invoice wajib diisi; untuk mode <em>Nominal per invoice</em>, isi nominal global di atas atau nominal manual di form invoice (kosong = pakai nominal global).
    </p>

    <div class="flex justify-end">
      <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>
        <span class="font-label text-label-lg">Simpan Pengaturan Komisi</span>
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
