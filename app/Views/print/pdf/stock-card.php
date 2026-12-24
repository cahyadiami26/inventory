<?php
/**
 * PDF Kartu Stok (A4) — dirender oleh dompdf.
 *
 * @var array  $product
 * @var array  $card
 * @var string $dateFrom
 * @var string $dateTo
 */
use App\Core\View;
use App\Models\StockMovement;

$company = company_info();
$periode = ($dateFrom !== '' ? date_id($dateFrom) : 'Awal') . '  –  ' . ($dateTo !== '' ? date_id($dateTo) : 'Sekarang');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Kartu Stok <?= e($product['sku']) ?></title>
  <?= View::partial('print/pdf/_style') ?>
</head>
<body>
<?= View::partial('print/pdf/_kop', [
    'company' => $company,
    'docBadge' => 'Dokumen Gudang',
    'docTitle' => 'Kartu Stok',
    'docNo' => '',
    'docDate' => 'Periode ' . $periode,
    'meta' => [
        ['label' => 'Barang', 'value' => (string) $product['name'], 'sub' => 'SKU ' . $product['sku']],
        ['label' => 'Saldo awal', 'value' => num_id($card['opening']) . ' ' . ($product['unit_symbol'] ?? '')],
        ['label' => 'Saldo akhir', 'value' => num_id($card['closing']) . ' ' . ($product['unit_symbol'] ?? '')],
    ],
]) ?>

<table class="items">
  <thead>
    <tr>
      <th style="width: 5%;" class="center">No</th>
      <th style="width: 14%;">Tanggal</th>
      <th style="width: 20%;">Sumber / Dokumen</th>
      <th>Keterangan</th>
      <th style="width: 9%;" class="num">Masuk</th>
      <th style="width: 9%;" class="num">Keluar</th>
      <th style="width: 9%;" class="num">Saldo</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td></td>
      <td><?= $dateFrom !== '' ? date_id($dateFrom) : 'Awal' ?></td>
      <td colspan="3" class="strong">Saldo Awal</td>
      <td></td>
      <td class="num strong"><?= num_id($card['opening']) ?></td>
    </tr>
    <?php if ($card['rows'] === []): ?>
      <tr><td colspan="7" class="center muted">Tidak ada mutasi pada periode ini.</td></tr>
    <?php endif; ?>
    <?php $no = 0; foreach ($card['rows'] as $m): $no++; $isOut = $m['type'] === 'out'; ?>
      <tr>
        <td class="center"><?= $no ?></td>
        <td><?= date_id($m['movement_date'], true) ?></td>
        <td>
          <?= e(StockMovement::referenceLabel($m['reference_type'])) ?>
          <?php if (!empty($m['doc_no'])): ?>
            <span class="mono"> <?= e($m['doc_no']) ?></span>
          <?php endif; ?>
        </td>
        <td><?= e($m['notes'] ?? '-') ?></td>
        <td class="num"><?= $isOut ? '-' : num_id($m['qty']) ?></td>
        <td class="num"><?= $isOut ? num_id($m['qty']) : '-' ?></td>
        <td class="num"><?= num_id($m['running_after']) ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr>
      <td colspan="3" class="strong">Total mutasi periode</td>
      <td class="muted"><?= num_id(count($card['rows'])) ?> baris</td>
      <td class="num strong"><?= num_id($card['total_in']) ?></td>
      <td class="num strong"><?= num_id($card['total_out']) ?></td>
      <td class="num strong"><?= num_id($card['closing']) ?></td>
    </tr>
  </tfoot>
</table>

<div class="closing">
  Kartu stok ini menunjukkan saldo berjalan barang <strong><?= e($product['name']) ?></strong>
  untuk periode <?= e($periode) ?>. Saldo akhir dihitung ulang dari saldo awal + masuk − keluar.
</div>

<?= View::partial('print/pdf/_signatures', ['signatures' => [
    ['label' => 'Petugas Gudang', 'name' => '................................'],
    ['label' => 'Mengetahui', 'name' => '................................'],
]]) ?>
</body>
</html>
