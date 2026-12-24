<?php
/**
 * Kartu Stok satu barang: saldo awal periode, mutasi kronologis dengan saldo berjalan, saldo akhir.
 *
 * @var array|null $product
 * @var array|null $card
 * @var array $products
 * @var string $dateFrom
 * @var string $dateTo
 */
use App\Models\StockMovement;

$typeBadge = static function (string $type): string {
    return match ($type) {
        'in'         => status_badge('Masuk', 'success'),
        'out'        => status_badge('Keluar', 'warning'),
        'adjustment' => status_badge('Penyesuaian', 'primary'),
        default      => status_badge(ucfirst($type)),
    };
};
$filterQuery = array_filter([
    'product_id' => $product['id'] ?? null,
    'date_from'  => $dateFrom,
    'date_to'    => $dateTo,
], static fn ($v) => $v !== null && $v !== '');
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md no-print">
  <div class="flex flex-col gap-gutter-xs">
    <nav class="flex items-center gap-gutter-xs font-body text-body-sm text-light-on-surface-variant" aria-label="Breadcrumb">
      <a href="<?= url('stock-movements') ?>" class="hover:text-light-primary">Mutasi &amp; Kartu Stok</a>
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
      <span class="text-light-on-surface">Kartu Stok</span>
    </nav>
    <h1 class="font-headline text-headline-lg text-light-on-surface">Kartu Stok</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Riwayat mutasi kronologis satu barang dengan saldo berjalan, siap dicetak sebagai bukti kartu stok.</p>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm">
    <a href="<?= url('print.stock-card', $filterQuery) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">picture_as_pdf</span>
      <span class="font-label text-label-lg">Cetak PDF</span>
    </a>
    <a href="<?= url('stock-movements', $filterQuery) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
      <span class="font-label text-label-md">Kembali ke Mutasi</span>
    </a>
  </div>
</div>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg no-print flex flex-col gap-gutter-md">
  <form method="get" action="<?= base_url() ?>/index.php" class="grid grid-cols-1 md:grid-cols-4 gap-gutter-sm items-end">
    <input type="hidden" name="r" value="stock-movements.card">
    <div class="md:col-span-2">
      <label class="label-base" for="f-prod">Barang</label>
      <select class="select-base" id="f-prod" name="product_id">
        <?php foreach ($products as $p): ?>
          <option value="<?= (int) $p['id'] ?>"<?= selected($p['id'], $product['id'] ?? '') ?>><?= e($p['sku']) ?> — <?= e($p['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="label-base" for="f-from">Dari Tanggal</label>
      <input class="input-base" type="date" id="f-from" name="date_from" value="<?= e($dateFrom) ?>">
    </div>
    <div>
      <label class="label-base" for="f-to">Sampai Tanggal</label>
      <input class="input-base" type="date" id="f-to" name="date_to" value="<?= e($dateTo) ?>">
    </div>
    <div class="md:col-span-4 flex flex-wrap items-center gap-gutter-sm">
      <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">menu_book</span>
        <span class="font-label text-label-md">Tampilkan Kartu Stok</span>
      </button>
      <?php if ($dateFrom !== '' || $dateTo !== ''): ?>
        <a href="<?= url('stock-movements.card', ['product_id' => (int) ($product['id'] ?? 0)]) ?>" class="inline-flex items-center px-gutter-sm py-gutter-sm font-label text-label-md text-light-primary">Tanpa filter tanggal</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<?php if ($product === null || $card === null): ?>
  <p class="font-body text-body-md text-light-on-surface-variant">Belum ada barang untuk ditampilkan kartu stoknya.</p>
<?php else: ?>
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs xl:col-span-2">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Barang</span>
    <span class="font-title text-title-lg text-light-on-surface"><?= e($product['name']) ?></span>
    <span class="font-mono text-mono-sm text-light-on-surface-variant"><?= e($product['sku']) ?> · Satuan: <?= e($product['unit_symbol'] ?? '-') ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant">Kategori: <?= e($product['category_name'] ?? '-') ?></span>
  </div>
  <div class="flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Periode</span>
    <span class="font-body text-body-md text-light-on-surface"><?= $dateFrom !== '' ? date_id($dateFrom) : 'Awal' ?> — <?= $dateTo !== '' ? date_id($dateTo) : 'Sekarang' ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant">Stok tercatat saat ini: <strong><?= num_id($product['current_stock']) ?></strong> <?= e($product['unit_symbol'] ?? '') ?></span>
  </div>
  <div class="flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Ringkasan</span>
    <div class="flex items-center justify-between font-body text-body-sm text-light-on-surface-variant"><span>Saldo awal</span><span class="tabular-nums text-light-on-surface"><?= num_id($card['opening']) ?></span></div>
    <div class="flex items-center justify-between font-body text-body-sm text-light-on-surface-variant"><span>Total masuk</span><span class="tabular-nums text-light-secondary">+<?= num_id($card['total_in']) ?></span></div>
    <div class="flex items-center justify-between font-body text-body-sm text-light-on-surface-variant"><span>Total keluar</span><span class="tabular-nums text-warning">−<?= num_id($card['total_out']) ?></span></div>
    <div class="flex items-center justify-between font-title text-title-md text-light-on-surface border-t border-light-outline-variant pt-gutter-xs"><span>Saldo akhir</span><span class="tabular-nums"><?= num_id($card['closing']) ?></span></div>
  </div>
</section>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg border-b border-light-outline-variant flex flex-wrap items-center justify-between gap-gutter-sm">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Mutasi <?= e($product['name']) ?></h2>
      <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id(count($card['rows'])) ?> baris mutasi pada periode ini</p>
    </div>
    <span class="font-mono text-mono-sm text-light-on-surface-variant"><?= e($product['sku']) ?></span>
  </div>
  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 48px;">No</th>
          <th>Tanggal</th>
          <th>Sumber / Dokumen</th>
          <th>Keterangan</th>
          <th class="text-right">Masuk</th>
          <th class="text-right">Keluar</th>
          <th class="text-right">Saldo</th>
          <th>User</th>
        </tr>
      </thead>
      <tbody>
        <tr class="bg-light-surface-container-low">
          <td></td>
          <td class="whitespace-nowrap font-label"><?= $dateFrom !== '' ? date_id($dateFrom) : 'Awal' ?></td>
          <td colspan="3" class="font-label text-light-on-surface">Saldo Awal</td>
          <td></td>
          <td class="text-right tabular-nums font-label"><?= num_id($card['opening']) ?></td>
          <td></td>
        </tr>
        <?php if ($card['rows'] === []): ?>
          <tr><td colspan="8" class="text-center text-light-on-surface-variant py-8">Tidak ada mutasi pada periode ini.</td></tr>
        <?php endif; ?>
        <?php $no = 0; foreach ($card['rows'] as $m): $no++; ?>
          <?php $isOut = $m['type'] === 'out'; ?>
          <tr>
            <td><?= $no ?></td>
            <td class="whitespace-nowrap"><?= date_id($m['movement_date'], true) ?></td>
            <td>
              <div class="flex flex-col gap-gutter-xs items-start">
                <span class="font-body text-body-sm text-light-on-surface"><?= e(StockMovement::referenceLabel($m['reference_type'])) ?></span>
                <?php if (!empty($m['doc_no'])): ?>
                  <span class="font-mono text-mono-sm text-light-primary"><?= e($m['doc_no']) ?><?= !empty($m['ref_no']) ? ' · ' . e($m['ref_no']) : '' ?></span>
                <?php endif; ?>
              </div>
            </td>
            <td class="font-body text-body-sm text-light-on-surface-variant max-w-[260px]"><?= e($m['notes'] ?? '-') ?></td>
            <td class="text-right tabular-nums text-light-secondary font-label"><?= $isOut ? '-' : num_id($m['qty']) ?></td>
            <td class="text-right tabular-nums text-warning font-label"><?= $isOut ? num_id($m['qty']) : '-' ?></td>
            <td class="text-right tabular-nums font-label"><?= num_id($m['running_after']) ?></td>
            <td class="font-body text-body-sm"><?= e($m['creator_name'] ?? '-') ?></td>
          </tr>
        <?php endforeach; ?>
        <tr class="bg-light-surface-container-low">
          <td></td>
          <td class="whitespace-nowrap font-label"><?= $dateTo !== '' ? date_id($dateTo) : 'Sekarang' ?></td>
          <td colspan="3" class="font-label text-light-on-surface">Saldo Akhir</td>
          <td class="text-right tabular-nums font-label text-light-secondary"><?= num_id($card['total_in']) ?></td>
          <td class="text-right tabular-nums font-label text-warning"><?= num_id($card['total_out']) ?></td>
          <td class="text-right tabular-nums font-title text-title-md text-light-on-surface"><?= num_id($card['closing']) ?></td>
          <td></td>
        </tr>
      </tbody>
    </table>
  </div>
  <div class="p-gutter-md border-t border-light-outline-variant font-body text-body-sm text-light-on-surface-variant">
    Catatan: kolom <strong>Masuk</strong> mencakup mutasi tipe <em>in</em> (Penerimaan Barang, penyesuaian tambah, stok awal); kolom <strong>Keluar</strong> mencakup mutasi tipe <em>out</em> (surat jalan, penyesuaian kurang). Saldo dihitung ulang dari saldo awal.
  </div>
</section>
<?php endif; ?>
