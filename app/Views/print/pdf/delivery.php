<?php
/**
 * PDF Surat Jalan (A4) — tanpa harga jual. Dirender oleh dompdf.
 *
 * @var array  $delivery
 * @var array  $items
 * @var string $deliveryStatus
 */
use App\Core\View;

$company = company_info();
$totalQty = 0;
foreach ($items as $it) {
    $totalQty += (int) $it['qty_delivered'];
}
$statusLabel = match ($deliveryStatus) {
    'delivered' => 'Terkirim Lengkap',
    'partial'   => 'Terkirim Sebagian',
    default     => 'Menunggu Kirim',
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Surat Jalan <?= e($delivery['do_no']) ?></title>
  <?= View::partial('print/pdf/_style') ?>
</head>
<body>
<?= View::partial('print/pdf/_kop', [
    'company' => $company,
    'docBadge' => 'Dokumen Pengiriman',
    'docTitle' => 'Surat Jalan',
    'docNo' => (string) $delivery['do_no'],
    'docDate' => 'Tanggal kirim ' . date_id($delivery['delivery_date']),
    'meta' => [
        [
            'label' => 'Tujuan / Buyer',
            'value' => (string) $delivery['buyer_name'],
            'sub' => trim(($delivery['buyer_code'] ?? '') . (($delivery['buyer_phone'] ?? '') !== '' ? ' · ' . $delivery['buyer_phone'] : '')),
        ],
        [
            'label' => 'Alamat kirim',
            'value' => (string) (($delivery['buyer_address'] ?? '') !== '' ? $delivery['buyer_address'] : '-'),
            'sub' => 'Invoice ' . $delivery['invoice_no'],
        ],
        [
            'label' => 'Pengiriman',
            'value' => 'Supir: ' . (($delivery['driver_name'] ?? '') !== '' ? $delivery['driver_name'] : '-'),
            'sub' => 'Kendaraan: ' . (($delivery['vehicle_no'] ?? '') !== '' ? $delivery['vehicle_no'] : '-') . ' · ' . $statusLabel,
        ],
    ],
]) ?>

<table class="items">
  <thead>
    <tr>
      <th style="width: 5%;" class="center">No</th>
      <th style="width: 14%;">SKU / Kode</th>
      <th style="width: 34%;">Nama Barang</th>
      <th style="width: 9%;">Satuan</th>
      <th style="width: 13%;" class="num">Qty Dikirim</th>
      <th style="width: 25%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <?php $no = 0; foreach ($items as $it): $no++; ?>
      <?php $sisa = max(0, (int) $it['qty_ordered'] - (int) $it['qty_delivered_total']); ?>
      <tr>
        <td class="center"><?= $no ?></td>
        <td class="mono"><?= e($it['sku']) ?></td>
        <td><?= e($it['product_name']) ?></td>
        <td><?= e($it['unit_symbol'] ?? '') ?></td>
        <td class="num strong"><?= num_id($it['qty_delivered']) ?></td>
        <td><?= $sisa > 0 ? 'Sisa ' . num_id($sisa) . ' menyusul' : 'Lengkap' ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr>
      <td colspan="4" class="right strong">Total qty dikirim</td>
      <td class="num strong"><?= num_id($totalQty) ?></td>
      <td></td>
    </tr>
  </tfoot>
</table>

<div class="closing">
  Dokumen ini <strong>tidak memuat harga jual</strong>. Barang telah diterima dalam kondisi baik dan cukup.
</div>

<?php if (!empty($delivery['notes'])): ?>
  <div class="note-box">
    <div class="note-title">Catatan</div>
    <?= nl2br(e($delivery['notes'])) ?>
  </div>
<?php endif; ?>

<?= View::partial('print/pdf/_signatures', ['signatures' => [
    ['label' => 'Bagian Gudang', 'name' => '................................'],
    ['label' => 'Supir / Kurir', 'name' => ($delivery['driver_name'] ?? '') !== '' ? $delivery['driver_name'] : '................................'],
    ['label' => 'Penerima (Buyer)', 'name' => '................................'],
]]) ?>
</body>
</html>
