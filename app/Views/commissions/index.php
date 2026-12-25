<?php
/**
 * Komisi Sales — status komisi per invoice, sisa komisi, dan riwayat pembayaran.
 *
 * @var array $filters
 * @var array $rows
 * @var array $summary
 * @var array $payouts
 * @var array $salesPersons
 * @var bool $canManage
 * @var array $settings
 */
use App\Models\CommissionPayout;

$filterQuery = array_filter([
    'sales_person_id' => (int) ($filters['sales_person_id'] ?? 0) > 0 ? (int) $filters['sales_person_id'] : null,
    'status' => $filters['status'] ?? '',
    'date_from' => $filters['date_from'] ?? '',
    'date_to' => $filters['date_to'] ?? '',
    'q' => $filters['search'] ?? '',
], static fn ($v) => $v !== null && $v !== '');
$badge = static fn (string $status): string => status_badge(
    CommissionPayout::statusLabel($status),
    CommissionPayout::statusTone($status)
);
$selectedPerson = 0;
foreach ($salesPersons as $person) {
    if ((int) $person['id'] === (int) ($filters['sales_person_id'] ?? 0)) {
        $selectedPerson = (int) $person['id'];
        break;
    }
}
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Komisi Sales</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">
      Pantau komisi yang menjadi hak sales per invoice, catat pembayarannya, dan cetak bukti bayar.
      Sisa komisi dihitung dari komisi invoice dikurangi seluruh pembayaran komisi yang sudah dicatat.
    </p>
  </div>
  <div class="flex flex-wrap items-center gap-gutter-sm">
    <a href="<?= url('reports', ['tab' => 'commissions']) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px] text-light-secondary" aria-hidden="true">bar_chart</span>
      <span class="font-label text-label-md">Laporan Komisi</span>
    </a>
    <?php if ($canManage): ?>
      <a href="<?= url('commissions.create', $selectedPerson > 0 ? ['sales_person_id' => $selectedPerson] : []) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">payments</span>
        <span class="font-label text-label-lg">Catat Pembayaran</span>
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- Ringkasan -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-gutter-lg">
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Komisi</span>
    <span class="font-display text-display-lg-mobile text-light-on-surface tabular-nums"><?= rupiah($summary['earned']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($summary['count']) ?> invoice ber-sales person</span>
  </section>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Sudah Dibayar</span>
    <span class="font-display text-display-lg-mobile text-light-secondary tabular-nums"><?= rupiah($summary['paid']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($summary['paid_count']) ?> invoice lunas komisi</span>
  </section>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Sisa Komisi</span>
    <span class="font-display text-display-lg-mobile <?= $summary['remaining'] > 0 ? 'text-warning' : 'text-light-secondary' ?> tabular-nums"><?= rupiah($summary['remaining']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($summary['unpaid_count']) ?> belum dibayar · <?= num_id($summary['partial_count']) ?> sebagian</span>
  </section>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Perlu Perhatian</span>
    <span class="font-display text-display-lg-mobile <?= $summary['overpaid'] > 0 ? 'text-light-error' : 'text-light-on-surface' ?> tabular-nums"><?= rupiah($summary['overpaid']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($summary['overpaid_count']) ?> invoice kelebihan bayar (retur setelah komisi dibayar)</span>
  </section>
</div>

<!-- Filter -->
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg">
  <form method="get" action="<?= url('commissions') ?>" class="grid grid-cols-1 md:grid-cols-6 gap-gutter-md items-end">
    <div class="md:col-span-2">
      <label class="label-base" for="f-person">Sales Person</label>
      <select class="select-base" id="f-person" name="sales_person_id">
        <option value="">Semua sales person</option>
        <?php foreach ($salesPersons as $person): ?>
          <option value="<?= (int) $person['id'] ?>"<?= selected($person['id'], $filters['sales_person_id'] ?? 0) ?>>
            <?= e($person['code']) ?> — <?= e($person['name']) ?><?= (int) $person['is_active'] === 1 ? '' : ' (nonaktif)' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="label-base" for="f-status">Status Komisi</label>
      <select class="select-base" id="f-status" name="status">
        <option value="">Semua status</option>
        <?php foreach ([CommissionPayout::STATUS_UNPAID, CommissionPayout::STATUS_PARTIAL, CommissionPayout::STATUS_PAID, CommissionPayout::STATUS_OVERPAID] as $status): ?>
          <option value="<?= e($status) ?>"<?= selected($status, $filters['status'] ?? '') ?>><?= e(CommissionPayout::statusLabel($status)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="label-base" for="f-from">Dari Tanggal</label>
      <input class="input-base" type="date" id="f-from" name="date_from" value="<?= e($filters['date_from'] ?? '') ?>">
    </div>
    <div>
      <label class="label-base" for="f-to">Sampai Tanggal</label>
      <input class="input-base" type="date" id="f-to" name="date_to" value="<?= e($filters['date_to'] ?? '') ?>">
    </div>
    <div class="flex items-end gap-gutter-xs">
      <div class="flex-1">
        <label class="label-base" for="f-q">Cari</label>
        <input class="input-base" type="search" id="f-q" name="q" value="<?= e($filters['search'] ?? '') ?>" placeholder="No. invoice / buyer">
      </div>
      <button type="submit" class="inline-flex items-center justify-center px-gutter-md py-gutter-sm rounded bg-light-secondary text-light-on-secondary font-label text-label-md hover:opacity-90 transition-opacity">
        Filter
      </button>
    </div>
  </form>
  <?php if ($filterQuery !== []): ?>
    <a href="<?= url('commissions') ?>" class="inline-flex items-center gap-gutter-xs mt-gutter-sm font-label text-label-md text-light-primary hover:underline">
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">filter_alt_off</span> Reset filter
    </a>
  <?php endif; ?>
</section>

<!-- Status komisi per invoice -->
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg border-b border-light-outline-variant flex flex-wrap items-center justify-between gap-gutter-sm">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Status Komisi per Invoice</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id(count($rows)) ?> invoice sesuai filter. Nilai komisi mengikuti snapshot mode &amp; rate pada invoice.</p>
    </div>
    <span class="font-body text-body-sm text-light-on-surface-variant">
      Mode global: <strong class="text-light-on-surface"><?= e(\App\Services\CommissionService::modeLabel($settings['mode'])) ?></strong>
    </span>
  </div>
  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Invoice</th>
          <th>Sales</th>
          <th>Buyer</th>
          <th class="text-right">Netto Invoice</th>
          <th class="text-right">Komisi</th>
          <th class="text-right">Sudah Dibayar</th>
          <th class="text-right">Sisa Komisi</th>
          <th>Status</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows === []): ?>
          <tr><td colspan="9" class="text-center text-light-on-surface-variant py-8">Tidak ada invoice dengan komisi pada filter ini.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
          <tr>
            <td>
              <a href="<?= url('sales.show', ['id' => (int) $row['id']]) ?>" class="font-mono text-mono-sm text-light-primary hover:underline"><?= e($row['invoice_no']) ?></a>
              <span class="block font-body text-body-sm text-light-on-surface-variant"><?= date_id($row['sale_date']) ?></span>
            </td>
            <td>
              <span class="font-label text-label-md text-light-on-surface"><?= e($row['sales_person_name']) ?></span>
              <span class="block font-mono text-mono-sm text-light-on-surface-variant"><?= e($row['sales_person_code']) ?></span>
            </td>
            <td>
              <?= e($row['buyer_name']) ?>
              <span class="block font-body text-body-sm text-light-on-surface-variant"><?= e(\App\Services\CommissionService::modeLabel($row['commission_mode'] ?? null)) ?></span>
            </td>
            <td class="text-right tabular-nums"><?= rupiah($row['net_amount']) ?></td>
            <td class="text-right tabular-nums font-label text-light-secondary"><?= rupiah($row['commission_earned']) ?></td>
            <td class="text-right tabular-nums"><?= rupiah($row['commission_paid']) ?></td>
            <td class="text-right tabular-nums font-label <?= $row['commission_remaining'] > 0 ? 'text-warning' : 'text-light-on-surface-variant' ?>">
              <?= rupiah($row['commission_remaining']) ?>
              <?php if ($row['commission_overpaid'] > 0): ?>
                <span class="block text-light-error">lebih <?= rupiah($row['commission_overpaid']) ?></span>
              <?php endif; ?>
            </td>
            <td><?= $badge((string) $row['commission_status']) ?></td>
            <td class="text-right whitespace-nowrap">
              <?php if ($canManage && $row['commission_remaining'] > 0): ?>
                <a href="<?= url('commissions.create', ['sales_person_id' => (int) $row['sales_person_id'], 'sale_id' => (int) $row['id']]) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
                  <span class="material-symbols-outlined text-[16px]" aria-hidden="true">payments</span>
                  <span class="font-label text-label-md">Bayar</span>
                </a>
              <?php else: ?>
                <a href="<?= url('sales.show', ['id' => (int) $row['id']]) ?>" class="inline-flex items-center px-gutter-sm py-gutter-xs rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant font-label text-label-md">Lihat</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Riwayat pembayaran -->
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg border-b border-light-outline-variant flex flex-wrap items-center justify-between gap-gutter-sm">
    <div>
      <h2 class="font-title text-title-lg text-light-on-surface">Riwayat Pembayaran Komisi</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant">Setiap pembayaran otomatis tercatat sebagai kas keluar kategori Komisi Sales.</p>
    </div>
    <span class="font-body text-body-sm text-light-on-surface-variant"><?= num_id(count($payouts)) ?> pembayaran terakhir</span>
  </div>
  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>No. Bukti</th>
          <th>Tanggal</th>
          <th>Sales Person</th>
          <th class="text-right">Jumlah Invoice</th>
          <th class="text-right">Total Dibayar</th>
          <th>Dicatat Oleh</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($payouts === []): ?>
          <tr><td colspan="7" class="text-center text-light-on-surface-variant py-8">Belum ada pembayaran komisi.</td></tr>
        <?php endif; ?>
        <?php foreach ($payouts as $payout): ?>
          <tr>
            <td class="font-mono text-mono-sm whitespace-nowrap"><?= e($payout['payout_no']) ?></td>
            <td class="whitespace-nowrap"><?= date_id($payout['payout_date']) ?></td>
            <td>
              <?= e($payout['sales_person_name']) ?>
              <span class="block font-mono text-mono-sm text-light-on-surface-variant"><?= e($payout['sales_person_code']) ?></span>
            </td>
            <td class="text-right tabular-nums"><?= num_id($payout['item_count']) ?></td>
            <td class="text-right tabular-nums font-label"><?= rupiah($payout['total_amount']) ?></td>
            <td><?= e($payout['creator_name'] ?? '-') ?></td>
            <td class="text-right whitespace-nowrap">
              <a href="<?= url('commissions.show', ['id' => (int) $payout['id']]) ?>" class="inline-flex items-center px-gutter-sm py-gutter-xs rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant font-label text-label-md">Detail</a>
              <a href="<?= url('print.commission', ['id' => (int) $payout['id']]) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded bg-light-secondary text-light-on-secondary ml-gutter-xs font-label text-label-md">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">print</span> Struk
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
