<?php
/**
 * Daftar Surat Jalan (SJ).
 *
 * @var array $deliveries
 * @var array $pagination
 * @var string $search
 * @var int $saleId
 */
$filterQuery = array_filter([
    'q' => $search,
    'sale_id' => $saleId > 0 ? $saleId : null,
], static fn ($v) => $v !== null && $v !== '');
$canDeliver = \App\Core\Auth::can('deliveries.manage');
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Surat Jalan</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Catat pengiriman barang ke buyer. Setiap surat jalan otomatis mengurangi stok dan mengubah status invoice. <strong>Tanpa harga jual.</strong></p>
  </div>
  <?php if ($canDeliver): ?>
    <a href="<?= url('deliveries.create') ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change no-print">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
      <span class="font-label text-label-lg">Kirim Barang</span>
    </a>
  <?php endif; ?>
</div>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg flex flex-col gap-gutter-md border-b border-light-outline-variant">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Riwayat Pengiriman</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($pagination['total']) ?> surat jalan ditemukan</p>
    </div>
    <form method="get" action="<?= base_url() ?>/index.php" class="flex flex-wrap items-end gap-gutter-sm">
      <input type="hidden" name="r" value="deliveries">
      <div class="flex-1 min-w-[200px]">
        <label class="label-base" for="f-q">Cari</label>
        <input class="input-base" type="search" id="f-q" name="q" value="<?= e($search) ?>" placeholder="No. SJ, No. invoice, atau buyer...">
      </div>
      <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
        <span class="font-label text-label-md">Cari</span>
      </button>
      <?php if ($filterQuery !== []): ?>
        <a href="<?= url('deliveries') ?>" class="inline-flex items-center px-gutter-sm py-gutter-sm font-label text-label-md text-light-primary">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>No. Surat Jalan</th>
          <th>Tanggal Kirim</th>
          <th>No. Invoice</th>
          <th>Buyer</th>
          <th>Supir</th>
          <th>Kendaraan</th>
          <th class="text-right">Total Qty</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($deliveries === []): ?>
          <tr><td colspan="8" class="text-center text-light-on-surface-variant py-8"><?= $filterQuery !== [] ? 'Tidak ada surat jalan yang cocok.' : 'Belum ada surat jalan. Klik "Kirim Barang" untuk memproses invoice.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($deliveries as $d): ?>
          <tr>
            <td class="font-mono text-mono-md whitespace-nowrap">
              <a href="<?= url('deliveries.show', ['id' => (int) $d['id']]) ?>" class="text-light-primary hover:underline"><?= e($d['do_no']) ?></a>
            </td>
            <td class="whitespace-nowrap"><?= date_id($d['delivery_date']) ?></td>
            <td class="font-mono text-mono-sm whitespace-nowrap">
              <a href="<?= url('sales.show', ['id' => (int) $d['sale_id']]) ?>" class="text-light-primary hover:underline"><?= e($d['invoice_no']) ?></a>
            </td>
            <td><?= e($d['buyer_name']) ?></td>
            <td><?= e($d['driver_name'] ?? '-') ?></td>
            <td><?= e($d['vehicle_no'] ?? '-') ?></td>
            <td class="text-right tabular-nums"><?= num_id($d['total_qty']) ?></td>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('deliveries.show', ['id' => (int) $d['id']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Lihat surat jalan" aria-label="Lihat surat jalan <?= e($d['do_no']) ?>">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= partial('partials/pagination', ['pagination' => $pagination, 'route' => 'deliveries', 'query' => $filterQuery]) ?>
</section>
