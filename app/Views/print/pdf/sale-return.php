<?php
/**
 * PDF Nota Retur dari Pembeli (A4) — dirender oleh dompdf.
 *
 * @var array $return
 * @var array $items
 */
use App\Core\View;
use App\Models\SaleReturn;

$company = company_info();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Retur Penjualan <?= e($return['return_no']) ?></title>
  <?= View::partial('print/pdf/_style') ?>
</head>
<body>
<?= View::partial('print/pdf/_kop', [
    'company' => $company,
    'docBadge' => 'Dokumen Retur',
    'docTitle' => 'Nota Retur',
    'docNo' => (string) $return['return_no'],
    'docDate' => 'Tanggal ' . date_id($return['return_date']),
    'meta' => [
        [
            'label' => 'Buyer',
            'value' => (string) $return['buyer_name'],
            'sub' => trim(($return['buyer_code'] ?? '') . (($return['buyer_phone'] ?? '') !== '' ? ' · ' . $return['buyer_phone'] : '')),
        ],
        [
            'label' => 'Referensi invoice',
            'value' => (string) $return['invoice_no'],
            'sub' => 'Tanggal ' . date_id($return['sale_date']) . ' · ' . SaleReturn::statusLabel($return['status']),
        ],
        [
            'label' => 'Alasan retur',
            'value' => SaleReturn::reasonLabel($return['reason']),
            'sub' => 'Retur dari pembeli',
        ],
    ],
]) ?>

<table class="items">
  <thead>
    <tr>
      <th style="width: 5%;" class="center">No</th>
      <th style="width: 15%;">SKU</th>
      <th>Nama Barang</th>
      <th style="width: 8%;" class="num">Qty</th>
      <th style="width: 9%;">Satuan</th>
      <th style="width: 9%;">Kondisi</th>
      <th style="width: 15%;" class="num">Harga</th>
      <th style="width: 16%;" class="num">Nilai Retur</th>
    </tr>
  </thead>
  <tbody>
    <?php $no = 0; foreach ($items as $it): $no++; ?>
      <tr>
        <td class="center"><?= $no ?></td>
        <td class="mono"><?= e($it['sku']) ?></td>
        <td><?= e($it['product_name']) ?></td>
        <td class="num"><?= num_id($it['qty']) ?></td>
        <td><?= e($it['unit_symbol'] ?? '') ?></td>
        <td><?= $it['condition'] === 'good' ? 'Baik' : 'Rusak' ?></td>
        <td class="num"><?= rupiah($it['unit_price']) ?></td>
        <td class="num strong"><?= rupiah($it['subtotal']) ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<table class="totals">
  <tr class="grand"><td>Total retur</td><td class="num"><?= rupiah($return['total_amount']) ?></td></tr>
  <tr><td class="muted">Nilai masuk stok</td><td class="num"><?= rupiah($return['stock_amount']) ?></td></tr>
</table>

<?php if (!empty($return['notes'])): ?>
  <div class="note-box">
    <div class="note-title">Catatan</div>
    <?= nl2br(e($return['notes'])) ?>
  </div>
<?php endif; ?>

<div class="closing">
  Nilai retur mengurangi tagihan invoice terkait. Barang telah dikembalikan sesuai kondisi di atas.
</div>

<?= View::partial('print/pdf/_signatures', ['signatures' => [
    ['label' => 'Bagian Gudang', 'name' => '................................'],
    ['label' => 'Sales', 'name' => '................................'],
    ['label' => 'Penerima (Buyer)', 'name' => '................................'],
]]) ?>
</body>
</html>
