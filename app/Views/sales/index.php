<?php
/**
 * Penjualan & Invoice — daftar & form buat/ubah invoice.
 *
 * @var array $sales
 * @var array $pagination
 * @var array $buyers
 * @var array $products
 * @var array $old
 * @var array $errors
 * @var array|null $editing
 * @var string $search
 * @var int $buyerId
 * @var string $deliveryStatus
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
            'product_id' => (int) ($it['product_id'] ?? 0),
            'qty'        => (int) ($it['qty'] ?? 1),
            'unit_price' => (float) ($it['unit_price'] ?? 0),
            'discount'   => (float) ($it['discount'] ?? 0),
        ];
    }
}
if ($formItems === []) {
    $formItems = [['product_id' => 0, 'qty' => 1, 'unit_price' => 0, 'discount' => 0]];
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
$buyerVal = static function () use ($old, $editing): string {
    if (array_key_exists('buyer_id', $old)) {
        return (string) $old['buyer_id'];
    }
    return (string) ($editing['buyer_id'] ?? '');
};
$priceTypeVal = static function () use ($old, $editing): string {
    if (array_key_exists('price_type', $old)) {
        return (string) $old['price_type'];
    }
    return (string) ($editing['price_type'] ?? 'retail');
};
$deliveryBadge = static function (?string $status): string {
    return match ($status) {
        'delivered' => status_badge('Terkirim Lengkap', 'success'),
        'partial'   => status_badge('Terkirim Sebagian', 'warning'),
        default     => status_badge('Menunggu Kirim', 'neutral'),
    };
};
$filterQuery = array_filter([
    'q' => $search,
    'buyer_id' => $buyerId > 0 ? $buyerId : null,
    'delivery_status' => $deliveryStatus,
    'payment_status' => $paymentStatus,
], static fn ($v) => $v !== null && $v !== '');
$tabQuery = $filterQuery;
// Peta tipe buyer untuk default harga saat buyer dipilih.
$buyerTypeMap = [];
foreach ($buyers as $b) {
    $buyerTypeMap[(int) $b['id']] = $b['type'];
}
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Penjualan &amp; Invoice</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Catat penjualan retail &amp; grosir. <strong>Stok belum berkurang</strong> sampai barang dikirim lewat Surat Jalan.</p>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm">
    <a href="<?= url('deliveries') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px] text-light-secondary" aria-hidden="true">local_shipping</span>
      <span class="font-label text-label-md">Daftar Surat Jalan</span>
    </a>
    <a href="<?= url('payments', ['tab' => 'sale']) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px] text-warning" aria-hidden="true">account_balance_wallet</span>
      <span class="font-label text-label-md">Piutang Usaha</span>
    </a>
  </div>
</div>

<?php if ($canManage): ?>
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
    <div class="flex flex-col gap-gutter-xs">
      <h2 class="font-title text-title-lg text-light-on-surface"><?= $editing ? 'Ubah Invoice' : 'Buat Invoice Baru' ?></h2>
      <p class="font-body text-body-sm text-light-on-surface-variant">No. invoice dibuat otomatis saat disimpan (format INV-YYYYMM-XXX). Tipe buyer menentukan harga default (retail / grosir). Diskon item diisi <strong>per satuan</strong> — potongan mengurangi harga satuan lebih dulu, baru dikalikan qty.</p>
    </div>
    <?php if ($editing): ?>
      <a href="<?= url('sales') ?>" class="inline-flex items-center gap-gutter-xs font-label text-label-md text-light-primary">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span> Batal ubah
      </a>
    <?php endif; ?>
  </div>

  <form method="post" action="<?= url($editing ? 'sales.update' : 'sales.store') ?>" id="sale-form" class="flex flex-col gap-gutter-md">
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-gutter-md">
      <div class="xl:col-span-2">
        <label class="label-base" for="buyer_id">Buyer / Pelanggan <span class="text-light-error">*</span></label>
        <select class="select-base" id="buyer_id" name="buyer_id" required>
          <option value="">— Pilih buyer —</option>
          <?php foreach ($buyers as $b): ?>
            <option value="<?= (int) $b['id'] ?>" data-type="<?= e($b['type']) ?>" data-salesperson="<?= (int) ($b['sales_person_id'] ?? 0) ?>"<?= selected($b['id'], $buyerVal()) ?>>
              <?= e($b['name']) ?> (<?= e($b['code']) ?>) — <?= $b['type'] === 'grosir' ? 'Grosir' : 'Retail' ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?= form_error($errors, 'buyer_id') ?>
      </div>
      <div>
        <label class="label-base" for="price_type">Tipe Harga</label>
        <select class="select-base" id="price_type" name="price_type">
          <option value="retail"<?= selected('retail', $priceTypeVal()) ?>>Retail</option>
          <option value="grosir"<?= selected('grosir', $priceTypeVal()) ?>>Grosir</option>
        </select>
        <?= form_error($errors, 'price_type') ?>
      </div>
      <?php if (($commission['enabled'] ?? false) && ($canSeeCommission ?? false)): ?>
        <div>
          <label class="label-base" for="sales_person_id">Sales Person</label>
          <select class="select-base" id="sales_person_id" name="sales_person_id">
            <option value="">— Tanpa sales —</option>
            <?php foreach (($salesPersons ?? []) as $sp): ?>
              <option value="<?= (int) $sp['id'] ?>"<?= selected($sp['id'], $old['sales_person_id'] ?? ($editing['sales_person_id'] ?? '')) ?>><?= e($sp['name']) ?> (<?= e($sp['code']) ?>) · <?= num_id($sp['default_rate'], 2) ?>%</option>
            <?php endforeach; ?>
          </select>
          <?= form_error($errors, 'sales_person_id') ?>
        </div>
        <?php if (($commission['mode'] ?? '') === \App\Services\CommissionService::MODE_FIXED): ?>
          <div>
            <label class="label-base" for="commission_fixed">Komisi Nominal Invoice (Rp)</label>
            <input class="input-base" type="number" min="0" step="1" id="commission_fixed" name="commission_fixed"
                   value="<?= e($old['commission_fixed'] ?? (isset($editing['commission_fixed']) && $editing['commission_fixed'] !== null ? (string) (0 + $editing['commission_fixed']) : '')) ?>"
                   placeholder="Kosongkan = Rp <?= num_id($commission['fixed_default'] ?? 0) ?> (global)">
            <?= form_error($errors, 'commission_fixed') ?>
            <p class="font-body text-body-sm text-light-on-surface-variant mt-1">Mode: <?= e(\App\Services\CommissionService::modeLabel($commission['mode'] ?? 'cash')) ?> · nominal global <?= rupiah($commission['fixed_default'] ?? 0) ?>. Nominal manual hanya dipakai bila override invoice diizinkan.</p>
          </div>
        <?php else: ?>
          <div>
            <label class="label-base" for="commission_rate">Komisi Invoice (%)<?= ($commission['mode'] ?? '') === 'per_invoice' ? ' <span class="text-light-error">*</span>' : '' ?></label>
            <input class="input-base" type="number" min="0" max="100" step="0.01" id="commission_rate" name="commission_rate"
                   value="<?= e($old['commission_rate'] ?? (isset($editing['commission_rate']) && $editing['commission_rate'] !== null ? (string) (0 + $editing['commission_rate']) : '')) ?>"
                   placeholder="<?= ($commission['mode'] ?? '') === 'per_invoice' ? 'Wajib diisi' : 'Kosongkan = ikut rate sales' ?>"
                   data-mode="<?= e($commission['mode'] ?? 'cash') ?>">
            <?= form_error($errors, 'commission_rate') ?>
            <p class="font-body text-body-sm text-light-on-surface-variant mt-1">Mode: <?= e(\App\Services\CommissionService::modeLabel($commission['mode'] ?? 'cash')) ?></p>
          </div>
        <?php endif; ?>
      <?php endif; ?>
      <div>
        <label class="label-base" for="sale_date">Tanggal Invoice <span class="text-light-error">*</span></label>
        <input class="input-base" type="date" id="sale_date" name="sale_date" value="<?= $val('sale_date', today()) ?>" required>
        <?= form_error($errors, 'sale_date') ?>
      </div>
      <div>
        <label class="label-base" for="due_date">Jatuh Tempo</label>
        <input class="input-base" type="date" id="due_date" name="due_date" value="<?= $val('due_date', date('Y-m-d', strtotime('+7 day'))) ?>">
        <?= form_error($errors, 'due_date') ?>
      </div>
    </div>

    <div class="flex flex-col gap-gutter-sm">
      <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
        <span class="font-label text-label-lg text-light-on-surface">Item Penjualan</span>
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
              <th style="width: 170px;">Harga Satuan</th>
              <th style="width: 160px;">Diskon / Unit (Rp)</th>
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
                      <option value="<?= (int) $pr['id'] ?>"
                              data-retail="<?= e($pr['sell_price_retail']) ?>"
                              data-grosir="<?= e($pr['sell_price_wholesale']) ?>"
                              data-stock="<?= (int) $pr['current_stock'] ?>"<?= selected($pr['id'], $it['product_id']) ?>>
                        <?= e($pr['sku']) ?> — <?= e($pr['name']) ?> (<?= e($pr['unit_symbol'] ?? '') ?>) · stok <?= (int) $pr['current_stock'] ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td><input class="input-base item-qty" type="number" min="1" step="1" name="qty[]" value="<?= (int) $it['qty'] ?>" aria-label="Qty"></td>
                <td><input class="input-base item-price" type="number" min="0" step="1" name="unit_price[]" value="<?= (float) $it['unit_price'] ?>" aria-label="Harga satuan"></td>
                <td><input class="input-base item-discount" type="number" min="0" step="1" name="discount[]" value="<?= (float) ($it['discount'] ?? 0) ?>" aria-label="Diskon per satuan" title="Potongan per satuan; mengurangi harga satuan sebelum dikali qty"></td>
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
        <textarea class="textarea-base" id="notes" name="notes" rows="2" maxlength="2000" placeholder="Opsional, misal alamat kirim atau catatan pembayaran"><?= $val('notes') ?></textarea>
        <?= form_error($errors, 'notes') ?>
      </div>
      <div class="p-gutter-md rounded-md bg-light-surface-container-low border border-light-outline-variant flex flex-col gap-gutter-xs">
        <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Subtotal</span><span class="tabular-nums" id="sale-subtotal">Rp 0</span></div>
        <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Diskon Item (per unit × qty)</span><span class="tabular-nums" id="sale-item-discount">Rp 0</span></div>
        <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Diskon Invoice</span><span class="tabular-nums" id="sale-discount">Rp 0</span></div>
        <div class="flex items-center justify-between font-title text-title-lg text-light-on-surface border-t border-light-outline-variant pt-gutter-xs"><span>Total Invoice</span><span class="tabular-nums" id="sale-total">Rp 0</span></div>
        <div class="pt-gutter-xs">
          <label class="label-base" for="discount">Diskon Invoice / Global (Rp)</label>
          <input class="input-base" type="number" min="0" step="1" id="discount" name="invoice_discount" value="<?= $val('discount', 0) ?>">
        </div>
        <?= form_error($errors, 'discount') ?>
      </div>
    </div>

    <div class="flex justify-end gap-gutter-sm">
      <?php if ($editing): ?>
        <a href="<?= url('sales') ?>" class="inline-flex items-center justify-center px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
          <span class="font-label text-label-lg">Batal</span>
        </a>
      <?php endif; ?>
      <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true"><?= $editing ? 'save' : 'add' ?></span>
        <span class="font-label text-label-lg"><?= $editing ? 'Simpan Perubahan' : 'Simpan Invoice' ?></span>
      </button>
    </div>
  </form>
</section>
<?php endif; ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg flex flex-col gap-gutter-md border-b border-light-outline-variant">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Daftar Invoice</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($pagination['total']) ?> invoice ditemukan</p>
    </div>
    <form method="get" action="<?= base_url() ?>/index.php" class="flex flex-wrap items-end gap-gutter-sm">
      <input type="hidden" name="r" value="sales">
      <div class="flex-1 min-w-[180px]">
        <label class="label-base" for="f-q">Cari</label>
        <input class="input-base" type="search" id="f-q" name="q" value="<?= e($search) ?>" placeholder="No. invoice atau buyer...">
      </div>
      <div class="min-w-[170px]">
        <label class="label-base" for="f-buyer">Buyer</label>
        <select class="select-base" id="f-buyer" name="buyer_id">
          <option value="">Semua buyer</option>
          <?php foreach ($buyers as $b): ?>
            <option value="<?= (int) $b['id'] ?>"<?= selected($b['id'], $buyerId) ?>><?= e($b['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="min-w-[160px]">
        <label class="label-base" for="f-dlv">Status Kirim</label>
        <select class="select-base" id="f-dlv" name="delivery_status">
          <option value="">Semua status</option>
          <option value="pending"<?= selected('pending', $deliveryStatus) ?>>Menunggu Kirim</option>
          <option value="partial"<?= selected('partial', $deliveryStatus) ?>>Terkirim Sebagian</option>
          <option value="delivered"<?= selected('delivered', $deliveryStatus) ?>>Terkirim Lengkap</option>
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
        <a href="<?= url('sales') ?>" class="inline-flex items-center px-gutter-sm py-gutter-sm font-label text-label-md text-light-primary">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>No. Invoice</th>
          <th>Tanggal</th>
          <th>Buyer</th>
          <th>Tipe Harga</th>
          <th>Jatuh Tempo</th>
          <th>Status Kirim</th>
          <?php if ($showCost): ?><th>Status Bayar</th><?php endif; ?>
          <?php if ($showCost): ?>
          <th class="text-right">Total</th>
          <th class="text-right">Sisa</th>
          <?php endif; ?>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($sales === []): ?>
          <tr><td colspan="<?= $showCost ? 10 : 8 ?>" class="text-center text-light-on-surface-variant py-8"><?= $filterQuery !== [] ? 'Tidak ada invoice yang cocok dengan filter.' : 'Belum ada invoice. Buat invoice pertama di atas.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($sales as $s): ?>
          <?php $remaining = max(0, (float) $s['total_amount'] - (float) $s['paid_amount']); ?>
          <tr class="<?= (int) $s['id'] === $highlight ? 'bg-light-secondary-container/40' : '' ?>">
            <td class="font-mono text-mono-md whitespace-nowrap">
              <a href="<?= url('sales.show', ['id' => (int) $s['id']]) ?>" class="text-light-primary hover:underline"><?= e($s['invoice_no']) ?></a>
            </td>
            <td class="whitespace-nowrap"><?= date_id($s['sale_date']) ?></td>
            <td>
              <div class="flex flex-col">
                <span><?= e($s['buyer_name']) ?></span>
                <span class="font-label text-label-sm text-light-on-surface-variant"><?= $s['buyer_type'] === 'grosir' ? 'Grosir' : 'Retail' ?></span>
              </div>
            </td>
            <td><?= status_badge($s['price_type'] === 'grosir' ? 'Grosir' : 'Retail', $s['price_type'] === 'grosir' ? 'primary' : 'neutral') ?></td>
            <td class="whitespace-nowrap"><?= $s['due_date'] ? date_id($s['due_date']) : '-' ?></td>
            <td><?= $deliveryBadge($s['delivery_status']) ?></td>
            <?php if ($showCost): ?>
            <td><?= payment_status_badge($s['payment_status']) ?></td>
            <td class="text-right tabular-nums"><?= rupiah($s['total_amount']) ?></td>
            <td class="text-right tabular-nums <?= $remaining > 0 ? 'text-light-error font-label' : '' ?>"><?= rupiah($remaining) ?></td>
            <?php endif; ?>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('sales.show', ['id' => (int) $s['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Detail" aria-label="Detail invoice <?= e($s['invoice_no']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
              </a>
              <?php if ($canManage && $s['delivery_status'] === 'pending'): ?>
                <a href="<?= url('sales', array_merge($tabQuery, ['edit' => (int) $s['id']])) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Ubah" aria-label="Ubah invoice <?= e($s['invoice_no']) ?>">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
                </a>
              <?php endif; ?>
              <?php if (\App\Core\Auth::can('deliveries.manage') && $s['delivery_status'] !== 'delivered'): ?>
                <a href="<?= url('deliveries.create', ['sale_id' => (int) $s['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-secondary hover:bg-light-secondary-container transition-colors duration-state-change" title="Kirim barang (Surat Jalan)" aria-label="Kirim barang invoice <?= e($s['invoice_no']) ?>">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">local_shipping</span>
                </a>
              <?php endif; ?>
              <?php if ($canManage && $s['delivery_status'] === 'pending' && (float) $s['paid_amount'] <= 0): ?>
                <form method="post" action="<?= url('sales.delete') ?>" class="inline-flex" onsubmit="return confirm('Hapus invoice <?= e(addslashes($s['invoice_no'])) ?>?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                  <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-error hover:bg-light-error-container transition-colors duration-state-change" title="Hapus" aria-label="Hapus invoice <?= e($s['invoice_no']) ?>">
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
  <?= partial('partials/pagination', ['pagination' => $pagination, 'route' => 'sales', 'query' => $filterQuery]) ?>
</section>

<?php if ($canManage): ?>
<script>
(function () {
  var body = document.getElementById('items-body');
  if (!body) return;
  var buyerTypeMap = <?= json_encode($buyerTypeMap) ?>;
  var firstRow = body.querySelector('.item-row');
  var rowTemplate = firstRow ? firstRow.outerHTML : '';
  var productOptions = firstRow ? firstRow.querySelector('.item-product').innerHTML : '';
  var buyerSelect = document.getElementById('buyer_id');
  var priceTypeSelect = document.getElementById('price_type');

  function formatRupiah(n) {
    n = Math.round(Number(n) || 0);
    return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function currentPriceMode() {
    // Tipe harga mengikuti pilihan manual pengguna (default: tipe buyer).
    return priceTypeSelect.value === 'grosir' ? 'grosir' : 'retail';
  }

  function applyPriceForRow(row, force) {
    var opt = row.querySelector('.item-product').options[row.querySelector('.item-product').selectedIndex];
    var priceInput = row.querySelector('.item-price');
    if (!opt || !opt.value) return;
    var mode = currentPriceMode();
    var price = opt.getAttribute('data-' + mode) || '0';
    if (force || (Number(priceInput.value) || 0) === 0) {
      priceInput.value = Math.round(Number(price));
    }
  }

  function recalc() {
    var subtotalTotal = 0;
    var itemDiscountTotal = 0;
    body.querySelectorAll('.item-row').forEach(function (row) {
      var qty = Number(row.querySelector('.item-qty').value) || 0;
      var price = Number(row.querySelector('.item-price').value) || 0;
      var lineDiscountInput = row.querySelector('.item-discount');
      // Diskon item adalah potongan per satuan: harga efektif × qty.
      var unitDiscount = Math.min(Math.max(0, Number(lineDiscountInput.value) || 0), price);
      var lineDiscount = unitDiscount * qty;
      var sub = Math.max(0, (price - unitDiscount) * qty);
      subtotalTotal += qty * price;
      itemDiscountTotal += lineDiscount;
      row.querySelector('.item-subtotal').textContent = formatRupiah(sub);
    });
    var discount = Number(document.getElementById('discount').value) || 0;
    document.getElementById('sale-subtotal').textContent = formatRupiah(subtotalTotal);
    document.getElementById('sale-item-discount').textContent = formatRupiah(itemDiscountTotal);
    document.getElementById('sale-discount').textContent = formatRupiah(discount);
    document.getElementById('sale-total').textContent = formatRupiah(Math.max(0, subtotalTotal - itemDiscountTotal - discount));
  }

  function bindRow(row) {
    row.querySelector('.item-product').addEventListener('change', function () {
      applyPriceForRow(row, false);
      recalc();
    });
    row.querySelector('.item-qty').addEventListener('input', recalc);
    row.querySelector('.item-price').addEventListener('input', recalc);
    var discountInput = row.querySelector('.item-discount');
    if (discountInput) { discountInput.addEventListener('input', recalc); }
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

  if (buyerSelect) {
    buyerSelect.addEventListener('change', function () {
      var type = buyerTypeMap[buyerSelect.value] || 'retail';
      // Tipe buyer menentukan default tipe harga; harga baris diisi ulang.
      priceTypeSelect.value = type;
      body.querySelectorAll('.item-row').forEach(function (row) { applyPriceForRow(row, true); });
      // Default sales person mengikuti buyer (bila belum dipilih).
      var spSelect = document.getElementById('sales_person_id');
      if (spSelect && !spSelect.dataset.touched) {
        var opt = buyerSelect.options[buyerSelect.selectedIndex];
        var sp = opt ? opt.getAttribute('data-salesperson') : '';
        if (sp && sp !== '0') { spSelect.value = sp; }
      }
      recalc();
    });
  }
  if (priceTypeSelect) {
    priceTypeSelect.addEventListener('change', function () {
      body.querySelectorAll('.item-row').forEach(function (row) { applyPriceForRow(row, true); });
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
    row.querySelector('.item-discount').value = 0;
    row.querySelector('.item-subtotal').textContent = 'Rp 0';
    body.appendChild(row);
    bindRow(row);
    recalc();
  });

  var spSelectEl = document.getElementById('sales_person_id');
  if (spSelectEl) { spSelectEl.addEventListener('change', function () { spSelectEl.dataset.touched = '1'; }); }
  var rateInput = document.getElementById('commission_rate');
  if (rateInput && rateInput.getAttribute('data-mode') === 'per_invoice') {
    rateInput.required = true;
  }
  document.getElementById('discount').addEventListener('input', recalc);
  recalc();
})();
</script>
<?php endif; ?>
