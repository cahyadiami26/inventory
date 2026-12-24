<?php
/**
 * Detail nota retur dari pembeli.
 *
 * @var array $return
 * @var array $items
 * @var bool $canManage
 * @var bool $canPost
 */
use App\Models\SaleReturn;

$isDraft = $return['status'] === 'draft';
$isPosted = $return['status'] === 'posted';
$canSettle = $isPosted && $return['settlement'] === 'none';
$totalQty = 0;
$goodQty = 0;
foreach ($items as $it) {
    $totalQty += (int) $it['qty'];
    if ($it['condition'] === 'good') {
        $goodQty += (int) $it['qty'];
    }
}
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <nav class="flex items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant" aria-label="Breadcrumb">
      <a href="<?= url('returns') ?>" class="hover:text-light-primary">Retur</a>
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
      <span class="text-light-on-surface"><?= e($return['return_no']) ?></span>
    </nav>
    <h1 class="font-headline text-headline-lg text-light-on-surface"><?= e($return['return_no']) ?></h1>
    <div class="flex flex-wrap items-center gap-gutter-sm">
      <?= status_badge(SaleReturn::statusLabel($return['status']), SaleReturn::statusTone($return['status'])) ?>
      <?= status_badge(SaleReturn::settlementLabel($return['settlement']), $return['settlement'] === 'none' ? 'neutral' : 'primary') ?>
      <span class="font-body text-body-sm text-light-on-surface-variant">Dibuat <?= date_id($return['created_at'], true) ?><?= $return['creator_name'] ? ' oleh ' . e($return['creator_name']) : '' ?></span>
    </div>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm no-print">
    <a href="<?= url('print.sale-return', ['id' => (int) $return['id']]) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
      <span class="font-label text-label-lg">Cetak Nota Retur</span>
    </a>
    <a href="<?= url('sales.show', ['id' => (int) $return['sale_id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">receipt_long</span>
      <span class="font-label text-label-md">Lihat Invoice</span>
    </a>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-lg">
  <div class="lg:col-span-2 flex flex-col gap-gutter-lg">
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Buyer</span>
        <span class="font-title text-title-md text-light-on-surface"><?= e($return['buyer_name']) ?></span>
        <span class="font-body text-body-sm text-light-on-surface-variant">Kode: <?= e($return['buyer_code']) ?><?= $return['buyer_phone'] ? ' · Telp: ' . e($return['buyer_phone']) : '' ?></span>
      </div>
      <div class="flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Referensi</span>
        <span class="font-body text-body-md text-light-on-surface">Invoice: <a class="text-light-primary hover:underline font-mono text-mono-md" href="<?= url('sales.show', ['id' => (int) $return['sale_id']]) ?>"><?= e($return['invoice_no']) ?></a></span>
        <span class="font-body text-body-md text-light-on-surface">Tanggal retur: <?= date_id($return['return_date']) ?></span>
        <span class="font-body text-body-md text-light-on-surface">Alasan: <?= e(SaleReturn::reasonLabel($return['reason'])) ?></span>
      </div>
      <?php if (!empty($return['notes'])): ?>
        <div class="sm:col-span-2 flex flex-col gap-gutter-xs pt-gutter-sm border-t border-light-outline-variant">
          <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Catatan</span>
          <p class="font-body text-body-md text-light-on-surface whitespace-pre-line"><?= e($return['notes']) ?></p>
        </div>
      <?php endif; ?>
      <?php if (!empty($return['void_reason'])): ?>
        <div class="sm:col-span-2 flex flex-col gap-gutter-xs pt-gutter-sm border-t border-light-outline-variant">
          <span class="font-label text-label-sm text-light-error uppercase tracking-wider">Alasan Pembatalan</span>
          <p class="font-body text-body-md text-light-on-surface"><?= e($return['void_reason']) ?></p>
        </div>
      <?php endif; ?>
    </section>

    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
      <div class="p-gutter-lg border-b border-light-outline-variant">
        <h2 class="font-title text-title-lg text-light-on-surface">Barang Diretur</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($totalQty) ?> unit · <?= num_id($goodQty) ?> unit kondisi baik masuk stok</p>
      </div>
      <div class="overflow-x-auto">
        <table class="data-table">
          <thead>
            <tr>
              <th>Barang</th>
              <th class="text-right">Qty Retur</th>
              <th>Kondisi</th>
              <th class="text-right">Harga Satuan</th>
              <th class="text-right">Diskon Proporsional</th>
              <th class="text-right">Nilai Retur</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td>
                  <div class="flex flex-col">
                    <span class="font-body text-body-md text-light-on-surface"><?= e($it['product_name']) ?></span>
                    <span class="font-mono text-mono-sm text-light-on-surface-variant"><?= e($it['sku']) ?> · <?= e($it['unit_symbol'] ?? '') ?></span>
                  </div>
                </td>
                <td class="text-right tabular-nums"><?= num_id($it['qty']) ?></td>
                <td><?= status_badge($it['condition'] === 'good' ? 'Baik' : 'Rusak', $it['condition'] === 'good' ? 'success' : 'danger') ?></td>
                <td class="text-right tabular-nums"><?= rupiah($it['unit_price']) ?></td>
                <td class="text-right tabular-nums"><?= rupiah($it['discount_share']) ?></td>
                <td class="text-right tabular-nums font-label"><?= rupiah($it['subtotal']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="p-gutter-lg border-t border-light-outline-variant flex flex-col gap-gutter-xs sm:items-end">
        <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-80 font-title text-title-lg text-light-on-surface"><span>Total Retur</span><span class="tabular-nums"><?= rupiah($return['total_amount']) ?></span></div>
        <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-80 font-body text-body-md text-light-on-surface-variant"><span>Nilai masuk stok (barang baik)</span><span class="tabular-nums"><?= rupiah($return['stock_amount']) ?></span></div>
        <div class="flex items-center justify-between gap-gutter-lg w-full sm:w-80 font-body text-body-md text-light-error"><span>Nilai barang rusak</span><span class="tabular-nums"><?= rupiah((float) $return['total_amount'] - (float) $return['stock_amount']) ?></span></div>
      </div>
    </section>
  </div>

  <div class="flex flex-col gap-gutter-lg">
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
      <h2 class="font-title text-title-md text-light-on-surface">Ringkasan Invoice</h2>
      <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Total invoice</span><span class="tabular-nums"><?= rupiah($return['sale_total']) ?></span></div>
      <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Sudah dibayar</span><span class="tabular-nums"><?= rupiah($return['sale_paid']) ?></span></div>
      <div class="flex items-center justify-between font-body text-body-md text-light-error"><span>Total retur</span><span class="tabular-nums"><?= rupiah($return['sale_return_amount']) ?></span></div>
      <div class="flex items-center justify-between font-title text-title-md text-light-on-surface border-t border-light-outline-variant pt-gutter-xs"><span>Sisa piutang</span><span class="tabular-nums"><?= rupiah(max(0, (float) $return['sale_total'] - (float) $return['sale_return_amount'] - (float) $return['sale_paid'])) ?></span></div>
    </section>

    <?php if ($canPost && $isDraft): ?>
      <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
        <h2 class="font-title text-title-md text-light-on-surface">Posting Retur</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant">Setelah diposting: stok barang baik bertambah, piutang berkurang, dan komisi sales menyesuaikan.</p>
        <form method="post" action="<?= url('sale-returns.post') ?>" onsubmit="return confirm('Posting retur ini? Stok & piutang akan berubah.');">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $return['id'] ?>">
          <button type="submit" class="w-full inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">publish</span>
            <span class="font-label text-label-lg">Posting Retur</span>
          </button>
        </form>
        <?php if ($canManage): ?>
          <form method="post" action="<?= url('sale-returns.delete') ?>" onsubmit="return confirm('Hapus draft retur ini?');">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $return['id'] ?>">
            <button type="submit" class="w-full inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-error border border-light-outline-variant hover:bg-light-error-container">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
              <span class="font-label text-label-md">Hapus Draft</span>
            </button>
          </form>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($canSettle): ?>
      <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
        <h2 class="font-title text-title-md text-light-on-surface">Penyelesaian</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant">Invoice sudah dibayar? Pilih uang kembali (kas keluar) atau kredit buyer untuk invoice berikutnya.</p>
        <form method="post" action="<?= url('sale-returns.settle') ?>" class="flex flex-col gap-gutter-sm">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $return['id'] ?>">
          <div>
            <label class="label-base" for="settlement">Jenis Penyelesaian</label>
            <select class="select-base" id="settlement" name="settlement">
              <option value="buyer_credit">Kredit buyer (tanpa kas)</option>
              <option value="cash_refund">Uang kembali (kas keluar)</option>
            </select>
          </div>
          <div class="grid grid-cols-2 gap-gutter-sm">
            <div>
              <label class="label-base" for="method">Metode</label>
              <select class="select-base" id="method" name="method">
                <option value="cash">Tunai</option>
                <option value="transfer">Transfer</option>
                <option value="qris">QRIS</option>
              </select>
            </div>
            <div>
              <label class="label-base" for="settle_date">Tanggal</label>
              <input class="input-base" type="date" id="settle_date" name="settle_date" value="<?= today() ?>">
            </div>
          </div>
          <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-secondary text-light-on-secondary hover:opacity-90">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">task_alt</span>
            <span class="font-label text-label-md">Simpan Penyelesaian</span>
          </button>
        </form>
      </section>
    <?php endif; ?>

    <?php if ($canPost && $isPosted && $return['settlement'] === 'none'): ?>
      <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
        <h2 class="font-title text-title-md text-light-on-surface">Batalkan Retur</h2>
        <form method="post" action="<?= url('sale-returns.void') ?>" class="flex flex-col gap-gutter-sm" onsubmit="return confirm('Batalkan retur ini? Stok & piutang dikembalikan.');">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $return['id'] ?>">
          <input class="input-base" name="void_reason" placeholder="Alasan pembatalan (wajib)" maxlength="255" required>
          <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-error border border-light-outline-variant hover:bg-light-error-container">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">undo</span>
            <span class="font-label text-label-md">Batalkan Retur</span>
          </button>
        </form>
      </section>
    <?php endif; ?>
  </div>
</div>
