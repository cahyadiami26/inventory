<?php
/**
 * Purchase Order — daftar & form buat/ubah PO.
 *
 * @var array $purchases
 * @var array $pagination
 * @var array $suppliers
 * @var array $products
 * @var array $old
 * @var array $errors
 * @var array|null $editing
 * @var string $search
 * @var int $supplierId
 * @var string $receiptStatus
 * @var string $paymentStatus
 * @var bool $canManage
 * @var bool $showCost
 */
$highlight = isset($_GET['highlight']) ? (int) $_GET['highlight'] : 0;
$editing = $editing ?? null;

$oldItems = $old['items'] ?? null;
$formItems = [];
if (is_array($oldItems) && $oldItems !== []) {
    foreach ($oldItems as $it) {
        $formItems[] = [
            'product_id'  => (int) ($it['product_id'] ?? 0),
            'qty_ordered' => (int) ($it['qty_ordered'] ?? 1),
            'unit_price'  => (float) ($it['unit_price'] ?? 0),
        ];
    }
}
if ($formItems === []) {
    $formItems = [['product_id' => 0, 'qty_ordered' => 1, 'unit_price' => 0]];
}

$val = static function (string $key, mixed $default = '') use ($old, $editing): string {
    if (array_key_exists($key, $old)) {
        return e($old[$key]);
    }
    if ($editing !== null) {
        return e($editing[$key] ?? $default);
    }
    return e($default);
};
$supplierVal = static function () use ($old, $editing): string {
    if (array_key_exists('supplier_id', $old)) {
        return (string) $old['supplier_id'];
    }
    return (string) ($editing['supplier_id'] ?? '');
};
$receiptBadge = static function (?string $status): string {
    return match ($status) {
        'received' => status_badge('Diterima Lengkap', 'success'),
        'partial'  => status_badge('Parsial', 'warning'),
        default    => status_badge('Menunggu Penerimaan', 'neutral'),
    };
};
$filterQuery = array_filter([
    'q' => $search,
    'supplier_id' => $supplierId > 0 ? $supplierId : null,
    'receipt_status' => $receiptStatus,
    'payment_status' => $paymentStatus,
], static fn ($v) => $v !== null && $v !== '');
$tabQuery = $filterQuery;
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Purchase Order</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Catat pesanan ke supplier. <strong>Stok belum bertambah</strong> sampai barang diterima lewat Penerimaan Barang.</p>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm">
    <a href="<?= url('receipts') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px] text-light-secondary" aria-hidden="true">inventory</span>
      <span class="font-label text-label-md">Daftar Penerimaan</span>
    </a>
    <a href="<?= url('payments', ['tab' => 'purchase']) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px] text-warning" aria-hidden="true">account_balance_wallet</span>
      <span class="font-label text-label-md">Hutang Usaha</span>
    </a>
  </div>
</div>

<?php if ($canManage): ?>
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
    <div class="flex flex-col gap-gutter-xs">
      <h2 class="font-title text-title-lg text-light-on-surface"><?= $editing ? 'Ubah Purchase Order' : 'Buat Purchase Order Baru' ?></h2>
      <p class="font-body text-body-sm text-light-on-surface-variant">No. PO dibuat otomatis saat disimpan (format PO-YYYYMM-XXX).</p>
    </div>
    <?php if ($editing): ?>
      <a href="<?= url('purchases') ?>" class="inline-flex items-center gap-gutter-xs font-label text-label-md text-light-primary">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span> Batal ubah
      </a>
    <?php endif; ?>
  </div>

  <form method="post" action="<?= url($editing ? 'purchases.update' : 'purchases.store') ?>" id="po-form" class="flex flex-col gap-gutter-md">
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-gutter-md">
      <div class="xl:col-span-2">
        <label class="label-base" for="supplier_id">Supplier <span class="text-light-error">*</span></label>
        <select class="select-base" id="supplier_id" name="supplier_id" required>
          <option value="">— Pilih supplier —</option>
          <?php foreach ($suppliers as $s): ?>
            <option value="<?= (int) $s['id'] ?>"<?= selected($s['id'], $supplierVal()) ?>><?= e($s['name']) ?> (<?= e($s['code']) ?>)</option>
          <?php endforeach; ?>
        </select>
        <?= form_error($errors, 'supplier_id') ?>
      </div>
      <div>
        <label class="label-base" for="purchase_date">Tanggal PO <span class="text-light-error">*</span></label>
        <input class="input-base" type="date" id="purchase_date" name="purchase_date" value="<?= $val('purchase_date', today()) ?>" required>
        <?= form_error($errors, 'purchase_date') ?>
      </div>
      <div>
        <label class="label-base" for="due_date">Jatuh Tempo</label>
        <input class="input-base" type="date" id="due_date" name="due_date" value="<?= $val('due_date', date('Y-m-d', strtotime('+14 day'))) ?>">
        <?= form_error($errors, 'due_date') ?>
      </div>
      <div>
        <label class="label-base" for="discount">Diskon (Rp)</label>
        <input class="input-base" type="number" min="0" step="1" id="discount" name="discount" value="<?= $val('discount', 0) ?>">
        <?= form_error($errors, 'discount') ?>
      </div>
    </div>

    <div class="flex flex-col gap-gutter-sm">
      <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
        <span class="font-label text-label-lg text-light-on-surface">Item Pesanan</span>
        <button type="button" id="add-row" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
          <span class="font-label text-label-md">Tambah Baris</span>
        </button>
      </div>
      <?= form_error($errors, 'items') ?>
      <div class="overflow-x-auto border border-light-outline-variant rounded-md">
        <table class="data-table" id="items-table">
          <thead>
            <tr>
              <th style="min-width: 260px;">Barang</th>
              <th style="width: 110px;">Qty</th>
              <th style="width: 170px;">Harga Beli Satuan</th>
              <th style="width: 160px;" class="text-right">Subtotal</th>
              <th style="width: 56px;"></th>
            </tr>
          </thead>
          <tbody id="items-body">
            <?php foreach ($formItems as $idx => $it): ?>
              <tr class="item-row">
                <td>
                  <select class="select-base item-product" name="product_id[]" aria-label="Barang">
                    <option value="">— Pilih barang —</option>
                    <?php foreach ($products as $pr): ?>
                      <option value="<?= (int) $pr['id'] ?>" data-buy="<?= e($pr['buy_price_last']) ?>" data-retail="<?= e($pr['sell_price_retail']) ?>"<?= selected($pr['id'], $it['product_id']) ?>>
                        <?= e($pr['sku']) ?> — <?= e($pr['name']) ?> (<?= e($pr['unit_symbol'] ?? '') ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td><input class="input-base item-qty" type="number" min="1" step="1" name="qty_ordered[]" value="<?= (int) $it['qty_ordered'] ?>" aria-label="Qty"></td>
                <td><input class="input-base item-price" type="number" min="0" step="1" name="unit_price[]" value="<?= (float) $it['unit_price'] ?>" aria-label="Harga satuan"></td>
                <td class="text-right tabular-nums item-subtotal">Rp 0</td>
                <td class="text-right">
                  <button type="button" class="remove-row inline-flex items-center justify-center w-8 h-8 rounded text-light-error hover:bg-light-error-container transition-colors duration-state-change" title="Hapus baris" aria-label="Hapus baris">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter-md items-end">
      <div class="md:col-span-2">
        <label class="label-base" for="notes">Catatan</label>
        <textarea class="textarea-base" id="notes" name="notes" rows="2" maxlength="2000" placeholder="Opsional, misal target kedatangan atau syarat pembayaran"><?= $val('notes') ?></textarea>
        <?= form_error($errors, 'notes') ?>
      </div>
      <div class="p-gutter-md rounded-md bg-light-surface-container-low border border-light-outline-variant flex flex-col gap-gutter-xs">
        <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Subtotal</span><span class="tabular-nums" id="po-subtotal">Rp 0</span></div>
        <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Diskon</span><span class="tabular-nums" id="po-discount">Rp 0</span></div>
        <div class="flex items-center justify-between font-title text-title-lg text-light-on-surface border-t border-light-outline-variant pt-gutter-xs"><span>Total PO</span><span class="tabular-nums" id="po-total">Rp 0</span></div>
      </div>
    </div>

    <div class="flex justify-end gap-gutter-sm">
      <?php if ($editing): ?>
        <a href="<?= url('purchases') ?>" class="inline-flex items-center justify-center px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
          <span class="font-label text-label-lg">Batal</span>
        </a>
      <?php endif; ?>
      <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true"><?= $editing ? 'save' : 'add' ?></span>
        <span class="font-label text-label-lg"><?= $editing ? 'Simpan Perubahan' : 'Simpan Purchase Order' ?></span>
      </button>
    </div>
  </form>
</section>
<?php endif; ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg flex flex-col gap-gutter-md border-b border-light-outline-variant">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Daftar Purchase Order</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($pagination['total']) ?> PO ditemukan</p>
    </div>
    <form method="get" action="<?= base_url() ?>/index.php" class="flex flex-wrap items-end gap-gutter-sm">
      <input type="hidden" name="r" value="purchases">
      <div class="flex-1 min-w-[180px]">
        <label class="label-base" for="f-q">Cari</label>
        <input class="input-base" type="search" id="f-q" name="q" value="<?= e($search) ?>" placeholder="No. PO atau supplier...">
      </div>
      <div class="min-w-[170px]">
        <label class="label-base" for="f-sup">Supplier</label>
        <select class="select-base" id="f-sup" name="supplier_id">
          <option value="">Semua supplier</option>
          <?php foreach ($suppliers as $s): ?>
            <option value="<?= (int) $s['id'] ?>"<?= selected($s['id'], $supplierId) ?>><?= e($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="min-w-[150px]">
        <label class="label-base" for="f-receipt">Status Penerimaan</label>
        <select class="select-base" id="f-receipt" name="receipt_status">
          <option value="">Semua status</option>
          <option value="pending"<?= selected('pending', $receiptStatus) ?>>Menunggu Penerimaan</option>
          <option value="partial"<?= selected('partial', $receiptStatus) ?>>Parsial</option>
          <option value="received"<?= selected('received', $receiptStatus) ?>>Diterima lengkap</option>
        </select>
      </div>
      <div class="min-w-[150px]">
        <label class="label-base" for="f-pay">Status Bayar</label>
        <select class="select-base" id="f-pay" name="payment_status">
          <option value="">Semua status</option>
          <option value="unpaid"<?= selected('unpaid', $paymentStatus) ?>>Belum Lunas</option>
          <option value="partial"<?= selected('partial', $paymentStatus) ?>>Sebagian / DP</option>
          <option value="paid"<?= selected('paid', $paymentStatus) ?>>Lunas</option>
        </select>
      </div>
      <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">filter_list</span>
        <span class="font-label text-label-md">Terapkan</span>
      </button>
      <?php if ($filterQuery !== []): ?>
        <a href="<?= url('purchases') ?>" class="inline-flex items-center px-gutter-sm py-gutter-sm font-label text-label-md text-light-primary">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>No. PO</th>
          <th>Tanggal</th>
          <th>Supplier</th>
          <th>Jatuh Tempo</th>
          <th>Status Penerimaan</th>
          <th>Status Bayar</th>
          <?php if ($showCost): ?>
          <th class="text-right">Total</th>
          <th class="text-right">Sisa</th>
          <?php endif; ?>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($purchases === []): ?>
          <tr><td colspan="<?= $showCost ? 9 : 7 ?>" class="text-center text-light-on-surface-variant py-8"><?= $filterQuery !== [] ? 'Tidak ada PO yang cocok dengan filter.' : 'Belum ada Purchase Order. Buat PO pertama di atas.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($purchases as $p): ?>
          <?php $remaining = max(0, (float) $p['total_amount'] - (float) $p['paid_amount']); ?>
          <tr class="<?= (int) $p['id'] === $highlight ? 'bg-light-secondary-container/40' : '' ?>">
            <td class="font-mono text-mono-md whitespace-nowrap">
              <a href="<?= url('purchases.show', ['id' => (int) $p['id']]) ?>" class="text-light-primary hover:underline"><?= e($p['purchase_no']) ?></a>
            </td>
            <td class="whitespace-nowrap"><?= date_id($p['purchase_date']) ?></td>
            <td><?= e($p['supplier_name']) ?></td>
            <td class="whitespace-nowrap"><?= $p['due_date'] ? date_id($p['due_date']) : '-' ?></td>
            <td><?= $receiptBadge($p['receipt_status']) ?></td>
            <td><?= payment_status_badge($p['payment_status']) ?></td>
            <?php if ($showCost): ?>
            <td class="text-right tabular-nums"><?= rupiah($p['total_amount']) ?></td>
            <td class="text-right tabular-nums <?= $remaining > 0 ? 'text-light-error font-label' : '' ?>"><?= rupiah($remaining) ?></td>
            <?php endif; ?>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('purchases.show', ['id' => (int) $p['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Detail" aria-label="Detail PO <?= e($p['purchase_no']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
              </a>
              <?php if ($canManage && $p['receipt_status'] === 'pending'): ?>
                <a href="<?= url('purchases', array_merge($tabQuery, ['edit' => (int) $p['id']])) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Ubah" aria-label="Ubah PO <?= e($p['purchase_no']) ?>">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
                </a>
              <?php endif; ?>
              <?php if (\App\Core\Auth::can('receipts.manage') && $p['receipt_status'] !== 'received'): ?>
                <a href="<?= url('receipts.create', ['purchase_id' => (int) $p['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-secondary hover:bg-light-secondary-container transition-colors duration-state-change" title="Terima barang" aria-label="Terima barang PO <?= e($p['purchase_no']) ?>">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">inventory</span>
                </a>
              <?php endif; ?>
              <?php if ($canManage && $p['receipt_status'] === 'pending' && (float) $p['paid_amount'] <= 0): ?>
                <form method="post" action="<?= url('purchases.delete') ?>" class="inline-flex" onsubmit="return confirm('Hapus PO <?= e(addslashes($p['purchase_no'])) ?>?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-error hover:bg-light-error-container transition-colors duration-state-change" title="Hapus" aria-label="Hapus PO <?= e($p['purchase_no']) ?>">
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
  <?= partial('partials/pagination', ['pagination' => $pagination, 'route' => 'purchases', 'query' => $filterQuery]) ?>
</section>

<?php if ($canManage): ?>
<script>
(function () {
  var body = document.getElementById('items-body');
  var table = document.getElementById('items-table');
  if (!body || !table) return;
  // Template baris baru diambil dari baris pertama (select produk yang sama).
  var firstRow = body.querySelector('.item-row');
  var rowTemplate = firstRow ? firstRow.outerHTML : '';
  var productOptions = firstRow ? firstRow.querySelector('.item-product').innerHTML : '';

  function formatRupiah(n) {
    n = Math.round(Number(n) || 0);
    return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function recalc() {
    var subtotalTotal = 0;
    body.querySelectorAll('.item-row').forEach(function (row) {
      var qty = Number(row.querySelector('.item-qty').value) || 0;
      var price = Number(row.querySelector('.item-price').value) || 0;
      var sub = qty * price;
      subtotalTotal += sub;
      row.querySelector('.item-subtotal').textContent = formatRupiah(sub);
    });
    var discount = Number(document.getElementById('discount').value) || 0;
    document.getElementById('po-subtotal').textContent = formatRupiah(subtotalTotal);
    document.getElementById('po-discount').textContent = formatRupiah(discount);
    document.getElementById('po-total').textContent = formatRupiah(Math.max(0, subtotalTotal - discount));
  }

  function bindRow(row) {
    row.querySelector('.item-product').addEventListener('change', function () {
      var opt = this.options[this.selectedIndex];
      var buy = opt ? opt.getAttribute('data-buy') : null;
      var priceInput = row.querySelector('.item-price');
      if (buy && Number(buy) > 0 && (Number(priceInput.value) || 0) === 0) {
        priceInput.value = Math.round(Number(buy));
      }
      recalc();
    });
    row.querySelector('.item-qty').addEventListener('input', recalc);
    row.querySelector('.item-price').addEventListener('input', recalc);
    row.querySelector('.remove-row').addEventListener('click', function () {
      if (body.querySelectorAll('.item-row').length > 1) {
        row.remove();
      } else {
        row.querySelector('.item-product').value = '';
        row.querySelector('.item-qty').value = 1;
        row.querySelector('.item-price').value = 0;
      }
      recalc();
    });
  }

  body.querySelectorAll('.item-row').forEach(bindRow);

  document.getElementById('add-row').addEventListener('click', function () {
    var wrapper = document.createElement('tbody');
    wrapper.innerHTML = rowTemplate;
    var row = wrapper.querySelector('.item-row');
    row.querySelector('.item-product').innerHTML = productOptions;
    row.querySelector('.item-product').value = '';
    row.querySelector('.item-qty').value = 1;
    row.querySelector('.item-price').value = 0;
    row.querySelector('.item-subtotal').textContent = 'Rp 0';
    body.appendChild(row);
    bindRow(row);
    recalc();
  });

  document.getElementById('discount').addEventListener('input', recalc);
  recalc();
})();
</script>
<?php endif; ?>
