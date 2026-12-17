<?php
/**
 * Form pengiriman barang / surat jalan untuk sebuah invoice (bisa penuh atau parsial).
 *
 * @var array $openSales     daftar invoice yang masih pending/partial
 * @var array|null $sale     invoice terpilih (bila ?sale_id= diisi)
 * @var array $items         item invoice terpilih
 * @var bool $alreadyDelivered
 * @var array $old
 * @var array $errors
 */
$oldQty = is_array($old['qty_delivered'] ?? null) ? $old['qty_delivered'] : [];
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <nav class="flex items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant" aria-label="Breadcrumb">
      <a href="<?= url('deliveries') ?>" class="hover:text-light-primary">Surat Jalan</a>
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
      <span class="text-light-on-surface">Proses Pengiriman</span>
    </nav>
    <h1 class="font-headline text-headline-lg text-light-on-surface">Proses Surat Jalan</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Isi qty yang benar-benar dikirim. Boleh sebagian dulu (parsial) — sisa bisa dikirim lewat surat jalan berikutnya. Stok berkurang otomatis, dan surat jalan tidak memuat harga.</p>
  </div>
</div>

<?php if (empty($sale)): ?>
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <h2 class="font-title text-title-lg text-light-on-surface">Pilih Invoice</h2>
  <?php if ($openSales === []): ?>
    <p class="font-body text-body-md text-light-on-surface-variant">Tidak ada invoice yang menunggu pengiriman. <a href="<?= url('sales') ?>" class="text-light-primary hover:underline">Buat invoice baru</a> terlebih dahulu.</p>
  <?php else: ?>
    <ul class="flex flex-col divide-y divide-light-outline-variant border border-light-outline-variant rounded-md">
      <?php foreach ($openSales as $os): ?>
        <li class="p-gutter-md flex flex-wrap items-center justify-between gap-gutter-sm">
          <div class="flex flex-col">
            <span class="font-mono text-mono-md text-light-on-surface"><?= e($os['invoice_no']) ?></span>
            <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($os['buyer_name']) ?> · <?= date_id($os['sale_date']) ?></span>
          </div>
          <div class="flex items-center gap-gutter-sm">
            <?= $os['delivery_status'] === 'partial' ? status_badge('Terkirim Sebagian', 'warning') : status_badge('Menunggu Kirim', 'neutral') ?>
            <a href="<?= url('deliveries.create', ['sale_id' => (int) $os['id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">local_shipping</span>
              <span class="font-label text-label-md">Kirim Barang</span>
            </a>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php else: ?>
<?php if (!empty($alreadyDelivered)): ?>
  <section class="bg-light-secondary-container border border-light-outline-variant rounded-lg p-gutter-lg flex flex-wrap items-center justify-between gap-gutter-md">
    <div class="flex flex-col gap-gutter-xs">
      <h2 class="font-title text-title-lg text-light-on-surface">Invoice <?= e($sale['invoice_no']) ?> sudah terkirim lengkap</h2>
      <p class="font-body text-body-md text-light-on-secondary-container">Semua item pada invoice ini sudah dikirim lewat surat jalan. Tidak ada sisa yang perlu dikirim.</p>
    </div>
    <div class="flex flex-wrap items-center gap-gutter-sm">
      <a href="<?= url('sales.show', ['id' => (int) $sale['id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="font-label text-label-lg">Lihat Detail Invoice</span>
      </a>
      <a href="<?= url('deliveries') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
        <span class="font-label text-label-md">Daftar Surat Jalan</span>
      </a>
    </div>
  </section>
<?php else: ?>
<?php
  $deliveryBg = static fn (?string $status): string => match ($status) {
      'delivered' => status_badge('Terkirim Lengkap', 'success'),
      'partial'   => status_badge('Terkirim Sebagian', 'warning'),
      default     => status_badge('Menunggu Kirim', 'neutral'),
  };
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-lg">
  <section class="lg:col-span-2 bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
    <div class="flex flex-wrap items-start justify-between gap-gutter-sm">
      <div class="flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Invoice</span>
        <a href="<?= url('sales.show', ['id' => (int) $sale['id']]) ?>" class="font-mono text-mono-md text-light-primary hover:underline"><?= e($sale['invoice_no']) ?></a>
        <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($sale['buyer_name']) ?> · <?= date_id($sale['sale_date']) ?></span>
        <?php if (!empty($sale['buyer_address'])): ?>
          <span class="font-body text-body-sm text-light-on-surface-variant">Alamat kirim: <?= e($sale['buyer_address']) ?></span>
        <?php endif; ?>
      </div>
      <div class="flex items-center gap-gutter-sm">
        <?= $deliveryBg($sale['delivery_status']) ?>
        <a href="<?= url('deliveries.create') ?>" class="font-label text-label-md text-light-primary hover:underline">Ganti Invoice</a>
      </div>
    </div>

    <form method="post" action="<?= url('deliveries.store') ?>" class="flex flex-col gap-gutter-md">
      <?= csrf_field() ?>
      <input type="hidden" name="sale_id" value="<?= (int) $sale['id'] ?>">

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
        <div>
          <label class="label-base" for="delivery_date">Tanggal Kirim <span class="text-light-error">*</span></label>
          <input class="input-base" type="date" id="delivery_date" name="delivery_date" value="<?= e($old['delivery_date'] ?? today()) ?>" required>
          <?= form_error($errors, 'delivery_date') ?>
        </div>
        <div>
          <label class="label-base" for="driver_name">Nama Supir</label>
          <input class="input-base" type="text" id="driver_name" name="driver_name" maxlength="100" value="<?= e($old['driver_name'] ?? '') ?>" placeholder="Opsional">
          <?= form_error($errors, 'driver_name') ?>
        </div>
        <div>
          <label class="label-base" for="vehicle_no">Nomor Kendaraan</label>
          <input class="input-base" type="text" id="vehicle_no" name="vehicle_no" maxlength="30" value="<?= e($old['vehicle_no'] ?? '') ?>" placeholder="Misal BE 1234 AB">
          <?= form_error($errors, 'vehicle_no') ?>
        </div>
        <div>
          <label class="label-base" for="notes">Catatan</label>
          <input class="input-base" type="text" id="notes" name="notes" maxlength="255" value="<?= e($old['notes'] ?? '') ?>" placeholder="Misal: kirim tahap 1">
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
              <th class="text-right">Qty Invoice</th>
              <th class="text-right">Sudah Dikirim</th>
              <th class="text-right">Sisa</th>
              <th class="text-right">Stok Tersedia</th>
              <th style="width: 150px;">Qty Kirim Sekarang</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <?php
                $itemId = (int) $it['id'];
                $remaining = max(0, (int) $it['qty'] - (int) $it['qty_delivered']);
                $oldVal = array_key_exists($itemId, $oldQty) ? (int) $oldQty[$itemId] : 0;
                $stock = (int) $it['current_stock'];
                $stockShort = $remaining > 0 && $stock < $remaining;
              ?>
              <tr class="<?= $remaining === 0 ? 'opacity-60' : '' ?>">
                <td>
                  <div class="flex flex-col">
                    <span class="font-body text-body-md text-light-on-surface"><?= e($it['product_name']) ?></span>
                    <span class="font-mono text-mono-sm text-light-on-surface-variant"><?= e($it['sku']) ?> · <?= e($it['unit_symbol'] ?? '') ?></span>
                  </div>
                </td>
                <td class="text-right tabular-nums"><?= num_id($it['qty']) ?></td>
                <td class="text-right tabular-nums"><?= num_id($it['qty_delivered']) ?></td>
                <td class="text-right tabular-nums <?= $remaining > 0 ? 'text-warning font-label' : 'text-light-secondary' ?>"><?= num_id($remaining) ?></td>
                <td class="text-right tabular-nums <?= $stockShort ? 'text-light-error font-label' : '' ?>"><?= num_id($stock) ?></td>
                <td>
                  <input class="input-base qty-input" type="number" name="qty_delivered[<?= $itemId ?>]" min="0" max="<?= $remaining ?>" step="1"
                         value="<?= $oldVal ?>" <?= $remaining === 0 ? 'disabled' : '' ?> aria-label="Qty kirim <?= e($it['product_name']) ?>">
                  <?php if ($remaining === 0): ?>
                    <span class="font-body text-body-sm text-light-secondary">Sudah lengkap</span>
                  <?php elseif ($stock < $remaining): ?>
                    <span class="font-body text-body-sm text-light-error">Stok kurang dari sisa</span>
                  <?php endif; ?>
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
            <span class="font-label text-label-md">Isi semua sesuai sisa (kirim penuh)</span>
          </button>
          <button type="button" id="clear-all" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded bg-light-surface-container-low text-light-on-surface-variant border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
            <span class="font-label text-label-md">Kosongkan</span>
          </button>
        </div>
        <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">local_shipping</span>
          <span class="font-label text-label-lg">Simpan &amp; Buat Surat Jalan</span>
        </button>
      </div>
    </form>
  </section>

  <aside class="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm h-fit">
    <h2 class="font-title text-title-md text-light-on-surface">Tentang Pengiriman</h2>
    <ul class="flex flex-col gap-gutter-sm font-body text-body-sm text-light-on-surface-variant list-disc pl-4">
      <li>Qty kirim tidak boleh melebihi <strong>sisa</strong> pesanan.</li>
      <li>Stok harus cukup — bila kurang, pengiriman ditolak dan seluruh transaksi dibatalkan.</li>
      <li>Qty lebih kecil dari sisa → invoice berstatus <strong>Terkirim Sebagian</strong>; sisa bisa dikirim nanti.</li>
      <li>Jika semua item terkirim penuh → invoice berstatus <strong>Terkirim Lengkap</strong>.</li>
      <li>Setiap qty yang dikirim menulis mutasi stok <strong>OUT</strong>.</li>
      <li><strong>Surat jalan tidak menampilkan harga jual</strong> — hanya barang &amp; qty.</li>
    </ul>
    <div class="pt-gutter-sm border-t border-light-outline-variant font-body text-body-sm text-light-on-surface-variant">
      Nomor surat jalan dibuat otomatis dengan format <span class="font-mono text-mono-sm">SJ-YYYYMM-XXX</span>.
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
