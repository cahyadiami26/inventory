<?php
/**
 * Modul Laporan — tab Pembelian, Penjualan, Hutang, Piutang, Kas, Stok Barang.
 *
 * @var string $tab
 * @var array $tabs
 * @var array $filters
 * @var array $range
 * @var array $rows
 * @var array $totals
 * @var array $suppliers
 * @var array $buyers
 * @var array $categories
 * @var array $cash
 * @var array $exportQuery
 */
use App\Models\CashTransaction;
use App\Models\Report;

$tabDef = $tabs[$tab] ?? ['label' => 'Laporan', 'icon' => 'bar_chart'];
$hasCustomSelect = in_array($tab, ['purchases', 'payables'], true) ? 'supplier_id'
    : (in_array($tab, ['sales', 'receivables'], true) ? 'buyer_id'
    : (in_array($tab, ['commissions'], true) ? 'sales_person_id'
    : ($tab === 'returns' ? 'direction' : null)));
$today = today();
$yearOptions = [];
for ($y = (int) date('Y'); $y >= (int) date('Y') - 4; $y--) {
    $yearOptions[] = (string) $y;
}
if (!in_array($filters['year'], $yearOptions, true)) {
    $yearOptions[] = $filters['year'];
}
rsort($yearOptions);
$periodLabel = $range['label'];
$backQuery = array_filter(array_merge(['tab' => $tab], $exportQuery), static fn ($v) => $v !== '' && $v !== null && $v !== $tab);
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Laporan</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Laporan pembelian, penjualan, hutang, piutang, kas, dan stok barang dengan filter periode — siap dicetak A4 dan diekspor ke CSV.</p>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm no-print">
    <a href="<?= url('print.report', $exportQuery) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">picture_as_pdf</span>
      <span class="font-label text-label-lg">Cetak PDF</span>
    </a>
    <a href="<?= url('reports.export', $exportQuery) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-secondary text-light-on-secondary hover:opacity-90 transition-opacity duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
      <span class="font-label text-label-lg">Ekspor CSV</span>
    </a>
  </div>
</div>

<!-- Tab laporan -->
<div class="flex flex-wrap items-center gap-gutter-xs p-gutter-xs rounded-full bg-light-surface-container w-fit no-print">
  <?php foreach ($tabs as $key => $def): ?>
    <?php $q = array_filter(['tab' => $key, 'period' => $filters['period'], 'month' => $filters['month'], 'year' => $filters['year'], 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to'], 'direction' => $filters['direction'], 'sales_person_id' => $filters['sales_person_id'] ?: ''], static fn ($v) => $v !== '' && $v !== null); ?>
    <a href="<?= url('reports', $q) ?>"
       class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-xs rounded-full font-label text-label-md transition-colors duration-state-change <?= $tab === $key ? 'bg-light-surface-container-lowest text-light-primary shadow-sm' : 'text-light-on-surface-variant hover:text-light-on-surface' ?>">
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true"><?= e($def['icon']) ?></span>
      <?= e($def['label']) ?>
    </a>
  <?php endforeach; ?>
</div>

<!-- Filter periode & pihak -->
<div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md no-print">
  <form method="get" action="<?= base_url() ?>/index.php" class="flex flex-col gap-gutter-md">
    <input type="hidden" name="r" value="reports">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="flex flex-wrap items-end gap-gutter-sm">
      <div class="min-w-[180px]">
        <label class="label-base" for="f-period">Periode</label>
        <select class="select-base" id="f-period" name="period" onchange="togglePeriodFields()">
          <option value="month"<?= selected('month', $filters['period']) ?>>Bulanan</option>
          <option value="year"<?= selected('year', $filters['period']) ?>>Tahunan</option>
          <option value="custom"<?= selected('custom', $filters['period']) ?>>Rentang tanggal</option>
          <option value="all"<?= selected('all', $filters['period']) ?>>Semua periode</option>
        </select>
      </div>
      <div class="min-w-[160px] <?= $filters['period'] === 'month' ? '' : 'hidden' ?>" data-period-field="month">
        <label class="label-base" for="f-month">Bulan</label>
        <input class="input-base" type="month" id="f-month" name="month" value="<?= e($filters['month']) ?>">
      </div>
      <div class="min-w-[130px] <?= $filters['period'] === 'year' ? '' : 'hidden' ?>" data-period-field="year">
        <label class="label-base" for="f-year">Tahun</label>
        <select class="select-base" id="f-year" name="year">
          <?php foreach ($yearOptions as $y): ?>
            <option value="<?= e($y) ?>"<?= selected($y, $filters['year']) ?>><?= e($y) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="min-w-[150px] <?= $filters['period'] === 'custom' ? '' : 'hidden' ?>" data-period-field="custom">
        <label class="label-base" for="f-from">Dari Tanggal</label>
        <input class="input-base" type="date" id="f-from" name="date_from" value="<?= e($filters['date_from'] !== '' ? $filters['date_from'] : date('Y-m-01')) ?>">
      </div>
      <div class="min-w-[150px] <?= $filters['period'] === 'custom' ? '' : 'hidden' ?>" data-period-field="custom">
        <label class="label-base" for="f-to">Sampai Tanggal</label>
        <input class="input-base" type="date" id="f-to" name="date_to" value="<?= e($filters['date_to'] !== '' ? $filters['date_to'] : $today) ?>">
      </div>
      <?php if ($hasCustomSelect === 'supplier_id'): ?>
        <div class="min-w-[200px]">
          <label class="label-base" for="f-supplier">Supplier</label>
          <select class="select-base" id="f-supplier" name="supplier_id">
            <option value="">Semua supplier</option>
            <?php foreach ($suppliers as $s): ?>
              <option value="<?= (int) $s['id'] ?>"<?= selected($s['id'], $filters['supplier_id']) ?>><?= e($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php elseif ($hasCustomSelect === 'buyer_id'): ?>
        <div class="min-w-[200px]">
          <label class="label-base" for="f-buyer">Buyer</label>
          <select class="select-base" id="f-buyer" name="buyer_id">
            <option value="">Semua buyer</option>
            <?php foreach ($buyers as $b): ?>
              <option value="<?= (int) $b['id'] ?>"<?= selected($b['id'], $filters['buyer_id']) ?>><?= e($b['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php elseif ($hasCustomSelect === 'direction'): ?>
        <div class="min-w-[200px]">
          <label class="label-base" for="f-direction">Arah Retur</label>
          <select class="select-base" id="f-direction" name="direction">
            <option value="">Semua retur</option>
            <option value="purchase"<?= selected('purchase', $filters['direction']) ?>>Retur ke Supplier (RTS)</option>
            <option value="sale"<?= selected('sale', $filters['direction']) ?>>Retur dari Pembeli (RTP)</option>
          </select>
        </div>
      <?php elseif ($hasCustomSelect === 'sales_person_id'): ?>
        <div class="min-w-[200px]">
          <label class="label-base" for="f-sp">Sales Person</label>
          <select class="select-base" id="f-sp" name="sales_person_id">
            <option value="">Semua sales</option>
            <?php foreach (($salesPersons ?? []) as $sp): ?>
              <option value="<?= (int) $sp['id'] ?>"<?= selected($sp['id'], $filters['sales_person_id']) ?>><?= e($sp['name']) ?> (<?= e($sp['code']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
  <?php elseif ($tab === 'stock'): ?>
        <div class="min-w-[180px]">
          <label class="label-base" for="f-cat">Kategori</label>
          <select class="select-base" id="f-cat" name="category_id">
            <option value="">Semua kategori</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $filters['category_id']) ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="min-w-[180px]">
          <label class="label-base" for="f-q">Cari barang</label>
          <input class="input-base" type="search" id="f-q" name="q" value="<?= e($filters['q']) ?>" placeholder="SKU / nama barang...">
        </div>
      <?php endif; ?>
      <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">filter_list</span>
        <span class="font-label text-label-md">Tampilkan</span>
      </button>
      <a href="<?= url('reports', ['tab' => $tab, 'period' => 'all']) ?>" class="inline-flex items-center px-gutter-sm py-gutter-sm font-label text-label-md text-light-primary">Semua periode</a>
    </div>
  </form>
</div>

<!-- Kepala laporan (ikut tercetak) -->
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg print-page flex flex-col gap-gutter-md">
  <header class="flex flex-wrap items-start justify-between gap-gutter-md border-b border-light-outline-variant pb-gutter-sm">
    <div class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Laporan</span>
      <h2 class="font-headline text-headline-md text-light-on-surface">Laporan <?= e($tabDef['label']) ?></h2>
    </div>
    <div class="flex flex-col items-start md:items-end gap-gutter-xs">
      <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Periode</span>
      <span class="font-title text-title-md text-light-on-surface"><?= e($periodLabel) ?></span>
      <span class="font-body text-body-sm text-light-on-surface-variant">Dicetak: <?= date_id($today, true) ?></span>
    </div>
  </header>

  <?php if (in_array($tab, ['purchases', 'sales', 'payables', 'receivables'], true)): ?>
    <!-- Ringkasan 4 kartu -->
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-gutter-md">
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Jumlah Dokumen</span>
        <span class="font-title text-title-lg text-light-on-surface tabular-nums"><?= num_id($totals['count']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Nilai</span>
        <span class="font-title text-title-lg text-light-on-surface tabular-nums"><?= rupiah($totals['total']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Terbayar</span>
        <span class="font-title text-title-lg text-light-secondary tabular-nums"><?= rupiah($totals['paid']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider"><?= in_array($tab, ['payables'], true) ? 'Sisa Hutang' : (in_array($tab, ['receivables'], true) ? 'Sisa Piutang' : 'Belum Terbayar') ?></span>
        <span class="font-title text-title-lg <?= $totals['remaining'] > 0 ? 'text-light-error' : 'text-light-secondary' ?> tabular-nums"><?= rupiah($totals['remaining']) ?></span>
      </div>
    </div>

    <div class="overflow-x-auto border border-light-outline-variant rounded-md">
      <table class="data-table">
        <?php if ($tab === 'purchases'): ?>
          <thead>
            <tr>
              <th>No. Nota</th>
              <th>Tanggal</th>
              <th>Supplier</th>
              <th class="text-right">Total</th>
              <th class="text-right">Terbayar</th>
              <th class="text-right">Sisa</th>
              <th>Status Bayar</th>
              <th>Status Penerimaan</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($rows === []): ?><tr><td colspan="8" class="text-center text-light-on-surface-variant py-8">Tidak ada data pembelian pada periode/filter ini.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td class="font-mono text-mono-sm"><a href="<?= url('purchases.show', ['id' => (int) $r['id']]) ?>" class="text-light-primary hover:underline no-print"><?= e($r['purchase_no']) ?></a><span class="hidden print:inline"><?= e($r['purchase_no']) ?></span></td>
                <td class="whitespace-nowrap"><?= date_id($r['purchase_date']) ?></td>
                <td><?= e($r['supplier_name']) ?></td>
                <td class="text-right tabular-nums"><?= rupiah($r['total_amount']) ?></td>
                <td class="text-right tabular-nums text-light-secondary"><?= rupiah($r['paid_amount']) ?></td>
                <td class="text-right tabular-nums <?= $r['remaining'] > 0 ? 'text-light-error font-label' : '' ?>"><?= rupiah($r['remaining']) ?></td>
                <td><?= payment_status_badge($r['payment_status']) ?></td>
                <td><?= e(Report::receiptStatusLabel($r['receipt_status'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="border-t-2 border-light-on-surface">
              <td colspan="3" class="font-label text-label-md">TOTAL (<?= num_id($totals['count']) ?> PO)</td>
              <td class="text-right tabular-nums font-label"><?= rupiah($totals['total']) ?></td>
              <td class="text-right tabular-nums font-label text-light-secondary"><?= rupiah($totals['paid']) ?></td>
              <td class="text-right tabular-nums font-label <?= $totals['remaining'] > 0 ? 'text-light-error' : '' ?>"><?= rupiah($totals['remaining']) ?></td>
              <td colspan="2"></td>
            </tr>
          </tfoot>
        <?php elseif ($tab === 'sales'): ?>
          <thead>
            <tr>
              <th>No. Invoice</th>
              <th>Tanggal</th>
              <th>Buyer</th>
              <th>Tipe</th>
              <th class="text-right">Total</th>
              <th class="text-right">Terbayar</th>
              <th class="text-right">Sisa</th>
              <th>Status Bayar</th>
              <th>Status Kirim</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($rows === []): ?><tr><td colspan="9" class="text-center text-light-on-surface-variant py-8">Tidak ada data penjualan pada periode/filter ini.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td class="font-mono text-mono-sm"><a href="<?= url('sales.show', ['id' => (int) $r['id']]) ?>" class="text-light-primary hover:underline no-print"><?= e($r['invoice_no']) ?></a><span class="hidden print:inline"><?= e($r['invoice_no']) ?></span></td>
                <td class="whitespace-nowrap"><?= date_id($r['sale_date']) ?></td>
                <td><?= e($r['buyer_name']) ?></td>
                <td><?= $r['buyer_type'] === 'grosir' ? 'Grosir' : 'Retail' ?></td>
                <td class="text-right tabular-nums"><?= rupiah($r['total_amount']) ?></td>
                <td class="text-right tabular-nums text-light-secondary"><?= rupiah($r['paid_amount']) ?></td>
                <td class="text-right tabular-nums <?= $r['remaining'] > 0 ? 'text-light-error font-label' : '' ?>"><?= rupiah($r['remaining']) ?></td>
                <td><?= payment_status_badge($r['payment_status']) ?></td>
                <td><?= e(Report::deliveryStatusLabel($r['delivery_status'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="border-t-2 border-light-on-surface">
              <td colspan="4" class="font-label text-label-md">TOTAL (<?= num_id($totals['count']) ?> invoice)</td>
              <td class="text-right tabular-nums font-label"><?= rupiah($totals['total']) ?></td>
              <td class="text-right tabular-nums font-label text-light-secondary"><?= rupiah($totals['paid']) ?></td>
              <td class="text-right tabular-nums font-label <?= $totals['remaining'] > 0 ? 'text-light-error' : '' ?>"><?= rupiah($totals['remaining']) ?></td>
              <td colspan="2"></td>
            </tr>
          </tfoot>
        <?php elseif ($tab === 'payables'): ?>
          <thead>
            <tr>
              <th>Supplier</th>
              <th>No. Nota</th>
              <th>Tanggal PO</th>
              <th>Jatuh Tempo</th>
              <th class="text-right">Total Tagihan</th>
              <th class="text-right">Sisa Hutang</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($rows === []): ?><tr><td colspan="7" class="text-center text-light-on-surface-variant py-8">Tidak ada hutang usaha yang belum lunas pada periode/filter ini.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
              <?php $overdue = !empty($r['due_date']) && $r['due_date'] < $today; ?>
              <tr>
                <td><?= e($r['supplier_name']) ?></td>
                <td class="font-mono text-mono-sm"><a href="<?= url('purchases.show', ['id' => (int) $r['id']]) ?>" class="text-light-primary hover:underline no-print"><?= e($r['purchase_no']) ?></a><span class="hidden print:inline"><?= e($r['purchase_no']) ?></span></td>
                <td class="whitespace-nowrap"><?= date_id($r['purchase_date']) ?></td>
                <td class="whitespace-nowrap <?= $overdue ? 'text-light-error font-label' : '' ?>"><?= $r['due_date'] ? date_id($r['due_date']) : '-' ?><?= $overdue ? ' (lewat)' : '' ?></td>
                <td class="text-right tabular-nums"><?= rupiah($r['total_amount']) ?></td>
                <td class="text-right tabular-nums font-label text-light-error"><?= rupiah($r['remaining']) ?></td>
                <td><?= payment_status_badge($r['payment_status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="border-t-2 border-light-on-surface">
              <td colspan="4" class="font-label text-label-md">TOTAL (<?= num_id($totals['count']) ?> PO)</td>
              <td class="text-right tabular-nums font-label"><?= rupiah($totals['total']) ?></td>
              <td class="text-right tabular-nums font-label text-light-error"><?= rupiah($totals['remaining']) ?></td>
              <td></td>
            </tr>
          </tfoot>
        <?php elseif ($tab === 'receivables'): ?>
          <thead>
            <tr>
              <th>Buyer</th>
              <th>No. Invoice</th>
              <th>Tanggal Invoice</th>
              <th>Jatuh Tempo</th>
              <th class="text-right">Total Tagihan</th>
              <th class="text-right">Sisa Piutang</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($rows === []): ?><tr><td colspan="7" class="text-center text-light-on-surface-variant py-8">Tidak ada piutang usaha yang belum lunas pada periode/filter ini.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
              <?php $overdue = !empty($r['due_date']) && $r['due_date'] < $today; ?>
              <tr>
                <td><?= e($r['buyer_name']) ?></td>
                <td class="font-mono text-mono-sm"><a href="<?= url('sales.show', ['id' => (int) $r['id']]) ?>" class="text-light-primary hover:underline no-print"><?= e($r['invoice_no']) ?></a><span class="hidden print:inline"><?= e($r['invoice_no']) ?></span></td>
                <td class="whitespace-nowrap"><?= date_id($r['sale_date']) ?></td>
                <td class="whitespace-nowrap <?= $overdue ? 'text-light-error font-label' : '' ?>"><?= $r['due_date'] ? date_id($r['due_date']) : '-' ?><?= $overdue ? ' (lewat)' : '' ?></td>
                <td class="text-right tabular-nums"><?= rupiah($r['total_amount']) ?></td>
                <td class="text-right tabular-nums font-label text-light-error"><?= rupiah($r['remaining']) ?></td>
                <td><?= payment_status_badge($r['payment_status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="border-t-2 border-light-on-surface">
              <td colspan="4" class="font-label text-label-md">TOTAL (<?= num_id($totals['count']) ?> invoice)</td>
              <td class="text-right tabular-nums font-label"><?= rupiah($totals['total']) ?></td>
              <td class="text-right tabular-nums font-label text-light-error"><?= rupiah($totals['remaining']) ?></td>
              <td></td>
            </tr>
          </tfoot>
        <?php endif; ?>
      </table>
    </div>
  <?php elseif ($tab === 'cash'): ?>
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-gutter-md">
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Saldo Awal Periode</span>
        <span class="font-title text-title-lg text-light-on-surface tabular-nums"><?= rupiah($cash['opening']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Kas Masuk</span>
        <span class="font-title text-title-lg text-light-secondary tabular-nums"><?= rupiah($cash['total_in']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Kas Keluar</span>
        <span class="font-title text-title-lg text-light-error tabular-nums"><?= rupiah($cash['total_out']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Saldo Akhir</span>
        <span class="font-title text-title-lg tabular-nums <?= $cash['closing'] < 0 ? 'text-light-error' : 'text-light-on-surface' ?>"><?= rupiah($cash['closing']) ?></span>
      </div>
    </div>
    <div class="overflow-x-auto border border-light-outline-variant rounded-md">
      <table class="data-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Keterangan</th>
            <th>Kategori</th>
            <th class="text-right">Kas Masuk</th>
            <th class="text-right">Kas Keluar</th>
            <th class="text-right">Saldo Akhir</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td colspan="5" class="font-label text-label-md text-light-on-surface-variant">Saldo awal periode</td>
            <td class="text-right tabular-nums"><?= rupiah($cash['opening']) ?></td>
          </tr>
          <?php if ($cash['rows'] === []): ?>
            <tr><td colspan="6" class="text-center text-light-on-surface-variant py-8">Tidak ada transaksi kas pada periode ini.</td></tr>
          <?php endif; ?>
          <?php foreach ($cash['rows'] as $c): ?>
            <?php $isIn = $c['type'] === 'in'; ?>
            <tr>
              <td class="whitespace-nowrap"><?= date_id($c['trx_date']) ?></td>
              <td><?= e($c['description'] ?? '-') ?></td>
              <td><?= status_badge(CashTransaction::categoryLabel($c['category']), CashTransaction::categoryTone($c['category'])) ?></td>
              <td class="text-right tabular-nums text-light-secondary"><?= $isIn ? rupiah($c['amount']) : '-' ?></td>
              <td class="text-right tabular-nums text-light-error"><?= $isIn ? '-' : rupiah($c['amount']) ?></td>
              <td class="text-right tabular-nums <?= $c['running_after'] < 0 ? 'text-light-error' : '' ?>"><?= rupiah($c['running_after']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr class="border-t-2 border-light-on-surface">
            <td colspan="3" class="font-label text-label-md">TOTAL PERIODE</td>
            <td class="text-right tabular-nums font-label text-light-secondary"><?= rupiah($cash['total_in']) ?></td>
            <td class="text-right tabular-nums font-label text-light-error"><?= rupiah($cash['total_out']) ?></td>
            <td class="text-right tabular-nums font-label"><?= rupiah($cash['closing']) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
      <?php elseif ($tab === 'returns'): ?>
    <div class="grid grid-cols-2 xl:grid-cols-3 gap-gutter-md">
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Jumlah Retur</span>
        <span class="font-title text-title-lg text-light-on-surface tabular-nums"><?= num_id($totals['count']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Nilai Retur</span>
        <span class="font-title text-title-lg text-light-on-surface tabular-nums"><?= rupiah($totals['total']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Nilai HPP Barang</span>
        <span class="font-title text-title-lg text-light-on-surface-variant tabular-nums"><?= rupiah($totals['stock']) ?></span>
      </div>
    </div>
    <div class="overflow-x-auto border border-light-outline-variant rounded-md">
      <table class="data-table">
        <thead>
          <tr>
            <th>Arah</th>
            <th>No. Retur</th>
            <th>Tanggal</th>
            <th>Dokumen</th>
            <th>Pihak</th>
            <th>Alasan</th>
            <th class="text-right">Nilai</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($rows === []): ?><tr><td colspan="8" class="text-center text-light-on-surface-variant py-8">Tidak ada retur pada periode/filter ini.</td></tr><?php endif; ?>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= status_badge($r['direction_label'], $r['direction'] === 'purchase' ? 'warning' : 'primary') ?></td>
              <td class="font-mono text-mono-sm"><?= e($r['return_no']) ?></td>
              <td class="whitespace-nowrap"><?= date_id($r['return_date']) ?></td>
              <td class="font-mono text-mono-sm"><?= e($r['doc_no'] ?? '-') ?></td>
              <td><?= e($r['party_name'] ?? '-') ?></td>
              <td class="max-w-[220px] truncate" title="<?= e($r['reason'] ?? '') ?>"><?= e($r['direction'] === 'purchase' ? \App\Models\PurchaseReturn::reasonLabel($r['reason']) : \App\Models\SaleReturn::reasonLabel($r['reason'])) ?></td>
              <td class="text-right tabular-nums"><?= rupiah($r['total_amount']) ?></td>
              <td><?= status_badge(\App\Models\SaleReturn::statusLabel($r['status']), \App\Models\SaleReturn::statusTone($r['status'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr class="border-t-2 border-light-on-surface">
            <td colspan="6" class="font-label text-label-md">TOTAL (<?= num_id($totals['count']) ?> retur)</td>
            <td class="text-right tabular-nums font-label"><?= rupiah($totals['total']) ?></td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php elseif ($tab === 'commissions'): ?>
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-gutter-md">
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Invoice Ber-sales</span>
        <span class="font-title text-title-lg text-light-on-surface tabular-nums"><?= num_id($totals['count']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Dasar Komisi</span>
        <span class="font-title text-title-lg text-light-on-surface tabular-nums"><?= rupiah($totals['base']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Sudah Dibayar Buyer</span>
        <span class="font-title text-title-lg text-light-secondary tabular-nums"><?= rupiah($totals['paid']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Komisi</span>
        <span class="font-title text-title-lg text-light-secondary tabular-nums"><?= rupiah($totals['commission']) ?></span>
      </div>
    </div>

    <div class="overflow-x-auto border border-light-outline-variant rounded-md">
      <table class="data-table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Sales Person</th>
            <th class="text-right">Invoice</th>
            <th class="text-right">Bruto</th>
            <th class="text-right">Retur</th>
            <th class="text-right">Netto</th>
            <th class="text-right">Dibayar</th>
            <th class="text-right">Dasar</th>
            <th class="text-right">Rate / Nominal</th>
            <th class="text-right">Komisi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($rows === []): ?><tr><td colspan="10" class="text-center text-light-on-surface-variant py-8">Belum ada invoice dengan sales person pada periode/filter ini.</td></tr><?php endif; ?>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="font-mono text-mono-sm"><?= e($r['sales_person_code']) ?></td>
              <td><?= e($r['sales_person_name'] ?? $r['name'] ?? '-') ?></td>
              <td class="text-right tabular-nums"><?= num_id($r['count']) ?></td>
              <td class="text-right tabular-nums"><?= rupiah($r['gross']) ?></td>
              <td class="text-right tabular-nums <?= $r['returns'] > 0 ? 'text-light-error' : 'text-light-on-surface-variant' ?>"><?= $r['returns'] > 0 ? '− ' . rupiah($r['returns']) : '-' ?></td>
              <td class="text-right tabular-nums"><?= rupiah($r['net']) ?></td>
              <td class="text-right tabular-nums text-light-secondary"><?= rupiah($r['paid']) ?></td>
              <td class="text-right tabular-nums"><?= rupiah($r['base']) ?></td>
              <td class="text-right tabular-nums"><?= ($r['fixed'] ?? 0) <= 0 && $r['base'] > 0 ? num_id($r['avg_rate'], 2) . '%' : (($r['fixed'] ?? 0) > 0 ? rupiah($r['fixed']) : '-') ?></td>
              <td class="text-right tabular-nums font-label text-light-secondary"><?= rupiah($r['commission']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr class="border-t-2 border-light-on-surface">
            <td colspan="2" class="font-label text-label-md">TOTAL</td>
            <td class="text-right tabular-nums font-label"><?= num_id($totals['count']) ?></td>
            <td class="text-right tabular-nums font-label"><?= rupiah($totals['gross']) ?></td>
            <td class="text-right tabular-nums font-label"><?= rupiah($totals['returns']) ?></td>
            <td class="text-right tabular-nums font-label"><?= rupiah($totals['net']) ?></td>
            <td class="text-right tabular-nums font-label"><?= rupiah($totals['paid']) ?></td>
            <td class="text-right tabular-nums font-label"><?= rupiah($totals['base']) ?></td>
            <td class="text-right tabular-nums font-label"><?= ($totals['fixed'] ?? 0) <= 0 && $totals['base'] > 0 ? num_id($totals['avg_rate'], 2) . '%' : (($totals['fixed'] ?? 0) > 0 ? rupiah($totals['fixed']) : '-') ?></td>
            <td class="text-right tabular-nums font-label text-light-secondary"><?= rupiah($totals['commission']) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>

    <?php if (!empty($commissionDetail)): ?>
      <div class="flex flex-col gap-gutter-xs">
        <h3 class="font-title text-title-md text-light-on-surface">Rincian Invoice per Sales</h3>
        <div class="overflow-x-auto border border-light-outline-variant rounded-md">
          <table class="data-table">
            <thead>
              <tr>
                <th>Invoice</th>
                <th>Tanggal</th>
                <th>Buyer</th>
                <th class="text-right">Nilai Netto</th>
                <th class="text-right">Dibayar</th>
                <th class="text-right">Dasar</th>
                <th class="text-right">Rate / Nominal</th>
                <th class="text-right">Komisi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($commissionDetail as $d): ?>
                <tr>
                  <td class="font-mono text-mono-sm"><a href="<?= url('sales.show', ['id' => (int) $d['id']]) ?>" class="text-light-primary hover:underline no-print"><?= e($d['invoice_no']) ?></a><span class="hidden print:inline"><?= e($d['invoice_no']) ?></span></td>
                  <td class="whitespace-nowrap"><?= date_id($d['sale_date']) ?></td>
                  <td><?= e($d['buyer_name']) ?></td>
                  <td class="text-right tabular-nums"><?= rupiah($d['net_amount']) ?></td>
                  <td class="text-right tabular-nums"><?= rupiah($d['paid_amount']) ?></td>
                  <td class="text-right tabular-nums"><?= rupiah($d['base_amount']) ?></td>
                  <td class="text-right tabular-nums"><?= $d['commission_rate'] !== null ? num_id($d['commission_rate'], 2) . '%' : (($d['fixed_amount'] ?? 0) > 0 ? rupiah($d['fixed_amount']) : '-') ?></td>
                  <td class="text-right tabular-nums font-label"><?= rupiah($d['commission_amount']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

    <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-wrap gap-gutter-lg font-body text-body-sm text-light-on-surface-variant">
      <span>Mode: <strong class="text-light-on-surface"><?= e(\App\Services\CommissionService::modeLabel($commissionSettings['mode'])) ?></strong></span>
      <span>Dasar: <strong class="text-light-on-surface"><?= e(\App\Services\CommissionService::baseLabel($commissionSettings['base'])) ?></strong></span>
      <span>Rate default: <strong class="text-light-on-surface"><?= num_id($commissionSettings['rate_default'], 2) ?>%</strong></span>
      <span>Nominal default: <strong class="text-light-on-surface"><?= rupiah($commissionSettings['fixed_default'] ?? 0) ?></strong></span>
      <span>Pembulatan: <strong class="text-light-on-surface"><?= (float) $commissionSettings['round_to'] > 0 ? rupiah($commissionSettings['round_to']) : 'tanpa' ?></strong></span>
      <span>Min payout: <strong class="text-light-on-surface"><?= rupiah($commissionSettings['min_payout']) ?></strong></span>
    </div>
  <?php elseif ($tab === 'stock'): ?>
    <div class="grid grid-cols-2 xl:grid-cols-5 gap-gutter-md">
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Stok Awal</span>
        <span class="font-title text-title-lg text-light-on-surface tabular-nums"><?= num_id($totals['opening']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Masuk</span>
        <span class="font-title text-title-lg text-light-secondary tabular-nums">+<?= num_id($totals['masuk']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Keluar</span>
        <span class="font-title text-title-lg text-warning tabular-nums">−<?= num_id($totals['keluar']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Koreksi (Opname)</span>
        <span class="font-title text-title-lg text-light-on-surface tabular-nums">±<?= num_id($totals['koreksi_in'] + $totals['koreksi_out']) ?></span>
      </div>
      <div class="border border-light-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Stok Akhir</span>
        <span class="font-title text-title-lg text-light-on-surface tabular-nums"><?= num_id($totals['closing']) ?></span>
      </div>
    </div>
    <div class="overflow-x-auto border border-light-outline-variant rounded-md">
      <table class="data-table">
        <thead>
          <tr>
            <th>SKU</th>
            <th>Nama Barang</th>
            <th>Kategori</th>
            <th>Satuan</th>
            <th class="text-right">Stok Awal</th>
            <th class="text-right">Masuk</th>
            <th class="text-right">Keluar</th>
            <th class="text-right">Koreksi (+)</th>
            <th class="text-right">Koreksi (−)</th>
            <th class="text-right">Stok Akhir</th>
            <th class="text-right no-print">Kartu</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($rows === []): ?><tr><td colspan="11" class="text-center text-light-on-surface-variant py-8">Tidak ada barang yang cocok dengan filter ini.</td></tr><?php endif; ?>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="font-mono text-mono-sm"><?= e($r['sku']) ?></td>
              <td><?= e($r['name']) ?></td>
              <td><?= e($r['category_name']) ?></td>
              <td><?= e($r['unit_symbol']) ?></td>
              <td class="text-right tabular-nums"><?= num_id($r['opening']) ?></td>
              <td class="text-right tabular-nums text-light-secondary"><?= $r['masuk'] > 0 ? '+' . num_id($r['masuk']) : '-' ?></td>
              <td class="text-right tabular-nums text-warning"><?= $r['keluar'] > 0 ? '−' . num_id($r['keluar']) : '-' ?></td>
              <td class="text-right tabular-nums"><?= $r['koreksi_in'] > 0 ? '+' . num_id($r['koreksi_in']) : '-' ?></td>
              <td class="text-right tabular-nums"><?= $r['koreksi_out'] > 0 ? '−' . num_id($r['koreksi_out']) : '-' ?></td>
              <td class="text-right tabular-nums font-label"><?= num_id($r['closing']) ?></td>
              <td class="text-right no-print">
                <a href="<?= url('stock-movements.card', ['product_id' => (int) $r['product_id'], 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to']]) ?>" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-primary hover:bg-light-surface-container-low transition-colors duration-state-change" title="Kartu stok" aria-label="Kartu stok <?= e($r['sku']) ?>">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">menu_book</span>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr class="border-t-2 border-light-on-surface">
            <td colspan="4" class="font-label text-label-md">TOTAL (<?= num_id($totals['count']) ?> barang)</td>
            <td class="text-right tabular-nums font-label"><?= num_id($totals['opening']) ?></td>
            <td class="text-right tabular-nums font-label text-light-secondary">+<?= num_id($totals['masuk']) ?></td>
            <td class="text-right tabular-nums font-label text-warning">−<?= num_id($totals['keluar']) ?></td>
            <td class="text-right tabular-nums font-label">+<?= num_id($totals['koreksi_in']) ?></td>
            <td class="text-right tabular-nums font-label">−<?= num_id($totals['koreksi_out']) ?></td>
            <td class="text-right tabular-nums font-label"><?= num_id($totals['closing']) ?></td>
            <td class="no-print"></td>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>

  <p class="font-body text-body-sm text-light-on-surface-variant">
    Catatan: laporan mengikuti filter periode &amp; pihak di atas. Stok akhir laporan stok dihitung dari mutasi (saldo awal + masuk − keluar + koreksi) pada rentang tanggal terpilih.
  </p>
</section>

<script>
function togglePeriodFields() {
  var period = document.getElementById('f-period');
  if (!period) return;
  var value = period.value;
  document.querySelectorAll('[data-period-field]').forEach(function (el) {
    var show = el.getAttribute('data-period-field') === value;
    el.classList.toggle('hidden', !show);
  });
}
</script>
