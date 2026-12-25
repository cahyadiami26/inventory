<?php
/**
 * Detail Invoice Penjualan: item, status pengiriman, riwayat surat jalan, piutang & pembayaran.
 *
 * @var array $sale
 * @var array $items
 * @var array $payments
 * @var array $deliveries
 * @var bool $canManage
 * @var bool $canPay
 * @var bool $canDeliver
 * @var array $returns
 * @var bool $canReturn
 * @var bool $canPostReturn
 * @var array $commission
 * @var bool $canSeeCommission
 * @var array $old
 * @var array $errors
 */
$remaining = max(0, (float) $sale['total_amount'] - (float) $sale['paid_amount']);
$deliveryBadge = static function (?string $status): string {
    return match ($status) {
        'delivered' => status_badge('Terkirim Lengkap', 'success'),
        'partial'   => status_badge('Terkirim Sebagian', 'warning'),
        default     => status_badge('Menunggu Kirim', 'neutral'),
    };
};
$allDelivered = $sale['delivery_status'] === 'delivered';
$totalOrdered = 0;
$totalDeliveredQty = 0;
foreach ($items as $it) {
    $totalOrdered += (int) $it['qty'];
    $totalDeliveredQty += (int) $it['qty_delivered'];
}
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <nav class="flex items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant" aria-label="Breadcrumb">
      <a href="<?= url('sales') ?>" class="hover:text-light-primary">Penjualan &amp; Invoice</a>
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
      <span class="text-light-on-surface"><?= e($sale['invoice_no']) ?></span>
    </nav>
    <h1 class="font-headline text-headline-lg text-light-on-surface"><?= e($sale['invoice_no']) ?></h1>
    <div class="flex flex-wrap items-center gap-gutter-sm">
      <?= $deliveryBadge($sale['delivery_status']) ?>
      <?= payment_status_badge($sale['payment_status']) ?>
      <span class="font-body text-body-sm text-light-on-surface-variant">Dibuat <?= date_id($sale['created_at'], true) ?><?= $sale['creator_name'] ? ' oleh ' . e($sale['creator_name']) : '' ?></span>
    </div>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm no-print">
    <a href="<?= url('print.invoice', ['id' => (int) $sale['id']]) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
      <span class="font-label text-label-lg">Cetak Invoice</span>
    </a>
    <?php if ($canDeliver && !$allDelivered): ?>
      <a href="<?= url('deliveries.create', ['sale_id' => (int) $sale['id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-secondary text-light-on-secondary hover:opacity-90 transition-opacity duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">local_shipping</span>
        <span class="font-label text-label-lg">Kirim Barang (Surat Jalan)</span>
      </a>
    <?php endif; ?>
    <?php if ($canManage && $sale['delivery_status'] === 'pending'): ?>
      <a href="<?= url('sales', ['edit' => (int) $sale['id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
        <span class="font-label text-label-md">Ubah Invoice</span>
      </a>
    <?php endif; ?>
    <a href="<?= url('sales') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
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
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Buyer / Pelanggan</span>
        <span class="font-title text-title-md text-light-on-surface"><?= e($sale['buyer_name']) ?></span>
        <span class="font-body text-body-sm text-light-on-surface-variant">Kode: <?= e($sale['buyer_code']) ?> · <?= $sale['buyer_type'] === 'grosir' ? 'Grosir' : 'Retail' ?><?= $sale['buyer_phone'] ? ' · Telp: ' . e($sale['buyer_phone']) : '' ?></span>
        <?php if (!empty($sale['buyer_address'])): ?>
          <span class="font-body text-body-sm text-light-on-surface-variant">Alamat: <?= e($sale['buyer_address']) ?></span>
        <?php endif; ?>
      </div>
      <div class="flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Tanggal &amp; Tipe Harga</span>
        <span class="font-body text-body-md text-light-on-surface">Invoice: <?= date_id($sale['sale_date']) ?></span>
        <span class="font-body text-body-md text-light-on-surface">Jatuh tempo: <?= $sale['due_date'] ? date_id($sale['due_date']) : '-' ?></span>
        <span class="font-body text-body-md text-light-on-surface">Tipe harga: <?= $sale['price_type'] === 'grosir' ? 'Grosir' : 'Retail' ?></span>
      </div>
      <?php if (!empty($sale['notes'])): ?>
        <div class="sm:col-span-2 flex flex-col gap-gutter-xs pt-gutter-sm border-t border-light-outline-variant">
          <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Catatan</span>
          <p class="font-body text-body-md text-light-on-surface whitespace-pre-line"><?= e($sale['notes']) ?></p>
        </div>
      <?php endif; ?>
    </section>

    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
      <div class="p-gutter-lg border-b border-light-outline-variant flex flex-wrap items-center justify-between gap-gutter-sm">
        <div>
          <h2 class="font-title text-title-lg text-light-on-surface">Item Penjualan</h2>
          <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id(count($items)) ?> barang · <?= num_id($totalDeliveredQty) ?> dari <?= num_id($totalOrdered) ?> unit terkirim</p>
        </div>
        <?php if (!$allDelivered): ?>
          <span class="font-body text-body-sm text-light-on-surface-variant">Sisa belum dikirim: <strong class="text-light-on-surface"><?= num_id(max(0, $totalOrdered - $totalDeliveredQty)) ?></strong> unit</span>
        <?php endif; ?>
      </div>
      <div class="overflow-x-auto">
        <table class="data-table">
          <thead>
            <tr>
              <th>Barang</th>
              <th class="text-right">Qty</th>
              <th class="text-right">Terkirim</th>
              <th class="text-right">Sisa</th>
              <th class="text-right">Harga Satuan</th>
              <th class="text-right">Diskon / Unit</th>
              <th class="text-right">Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <?php $rem = max(0, (int) $it['qty'] - (int) $it['qty_delivered']); ?>
              <tr>
                <td>
                  <div class="flex flex-col">
                    <span class="font-body text-body-md text-light-on-surface"><?= e($it['product_name']) ?></span>
                    <span class="font-mono text-mono-sm text-light-on-surface-variant"><?= e($it['sku']) ?> · <?= e($it['unit_symbol'] ?? '') ?></span>
                  </div>
                </td>
                <td class="text-right tabular-nums"><?= num_id($it['qty']) ?></td>
                <td class="text-right tabular-nums <?= (int) $it['qty_delivered'] > 0 ? 'text-light-secondary font-label' : 'text-light-on-surface-variant' ?>"><?= num_id($it['qty_delivered']) ?></td>
                <td class="text-right tabular-nums <?= $rem > 0 ? 'text-warning font-label' : 'text-light-on-surface-variant' ?>"><?= num_id($rem) ?></td>
                <td class="text-right tabular-nums"><?= rupiah($it['unit_price']) ?></td>
                <?php $unitDiscount = \App\Models\Sale::unitDiscount($it); ?>
                <td class="text-right tabular-nums <?= $unitDiscount > 0 ? 'text-light-error' : 'text-light-on-surface-variant' ?>"><?= $unitDiscount > 0 ? '− ' . rupiah($unitDiscount) : '—' ?></td>
                <td class="text-right tabular-nums"><?= rupiah($it['subtotal']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="p-gutter-lg border-t border-light-outline-variant flex flex-col gap-gutter-xs sm:items-end">
        <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-72 font-body text-body-md text-light-on-surface-variant"><span>Subtotal</span><span class="tabular-nums"><?= rupiah($sale['subtotal']) ?></span></div>
        <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-72 font-body text-body-md text-light-on-surface-variant"><span>Diskon Item</span><span class="tabular-nums">− <?= rupiah($sale['item_discount'] ?? 0) ?></span></div>
        <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-72 font-body text-body-md text-light-on-surface-variant"><span>Diskon Invoice</span><span class="tabular-nums">− <?= rupiah($sale['discount']) ?></span></div>
        <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-72 font-title text-title-lg text-light-on-surface border-t border-light-outline-variant pt-gutter-xs"><span>Total Invoice</span><span class="tabular-nums"><?= rupiah($sale['total_amount']) ?></span></div>
        <?php if ((float) ($sale['return_amount'] ?? 0) > 0): ?>
          <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-72 font-body text-body-md text-light-error"><span>Retur (posted)</span><span class="tabular-nums">− <?= rupiah($sale['return_amount']) ?></span></div>
          <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-72 font-body text-body-md text-light-on-surface"><span>Netto setelah retur</span><span class="tabular-nums"><?= rupiah(max(0, (float) $sale['total_amount'] - (float) $sale['return_amount'])) ?></span></div>
        <?php endif; ?>
      </div>
    </section>

    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
      <div class="p-gutter-lg border-b border-light-outline-variant">
        <h2 class="font-title text-title-lg text-light-on-surface">Riwayat Surat Jalan</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant">Setiap surat jalan mengurangi stok sesuai qty yang dikirim.</p>
      </div>
      <?php if ($deliveries === []): ?>
        <p class="p-gutter-lg font-body text-body-md text-light-on-surface-variant">Belum ada surat jalan untuk invoice ini.</p>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="data-table">
            <thead>
              <tr>
                <th>No. Surat Jalan</th>
                <th>Tanggal Kirim</th>
                <th>Supir</th>
                <th>Kendaraan</th>
                <th class="text-right">Total Qty</th>
                <th class="text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($deliveries as $d): ?>
                <tr>
                  <td class="font-mono text-mono-md"><a href="<?= url('deliveries.show', ['id' => (int) $d['id']]) ?>" class="text-light-primary hover:underline"><?= e($d['do_no']) ?></a></td>
                  <td><?= date_id($d['delivery_date']) ?></td>
                  <td><?= e($d['driver_name'] ?? '-') ?></td>
                  <td><?= e($d['vehicle_no'] ?? '-') ?></td>
                  <td class="text-right tabular-nums"><?= num_id($d['total_qty']) ?></td>
                  <td class="text-right">
                    <a href="<?= url('deliveries.show', ['id' => (int) $d['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Lihat surat jalan" aria-label="Lihat surat jalan <?= e($d['do_no']) ?>">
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
          <h2 class="font-title text-title-lg text-light-on-surface">Retur dari Pembeli (RTP)</h2>
          <p class="font-body text-body-sm text-light-on-surface-variant">Barang kembali masuk stok (kondisi baik) dan nilai retur mengurangi piutang invoice ini.</p>
        </div>
        <?php if ($canReturn): ?>
          <a href="<?= url('sale-returns.create', ['sale_id' => (int) $sale['id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-secondary text-light-on-secondary hover:opacity-90 transition-opacity duration-state-change no-print">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">assignment_return</span>
            <span class="font-label text-label-md">Buat Retur</span>
          </a>
        <?php endif; ?>
      </div>
      <?php if ($returns === []): ?>
        <p class="p-gutter-lg font-body text-body-md text-light-on-surface-variant">Belum ada retur untuk invoice ini.</p>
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
                  <td class="font-mono text-mono-md"><a href="<?= url('sale-returns.show', ['id' => (int) $r['id']]) ?>" class="text-light-primary hover:underline"><?= e($r['return_no']) ?></a></td>
                  <td><?= date_id($r['return_date']) ?></td>
                  <td class="max-w-[220px] truncate" title="<?= e($r['reason'] ?? '') ?>"><?= e($r['reason'] ?: '—') ?></td>
                  <td class="text-right tabular-nums"><?= rupiah($r['total_amount']) ?></td>
                  <td><?= status_badge(\App\Models\SaleReturn::statusLabel($r['status']), \App\Models\SaleReturn::statusTone($r['status'])) ?></td>
                  <td class="text-right">
                    <a href="<?= url('sale-returns.show', ['id' => (int) $r['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Lihat retur" aria-label="Lihat retur <?= e($r['return_no']) ?>">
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

  <!-- Kolom kanan: ringkasan piutang + pembayaran -->
  <div class="flex flex-col gap-gutter-lg">
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
      <h2 class="font-title text-title-lg text-light-on-surface">Ringkasan Tagihan</h2>
      <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Total Invoice</span><span class="tabular-nums"><?= rupiah($sale['total_amount']) ?></span></div>
      <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Sudah dibayar</span><span class="tabular-nums text-light-secondary"><?= rupiah($sale['paid_amount']) ?></span></div>
      <div class="flex items-center justify-between font-title text-title-md pt-gutter-sm border-t border-light-outline-variant <?= $remaining > 0 ? 'text-light-error' : 'text-light-secondary' ?>">
        <span>Sisa piutang</span><span class="tabular-nums"><?= rupiah($remaining) ?></span>
      </div>
      <div class="pt-gutter-xs"><?= payment_status_badge($sale['payment_status']) ?></div>
    </section>

    <?php if ($canPay && $remaining > 0): ?>
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md no-print" id="bayar">
      <div>
        <h2 class="font-title text-title-lg text-light-on-surface">Terima Pembayaran</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant">Bisa DP, cicilan, atau pelunasan. Pembayaran otomatis tercatat sebagai <strong>kas masuk</strong>.</p>
      </div>
      <?= form_error($errors, 'amount') ?>
      <form method="post" action="<?= url('payments.store') ?>" class="flex flex-col gap-gutter-sm">
        <?= csrf_field() ?>
        <input type="hidden" name="reference_type" value="sale">
        <input type="hidden" name="reference_id" value="<?= (int) $sale['id'] ?>">
        <input type="hidden" name="redirect" value="sale">
        <div>
          <?php $oldAmount = ($old['reference_id'] ?? '') == $sale['id'] ? ($old['amount'] ?? null) : null; ?>
          <label class="label-base" for="pay-amount">Jumlah Bayar (Rp) <span class="text-light-error">*</span></label>
          <input class="input-base" type="number" id="pay-amount" name="amount" min="1" max="<?= (int) ceil($remaining) ?>" step="1" value="<?= $oldAmount !== null ? e($oldAmount) : (int) round($remaining) ?>" required>
          <p class="mt-1 font-body text-body-sm text-light-on-surface-variant">Maksimal <?= rupiah($remaining) ?>.</p>
        </div>
        <div class="grid grid-cols-2 gap-gutter-sm">
          <div>
            <?php $oldMethod = ($old['reference_id'] ?? '') == $sale['id'] ? ($old['method'] ?? 'cash') : 'cash'; ?>
            <label class="label-base" for="pay-method">Metode</label>
            <select class="select-base" id="pay-method" name="method">
              <option value="cash"<?= selected('cash', $oldMethod) ?>>Tunai</option>
              <option value="transfer"<?= selected('transfer', $oldMethod) ?>>Transfer</option>
              <option value="qris"<?= selected('qris', $oldMethod) ?>>QRIS</option>
            </select>
          </div>
          <div>
            <?php $oldDate = ($old['reference_id'] ?? '') == $sale['id'] ? ($old['payment_date'] ?? today()) : today(); ?>
            <label class="label-base" for="pay-date">Tanggal</label>
            <input class="input-base" type="date" id="pay-date" name="payment_date" value="<?= e($oldDate) ?>" required>
          </div>
        </div>
        <div>
          <?php $oldNotes = ($old['reference_id'] ?? '') == $sale['id'] ? ($old['notes'] ?? '') : ''; ?>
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

    <?php if (($commission['enabled'] ?? false) && ($canSeeCommission ?? false)): ?>
      <?php
      $netto = \App\Services\CommissionService::netTotal($sale);
      $rate = $sale['commission_rate'] !== null ? (float) $sale['commission_rate'] : (float) ($sale['sales_person_rate'] ?? $commission['rate_default'] ?? 0);
      $earned = \App\Services\CommissionService::earnedForSale($sale, (float) ($commission['round_to'] ?? 0));
      ?>
      <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
        <h2 class="font-title text-title-lg text-light-on-surface">Komisi Sales</h2>
        <?php if (empty($sale['sales_person_id'])): ?>
          <p class="font-body text-body-sm text-light-on-surface-variant">Invoice ini tidak memiliki sales person.</p>
        <?php else: ?>
          <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Sales</span><span class="text-light-on-surface"><?= e($sale['sales_person_name'] ?? '-') ?> (<?= e($sale['sales_person_code'] ?? '-') ?>)</span></div>
          <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Mode</span><span class="text-light-on-surface"><?= e(\App\Services\CommissionService::modeLabel($sale['commission_mode'] ?? $commission['mode'])) ?></span></div>
          <?php if (($sale['commission_mode'] ?? '') === \App\Services\CommissionService::MODE_FIXED): ?>
            <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Nominal</span><span class="text-light-on-surface tabular-nums"><?= rupiah(\App\Services\CommissionService::fixedForSale($sale)) ?><?= $sale['commission_source'] === 'invoice' ? ' (manual)' : ' (global)' ?></span></div>
          <?php else: ?>
            <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Rate</span><span class="text-light-on-surface tabular-nums"><?= num_id($rate, 2) ?>%<?= $sale['commission_source'] === 'invoice' ? ' (khusus)' : '' ?></span></div>
            <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Dasar (<?= e(\App\Services\CommissionService::baseLabel($sale['commission_base'] ?? ($commission['base'] ?? 'net'))) ?>)</span><span class="tabular-nums"><?= rupiah(\App\Services\CommissionService::baseForSale($sale)) ?></span></div>
          <?php endif; ?>
          <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Netto diterima</span><span class="tabular-nums"><?= rupiah($netto) ?></span></div>
          <?php
          $commissionPaid = (float) ($commissionPaid ?? 0);
          $commissionRemaining = max(0, $earned - $commissionPaid);
          $commissionStatus = \App\Models\CommissionPayout::invoiceStatus($earned, $commissionPaid);
          ?>
          <div class="flex items-center justify-between font-title text-title-md pt-gutter-sm border-t border-light-outline-variant text-light-secondary"><span>Komisi</span><span class="tabular-nums"><?= rupiah($earned) ?></span></div>
          <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Sudah dibayar</span><span class="tabular-nums"><?= rupiah($commissionPaid) ?></span></div>
          <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Sisa komisi</span><span class="tabular-nums <?= $commissionRemaining > 0 ? 'text-warning font-label' : '' ?>"><?= rupiah($commissionRemaining) ?></span></div>
          <div><?= status_badge(\App\Models\CommissionPayout::statusLabel($commissionStatus), \App\Models\CommissionPayout::statusTone($commissionStatus)) ?></div>
          <a href="<?= url('commissions', ['q' => $sale['invoice_no']]) ?>" class="inline-flex items-center gap-gutter-xs font-label text-label-md text-light-primary hover:underline">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">price_check</span>
            Lihat status pembayaran komisi
          </a>
          <?php if (($canManageCommission ?? false) && $commissionRemaining > 0): ?>
            <a href="<?= url('commissions.create', ['sales_person_id' => (int) $sale['sales_person_id'], 'sale_id' => (int) $sale['id']]) ?>" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
              <span class="material-symbols-outlined text-[16px]" aria-hidden="true">payments</span>
              <span class="font-label text-label-md">Catat Pembayaran Komisi</span>
            </a>
          <?php endif; ?>
          <?php if (($sale['commission_mode'] ?? '') === 'on_paid' && $sale['payment_status'] !== 'paid'): ?>
            <p class="font-body text-body-sm text-light-on-surface-variant">Mode <em>Saat lunas</em>: komisi baru diakui setelah invoice lunas.</p>
          <?php endif; ?>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
      <h2 class="font-title text-title-lg text-light-on-surface">Riwayat Pembayaran</h2>
      <?php if ($payments === []): ?>
        <p class="font-body text-body-sm text-light-on-surface-variant">Belum ada pembayaran untuk invoice ini.</p>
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
</div>
