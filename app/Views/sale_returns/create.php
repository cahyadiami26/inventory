<?php
/**
 * Form buat retur dari pembeli.
 *
 * @var array $sale
 * @var array $items
 * @var array $reasons
 */
$old = $old ?? [];
$errors = $errors ?? [];
$reasonVal = (string) ($old['reason'] ?? 'damaged');
$dateVal = (string) ($old['return_date'] ?? today());
$notesVal = (string) ($old['notes'] ?? '');
$baseNet = (float) $sale['subtotal'] - (float) $sale['item_discount'];
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <nav class="flex items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant" aria-label="Breadcrumb">
      <a href="<?= url('returns') ?>" class="hover:text-light-primary">Retur</a>
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
      <span class="text-light-on-surface">Buat Retur</span>
    </nav>
    <h1 class="font-headline text-headline-lg text-light-on-surface">Buat Retur — <?= e($sale['invoice_no']) ?></h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Buyer <?= e($sale['buyer_name']) ?> · total invoice <?= rupiah($sale['total_amount']) ?> · sudah diretur <?= rupiah($sale['return_amount']) ?>.</p>
  </div>
  <a href="<?= url('sales.show', ['id' => (int) $sale['id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low">
    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
    <span class="font-label text-label-md">Kembali ke Invoice</span>
  </a>
</div>

<?php if (!empty($errors)): ?>
  <div class="bg-light-error-container text-light-on-error-container rounded-lg p-gutter-md font-body text-body-md">
    <?= e(reset($errors)) ?>
  </div>
<?php endif; ?>

<form method="post" action="<?= url('sale-returns.store') ?>" class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <?= csrf_field() ?>
  <input type="hidden" name="sale_id" value="<?= (int) $sale['id'] ?>">

  <div class="grid grid-cols-1 md:grid-cols-4 gap-gutter-md">
    <div>
      <label class="label-base" for="return_date">Tanggal Retur <span class="text-light-error">*</span></label>
      <input class="input-base" type="date" id="return_date" name="return_date" value="<?= e($dateVal) ?>" required>
      <?= form_error($errors, 'return_date') ?>
    </div>
    <div>
      <label class="label-base" for="reason">Alasan Retur <span class="text-light-error">*</span></label>
      <select class="select-base" id="reason" name="reason" required>
        <?php foreach ($reasons as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= selected($value, $reasonVal) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?= form_error($errors, 'reason') ?>
    </div>
    <div class="md:col-span-2">
      <label class="label-base" for="notes">Catatan</label>
      <input class="input-base" id="notes" name="notes" value="<?= e($notesVal) ?>" maxlength="1000" placeholder="Opsional, misal nomor nota retur manual dari buyer">
      <?= form_error($errors, 'notes') ?>
    </div>
  </div>

  <?= form_error($errors, 'items') ?>

  <div class="overflow-x-auto border border-light-outline-variant rounded-md">
    <table class="data-table" id="return-items">
      <thead>
        <tr>
          <th>Barang</th>
          <th class="text-right">Dikirim</th>
          <th class="text-right">Sudah Retur</th>
          <th class="text-right">Maks. Retur</th>
          <th style="width: 110px;" class="text-right">Qty Retur</th>
          <th style="width: 170px;">Kondisi</th>
          <th class="text-right">Harga Satuan</th>
          <th class="text-right">Nilai Retur</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <?php
            $max = max(0, (int) $it['qty_delivered'] - (int) $it['qty_returned']);
            $oldQty = (int) ($old['qty'][$it['id']] ?? 0);
          ?>
          <tr class="return-row"
              data-price="<?= (float) $it['unit_price'] ?>"
              data-qty-ordered="<?= (int) $it['qty'] ?>"
              data-discount="<?= (float) ($it['discount'] ?? 0) ?>"
              data-base-net="<?= (float) $baseNet ?>"
              data-global-discount="<?= (float) $sale['discount'] ?>">
            <td>
              <div class="flex flex-col">
                <span class="font-body text-body-md text-light-on-surface"><?= e($it['product_name']) ?></span>
                <span class="font-mono text-mono-sm text-light-on-surface-variant"><?= e($it['sku']) ?> · stok saat ini <?= num_id($it['current_stock']) ?> <?= e($it['unit_symbol'] ?? '') ?></span>
              </div>
            </td>
            <td class="text-right tabular-nums"><?= num_id($it['qty_delivered']) ?></td>
            <td class="text-right tabular-nums"><?= num_id($it['qty_returned']) ?></td>
            <td class="text-right tabular-nums font-label"><?= num_id($max) ?></td>
            <td>
              <input class="input-base return-qty" type="number" name="qty[]" min="0" max="<?= $max ?>" step="1" value="<?= $oldQty > 0 ? $oldQty : 0 ?>" aria-label="Qty retur <?= e($it['product_name']) ?>">
              <input type="hidden" name="sale_item_id[]" value="<?= (int) $it['id'] ?>">
            </td>
            <td>
              <select class="select-base" name="condition[]" aria-label="Kondisi <?= e($it['product_name']) ?>">
                <option value="good">Baik (masuk stok)</option>
                <option value="damaged">Rusak (tidak dijual)</option>
              </select>
            </td>
            <td class="text-right tabular-nums"><?= rupiah($it['unit_price']) ?></td>
            <td class="text-right tabular-nums return-value">Rp 0</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="flex flex-wrap items-center justify-between gap-gutter-md">
    <p class="font-body text-body-sm text-light-on-surface-variant max-w-2xl">
      Barang kondisi <strong>baik</strong> menambah stok saat diposting; kondisi <strong>rusak</strong> tetap mengurangi tagihan tetapi tidak menambah stok jual.
      Nilai retur memakai harga saat invoice dan diskon proporsional. Nota retur disimpan sebagai draft terlebih dahulu.
    </p>
    <div class="flex flex-col gap-gutter-xs min-w-[240px] p-gutter-md rounded-md bg-light-surface-container-low border border-light-outline-variant">
      <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Total Nilai Retur</span><span class="tabular-nums font-title text-title-lg text-light-on-surface" id="return-total">Rp 0</span></div>
    </div>
  </div>

  <div class="flex justify-end gap-gutter-sm">
    <a href="<?= url('sales.show', ['id' => (int) $sale['id']]) ?>" class="inline-flex items-center justify-center px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low">
      <span class="font-label text-label-lg">Batal</span>
    </a>
    <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>
      <span class="font-label text-label-lg">Simpan Draft Retur</span>
    </button>
  </div>
</form>

<script>
(function () {
  var fmt = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
  var rows = document.querySelectorAll('.return-row');
  var totalEl = document.getElementById('return-total');
  function recalc() {
    var total = 0;
    rows.forEach(function (row) {
      var qty = parseInt(row.querySelector('.return-qty').value || '0', 10) || 0;
      var price = parseFloat(row.getAttribute('data-price')) || 0;
      var ordered = parseInt(row.getAttribute('data-qty-ordered'), 10) || 0;
      var lineDiscount = parseFloat(row.getAttribute('data-discount')) || 0;
      var baseNet = parseFloat(row.getAttribute('data-base-net')) || 0;
      var globalDiscount = parseFloat(row.getAttribute('data-global-discount')) || 0;
      var discShare = ordered > 0 ? (qty * lineDiscount / ordered) : 0;
      var netLine = qty * price - discShare;
      var globalShare = baseNet > 0 ? globalDiscount * (netLine / baseNet) : 0;
      var value = Math.max(0, netLine - globalShare);
      row.querySelector('.return-value').textContent = qty > 0 ? fmt(value) : 'Rp 0';
      total += value;
    });
    totalEl.textContent = fmt(total);
  }
  rows.forEach(function (row) { row.querySelector('.return-qty').addEventListener('input', recalc); });
  recalc();
})();
</script>
