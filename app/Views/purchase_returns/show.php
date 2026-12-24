<?php
/**
 * Detail nota retur ke supplier.
 *
 * @var array $return
 * @var array $items
 * @var bool $canManage
 * @var bool $canPost
 */
use App\Models\PurchaseReturn;

$isDraft = $return['status'] === 'draft';
$isPosted = $return['status'] === 'posted';
$canSettle = $isPosted && $return['settlement'] === 'none';
$totalQty = 0;
foreach ($items as $it) {
    $totalQty += (int) $it['qty'];
}
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <nav class="flex items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant" aria-label="Breadcrumb">
      <a href="<?= url('purchase-returns') ?>" class="hover:text-light-primary">Retur</a>
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
      <span class="text-light-on-surface"><?= e($return['return_no']) ?></span>
    </nav>
    <h1 class="font-headline text-headline-lg text-light-on-surface"><?= e($return['return_no']) ?></h1>
    <div class="flex flex-wrap items-center gap-gutter-sm">
      <?= status_badge(PurchaseReturn::statusLabel($return['status']), PurchaseReturn::statusTone($return['status'])) ?>
      <?= status_badge(PurchaseReturn::settlementLabel($return['settlement']), $return['settlement'] === 'none' ? 'neutral' : 'primary') ?>
      <span class="font-body text-body-sm text-light-on-surface-variant">Dibuat <?= date_id($return['created_at'], true) ?><?= $return['creator_name'] ? ' oleh ' . e($return['creator_name']) : '' ?></span>
    </div>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm no-print">
    <a href="<?= url('print.purchase-return', ['id' => (int) $return['id']]) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
      <span class="font-label text-label-lg">Cetak Nota Retur</span>
    </a>
    <a href="<?= url('purchases.show', ['id' => (int) $return['purchase_id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">shopping_cart</span>
      <span class="font-label text-label-md">Lihat PO</span>
    </a>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-lg">
  <div class="lg:col-span-2 flex flex-col gap-gutter-lg">
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Supplier</span>
        <span class="font-title text-title-md text-light-on-surface"><?= e($return['supplier_name']) ?></span>
        <span class="font-body text-body-sm text-light-on-surface-variant">Kode: <?= e($return['supplier_code']) ?><?= $return['supplier_phone'] ? ' · Telp: ' . e($return['supplier_phone']) : '' ?></span>
      </div>
      <div class="flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Referensi</span>
        <span class="font-body text-body-md text-light-on-surface">PO: <a class="text-light-primary hover:underline font-mono text-mono-md" href="<?= url('purchases.show', ['id' => (int) $return['purchase_id']]) ?>"><?= e($return['purchase_no']) ?></a></span>
        <span class="font-body text-body-md text-light-on-surface">Tanggal retur: <?= date_id($return['return_date']) ?></span>
        <span class="font-body text-body-md text-light-on-surface">Alasan: <?= e(PurchaseReturn::reasonLabel($return['reason'])) ?></span>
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
        <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($totalQty) ?> unit dikembalikan ke supplier</p>
      </div>
      <div class="overflow-x-auto">
        <table class="data-table">
          <thead>
            <tr>
              <th>Barang</th>
              <th class="text-right">Qty Retur</th>
              <th>Kondisi</th>
              <th class="text-right">Harga Beli</th>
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
      </div>
    </section>
  </div>

  <div class="flex flex-col gap-gutter-lg">
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
      <h2 class="font-title text-title-md text-light-on-surface">Ringkasan PO</h2>
      <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Total PO</span><span class="tabular-nums"><?= rupiah($return['purchase_total']) ?></span></div>
      <div class="flex items-center justify-between font-body text-body-md text-light-on-surface-variant"><span>Sudah dibayar</span><span class="tabular-nums"><?= rupiah($return['purchase_paid']) ?></span></div>
      <div class="flex items-center justify-between font-body text-body-md text-light-error"><span>Total retur</span><span class="tabular-nums"><?= rupiah($return['purchase_return_amount']) ?></span></div>
      <div class="flex items-center justify-between font-title text-title-md text-light-on-surface border-t border-light-outline-variant pt-gutter-xs"><span>Sisa hutang</span><span class="tabular-nums"><?= rupiah(max(0, (float) $return['purchase_total'] - (float) $return['purchase_return_amount'] - (float) $return['purchase_paid'])) ?></span></div>
    </section>

    <?php if ($canPost && $isDraft): ?>
      <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
        <h2 class="font-title text-title-md text-light-on-surface">Posting Retur</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant">Setelah diposting: stok berkurang dan hutang ke supplier turun sebesar nilai retur.</p>
        <form method="post" action="<?= url('purchase-returns.post') ?>" onsubmit="return confirm('Posting retur ini? Stok & hutang akan berubah.');">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $return['id'] ?>">
          <button type="submit" class="w-full inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">publish</span>
            <span class="font-label text-label-lg">Posting Retur</span>
          </button>
        </form>
        <?php if ($canManage): ?>
          <form method="post" action="<?= url('purchase-returns.delete') ?>" onsubmit="return confirm('Hapus draft retur ini?');">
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
        <p class="font-body text-body-sm text-light-on-surface-variant">PO sudah dibayar? Pilih uang kembali dari supplier (kas masuk) atau kredit supplier untuk PO berikutnya.</p>
        <form method="post" action="<?= url('purchase-returns.settle') ?>" class="flex flex-col gap-gutter-sm">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $return['id'] ?>">
          <div>
            <label class="label-base" for="settlement">Jenis Penyelesaian</label>
            <select class="select-base" id="settlement" name="settlement">
              <option value="supplier_credit">Kredit supplier (tanpa kas)</option>
              <option value="cash_refund">Uang kembali (kas masuk)</option>
            </select>
          </div>
          <div class="grid grid-cols-2 gap-gutter-sm">
            <div>
              <label class="label-base" for="method">Metode</label>
              <select class="select-base" id="method" name="method">
                <option value="transfer">Transfer</option>
                <option value="cash">Tunai</option>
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
        <form method="post" action="<?= url('purchase-returns.void') ?>" class="flex flex-col gap-gutter-sm" onsubmit="return confirm('Batalkan retur ini? Stok & hutang dikembalikan.');">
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
