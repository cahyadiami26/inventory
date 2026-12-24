<?php
/**
 * Detail Purchase Order: item, status penerimaan, riwayat Penerimaan Barang, hutang & pembayaran.
 *
 * @var array $purchase
 * @var array $items
 * @var array $payments
 * @var array $receipts
 * @var bool $canManage
 * @var bool $canPay
 * @var bool $canReceive
 * @var bool $showCost
 * @var array $old
 * @var array $errors
 */
$remaining = max(0, (float) $purchase['total_amount'] - (float) $purchase['paid_amount']);
$receiptBadge = static function (?string $status): string {
    return match ($status) {
        'received' => status_badge('Diterima Lengkap', 'success'),
        'partial'  => status_badge('Parsial', 'warning'),
        default    => status_badge('Menunggu Penerimaan', 'neutral'),
    };
};
$allReceived = $purchase['receipt_status'] === 'received';
$totalOrdered = 0;
$totalReceivedQty = 0;
foreach ($items as $it) {
    $totalOrdered += (int) $it['qty_ordered'];
    $totalReceivedQty += (int) $it['qty_received'];
}
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <nav class="flex items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant" aria-label="Breadcrumb">
      <a href="<?= url('purchases') ?>" class="hover:text-light-primary">Purchase Order</a>
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
      <span class="text-light-on-surface"><?= e($purchase['purchase_no']) ?></span>
    </nav>
    <h1 class="font-headline text-headline-lg text-light-on-surface"><?= e($purchase['purchase_no']) ?></h1>
    <div class="flex flex-wrap items-center gap-gutter-sm">
      <?= $receiptBadge($purchase['receipt_status']) ?>
      <?php if ($showCost): ?><?= payment_status_badge($purchase['payment_status']) ?><?php endif; ?>
      <span class="font-body text-body-sm text-light-on-surface-variant">Dibuat <?= date_id($purchase['created_at'], true) ?><?= $purchase['creator_name'] ? ' oleh ' . e($purchase['creator_name']) : '' ?></span>
    </div>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm no-print">
    <?php if ($canReceive && !$allReceived): ?>
      <a href="<?= url('receipts.create', ['purchase_id' => (int) $purchase['id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-secondary text-light-on-secondary hover:opacity-90 transition-opacity duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">inventory</span>
        <span class="font-label text-label-lg">Terima Barang</span>
      </a>
    <?php endif; ?>
    <?php if ($canManage && $purchase['receipt_status'] === 'pending'): ?>
      <a href="<?= url('purchases', ['edit' => (int) $purchase['id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
        <span class="font-label text-label-md">Ubah PO</span>
      </a>
    <?php endif; ?>
    <a href="<?= url('purchases') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
      <span class="font-label text-label-md">Kembali</span>
    </a>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-lg">
  <!-- Kolom kiri: info & item -->
  <div class="lg:col-span-2 flex flex-col gap-gutter-lg">
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Supplier</span>
        <span class="font-title text-title-md text-light-on-surface"><?= e($purchase['supplier_name']) ?></span>
        <span class="font-body text-body-sm text-light-on-surface-variant">Kode: <?= e($purchase['supplier_code']) ?><?= $purchase['supplier_phone'] ? ' · Telp: ' . e($purchase['supplier_phone']) : '' ?></span>
      </div>
      <div class="flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Tanggal</span>
        <span class="font-body text-body-md text-light-on-surface">PO: <?= date_id($purchase['purchase_date']) ?></span>
        <span class="font-body text-body-md text-light-on-surface">Jatuh tempo: <?= $purchase['due_date'] ? date_id($purchase['due_date']) : '-' ?></span>
      </div>
      <?php if (!empty($purchase['notes'])): ?>
        <div class="sm:col-span-2 flex flex-col gap-gutter-xs pt-gutter-sm border-t border-light-outline-variant">
          <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Catatan</span>
          <p class="font-body text-body-md text-light-on-surface whitespace-pre-line"><?= e($purchase['notes']) ?></p>
        </div>
      <?php endif; ?>
    </section>

    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
      <div class="p-gutter-lg border-b border-light-outline-variant flex flex-wrap items-center justify-between gap-gutter-sm">
        <div>
          <h2 class="font-title text-title-lg text-light-on-surface">Item Pesanan</h2>
          <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id(count($items)) ?> barang · <?= num_id($totalReceivedQty) ?> dari <?= num_id($totalOrdered) ?> unit diterima</p>
        </div>
        <?php if (!$allReceived): ?>
          <span class="font-body text-body-sm text-light-on-surface-variant">Sisa belum tiba: <strong class="text-light-on-surface"><?= num_id(max(0, $totalOrdered - $totalReceivedQty)) ?></strong> unit</span>
        <?php endif; ?>
      </div>
      <div class="overflow-x-auto">
        <table class="data-table">
          <thead>
            <tr>
              <th>Barang</th>
              <th class="text-right">Qty Pesan</th>
              <th class="text-right">Qty Diterima</th>
              <th class="text-right">Sisa</th>
              <?php if ($showCost): ?>
              <th class="text-right">Harga Satuan</th>
              <th class="text-right">Subtotal</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <?php $rem = max(0, (int) $it['qty_ordered'] - (int) $it['qty_received']); ?>
              <tr>
                <td>
                  <div class="flex flex-col">
                    <span class="font-body text-body-md text-light-on-surface"><?= e($it['product_name']) ?></span>
                    <span class="font-mono text-mono-sm text-light-on-surface-variant"><?= e($it['sku']) ?> · <?= e($it['unit_symbol'] ?? '') ?></span>
                  </div>
                </td>
                <td class="text-right tabular-nums"><?= num_id($it['qty_ordered']) ?></td>
                <td class="text-right tabular-nums <?= (int) $it['qty_received'] > 0 ? 'text-light-secondary font-label' : 'text-light-on-surface-variant' ?>"><?= num_id($it['qty_received']) ?></td>
                <td class="text-right tabular-nums <?= $rem > 0 ? 'text-warning font-label' : 'text-light-on-surface-variant' ?>"><?= num_id($rem) ?></td>
                <?php if ($showCost): ?>
                <td class="text-right tabular-nums"><?= rupiah($it['unit_price']) ?></td>
                <td class="text-right tabular-nums"><?= rupiah($it['subtotal']) ?></td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if ($showCost): ?>
      <div class="p-gutter-lg border-t border-light-outline-variant flex flex-col gap-gutter-xs sm:items-end">
        <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-72 font-body text-body-md text-light-on-surface-variant"><span>Subtotal</span><span class="tabular-nums"><?= rupiah($purchase['subtotal']) ?></span></div>
        <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-72 font-body text-body-md text-light-on-surface-variant"><span>Diskon</span><span class="tabular-nums"><?= rupiah($purchase['discount']) ?></span></div>
        <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-72 font-title text-title-lg text-light-on-surface border-t border-light-outline-variant pt-gutter-xs"><span>Total PO</span><span class="tabular-nums"><?= rupiah($purchase['total_amount']) ?></span></div>
      </div>
      <?php endif; ?>
    </section>

    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
      <div class="p-gutter-lg border-b border-light-outline-variant">
        <h2 class="font-title text-title-lg text-light-on-surface">Riwayat Penerimaan Barang</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant">Setiap Penerimaan Barang menambah stok sesuai qty yang diterima.</p>
      </div>
      <?php if ($receipts === []): ?>
        <p class="p-gutter-lg font-body text-body-md text-light-on-surface-variant">Belum ada penerimaan barang untuk PO ini.</p>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="data-table">
            <thead>
              <tr>
                <th>No. Penerimaan</th>
                <th>Tanggal Terima</th>
                <th>Diterima Oleh</th>
                <th class="text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($receipts as $r): ?>
                <tr>
                  <td class="font-mono text-mono-md"><a href="<?= url('receipts.show', ['id' => (int) $r['id']]) ?>" class="text-light-primary hover:underline"><?= e($r['receipt_no']) ?></a></td>
                  <td><?= date_id($r['receipt_date']) ?></td>
                  <td><?= e($r['receiver_name'] ?? '-') ?></td>
                  <td class="text-right">
                    <a href="<?= url('receipts.show', ['id' => (int) $r['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Lihat Penerimaan Barang" aria-label="Lihat Penerimaan Barang <?= e($r['receipt_no']) ?>">
                      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col" id="retur">
      <div class="p-gutter-lg border-b border-light-outline-variant flex flex-wrap items-center justify-between gap-gutter-sm">
        <div>
          <h2 class="font-title text-title-lg text-light-on-surface">Retur ke Supplier (RTS)</h2>
          <p class="font-body text-body-sm text-light-on-surface-variant">Barang keluar dari stok dan nilai retur mengurangi hutang PO ini.</p>
        </div>
        <?php if ($canReturn): ?>
          <a href="<?= url('purchase-returns.create', ['purchase_id' => (int) $purchase['id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-secondary text-light-on-secondary hover:opacity-90 transition-opacity duration-state-change no-print">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">assignment_return</span>
            <span class="font-label text-label-md">Buat Retur</span>
          </a>
        <?php endif; ?>
      </div>
      <?php if (($returns ?? []) === []): ?>
        <p class="p-gutter-lg font-body text-body-md text-light-on-surface-variant">Belum ada retur untuk PO ini.</p>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="data-table">
            <thead>
              <tr>
                <th>No. Retur</th>
                <th>Tanggal</th>
                <th>Alasan</th>
                <th class="text-right">Nilai</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($returns as $r): ?>
                <tr>
                  <td class="font-mono text-mono-md"><a href="<?= url('purchase-returns.show', ['id' => (int) $r['id']]) ?>" class="text-light-primary hover:underline"><?= e($r['return_no']) ?></a></td>
                  <td><?= date_id($r['return_date']) ?></td>
                  <td class="max-w-[220px] truncate" title="<?= e($r['reason'] ?? '') ?>"><?= e(\App\Models\PurchaseReturn::reasonLabel($r['reason']) ?: '—') ?></td>
                  <td class="text-right tabular-nums"><?= rupiah($r['total_amount']) ?></td>
                  <td><?= status_badge(\App\Models\PurchaseReturn::statusLabel($r['status']), \App\Models\PurchaseReturn::statusTone($r['status'])) ?></td>
                  <td class="text-right">
                    <a href="<?= url('purchase-returns.show', ['id' => (int) $r['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Lihat retur" aria-label="Lihat retur <?= e($r['return_no']) ?>">
                      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- Kolom kanan: ringkasan hutang + pembayaran -->
  <?php if ($showCost): ?>
  <div class="flex flex-col gap-gutter-lg">
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
      <h2 class="font-title text-title-lg text-light-on-surface">Ringkasan Tagihan</h2>
      <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Total PO</span><span class="tabular-nums"><?= rupiah($purchase['total_amount']) ?></span></div>
      <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Sudah dibayar</span><span class="tabular-nums text-light-secondary"><?= rupiah($purchase['paid_amount']) ?></span></div>
      <div class="flex items-center justify-between font-title text-title-md pt-gutter-sm border-t border-light-outline-variant <?= $remaining > 0 ? 'text-light-error' : 'text-light-secondary' ?>">
        <span>Sisa hutang</span><span class="tabular-nums"><?= rupiah($remaining) ?></span>
      </div>
      <div class="pt-gutter-xs"><?= payment_status_badge($purchase['payment_status']) ?></div>
    </section>

    <?php if ($canPay && $remaining > 0): ?>
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md no-print" id="bayar">
      <div>
        <h2 class="font-title text-title-lg text-light-on-surface">Catat Pembayaran</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant">Bisa DP, cicilan, atau pelunasan. Pembayaran otomatis tercatat sebagai <strong>kas keluar</strong>.</p>
      </div>
      <?= form_error($errors, 'amount') ?>
      <form method="post" action="<?= url('payments.store') ?>" class="flex flex-col gap-gutter-sm">
        <?= csrf_field() ?>
        <input type="hidden" name="reference_type" value="purchase">
        <input type="hidden" name="reference_id" value="<?= (int) $purchase['id'] ?>">
        <input type="hidden" name="redirect" value="purchase">
        <div>
          <?php $oldAmount = ($old['reference_id'] ?? '') == $purchase['id'] ? ($old['amount'] ?? null) : null; ?>
          <label class="label-base" for="pay-amount">Jumlah Bayar (Rp) <span class="text-light-error">*</span></label>
          <input class="input-base" type="number" id="pay-amount" name="amount" min="1" max="<?= (int) ceil($remaining) ?>" step="1" value="<?= $oldAmount !== null ? e($oldAmount) : (int) round($remaining) ?>" required>
          <p class="mt-1 font-body text-body-sm text-light-on-surface-variant">Maksimal <?= rupiah($remaining) ?>.</p>
        </div>
        <div class="grid grid-cols-2 gap-gutter-sm">
          <div>
            <label class="label-base" for="pay-method">Metode</label>
            <?php $oldMethod = ($old['reference_id'] ?? '') == $purchase['id'] ? ($old['method'] ?? 'cash') : 'cash'; ?>
            <select class="select-base" id="pay-method" name="method">
              <option value="cash"<?= selected('cash', $oldMethod) ?>>Tunai</option>
              <option value="transfer"<?= selected('transfer', $oldMethod) ?>>Transfer</option>
              <option value="qris"<?= selected('qris', $oldMethod) ?>>QRIS</option>
            </select>
          </div>
          <div>
            <label class="label-base" for="pay-date">Tanggal</label>
            <input class="input-base" type="date" id="pay-date" name="payment_date" value="<?= today() ?>" required>
          </div>
        </div>
        <div>
          <?php $oldNotes = ($old['reference_id'] ?? '') == $purchase['id'] ? ($old['notes'] ?? '') : ''; ?>
          <label class="label-base" for="pay-notes">Catatan</label>
          <input class="input-base" type="text" id="pay-notes" name="notes" maxlength="255" value="<?= e($oldNotes) ?>" placeholder="Nomor referensi transfer, dsb.">
        </div>
        <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">payments</span>
          <span class="font-label text-label-lg">Simpan Pembayaran</span>
        </button>
      </form>
    </section>
    <?php endif; ?>

    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
      <h2 class="font-title text-title-lg text-light-on-surface">Riwayat Pembayaran</h2>
      <?php if ($payments === []): ?>
        <p class="font-body text-body-sm text-light-on-surface-variant">Belum ada pembayaran untuk PO ini.</p>
      <?php else: ?>
        <ul class="flex flex-col divide-y divide-light-outline-variant">
          <?php foreach ($payments as $pay): ?>
            <li class="py-gutter-sm flex flex-col gap-gutter-xs">
              <div class="flex items-center justify-between gap-gutter-sm">
                <span class="font-mono text-mono-sm text-light-on-surface"><?= e($pay['payment_no']) ?></span>
                <span class="font-label text-label-md tabular-nums text-light-on-surface"><?= rupiah($pay['amount']) ?></span>
              </div>
              <div class="flex flex-wrap items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant">
                <span><?= date_id($pay['payment_date']) ?></span>
                <span>·</span>
                <span><?= e(\App\Services\PaymentService::methodLabel($pay['method'])) ?></span>
                <span>·</span>
                <?= status_badge(\App\Services\PaymentService::typeLabel($pay['type']), $pay['type'] === 'full' ? 'success' : ($pay['type'] === 'dp' ? 'primary' : 'warning')) ?>
              </div>
              <?php if (!empty($pay['notes'])): ?>
                <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($pay['notes']) ?></span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
  <?php endif; ?>
</div>
