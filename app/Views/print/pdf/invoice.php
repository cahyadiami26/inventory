<?php
/**
 * PDF Invoice Penjualan (A4) — dirender oleh dompdf.
 *
 * @var array $sale
 * @var array $items
 * @var array $payments
 */
use App\Core\View;
use App\Models\Report;
use App\Services\PaymentService;

$company = company_info();
$remaining = max(0.0, (float) $sale['total_amount'] - (float) $sale['paid_amount']);
$isPaid = (float) $sale['total_amount'] > 0 && $remaining <= 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Invoice <?= e($sale['invoice_no']) ?></title>
  <?= View::partial('print/pdf/_style') ?>
</head>
<body>
<?= View::partial('print/pdf/_kop', [
    'company' => $company,
    'docBadge' => 'Dokumen Penjualan',
    'docTitle' => 'Invoice',
    'docNo' => (string) $sale['invoice_no'],
    'docDate' => 'Tanggal ' . date_id($sale['sale_date']) . (!empty($sale['due_date']) ? '  ·  Jatuh tempo ' . date_id($sale['due_date']) : ''),
    'meta' => [
        [
            'label' => 'Ditagihkan kepada',
            'value' => (string) $sale['buyer_name'],
            'sub' => trim(($sale['buyer_code'] ?? '') . ' · ' . ($sale['buyer_type'] === 'grosir' ? 'Grosir' : 'Retail')),
        ],
        [
            'label' => 'Kontak buyer',
            'value' => (string) (($sale['buyer_phone'] ?? '') !== '' ? $sale['buyer_phone'] : '-'),
            'sub' => (string) (($sale['buyer_address'] ?? '') !== '' ? $sale['buyer_address'] : 'Alamat belum diisi'),
        ],
        [
            'label' => 'Status dokumen',
            'value' => Report::paymentStatusLabel($sale['payment_status']),
            'sub' => 'Pengiriman: ' . Report::deliveryStatusLabel($sale['delivery_status']) . ' · Harga ' . ($sale['price_type'] === 'grosir' ? 'grosir' : 'retail'),
        ],
    ],
]) ?>

<table class="items">
  <thead>
    <tr>
      <th style="width: 5%;" class="center">No</th>
      <th style="width: 15%;">Kode</th>
      <th>Nama Barang</th>
      <th style="width: 9%;" class="num">Qty</th>
      <th style="width: 9%;">Satuan</th>
      <th style="width: 15%;" class="num">Harga</th>
      <th style="width: 12%;" class="num">Diskon / Unit</th>
      <th style="width: 15%;" class="num">Subtotal</th>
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
        <td class="num"><?= rupiah($it['unit_price']) ?></td>
        <?php $unitDiscount = \App\Models\Sale::unitDiscount($it); ?>
        <td class="num"><?= $unitDiscount > 0 ? rupiah($unitDiscount) : '—' ?></td>
        <td class="num strong"><?= rupiah($it['subtotal']) ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<table class="totals">
  <tr><td class="muted">Subtotal</td><td class="num"><?= rupiah($sale['subtotal']) ?></td></tr>
  <tr><td class="muted">Diskon item</td><td class="num"><?= rupiah($sale['item_discount'] ?? 0) ?></td></tr>
  <tr><td class="muted">Diskon invoice</td><td class="num"><?= rupiah($sale['discount']) ?></td></tr>
  <tr class="grand"><td>Total tagihan</td><td class="num"><?= rupiah($sale['total_amount']) ?></td></tr>
  <tr class="paid"><td>Sudah dibayar</td><td class="num"><?= rupiah($sale['paid_amount']) ?></td></tr>
  <?php if ($isPaid): ?>
    <tr><td class="strong" style="color: #047857;">Status</td><td class="num"><span class="pill pill-ok">LUNAS</span></td></tr>
  <?php else: ?>
    <tr class="due"><td>Sisa tagihan</td><td class="num"><?= rupiah($remaining) ?></td></tr>
  <?php endif; ?>
</table>

<?php if ($payments !== []): ?>
  <div style="margin-top: 16pt;">
    <div class="upper muted strong" style="font-size: 7pt; margin-bottom: 4pt;">Riwayat pembayaran</div>
    <table class="items" style="margin-top: 0;">
      <thead>
        <tr>
          <th style="width: 20%;">No. Pembayaran</th>
          <th style="width: 14%;">Tanggal</th>
          <th style="width: 16%;">Metode</th>
          <th style="width: 14%;">Tipe</th>
          <th style="width: 16%;" class="num">Jumlah</th>
          <th>Catatan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $pay): ?>
          <tr>
            <td class="mono"><?= e($pay['payment_no']) ?></td>
            <td><?= date_id($pay['payment_date']) ?></td>
            <td><?= e(PaymentService::methodLabel($pay['method'])) ?></td>
            <td><?= e(PaymentService::typeLabel($pay['type'])) ?></td>
            <td class="num"><?= rupiah($pay['amount']) ?></td>
            <td><?= e($pay['notes'] ?? '-') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php if (!empty($sale['notes'])): ?>
  <div class="note-box">
    <div class="note-title">Catatan</div>
    <?= nl2br(e($sale['notes'])) ?>
  </div>
<?php endif; ?>

<div class="closing">
  Pembayaran paling lambat pada tanggal jatuh tempo. Terima kasih atas kepercayaan Anda.
</div>

<?= View::partial('print/pdf/_signatures', ['signatures' => [
    ['label' => 'Dibuat oleh', 'name' => $sale['creator_name'] ?? '................................'],
    ['label' => 'Penerima / Buyer', 'name' => '................................'],
]]) ?>
</body>
</html>
