<?php
/**
 * Dashboard — ringkasan metrik, grafik mutasi 7 hari, hutang/piutang,
 * antrean alur bisnis & kartu stok.
 *
 * @var array $stats
 * @var array $movementSeries
 * @var array $latestMovements
 * @var array $pendingPurchases
 * @var array $pendingSales
 * @var array $receivables
 */
use App\Core\Auth;

$stats = $stats ?? [];
$movementSeries = $movementSeries ?? ['days' => [], 'total_in' => 0, 'total_out' => 0];
$latestMovements = $latestMovements ?? [];
$pendingPurchases = $pendingPurchases ?? [];
$pendingSales = $pendingSales ?? [];
$receivables = $receivables ?? [];
?>
<!-- Judul halaman & aksi cepat -->
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Dashboard Inventory Retail &amp; Grosir</h1>
    <p class="font-body text-body-md text-light-on-surface-variant text-pretty">Pemisahan dokumen transaksi tagihan dan pergerakan fisik barang secara real-time.</p>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm">
    <?php if (Auth::can('stock.adjust')): ?>
      <a href="<?= url('stock-adjustments') ?>" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px] text-warning" aria-hidden="true">fact_check</span>
        <span class="font-label text-label-lg">Stock Opname</span>
      </a>
    <?php endif; ?>
    <?php if (Auth::can('receipts.manage')): ?>
      <a href="<?= url('receipts') ?>" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-secondary text-light-on-secondary hover:opacity-90 transition-opacity duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">inventory</span>
        <span class="font-label text-label-lg">Proses Penerimaan</span>
      </a>
    <?php endif; ?>
    <?php if (Auth::can('purchases.manage')): ?>
      <a href="<?= url('purchases') ?>" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
        <span class="font-label text-label-lg">Buat Purchase Order</span>
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- Kartu KPI -->
<section aria-label="Ringkasan metrik utama" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-gutter-md items-stretch">
  <article class="h-full bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-md">
    <header class="flex items-center justify-between gap-gutter-sm">
      <span class="font-title text-title-md text-light-on-surface-variant">Nilai Persediaan</span>
      <span class="w-9 h-9 rounded-md bg-light-primary-container text-light-on-primary-container flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">inventory_2</span>
      </span>
    </header>
    <div class="flex flex-col gap-gutter-xs">
      <p class="font-headline text-headline-md text-light-on-surface tabular-nums"><?= rupiah($stats['inventory_value'] ?? 0) ?></p>
      <div class="flex items-center gap-gutter-sm">
        <span class="font-label text-label-sm bg-light-secondary-container text-light-on-secondary-container px-gutter-sm py-gutter-xs rounded-full"><?= num_id($stats['active_skus'] ?? 0) ?> SKU</span>
        <span class="font-body text-body-sm text-light-on-surface-variant">Nilai stok (harga beli terakhir)</span>
      </div>
    </div>
  </article>

  <article class="h-full bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-md">
    <header class="flex items-center justify-between gap-gutter-sm">
      <span class="font-title text-title-md text-light-on-surface-variant">PO Menunggu Penerimaan</span>
      <span class="w-9 h-9 rounded-md bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">shopping_cart</span>
      </span>
    </header>
    <div class="flex flex-col gap-gutter-xs">
      <p class="font-headline text-headline-md text-light-on-surface tabular-nums"><?= num_id($stats['po_waiting'] ?? 0) ?> Dokumen</p>
      <div class="flex items-center gap-gutter-sm">
        <span class="font-label text-label-sm bg-warning-container text-on-warning-container px-gutter-sm py-gutter-xs rounded-full"><?= num_id($stats['po_partial'] ?? 0) ?> Parsial</span>
        <span class="font-body text-body-sm text-light-on-surface-variant">Belum menambah stok</span>
      </div>
    </div>
  </article>

  <article class="h-full bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-md">
    <header class="flex items-center justify-between gap-gutter-sm">
      <span class="font-title text-title-md text-light-on-surface-variant">Siap Surat Jalan</span>
      <span class="w-9 h-9 rounded-md bg-warning-container text-on-warning-container flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">local_shipping</span>
      </span>
    </header>
    <div class="flex flex-col gap-gutter-xs">
      <p class="font-headline text-headline-md text-light-on-surface tabular-nums"><?= num_id($stats['sale_ready'] ?? 0) ?> Invoice</p>
      <div class="flex items-center gap-gutter-sm">
        <span class="font-label text-label-sm bg-light-surface-container text-light-on-surface px-gutter-sm py-gutter-xs rounded-full">Tanpa Harga</span>
        <span class="font-body text-body-sm text-light-on-surface-variant">Kurangi stok saat kirim</span>
      </div>
    </div>
  </article>

  <article class="h-full bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-md">
    <header class="flex items-center justify-between gap-gutter-sm">
      <span class="font-title text-title-md text-light-on-surface-variant">Sisa Piutang &amp; Hutang</span>
      <span class="w-9 h-9 rounded-md bg-light-error-container text-light-on-error-container flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">account_balance_wallet</span>
      </span>
    </header>
    <div class="flex flex-col gap-gutter-xs">
      <p class="font-headline text-headline-md text-light-on-surface tabular-nums"><?= rupiah(($stats['total_receivable'] ?? 0) + ($stats['total_payable'] ?? 0)) ?></p>
      <div class="flex items-center gap-gutter-sm">
        <span class="font-label text-label-sm bg-light-error-container text-light-on-error-container px-gutter-sm py-gutter-xs rounded-full"><?= num_id($stats['due_soon'] ?? 0) ?> Jatuh Tempo</span>
        <span class="font-body text-body-sm text-light-on-surface-variant tabular-nums">Hutang: <?= rupiah($stats['total_payable'] ?? 0) ?></span>
      </div>
    </div>
  </article>

  <article class="h-full bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-md">
    <header class="flex items-center justify-between gap-gutter-sm">
      <span class="font-title text-title-md text-light-on-surface-variant">Retur Bulan Ini</span>
      <span class="w-9 h-9 rounded-md bg-light-surface-container-high text-light-on-surface flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">assignment_return</span>
      </span>
    </header>
    <div class="flex flex-col gap-gutter-xs">
      <p class="font-headline text-headline-md text-light-on-surface tabular-nums"><?= rupiah($stats['retur_amount'] ?? 0) ?></p>
      <div class="flex items-center gap-gutter-sm">
        <span class="font-label text-label-sm bg-light-secondary-container text-light-on-secondary-container px-gutter-sm py-gutter-xs rounded-full"><?= num_id($stats['retur_count'] ?? 0) ?> Nota</span>
        <a href="<?= url('reports', ['tab' => 'returns']) ?>" class="font-body text-body-sm text-light-primary hover:underline">Lihat laporan retur</a>
      </div>
    </div>
  </article>
</section>

<!-- Grid tengah: grafik mutasi + ringkasan hutang piutang -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-md items-stretch">
  <article class="lg:col-span-7 bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-md">
    <header class="flex flex-wrap items-center justify-between gap-gutter-sm">
      <div>
        <h2 class="font-title text-title-lg text-light-on-surface">Mutasi Stok 7 Hari Terakhir</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant">Otomatis tercatat dari konfirmasi Penerimaan Barang (IN), Surat Jalan (OUT), &amp; Opname</p>
      </div>
      <div class="flex items-center gap-gutter-md">
        <span class="inline-flex items-center gap-gutter-xs font-label text-label-sm text-light-on-surface">
          <span class="w-2.5 h-2.5 rounded-full bg-light-secondary"></span> Barang Masuk (IN)
        </span>
        <span class="inline-flex items-center gap-gutter-xs font-label text-label-sm text-light-on-surface">
          <span class="w-2.5 h-2.5 rounded-full bg-light-primary"></span> Barang Keluar (OUT)
        </span>
      </div>
    </header>

    <div class="grid grid-cols-7 gap-gutter-sm items-end h-48 pt-gutter-md border-b border-light-outline-variant pb-gutter-sm">
      <?php foreach ($movementSeries['days'] as $day): ?>
        <div class="flex flex-col items-center gap-gutter-xs h-full justify-end">
          <div class="w-full flex items-end justify-center gap-1 h-36">
            <div class="w-3.5 bg-light-secondary rounded-t-sm" style="height: <?= max(2, (int) $day['in_pct']) ?>%;" title="IN: <?= num_id($day['in']) ?> unit"></div>
            <div class="w-3.5 bg-light-primary rounded-t-sm" style="height: <?= max(2, (int) $day['out_pct']) ?>%;" title="OUT: <?= num_id($day['out']) ?> unit"></div>
          </div>
          <span class="font-label text-label-sm text-light-on-surface-variant"><?= e($day['label']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>

    <footer class="flex flex-wrap items-center justify-between gap-gutter-sm">
      <div class="flex items-center gap-gutter-md">
        <span class="font-body text-body-sm text-light-on-surface-variant">Total IN: <strong class="text-light-on-surface"><?= num_id($movementSeries['total_in']) ?> unit</strong></span>
        <span class="font-body text-body-sm text-light-on-surface-variant">Total OUT: <strong class="text-light-on-surface"><?= num_id($movementSeries['total_out']) ?> unit</strong></span>
      </div>
      <span class="font-label text-label-sm text-light-on-surface-variant">Stok menipis: <?= num_id($stats['low_stock'] ?? 0) ?> SKU</span>
    </footer>
  </article>

  <article class="lg:col-span-5 bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col justify-between gap-gutter-md">
    <header class="flex items-center justify-between gap-gutter-sm">
      <div>
        <h2 class="font-title text-title-lg text-light-on-surface">Hutang &amp; Piutang Usaha</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant">Pelunasan DP &amp; cicilan tagihan</p>
      </div>
      <a href="<?= url('payments') ?>" class="font-label text-label-md text-light-primary">Lihat Semua</a>
    </header>

    <div class="flex flex-col gap-gutter-md">
      <div class="p-gutter-md rounded-md bg-light-surface-container-low flex flex-col gap-gutter-sm">
        <div class="flex items-center justify-between gap-gutter-sm">
          <span class="font-label text-label-md text-light-on-surface">Piutang Usaha (Buyer)</span>
          <span class="font-label text-label-sm text-light-secondary"><?= (int) ($receivables['receivable_pct'] ?? 0) ?>% Terbayar</span>
        </div>
        <p class="font-title text-title-lg text-light-on-surface"><?= rupiah($receivables['receivable_total'] ?? 0) ?> <span class="font-body text-body-sm text-light-on-surface-variant">/ <?= rupiah($receivables['receivable_gross'] ?? 0) ?></span></p>
        <div class="w-full h-2 rounded-full bg-light-surface-container-highest overflow-hidden">
          <div class="h-full rounded-full bg-light-primary" style="width: <?= (int) ($receivables['receivable_pct'] ?? 0) ?>%;"></div>
        </div>
      </div>

      <div class="p-gutter-md rounded-md bg-light-surface-container-low flex flex-col gap-gutter-sm">
        <div class="flex items-center justify-between gap-gutter-sm">
          <span class="font-label text-label-md text-light-on-surface">Hutang Usaha (Supplier)</span>
          <span class="font-label text-label-sm text-light-secondary"><?= (int) ($receivables['payable_pct'] ?? 0) ?>% Lunas</span>
        </div>
        <p class="font-title text-title-lg text-light-on-surface"><?= rupiah($receivables['payable_total'] ?? 0) ?> <span class="font-body text-body-sm text-light-on-surface-variant">/ <?= rupiah($receivables['payable_gross'] ?? 0) ?></span></p>
        <div class="w-full h-2 rounded-full bg-light-surface-container-highest overflow-hidden">
          <div class="h-full rounded-full bg-light-secondary" style="width: <?= (int) ($receivables['payable_pct'] ?? 0) ?>%;"></div>
        </div>
      </div>
    </div>

    <footer class="flex items-center justify-between gap-gutter-sm">
      <span class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($stats['due_soon'] ?? 0) ?> invoice jatuh tempo 7 hari ke depan</span>
      <a href="<?= url('payments') ?>" class="inline-flex items-center justify-center px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
        <span class="font-label text-label-md">Catat Pembayaran</span>
      </a>
    </footer>
  </article>
</section>

<!-- Bagian bawah: antrean alur bisnis, kartu stok & tab -->
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <div class="flex flex-wrap items-center justify-between gap-gutter-md">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Antrean Alur Bisnis &amp; Kartu Stok</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant">Pantau pemisahan dokumen tagihan dan pergerakan fisik barang</p>
    </div>
    <div role="tablist" aria-label="Alur operasional" class="inline-flex items-center gap-gutter-xs p-gutter-xs rounded-full bg-light-surface-container">
      <button role="tab" id="tab-mutasi" aria-selected="true" aria-controls="panel-mutasi" type="button" class="tab-btn px-gutter-md py-gutter-xs rounded-full font-label text-label-md">
        Mutasi Stok (IN/OUT)
      </button>
      <button role="tab" id="tab-pembelian" aria-selected="false" aria-controls="panel-pembelian" type="button" class="tab-btn px-gutter-md py-gutter-xs rounded-full font-label text-label-md">
        PO &amp; Penerimaan Parsial
      </button>
      <button role="tab" id="tab-penjualan" aria-selected="false" aria-controls="panel-penjualan" type="button" class="tab-btn px-gutter-md py-gutter-xs rounded-full font-label text-label-md">
        Invoice &amp; Surat Jalan
      </button>
    </div>
  </div>

  <!-- Panel 1: Mutasi stok -->
  <div role="tabpanel" id="panel-mutasi" aria-labelledby="tab-mutasi" class="tab-panel overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Dokumen Fisik</th>
          <th>Referensi Transaksi</th>
          <th>Barang / SKU</th>
          <th>Tipe Mutasi</th>
          <th>Perubahan</th>
          <th>Catatan</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($latestMovements === []): ?>
          <tr>
            <td colspan="6" class="text-center text-light-on-surface-variant">Belum ada mutasi stok. Mutasi tercatat otomatis dari Penerimaan Barang, Surat Jalan, dan Stock Opname.</td>
          </tr>
        <?php endif; ?>
        <?php foreach ($latestMovements as $mv): ?>
          <?php
            $typeLabel = match ($mv['reference_type']) {
                'goods_receipt'  => 'IN · Terima',
                'delivery_order' => 'OUT · SURAT JALAN',
                'adjustment'     => 'OPNAME (' . ($mv['type'] === 'in' ? '+' : '-') . ')',
                default          => strtoupper((string) $mv['type']),
            };
            $sign = $mv['type'] === 'out' ? '-' : '+';
            $signClass = $mv['type'] === 'out' ? 'text-light-error' : 'text-light-secondary';
          ?>
          <tr>
            <td class="font-mono text-mono-md"><?= e($mv['doc_no'] ?? '-') ?></td>
            <td class="font-mono text-mono-md"><?= e($mv['ref_no'] ?? ($mv['notes'] ?? '-')) ?></td>
            <td><?= e($mv['product_name']) ?> (<?= e($mv['sku']) ?>)</td>
            <td><span class="font-label text-label-sm"><?= e($typeLabel) ?></span></td>
            <td class="font-label text-label-lg <?= $signClass ?> tabular-nums"><?= $sign ?><?= num_id($mv['qty']) ?> <?= e($mv['unit_symbol'] ?? '') ?></td>
            <td class="text-light-on-surface-variant"><?= e($mv['notes'] ?? '-') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Panel 2: PO & Penerimaan parsial -->
  <div role="tabpanel" id="panel-pembelian" aria-labelledby="tab-pembelian" class="tab-panel overflow-x-auto" hidden>
    <table class="data-table">
      <thead>
        <tr>
          <th>No. Purchase Order</th>
          <th>Supplier</th>
          <th>Status Penerimaan</th>
          <th>Status Bayar</th>
          <th>Nilai PO</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($pendingPurchases === []): ?>
          <tr><td colspan="5" class="text-center text-light-on-surface-variant">Tidak ada PO yang menunggu Penerimaan Barang.</td></tr>
        <?php endif; ?>
        <?php foreach ($pendingPurchases as $po): ?>
          <?php
            $ordered = (int) $po['qty_ordered'];
            $received = (int) $po['qty_received'];
            $pct = $ordered > 0 ? (int) round($received / $ordered * 100) : 0;
            $receiptLabel = $po['receipt_status'] === 'partial' ? "Diterima {$pct}% (Parsial)" : 'Menunggu Penerimaan';
          ?>
          <tr>
            <td class="font-mono text-mono-md"><?= e($po['purchase_no']) ?></td>
            <td><?= e($po['supplier_name']) ?></td>
            <td><span class="font-label text-label-sm"><?= e($receiptLabel) ?></span></td>
            <td><?= payment_status_badge($po['payment_status']) ?></td>
            <td class="tabular-nums"><?= rupiah($po['total_amount']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Panel 3: Invoice & surat jalan -->
  <div role="tabpanel" id="panel-penjualan" aria-labelledby="tab-penjualan" class="tab-panel overflow-x-auto" hidden>
    <table class="data-table">
      <thead>
        <tr>
          <th>No. Invoice</th>
          <th>Buyer / Toko</th>
          <th>Surat Jalan</th>
          <th>Status Bayar</th>
          <th>Total Tagihan</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($pendingSales === []): ?>
          <tr><td colspan="5" class="text-center text-light-on-surface-variant">Tidak ada invoice yang menunggu pengiriman atau pelunasan.</td></tr>
        <?php endif; ?>
        <?php foreach ($pendingSales as $sale): ?>
          <?php
            $doLabel = $sale['last_do_no']
                ? ($sale['delivery_status'] === 'delivered' ? $sale['last_do_no'] . ' Terkirim' : $sale['last_do_no'] . ' (Parsial)')
                : 'Siap Cetak SJ';
          ?>
          <tr>
            <td class="font-mono text-mono-md"><?= e($sale['invoice_no']) ?></td>
            <td><?= e($sale['buyer_name']) ?></td>
            <td><span class="font-label text-label-sm"><?= e($doLabel) ?></span></td>
            <td><?= payment_status_badge($sale['payment_status']) ?></td>
            <td class="tabular-nums"><?= rupiah($sale['total_amount']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
(function () {
  var tabs = document.querySelectorAll('.tab-btn');
  var panels = document.querySelectorAll('.tab-panel');
  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      tabs.forEach(function (t) { t.setAttribute('aria-selected', 'false'); });
      panels.forEach(function (p) { p.setAttribute('hidden', ''); });
      tab.setAttribute('aria-selected', 'true');
      var target = document.getElementById(tab.getAttribute('aria-controls'));
      if (target) target.removeAttribute('hidden');
    });
  });
})();
</script>
