<?php
/**
 * PDF Bukti Penerimaan Barang (A4) — dirender oleh dompdf.
 *
 * @var array $receipt
 * @var array $items
 */
use App\Core\View;
use App\Models\Report;

$company = company_info();
$totalQty = 0;
foreach ($items as $it) {
    $totalQty += (int) $it['qty_received'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Penerimaan Barang <?= e($receipt['receipt_no']) ?></title>
  <?= View::partial('print/pdf/_style') ?>
</head>
<body>
<?= View::partial('print/pdf/_kop', [
    'company' => $company,
    'docBadge' => 'Dokumen Gudang',
    'docTitle' => 'Penerimaan Barang',
    'docNo' => (string) $receipt['receipt_no'],
    'docDate' => 'Tanggal terima ' . date_id($receipt['receipt_date']),
    'meta' => [
        [
            'label' => 'Supplier / Pengirim',
            'value' => (string) $receipt['supplier_name'],
            'sub' => trim(($receipt['supplier_code'] ?? '') . (($receipt['supplier_phone'] ?? '') !== '' ? ' · ' . $receipt['supplier_phone'] : '')),
        ],
        [
            'label' => 'Referensi pesanan',
            'value' => (string) $receipt['purchase_no'],
            'sub' => 'Tanggal PO ' . date_id($receipt['purchase_date']) . ' · Status ' . Report::receiptStatusLabel($receipt['receipt_status']),
        ],
        [
            'label' => 'Penerimaan',
            'value' => (string) (($receipt['receiver_name'] ?? '') !== '' ? $receipt['receiver_name'] : '-'),
            'sub' => 'Total qty diterima ' . num_id($totalQty) . ' unit',
        ],
    ],
]) ?>

<table class="items">
  <thead>
    <tr>
      <th style="width: 4%;" class="center">No</th>
      <th style="width: 12%;">SKU / Kode</th>
      <th style="width: 25%;">Nama Barang</th>
      <th style="width: 7%;">Satuan</th>
      <th style="width: 10%;" class="num">Qty Dipesan</th>
      <th style="width: 11%;" class="num">Qty Diterima</th>
      <th style="width: 11%;" class="num">Total Diterima</th>
      <th style="width: 20%;">Kondisi / Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <?php $no = 0; foreach ($items as $it): $no++; ?>
      <?php $sisa = max(0, (int) $it['qty_ordered'] - (int) $it['qty_received_total']); ?>
      <tr>
        <td class="center"><?= $no ?></td>
        <td class="mono"><?= e($it['sku']) ?></td>
        <td><?= e($it['product_name']) ?></td>
        <td><?= e($it['unit_symbol'] ?? '') ?></td>
        <td class="num"><?= num_id($it['qty_ordered']) ?></td>
        <td class="num strong"><?= num_id($it['qty_received']) ?></td>
        <td class="num"><?= num_id($it['qty_received_total']) ?></td>
        <td><?= $sisa > 0 ? 'Sisa ' . num_id($sisa) . ' menyusul' : 'Lengkap' ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr>
      <td colspan="5" class="right strong">Total qty diterima pada dokumen ini</td>
      <td class="num strong"><?= num_id($totalQty) ?></td>
      <td colspan="2"></td>
    </tr>
  </tfoot>
</table>

<?php if (!empty($receipt['notes'])): ?>
  <div class="note-box">
    <div class="note-title">Catatan</div>
    <?= nl2br(e($receipt['notes'])) ?>
  </div>
<?php endif; ?>

<div class="closing">
  Barang telah diterima sesuai jumlah dan kondisi yang tercatat di atas.
  Dokumen ini menjadi bukti penerimaan barang ke gudang.
</div>

<?= View::partial('print/pdf/_signatures', ['signatures' => [
    ['label' => 'Pengirim / Kurir', 'name' => '................................'],
    ['label' => 'Penerima (Staf Gudang)', 'name' => $receipt['receiver_name'] ?? '................................'],
    ['label' => 'Mengetahui (Admin/Owner)', 'name' => '................................'],
]]) ?>
</body>
</html>
