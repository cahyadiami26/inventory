<?php
/**
 * PDF Bukti Penyesuaian Stok / Opname (A4) — dirender oleh dompdf.
 *
 * @var array      $adjustment
 * @var array|null $movement
 */
use App\Core\View;

$company = company_info();
$isIn = $adjustment['type'] === 'in';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Penyesuaian Stok <?= e($adjustment['adjustment_no']) ?></title>
  <?= View::partial('print/pdf/_style') ?>
</head>
<body>
<?= View::partial('print/pdf/_kop', [
    'company' => $company,
    'docBadge' => 'Dokumen Gudang',
    'docTitle' => 'Penyesuaian Stok',
    'docNo' => (string) $adjustment['adjustment_no'],
    'docDate' => 'Tanggal ' . date_id($adjustment['adjustment_date']),
    'meta' => [
        ['label' => 'Barang', 'value' => (string) $adjustment['product_name'], 'sub' => 'SKU ' . $adjustment['sku'] . ' · ' . ($adjustment['unit_symbol'] ?? '')],
        ['label' => 'Jenis penyesuaian', 'value' => $isIn ? 'Tambah stok (+)' : 'Kurangi stok (−)', 'sub' => 'Qty ' . ($isIn ? '+' : '−') . num_id($adjustment['qty']) . ' ' . ($adjustment['unit_symbol'] ?? '')],
        ['label' => 'Dicatat oleh', 'value' => (string) ($adjustment['creator_name'] ?? '-'), 'sub' => date_id($adjustment['created_at'], true)],
    ],
]) ?>

<table class="items">
  <thead>
    <tr>
      <th style="width: 22%;">Jenis Penyesuaian</th>
      <th style="width: 12%;" class="num">Qty</th>
      <th style="width: 16%;" class="num">Stok Sebelum</th>
      <th style="width: 16%;" class="num">Stok Sesudah</th>
      <th>Alasan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><?= $isIn ? 'Tambah (+ stok)' : 'Kurangi (− stok)' ?></td>
      <td class="num strong"><?= $isIn ? '+' : '−' ?><?= num_id($adjustment['qty']) ?> <?= e($adjustment['unit_symbol'] ?? '') ?></td>
      <td class="num"><?= $movement !== null ? num_id($movement['stock_before']) : '-' ?></td>
      <td class="num"><?= $movement !== null ? num_id($movement['stock_after']) : '-' ?></td>
      <td><?= e($adjustment['reason'] ?? '-') ?></td>
    </tr>
  </tbody>
</table>

<div class="closing">
  Perubahan stok di atas sudah tercatat pada kartu stok barang terkait.
  Dokumen ini menjadi bukti pelaksanaan stock opname / penyesuaian.
</div>

<?= View::partial('print/pdf/_signatures', ['signatures' => [
    ['label' => 'Petugas Gudang', 'name' => '................................'],
    ['label' => 'Mengetahui', 'name' => '................................'],
]]) ?>
</body>
</html>
