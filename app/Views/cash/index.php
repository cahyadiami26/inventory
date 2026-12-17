<?php
/**
 * Arus Kas: ringkasan kas, transaksi manual (pemasukan/pengeluaran), daftar transaksi + saldo berjalan.
 *
 * @var array $rows
 * @var array $pagination
 * @var array $ledger
 * @var array $overall
 * @var array $filters
 * @var array $categories
 * @var array $manualCategories
 * @var array $old
 * @var array $errors
 * @var bool $canManage
 */
use App\Models\CashTransaction;

$filterQuery = array_filter([
    'q' => $filters['search'],
    'type' => $filters['type'],
    'category' => $filters['category'],
    'source' => $filters['source'],
    'date_from' => $filters['date_from'],
    'date_to' => $filters['date_to'],
], static fn ($v) => $v !== null && $v !== '');
$highlight = isset($_GET['highlight']) ? (int) $_GET['highlight'] : 0;
$val = static function (string $key, mixed $default = '') use ($old): string {
    return e($old[$key] ?? $default);
};
$selType = (string) ($old['type'] ?? 'out');
$selCat = (string) ($old['category'] ?? 'operasional');
$hasFilter = $filterQuery !== [];
$categoryBadge = static function (?string $category): string {
    return status_badge(CashTransaction::categoryLabel($category), CashTransaction::categoryTone($category));
};
?>
<div class="flex flex-wrap items-start justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface">Arus Kas</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Seluruh uang masuk &amp; keluar: otomatis dari pembayaran penjualan/pembelian, ditambah transaksi operasional manual (listrik, bensin, gaji, dll).</p>
  </div>
</div>

<!-- Ringkasan keseluruhan -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-gutter-md">
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Kas Masuk</span>
    <span class="font-display text-headline-lg text-light-secondary tabular-nums"><?= rupiah($overall['total_in']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($overall['auto_count']) ?> transaksi otomatis + manual</span>
  </section>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Total Kas Keluar</span>
    <span class="font-display text-headline-lg text-light-error tabular-nums"><?= rupiah($overall['total_out']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($overall['manual_count']) ?> transaksi manual tercatat</span>
  </section>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
    <span class="font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider">Saldo Kas</span>
    <span class="font-display text-headline-lg tabular-nums <?= $overall['balance'] < 0 ? 'text-light-error' : 'text-light-on-surface' ?>"><?= rupiah($overall['balance']) ?></span>
    <span class="font-body text-body-sm text-light-on-surface-variant">Masuk − keluar (all time)</span>
  </section>
</div>

<?php if ($canManage): ?>
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md no-print">
  <div class="flex flex-col gap-gutter-xs">
    <h2 class="font-title text-title-lg text-light-on-surface">Catat Transaksi Manual</h2>
    <p class="font-body text-body-sm text-light-on-surface-variant">Untuk biaya operasional, gaji, transport, tambah modal, atau koreksi kas. Transaksi dari pembayaran penjualan/pembelian sudah tercatat otomatis dan tidak perlu diinput ulang.</p>
  </div>
  <form method="post" action="<?= url('cash.store') ?>" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12 gap-gutter-md items-end">
    <?= csrf_field() ?>
    <div>
      <label class="label-base" for="trx_date">Tanggal <span class="text-light-error">*</span></label>
      <input class="input-base" type="date" id="trx_date" name="trx_date" value="<?= $val('trx_date', today()) ?>" required>
      <?= form_error($errors, 'trx_date') ?>
    </div>
    <div>
      <label class="label-base" for="type">Jenis <span class="text-light-error">*</span></label>
      <select class="select-base" id="type" name="type">
        <option value="out"<?= selected('out', $selType) ?>>Kas Keluar (−)</option>
        <option value="in"<?= selected('in', $selType) ?>>Kas Masuk (+)</option>
      </select>
      <?= form_error($errors, 'type') ?>
    </div>
    <div>
      <label class="label-base" for="category">Kategori <span class="text-light-error">*</span></label>
      <select class="select-base" id="category" name="category">
        <?php foreach ($manualCategories as $mc): ?>
          <option value="<?= e($mc) ?>"<?= selected($mc, $selCat) ?>><?= e(CashTransaction::categoryLabel($mc)) ?></option>
        <?php endforeach; ?>
      </select>
      <?= form_error($errors, 'category') ?>
    </div>
    <div>
      <label class="label-base" for="amount">Jumlah (Rp) <span class="text-light-error">*</span></label>
      <input class="input-base" type="number" id="amount" name="amount" min="1" step="1" value="<?= $val('amount') ?>" required>
      <?= form_error($errors, 'amount') ?>
    </div>
    <div class="md:col-span-2 xl:col-span-5">
      <label class="label-base" for="description">Keterangan <span class="text-light-error">*</span></label>
      <input class="input-base" type="text" id="description" name="description" maxlength="255" value="<?= $val('description') ?>" placeholder="Misal: bayar listrik toko / bensin pengiriman" required>
      <?= form_error($errors, 'description') ?>
    </div>
    <div class="xl:col-span-12 flex justify-end">
      <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">savings</span>
        <span class="font-label text-label-lg">Simpan Transaksi Kas</span>
      </button>
    </div>
  </form>
</section>
<?php endif; ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg flex flex-col">
  <div class="p-gutter-lg border-b border-light-outline-variant flex flex-col gap-gutter-md">
    <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
      <div>
        <h2 class="font-title text-title-lg text-light-on-surface">Buku Kas</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant"><?= num_id($pagination['total']) ?> transaksi pada filter ini · saldo berjalan dihitung kronologis</p>
      </div>
      <div class="flex flex-wrap items-center gap-gutter-sm font-body text-body-sm text-light-on-surface-variant">
        <span>Masuk: <strong class="text-light-secondary tabular-nums"><?= rupiah($ledger['total_in']) ?></strong></span>
        <span>·</span>
        <span>Keluar: <strong class="text-light-error tabular-nums"><?= rupiah($ledger['total_out']) ?></strong></span>
        <span>·</span>
        <span>Saldo: <strong class="text-light-on-surface tabular-nums"><?= rupiah($ledger['closing']) ?></strong></span>
      </div>
    </div>
    <form method="get" action="<?= base_url() ?>/index.php" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-6 gap-gutter-sm items-end">
      <input type="hidden" name="r" value="cash">
      <div>
        <label class="label-base" for="f-q">Cari</label>
        <input class="input-base" type="search" id="f-q" name="q" value="<?= e($filters['search']) ?>" placeholder="Keterangan / kategori...">
      </div>
      <div>
        <label class="label-base" for="f-type">Jenis</label>
        <select class="select-base" id="f-type" name="type">
          <option value="">Semua</option>
          <option value="in"<?= selected('in', $filters['type']) ?>>Kas Masuk</option>
          <option value="out"<?= selected('out', $filters['type']) ?>>Kas Keluar</option>
        </select>
      </div>
      <div>
        <label class="label-base" for="f-cat">Kategori</label>
        <select class="select-base" id="f-cat" name="category">
          <option value="">Semua kategori</option>
          <?php foreach ($categories as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= selected($key, $filters['category']) ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="label-base" for="f-src">Sumber</label>
        <select class="select-base" id="f-src" name="source">
          <option value="">Semua sumber</option>
          <option value="auto"<?= selected('auto', $filters['source']) ?>>Otomatis (pembayaran)</option>
          <option value="manual"<?= selected('manual', $filters['source']) ?>>Manual</option>
        </select>
      </div>
      <div class="grid grid-cols-2 gap-gutter-xs">
        <div>
          <label class="label-base" for="f-from">Dari</label>
          <input class="input-base" type="date" id="f-from" name="date_from" value="<?= e($filters['date_from']) ?>">
        </div>
        <div>
          <label class="label-base" for="f-to">Sampai</label>
          <input class="input-base" type="date" id="f-to" name="date_to" value="<?= e($filters['date_to']) ?>">
        </div>
      </div>
      <div class="flex flex-wrap items-center gap-gutter-sm">
        <button type="submit" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">filter_list</span>
          <span class="font-label text-label-md">Terapkan</span>
        </button>
        <?php if ($hasFilter): ?>
          <a href="<?= url('cash') ?>" class="inline-flex items-center px-gutter-sm py-gutter-sm font-label text-label-md text-light-primary">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Keterangan</th>
          <th>Kategori</th>
          <th>Jenis</th>
          <th class="text-right">Kas Masuk</th>
          <th class="text-right">Kas Keluar</th>
          <th class="text-right">Saldo</th>
          <th>Sumber</th>
          <th>Dicatat Oleh</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows === []): ?>
          <tr><td colspan="10" class="text-center text-light-on-surface-variant py-8"><?= $hasFilter ? 'Tidak ada transaksi yang cocok dengan filter.' : 'Belum ada transaksi kas.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $c): ?>
          <?php $isIn = $c['type'] === 'in'; ?>
          <tr class="<?= (int) $c['id'] === $highlight ? 'bg-light-secondary-container/40' : '' ?>">
            <td class="whitespace-nowrap"><?= date_id($c['trx_date']) ?></td>
            <td class="font-body text-body-md text-light-on-surface max-w-[300px]"><?= e($c['description'] ?? '-') ?></td>
            <td><?= $categoryBadge($c['category']) ?></td>
            <td><?= $isIn ? status_badge('Masuk', 'success') : status_badge('Keluar', 'warning') ?></td>
            <td class="text-right tabular-nums font-label text-light-secondary"><?= $isIn ? rupiah($c['amount']) : '-' ?></td>
            <td class="text-right tabular-nums font-label text-light-error"><?= $isIn ? '-' : rupiah($c['amount']) ?></td>
            <td class="text-right tabular-nums <?= $c['running_after'] < 0 ? 'text-light-error' : '' ?>"><?= rupiah($c['running_after']) ?></td>
            <td>
              <?php if ($c['is_manual']): ?>
                <?= status_badge('Manual', 'primary') ?>
              <?php else: ?>
                <div class="flex flex-col gap-gutter-xs items-start">
                  <?= status_badge('Otomatis', 'neutral') ?>
                  <?php if (!empty($c['payment_no'])): ?>
                    <span class="font-mono text-mono-sm text-light-on-surface-variant"><?= e($c['payment_no']) ?></span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </td>
            <td class="font-body text-body-sm"><?= e($c['creator_name'] ?? '-') ?></td>
            <td class="text-right whitespace-nowrap">
              <?php if ($canManage && $c['is_manual']): ?>
                <form method="post" action="<?= url('cash.delete') ?>" class="inline-flex" onsubmit="return confirm('Hapus transaksi kas manual ini?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                  <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded text-light-error hover:bg-light-error-container transition-colors duration-state-change" title="Hapus transaksi manual" aria-label="Hapus transaksi kas manual <?= e($c['description'] ?? '') ?>">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
                  </button>
                </form>
              <?php else: ?>
                <span class="font-body text-body-sm text-light-on-surface-variant">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= partial('partials/pagination', ['pagination' => $pagination, 'route' => 'cash', 'query' => $filterQuery]) ?>
</section>
