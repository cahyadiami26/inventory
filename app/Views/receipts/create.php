<?php
/**
 * Form penerimaan barang untuk sebuah PO (bisa penuh atau parsial).
 *
 * @var array $openPurchases  daftar PO yang masih pending/partial
 * @var array|null $purchase  PO terpilih (bila ?purchase_id= diisi)
 * @var array $items          item PO terpilih (qty_remaining = sisa belum diterima)
 * @var array $old
 * @var array $errors
 * @var bool $alreadyReceived
 */
$oldQty = is_array($old['qty_received'] ?? null) ? $old['qty_received'] : [];
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <nav class="flex items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant" aria-label="Breadcrumb">
      <a href="<?= url('receipts') ?>" class="hover:text-light-primary">Penerimaan Barang</a>
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
      <span class="text-light-on-surface">Proses Penerimaan</span>
    </nav>
    <h1 class="font-headline text-headline-lg text-light-on-surface">Proses Penerimaan Barang</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Isi qty yang benar-benar tiba. Boleh sebagian dulu (parsial) — sisa otomatis bisa diterima lewat Penerimaan Barang berikutnya.</p>
  </div>
</div>

<?php if (empty($purchase)): ?>
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <h2 class="font-title text-title-lg text-light-on-surface">Pilih Purchase Order</h2>
  <?php if ($openPurchases === []): ?>
    <p class="font-body text-body-md text-light-on-surface-variant">Tidak ada PO yang menunggu penerimaan. <a href="<?= url('purchases') ?>" class="text-light-primary hover:underline">Buat PO baru</a> terlebih dahulu.</p>
  <?php else: ?>
    <ul class="flex flex-col divide-y divide-light-outline-variant border border-light-outline-variant rounded-md">
      <?php foreach ($openPurchases as $op): ?>
        <li class="p-gutter-md flex flex-wrap items-center justify-between gap-gutter-sm">
          <div class="flex flex-col">
            <span class="font-mono text-mono-md text-light-on-surface"><?= e($op['purchase_no']) ?></span>
            <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($op['supplier_name']) ?> · <?= date_id($op['purchase_date']) ?></span>
          </div>
          <div class="flex items-center gap-gutter-sm">
            <?= $op['receipt_status'] === 'partial' ? status_badge('Parsial', 'warning') : status_badge('Menunggu Penerimaan', 'neutral') ?>
            <a href="<?= url('receipts.create', ['purchase_id' => (int) $op['id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">inventory</span>
              <span class="font-label text-label-md">Terima Barang</span>
            </a>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php else: ?>
<?php if (!empty($alreadyReceived)): ?>
  <section class="bg-light-secondary-container border border-light-outline-variant rounded-lg p-gutter-lg flex flex-wrap items-center justify-between gap-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <h2 class="font-title text-title-lg text-light-on-secondary-container">PO <?= e($purchase['purchase_no']) ?> sudah diterima lengkap</h2>
      <p class="font-body text-body-md text-light-on-secondary-container">Semua item pada PO ini sudah diterima lewat Penerimaan Barang. Tidak ada sisa yang perlu diterima.</p>
    </div>
    <div class="flex flex-wrap items-center gap-gutter-sm">
      <a href="<?= url('purchases.show', ['id' => (int) $purchase['id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="font-label text-label-lg">Lihat Detail PO</span>
      </a>
      <a href="<?= url('receipts') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
        <span class="font-label text-label-md">Daftar Penerimaan</span>
      </a>
    </div>
  </section>
<?php else: ?>
<?php
  $receiptBg = static fn (?string $status): string => match ($status) {
      'received' => status_badge('Diterima Lengkap', 'success'),
      'partial'  => status_badge('Parsial', 'warning'),
      default    => status_badge('Menunggu Penerimaan', 'neutral'),
  };
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-lg">
  <section class="lg:col-span-2 bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
    <div class="flex flex-wrap items-start justify-between gap-gutter-sm">
      <div class="flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Purchase Order</span>
        <a href="<?= url('purchases.show', ['id' => (int) $purchase['id']]) ?>" class="font-mono text-mono-md text-light-primary hover:underline"><?= e($purchase['purchase_no']) ?></a>
        <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($purchase['supplier_name']) ?> · PO <?= date_id($purchase['purchase_date']) ?></span>
      </div>
      <div class="flex items-center gap-gutter-sm">
        <?= $receiptBg($purchase['receipt_status']) ?>
        <a href="<?= url('receipts.create') ?>" class="font-label text-label-md text-light-primary hover:underline">Ganti PO</a>
      </div>
    </div>

    <form method="post" action="<?= url('receipts.store') ?>" class="flex flex-col gap-gutter-md">
      <?= csrf_field() ?>
      <input type="hidden" name="purchase_id" value="<?= (int) $purchase['id'] ?>">

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
        <div>
          <label class="label-base" for="receipt_date">Tanggal Terima <span class="text-light-error">*</span></label>
          <input class="input-base" type="date" id="receipt_date" name="receipt_date" value="<?= e($old['receipt_date'] ?? today()) ?>" required>
          <?= form_error($errors, 'receipt_date') ?>
        </div>
        <div>
          <label class="label-base" for="notes">Catatan</label>
          <input class="input-base" type="text" id="notes" name="notes" maxlength="255" value="<?= e($old['notes'] ?? '') ?>" placeholder="Misal: kirim 2 tahap, sisa menyusul">
        </div>
      </div>

      <?= form_error($errors, 'qty') ?>
      <?= form_error($errors, 'amount') ?>
      <?= form_error($errors, 'items') ?>

      <div class="overflow-x-auto border border-light-outline-variant rounded-md">
        <table class="data-table">
          <thead>
            <tr>
              <th>Barang</th>
              <th class="text-right">Qty Pesan</th>
              <th class="text-right">Sudah Diterima</th>
              <th class="text-right">Sisa</th>
              <th style="width: 150px;">Qty Diterima Sekarang</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <?php
                $itemId = (int) $it['id'];
                $remaining = max(0, (int) $it['qty_ordered'] - (int) $it['qty_received']);
                $oldVal = array_key_exists($itemId, $oldQty) ? (int) $oldQty[$itemId] : 0;
              ?>
              <tr class="<?= $remaining === 0 ? 'opacity-60' : '' ?>">
                <td>
                  <div class="flex flex-col">
                    <span class="font-body text-body-md text-light-on-surface"><?= e($it['product_name']) ?></span>
                    <span class="font-mono text-mono-sm text-light-on-surface-variant"><?= e($it['sku']) ?> · <?= e($it['unit_symbol'] ?? '') ?></span>
                  </div>
                </td>
                <td class="text-right tabular-nums"><?= num_id($it['qty_ordered']) ?></td>
                <td class="text-right tabular-nums"><?= num_id($it['qty_received']) ?></td>
                <td class="text-right tabular-nums <?= $remaining > 0 ? 'text-warning font-label' : 'text-light-secondary' ?>"><?= num_id($remaining) ?></td>
                <td>
                  <input class="input-base qty-input" type="number" name="qty_received[<?= $itemId ?>]" min="0" max="<?= $remaining ?>" step="1"
                         value="<?= $oldVal ?>" <?= $remaining === 0 ? 'disabled' : '' ?> aria-label="Qty diterima <?= e($it['product_name']) ?>">
                  <?php if ($remaining === 0): ?><span class="font-body text-body-sm text-light-secondary">Sudah lengkap</span><?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
        <div class="flex flex-wrap items-center gap-gutter-sm">
          <button type="button" id="fill-all" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">done_all</span>
            <span class="font-label text-label-md">Isi semua sesuai sisa (terima penuh)</span>
          </button>
          <button type="button" id="clear-all" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded bg-light-surface-container-low text-light-on-surface-variant border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
            <span class="font-label text-label-md">Kosongkan</span>
          </button>
        </div>
        <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">inventory</span>
          <span class="font-label text-label-lg">Simpan Penerimaan</span>
        </button>
      </div>
    </form>
  </section>

  <aside class="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm h-fit">
    <h2 class="font-title text-title-md text-light-on-surface">Tentang Penerimaan</h2>
    <ul class="flex flex-col gap-gutter-sm font-body text-body-sm text-light-on-surface-variant list-disc pl-4">
      <li>Qty diterima tidak boleh melebihi <strong>sisa</strong> pesanan.</li>
      <li>Qty boleh lebih kecil dari sisa → PO berstatus <strong>Parsial</strong>, sisa bisa diterima nanti.</li>
      <li>Jika semua item diterima penuh → PO berstatus <strong>Diterima Lengkap</strong>.</li>
      <li>Setiap qty yang diterima menulis mutasi stok <strong>IN</strong> dan memperbarui harga beli terakhir barang.</li>
      <li>Baris yang qty-nya 0 tidak menambah stok.</li>
    </ul>
    <div class="pt-gutter-sm border-t border-light-outline-variant font-body text-body-sm text-light-on-surface-variant">
      Nomor Penerimaan Barang dibuat otomatis dengan format <span class="font-mono text-mono-sm">PB-YYYYMM-XXX</span>.
    </div>
  </aside>
</div>

<script>
(function () {
  var fillAll = document.getElementById('fill-all');
  var clearAll = document.getElementById('clear-all');
  if (fillAll) {
    fillAll.addEventListener('click', function () {
      document.querySelectorAll('.qty-input').forEach(function (inp) {
        if (!inp.disabled) { inp.value = inp.max; }
      });
    });
  }
  if (clearAll) {
    clearAll.addEventListener('click', function () {
      document.querySelectorAll('.qty-input').forEach(function (inp) {
        if (!inp.disabled) { inp.value = 0; }
      });
    });
  }
})();
</script>
<?php endif; ?>
<?php endif; ?>
