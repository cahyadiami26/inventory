<?php
/**
 * Detail pembayaran komisi + aksi cetak struk & hapus (koreksi).
 *
 * @var array $payout
 * @var array $items
 * @var bool $canManage
 */
use App\Models\CommissionPayout;

$totalEarned = 0.0;
$totalPaidThis = 0.0;
foreach ($items as $item) {
    $totalEarned += (float) $item['commission_earned'];
    $totalPaidThis += (float) $item['amount'];
}
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <nav class="flex items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant" aria-label="Breadcrumb">
      <a href="<?= url('commissions') ?>" class="hover:text-light-primary">Komisi Sales</a>
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
      <span class="text-light-on-surface"><?= e($payout['payout_no']) ?></span>
    </nav>
    <h1 class="font-headline text-headline-lg text-light-on-surface"><?= e($payout['payout_no']) ?></h1>
    <p class="font-body text-body-md text-light-on-surface-variant">
      Bukti pembayaran komisi untuk <strong class="text-light-on-surface"><?= e($payout['sales_person_name']) ?></strong>
      (<?= e($payout['sales_person_code']) ?>) tanggal <?= date_id($payout['payout_date']) ?>.
    </p>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm">
    <a href="<?= url('commissions') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
      <span class="font-label text-label-md">Kembali</span>
    </a>
    <a href="<?= url('print.commission', ['id' => (int) $payout['id']]) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
      <span class="font-label text-label-lg">Cetak Struk</span>
    </a>
    <a href="<?= url('print.commission', ['id' => (int) $payout['id'], 'download' => '1']) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-secondary text-light-on-secondary hover:opacity-90 transition-opacity">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
      <span class="font-label text-label-lg">Unduh PDF</span>
    </a>
    <?php if ($canManage): ?>
      <form method="post" action="<?= url('commissions.delete', ['id' => (int) $payout['id']]) ?>" onsubmit="return confirm('Hapus pembayaran komisi ini? Kas keluar terkait juga akan dihapus.');">
        <?= csrf_field() ?>
        <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-error-container text-light-on-error-container font-label text-label-md hover:opacity-90 transition-opacity">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
          Hapus
        </button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-gutter-lg">
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Dibayar</span>
    <span class="font-display text-display-lg-mobile text-light-secondary tabular-nums"><?= rupiah($payout['total_amount']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant"><?= num_id(count($items)) ?> invoice dalam dokumen ini</span>
  </section>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Sales Person</span>
    <span class="font-title text-title-lg text-light-on-surface"><?= e($payout['sales_person_name']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($payout['sales_person_code']) ?><?= $payout['sales_person_phone'] ? ' · ' . e($payout['sales_person_phone']) : '' ?></span>
  </section>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Dokumen</span>
    <span class="font-title text-title-lg text-light-on-surface"><?= date_id($payout['payout_date']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant">Dicatat <?= date_id($payout['created_at'], true) ?><?= $payout['creator_name'] ? ' oleh ' . e($payout['creator_name']) : '' ?></span>
  </section>
</div>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg border-b border-light-outline-variant">
    <h2 class="font-title text-title-lg text-light-on-surface">Rincian Komisi per Invoice</h2>
    <p class="font-body text-body-sm text-light-on-surface-variant">Nilai komisi dan sisa di bawah adalah snapshot saat pembayaran ini dicatat.</p>
  </div>
  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Invoice</th>
          <th>Buyer</th>
          <th class="text-right">Komisi Invoice</th>
          <th class="text-right">Dibayar Sebelumnya</th>
          <th class="text-right">Dibayar Ini</th>
          <th class="text-right">Sisa Setelah</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <?php $status = CommissionPayout::invoiceStatus((float) $item['commission_earned'], (float) $item['paid_before'] + (float) $item['amount']); ?>
          <tr>
            <td>
              <a href="<?= url('sales.show', ['id' => (int) $item['sale_id']]) ?>" class="font-mono text-mono-sm text-light-primary hover:underline"><?= e($item['invoice_no']) ?></a>
              <span class="block font-body text-body-sm text-light-on-surface-variant"><?= date_id($item['sale_date']) ?></span>
            </td>
            <td><?= e($item['buyer_name']) ?></td>
            <td class="text-right tabular-nums"><?= rupiah($item['commission_earned']) ?></td>
            <td class="text-right tabular-nums"><?= rupiah($item['paid_before']) ?></td>
            <td class="text-right tabular-nums font-label"><?= rupiah($item['amount']) ?></td>
            <td class="text-right tabular-nums <?= (float) $item['remaining_after'] > 0 ? 'text-warning' : 'text-light-secondary' ?>"><?= rupiah($item['remaining_after']) ?></td>
            <td><?= status_badge(CommissionPayout::statusLabel($status), CommissionPayout::statusTone($status)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="2" class="font-label">Total</td>
          <td class="text-right tabular-nums"><?= rupiah($totalEarned) ?></td>
          <td></td>
          <td class="text-right tabular-nums font-label text-light-secondary"><?= rupiah($totalPaidThis) ?></td>
          <td></td>
          <td></td>
        </tr>
      </tfoot>
    </table>
  </div>
</section>

<?php if (($payout['notes'] ?? '') !== ''): ?>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg">
    <h2 class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Catatan</h2>
    <p class="font-body text-body-md text-light-on-surface mt-gutter-xs whitespace-pre-line"><?= e($payout['notes']) ?></p>
  </section>
<?php endif; ?>
