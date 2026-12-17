<?php
/**
 * Hutang & Piutang — daftar dokumen belum lunas + catat pembayaran.
 *
 * @var string $tab               'purchase' (hutang usaha) | 'sale' (piutang usaha)
 * @var array $rows
 * @var array $recent
 * @var string $search
 * @var string $statusFilter
 * @var array $totals
 * @var array $old
 * @var array $errors
 * @var bool $canManage
 * @var bool $canSeePayable
 * @var bool $canSeeReceivable
 */
$isPurchase = $tab === 'purchase';
$kindLabel = $isPurchase ? 'Hutang Usaha' : 'Piutang Usaha';
$partyLabel = $isPurchase ? 'Supplier' : 'Buyer';
$filterQuery = array_filter(['tab' => $tab, 'q' => $search, 'status' => $statusFilter], static fn ($v) => $v !== null && $v !== '');
$totalOutstanding = 0.0;
foreach ($rows as $r) {
    $totalOutstanding += max(0, (float) $r['total_amount'] - (float) $r['paid_amount']);
}
$today = today();
$badgeClass = static fn (string $status): string => $status === 'partial'
    ? 'bg-warning-container text-on-warning-container'
    : 'bg-light-error-container text-light-on-error-container';
$oldRefType = $old['reference_type'] ?? '';
$oldRefId = (int) ($old['reference_id'] ?? 0);
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Hutang &amp; Piutang</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Pantau tagihan yang belum lunas dan catat pembayaran (DP, cicilan, atau pelunasan). Pembayaran otomatis masuk ke arus kas.</p>
  </div>
</div>

<?php if (($errors['amount'] ?? '') !== '' || ($errors['reference_id'] ?? '') !== ''): ?>
  <div class="px-gutter-md py-gutter-sm rounded-md bg-light-error-container text-light-on-error-container font-body text-body-md" role="alert">
    <?= e($errors['amount'] ?? $errors['reference_id']) ?>
  </div>
<?php endif; ?>

<!-- Ringkasan -->
<div class="grid grid-cols-1 <?= $canSeePayable && $canSeeReceivable ? 'md:grid-cols-2' : '' ?> gap-gutter-lg">
  <?php if ($canSeePayable): ?>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Hutang Usaha (belum lunas)</span>
    <span class="font-display text-display-lg-mobile text-light-error tabular-nums"><?= rupiah($totals['payable'] ?? 0) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($totals['payable_count'] ?? 0) ?> dokumen pembelian belum lunas</span>
  </section>
  <?php endif; ?>
  <?php if ($canSeeReceivable): ?>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Piutang Usaha (belum lunas)</span>
    <span class="font-display text-display-lg-mobile text-light-secondary tabular-nums"><?= rupiah($totals['receivable'] ?? 0) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($totals['receivable_count'] ?? 0) ?> invoice penjualan belum lunas</span>
  </section>
  <?php endif; ?>
</div>

<?php if ($canSeePayable && $canSeeReceivable): ?>
<!-- Tab Hutang / Piutang -->
<div class="flex flex-wrap items-center gap-gutter-xs p-gutter-xs rounded-full bg-light-surface-container w-fit">
  <a href="<?= url('payments', ['tab' => 'purchase']) ?>"
     class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-xs rounded-full font-label text-label-md transition-colors duration-state-change <?= $isPurchase ? 'bg-light-surface-container-lowest text-light-primary shadow-sm' : 'text-light-on-surface-variant hover:text-light-on-surface' ?>">
    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">shopping_cart</span> Hutang Usaha
  </a>
  <a href="<?= url('payments', ['tab' => 'sale']) ?>"
     class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-xs rounded-full font-label text-label-md transition-colors duration-state-change <?= !$isPurchase ? 'bg-light-surface-container-lowest text-light-primary shadow-sm' : 'text-light-on-surface-variant hover:text-light-on-surface' ?>">
    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">receipt_long</span> Piutang Usaha
  </a>
</div>
<?php endif; ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg flex flex-col gap-gutter-md border-b border-light-outline-variant">
    <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
      <div>
        <h2 class="font-title text-title-lg text-light-on-surface">Daftar <?= e($kindLabel) ?> Belum Lunas</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id(count($rows)) ?> dokumen · total sisa <?= rupiah($totalOutstanding) ?></p>
      </div>
      <?php if ($isPurchase): ?>
        <a href="<?= url('purchases') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[16px]" aria-hidden="true">shopping_cart</span>
          <span class="font-label text-label-md">Purchase Order</span>
        </a>
      <?php endif; ?>
    </div>
    <form method="get" action="<?= base_url() ?>/index.php" class="flex flex-wrap items-end gap-gutter-sm">
      <input type="hidden" name="r" value="payments">
      <input type="hidden" name="tab" value="<?= e($tab) ?>">
      <div class="flex-1 min-w-[200px]">
        <label class="label-base" for="f-q">Cari</label>
        <input class="input-base" type="search" id="f-q" name="q" value="<?= e($search) ?>" placeholder="No. dokumen atau nama <?= $isPurchase ? 'supplier' : 'buyer' ?>...">
      </div>
      <div class="min-w-[160px]">
        <label class="label-base" for="f-status">Status</label>
        <select class="select-base" id="f-status" name="status">
          <option value="">Semua belum lunas</option>
          <option value="unpaid"<?= selected('unpaid', $statusFilter) ?>>Belum dibayar</option>
          <option value="partial"<?= selected('partial', $statusFilter) ?>>Sebagian / DP</option>
        </select>
      </div>
      <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">filter_list</span>
        <span class="font-label text-label-md">Terapkan</span>
      </button>
      <?php if ($search !== '' || $statusFilter !== ''): ?>
        <a href="<?= url('payments', ['tab' => $tab]) ?>" class="inline-flex items-center px-gutter-sm py-gutter-sm font-label text-label-md text-light-primary">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>No. Dokumen</th>
          <th>Tanggal</th>
          <th><?= e($partyLabel) ?></th>
          <th>Jatuh Tempo</th>
          <th class="text-right">Total</th>
          <th class="text-right">Dibayar</th>
          <th class="text-right">Sisa</th>
          <th>Status</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows === []): ?>
          <tr><td colspan="9" class="text-center text-light-on-surface-variant py-8">Tidak ada <?= strtolower($kindLabel) ?> yang belum lunas<?= $search !== '' || $statusFilter !== '' ? ' untuk filter ini' : '' ?>.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <?php
            $remaining = max(0, (float) $r['total_amount'] - (float) $r['paid_amount']);
            $isOverdue = $r['due_date'] !== null && $r['due_date'] !== '' && $r['due_date'] < $today && $remaining > 0;
            $detailUrl = $isPurchase
                ? url('purchases.show', ['id' => (int) $r['doc_id']])
                : url('sales.show', ['id' => (int) $r['doc_id']]);
          ?>
          <tr>
            <td class="font-mono text-mono-md whitespace-nowrap">
              <a href="<?= e($detailUrl) ?>" class="text-light-primary hover:underline"><?= e($r['doc_no']) ?></a>
            </td>
            <td class="whitespace-nowrap"><?= date_id($r['doc_date']) ?></td>
            <td><?= e($r['party_name']) ?></td>
            <td class="whitespace-nowrap">
              <?php if ($r['due_date']): ?>
                <span class="<?= $isOverdue ? 'text-light-error font-label' : '' ?>"><?= date_id($r['due_date']) ?></span>
                <?php if ($isOverdue): ?>
                  <span class="block font-label text-label-sm text-light-error">Jatuh tempo terlewati</span>
                <?php endif; ?>
              <?php else: ?>
                -
              <?php endif; ?>
            </td>
            <td class="text-right tabular-nums"><?= rupiah($r['total_amount']) ?></td>
            <td class="text-right tabular-nums text-light-secondary"><?= rupiah($r['paid_amount']) ?></td>
            <td class="text-right tabular-nums font-label text-light-error"><?= rupiah($remaining) ?></td>
            <td>
              <span class="inline-flex items-center px-2 py-0.5 rounded-full font-label text-label-sm <?= $badgeClass((string) $r['payment_status']) ?>">
                <?= $r['payment_status'] === 'partial' ? 'Sebagian / DP' : 'Belum dibayar' ?>
              </span>
            </td>
            <td class="text-right whitespace-nowrap">
              <?php if ($canManage): ?>
                <button type="button"
                        class="pay-btn inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change"
                        data-id="<?= (int) $r['doc_id'] ?>"
                        data-doc="<?= e($r['doc_no']) ?>"
                        data-party="<?= e($r['party_name']) ?>"
                        data-remaining="<?= (int) round($remaining) ?>"
                        data-remaining-text="<?= e(rupiah($remaining)) ?>">
                  <span class="material-symbols-outlined text-[16px]" aria-hidden="true">payments</span>
                  <span class="font-label text-label-md">Bayar</span>
                </button>
              <?php else: ?>
                <a href="<?= e($detailUrl) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant">
                  <span class="font-label text-label-md">Lihat</span>
                </a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg border-b border-light-outline-variant">
    <h2 class="font-title text-title-lg text-light-on-surface">Pembayaran Terbaru</h2>
    <p class="font-body text-body-sm text-light-on-surface-variant">8 pembayaran terakhir pada sisi <?= $isPurchase ? 'pembelian (kas keluar)' : 'penjualan (kas masuk)' ?></p>
  </div>
  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>No. Pembayaran</th>
          <th>Tanggal</th>
          <th>Dokumen</th>
          <th>Metode</th>
          <th>Tipe</th>
          <th class="text-right">Jumlah</th>
          <th>Dicatat Oleh</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($recent === []): ?>
          <tr><td colspan="7" class="text-center text-light-on-surface-variant py-8">Belum ada pembayaran tercatat.</td></tr>
        <?php endif; ?>
        <?php foreach ($recent as $pay): ?>
          <tr>
            <td class="font-mono text-mono-md whitespace-nowrap"><?= e($pay['payment_no']) ?></td>
            <td class="whitespace-nowrap"><?= date_id($pay['payment_date']) ?></td>
            <td class="font-mono text-mono-sm"><?= e($pay['doc_no']) ?></td>
            <td><?= e(\App\Services\PaymentService::methodLabel($pay['method'])) ?></td>
            <td><?= status_badge(\App\Services\PaymentService::typeLabel($pay['type']), $pay['type'] === 'full' ? 'success' : ($pay['type'] === 'dp' ? 'primary' : 'warning')) ?></td>
            <td class="text-right tabular-nums"><?= rupiah($pay['amount']) ?></td>
            <td><?= e($pay['creator_name'] ?? '-') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php if ($canManage): ?>
<!-- Modal catat pembayaran -->
<dialog id="pay-dialog" class="rounded-lg p-0 w-[min(480px,calc(100vw-32px))] bg-light-surface-container-lowest border border-light-outline-variant backdrop:bg-black/40">
  <form method="post" action="<?= url('payments.store') ?>" class="flex flex-col gap-gutter-md p-gutter-lg">
    <?= csrf_field() ?>
    <input type="hidden" name="reference_type" value="<?= e($tab) ?>">
    <input type="hidden" name="reference_id" id="pay-ref-id" value="">
    <div class="flex items-start justify-between gap-gutter-sm">
      <div class="flex flex-col gap-gutter-xs">
        <h2 class="font-title text-title-lg text-light-on-surface">Catat Pembayaran</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant"><span id="pay-doc" class="font-mono"></span> · <span id="pay-party"></span></p>
      </div>
      <button type="button" id="pay-close" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant hover:bg-light-surface-container-low transition-colors duration-state-change" aria-label="Tutup">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
      </button>
    </div>
    <div class="px-gutter-sm py-gutter-xs rounded bg-light-surface-container-low font-body text-body-sm text-light-on-surface">
      Sisa tagihan: <strong id="pay-remaining" class="tabular-nums"></strong>
    </div>
    <div>
      <label class="label-base" for="pay-amount">Jumlah Bayar (Rp) <span class="text-light-error">*</span></label>
      <input class="input-base" type="number" id="pay-amount" name="amount" min="1" step="1" value="<?= e($old['amount'] ?? '') ?>" required>
      <p class="mt-1 font-body text-body-sm text-light-on-surface-variant">Isi sesuai sisa untuk melunasi, atau lebih kecil untuk DP / cicilan.</p>
    </div>
    <div class="grid grid-cols-2 gap-gutter-sm">
      <div>
        <label class="label-base" for="pay-method">Metode</label>
        <select class="select-base" id="pay-method" name="method">
          <option value="cash"<?= selected('cash', $old['method'] ?? 'cash') ?>>Tunai</option>
          <option value="transfer"<?= selected('transfer', $old['method'] ?? '') ?>>Transfer</option>
          <option value="qris"<?= selected('qris', $old['method'] ?? '') ?>>QRIS</option>
        </select>
      </div>
      <div>
        <label class="label-base" for="pay-date">Tanggal Bayar</label>
        <input class="input-base" type="date" id="pay-date" name="payment_date" value="<?= e($old['payment_date'] ?? $today) ?>" required>
      </div>
    </div>
    <div>
      <label class="label-base" for="pay-notes">Catatan</label>
      <input class="input-base" type="text" id="pay-notes" name="notes" maxlength="255" value="<?= e($old['notes'] ?? '') ?>" placeholder="Opsional, misal no. referensi transfer">
    </div>
    <div class="flex justify-end gap-gutter-sm">
      <button type="button" id="pay-cancel" class="inline-flex items-center justify-center px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
        <span class="font-label text-label-lg">Batal</span>
      </button>
      <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">payments</span>
        <span class="font-label text-label-lg">Simpan Pembayaran</span>
      </button>
    </div>
  </form>
</dialog>

<script>
(function () {
  var dialog = document.getElementById('pay-dialog');
  if (!dialog) return;
  var refId = document.getElementById('pay-ref-id');
  var docEl = document.getElementById('pay-doc');
  var partyEl = document.getElementById('pay-party');
  var remainingEl = document.getElementById('pay-remaining');
  var amountEl = document.getElementById('pay-amount');

  function openDialog(btn) {
    refId.value = btn.getAttribute('data-id');
    docEl.textContent = btn.getAttribute('data-doc');
    partyEl.textContent = btn.getAttribute('data-party');
    remainingEl.textContent = btn.getAttribute('data-remaining-text');
    amountEl.max = btn.getAttribute('data-remaining');
    if (!amountEl.value) { amountEl.value = btn.getAttribute('data-remaining'); }
    if (typeof dialog.showModal === 'function') { dialog.showModal(); } else { dialog.setAttribute('open', 'open'); }
  }
  function closeDialog() {
    if (typeof dialog.close === 'function') { dialog.close(); } else { dialog.removeAttribute('open'); }
  }
  document.querySelectorAll('.pay-btn').forEach(function (btn) {
    btn.addEventListener('click', function () { openDialog(btn); });
  });
  document.getElementById('pay-close').addEventListener('click', closeDialog);
  document.getElementById('pay-cancel').addEventListener('click', closeDialog);
  dialog.addEventListener('click', function (e) { if (e.target === dialog) { closeDialog(); } });

  // Buka otomatis bila ada error validasi dari percobaan sebelumnya.
  var oldId = <?= (int) $oldRefId ?>;
  var oldType = <?= json_encode((string) $oldRefType) ?>;
  if (oldId > 0 && oldType === <?= json_encode($tab) ?>) {
    var btn = document.querySelector('.pay-btn[data-id="' + oldId + '"]');
    if (btn) { openDialog(btn); }
  }
})();
</script>
<?php endif; ?>
