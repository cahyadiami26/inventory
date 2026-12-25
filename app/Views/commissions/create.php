<?php
/**
 * Form catat pembayaran komisi untuk invoice milik satu sales person.
 *
 * @var array $salesPersons
 * @var int $salesPersonId
 * @var int $saleId
 * @var array|null $selectedPerson
 * @var array $rows
 * @var array $old
 * @var array $errors
 * @var array $settings
 */
use App\Models\CommissionPayout;

$oldAmounts = is_array($old['amount'] ?? null) ? $old['amount'] : [];
$amountValue = static function (array $row) use ($oldAmounts): string {
    $id = (int) $row['id'];
    if (array_key_exists($id, $oldAmounts)) {
        return (string) (0 + (float) $oldAmounts[$id]);
    }
    return (string) (0 + (float) $row['commission_remaining']);
};
$dateValue = (string) ($old['payout_date'] ?? today());
$notesValue = (string) ($old['notes'] ?? '');
$totalRemaining = 0.0;
foreach ($rows as $row) {
    $totalRemaining += (float) $row['commission_remaining'];
}
$errorMessage = $errors['amount'] ?? ($errors['sales_person_id'] ?? ($errors['payout_date'] ?? ''));
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <nav class="flex items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant" aria-label="Breadcrumb">
      <a href="<?= url('commissions') ?>" class="hover:text-light-primary">Komisi Sales</a>
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
      <span class="text-light-on-surface">Catat Pembayaran</span>
    </nav>
    <h1 class="font-headline text-headline-lg text-light-on-surface">Catat Pembayaran Komisi</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">
      Pilih sales person, lalu isi nominal komisi yang dibayarkan per invoice. Nominal awal mengikuti sisa komisi;
      ubah bila pembayaran hanya sebagian.
    </p>
  </div>
  <a href="<?= url('commissions') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
    <span class="font-label text-label-md">Kembali</span>
  </a>
</div>

<?php if ($errorMessage !== ''): ?>
  <div class="px-gutter-md py-gutter-sm rounded-md bg-light-error-container text-light-on-error-container font-body text-body-md" role="alert">
    <?= e($errorMessage) ?>
  </div>
<?php endif; ?>

<!-- Pilih sales person -->
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg">
  <form method="get" action="<?= url('commissions.create') ?>" class="flex flex-wrap items-end gap-gutter-md">
    <div class="flex-1 min-w-[200px]">
      <label class="label-base" for="sales_person_id">Sales Person</label>
      <select class="select-base" id="sales_person_id" name="sales_person_id" onchange="this.form.submit()">
        <option value="">— Pilih sales person —</option>
        <?php foreach ($salesPersons as $person): ?>
          <option value="<?= (int) $person['id'] ?>"<?= selected($person['id'], $salesPersonId) ?>>
            <?= e($person['code']) ?> — <?= e($person['name']) ?><?= (int) $person['is_active'] === 1 ? '' : ' (nonaktif)' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-secondary text-light-on-secondary font-label text-label-md hover:opacity-90 transition-opacity">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
      Tampilkan Invoice
    </button>
  </form>
</section>

<?php if ($selectedPerson === null): ?>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl text-center">
    <span class="material-symbols-outlined text-[40px] text-light-on-surface-variant" aria-hidden="true">badge</span>
    <p class="font-body text-body-md text-light-on-surface-variant mt-gutter-sm">Pilih sales person terlebih dahulu untuk melihat invoice dan sisa komisinya.</p>
  </section>
<?php else: ?>
  <?php
  $personRate = (float) ($selectedPerson['default_rate'] ?? 0);
  ?>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-wrap items-center justify-between gap-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Sales Person</span>
      <span class="font-title text-title-lg text-light-on-surface"><?= e($selectedPerson['name']) ?> <span class="font-mono text-mono-sm text-light-on-surface-variant">(<?= e($selectedPerson['code']) ?>)</span></span>
      <span class="font-body text-body-sm text-light-on-surface-variant">
        <?= e($selectedPerson['phone'] ?: 'Tanpa telepon') ?> · rate default <?= num_id($personRate, 2) ?>%
      </span>
    </div>
    <div class="text-right">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Sisa Komisi</span>
      <span class="block font-title text-title-lg text-warning tabular-nums"><?= rupiah($totalRemaining) ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant"><?= num_id(count($rows)) ?> invoice perlu dibayar</span>
    </div>
  </section>

  <?php if (($saleId ?? 0) > 0): ?>
    <div class="flex flex-wrap items-center justify-between gap-gutter-sm px-gutter-md py-gutter-sm rounded-md bg-light-primary-container text-light-on-primary-container font-body text-body-md">
      <span>Form difokuskan pada invoice yang dipilih.</span>
      <a href="<?= url('commissions.create', ['sales_person_id' => $salesPersonId]) ?>" class="font-label text-label-md underline">Tampilkan semua invoice sales ini</a>
    </div>
  <?php endif; ?>

  <?php if ($rows === []): ?>
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl text-center">
      <span class="material-symbols-outlined text-[40px] text-light-secondary" aria-hidden="true">task_alt</span>
      <h2 class="font-title text-title-lg text-light-on-surface mt-gutter-sm">Semua komisi sudah dibayar</h2>
      <p class="font-body text-body-md text-light-on-surface-variant mt-gutter-xs">Tidak ada invoice dengan sisa komisi untuk sales person ini.</p>
      <a href="<?= url('commissions') ?>" class="inline-flex items-center gap-gutter-xs mt-gutter-md px-gutter-md py-gutter-sm rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant font-label text-label-md">Lihat status komisi</a>
    </section>
  <?php else: ?>
    <form method="post" action="<?= url('commissions.store') ?>" class="flex flex-col gap-gutter-lg">
      <?= csrf_field() ?>
      <input type="hidden" name="sales_person_id" value="<?= (int) $salesPersonId ?>">

      <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg grid grid-cols-1 md:grid-cols-3 gap-gutter-md">
        <div>
          <label class="label-base" for="payout_date">Tanggal Pembayaran</label>
          <input class="input-base" type="date" id="payout_date" name="payout_date" value="<?= e($dateValue) ?>" required>
        </div>
        <div class="md:col-span-2">
          <label class="label-base" for="notes">Catatan</label>
          <input class="input-base" type="text" id="notes" name="notes" maxlength="500" value="<?= e($notesValue) ?>" placeholder="Opsional, misal nomor transfer / periode komisi">
        </div>
      </section>

      <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
        <div class="p-gutter-lg border-b border-light-outline-variant flex flex-wrap items-center justify-between gap-gutter-sm">
          <div>
            <h2 class="font-title text-title-lg text-light-on-surface">Rincian Invoice</h2>
            <p class="font-body text-body-sm text-light-on-surface-variant">Kosongkan atau isi 0 untuk invoice yang belum dibayar sekarang.</p>
          </div>
          <button type="button" id="fill-all" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant font-label text-label-md">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">done_all</span> Isi semua sisa
          </button>
        </div>
        <div class="overflow-x-auto">
          <table class="data-table">
            <thead>
              <tr>
                <th>Invoice</th>
                <th>Buyer</th>
                <th class="text-right">Netto Invoice</th>
                <th>Mode Komisi</th>
                <th class="text-right">Komisi</th>
                <th class="text-right">Sudah Dibayar</th>
                <th class="text-right">Sisa</th>
                <th class="text-right" style="min-width: 150px;">Dibayar Sekarang</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
                <tr>
                  <td>
                    <a href="<?= url('sales.show', ['id' => (int) $row['id']]) ?>" class="font-mono text-mono-sm text-light-primary hover:underline"><?= e($row['invoice_no']) ?></a>
                    <span class="block font-body text-body-sm text-light-on-surface-variant"><?= date_id($row['sale_date']) ?></span>
                  </td>
                  <td><?= e($row['buyer_name']) ?></td>
                  <td class="text-right tabular-nums"><?= rupiah($row['net_amount']) ?></td>
                  <td class="text-light-on-surface-variant">
                    <?= e(\App\Services\CommissionService::modeLabel($row['commission_mode'] ?? null)) ?>
                    <?php if (($row['commission_mode'] ?? '') !== \App\Services\CommissionService::MODE_FIXED): ?>
                      <span class="block font-body text-body-sm"><?= num_id($row['commission_rate'] ?? 0, 2) ?>%</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-right tabular-nums"><?= rupiah($row['commission_earned']) ?></td>
                  <td class="text-right tabular-nums"><?= rupiah($row['commission_paid']) ?></td>
                  <td class="text-right tabular-nums font-label text-warning"><?= rupiah($row['commission_remaining']) ?></td>
                  <td class="text-right">
                    <input class="input-base text-right tabular-nums amount-input"
                           type="number" min="0" step="0.01"
                           name="amount[<?= (int) $row['id'] ?>]"
                           value="<?= e($amountValue($row)) ?>"
                           data-remaining="<?= e((string) (0 + (float) $row['commission_remaining'])) ?>"
                           aria-label="Komisi dibayar untuk <?= e($row['invoice_no']) ?>">
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="p-gutter-lg border-t border-light-outline-variant flex flex-wrap items-center justify-between gap-gutter-md">
          <div class="font-body text-body-sm text-light-on-surface-variant">
            Hanya invoice dengan nominal &gt; 0 yang akan dicatat. Pembayaran otomatis masuk ke kas keluar kategori <strong>Komisi Sales</strong>.
          </div>
          <div class="flex items-center gap-gutter-lg">
            <div class="text-right">
              <span class="block font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Dibayar</span>
              <span class="font-title text-title-lg text-light-secondary tabular-nums" id="payout-total">Rp 0</span>
              <span class="block font-body text-body-sm text-light-on-surface-variant"><span id="payout-count">0</span> invoice dipilih</span>
            </div>
            <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary font-label text-label-lg hover:bg-light-primary-container transition-colors duration-state-change">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>
              Simpan Pembayaran
            </button>
          </div>
        </div>
      </section>
    </form>
  <?php endif; ?>
<?php endif; ?>

<script>
(function () {
  var inputs = Array.prototype.slice.call(document.querySelectorAll('.amount-input'));
  var totalEl = document.getElementById('payout-total');
  var countEl = document.getElementById('payout-count');
  var fillBtn = document.getElementById('fill-all');

  function formatRupiah(n) {
    n = Math.round(Number(n) || 0);
    return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function recalc() {
    var total = 0;
    var count = 0;
    inputs.forEach(function (input) {
      var value = Math.max(0, Number(input.value) || 0);
      total += value;
      if (value > 0) { count++; }
    });
    if (totalEl) { totalEl.textContent = formatRupiah(total); }
    if (countEl) { countEl.textContent = String(count); }
  }

  inputs.forEach(function (input) {
    input.addEventListener('input', recalc);
  });
  if (fillBtn) {
    fillBtn.addEventListener('click', function () {
      inputs.forEach(function (input) {
        input.value = input.getAttribute('data-remaining') || '0';
      });
      recalc();
    });
  }
  recalc();
})();
</script>
