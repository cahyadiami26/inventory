<?php
/**
 * PDF Bukti Pembayaran Komisi Sales (A4) — dirender oleh dompdf.
 *
 * @var array $payout
 * @var array $items
 */
use App\Core\View;

$company = company_info();
$totalEarned = 0.0;
$totalAmount = 0.0;
$totalRemaining = 0.0;
foreach ($items as $item) {
    $totalEarned += (float) $item['commission_earned'];
    $totalAmount += (float) $item['amount'];
    $totalRemaining += (float) $item['remaining_after'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Bukti Pembayaran Komisi <?= e($payout['payout_no']) ?></title>
  <?= View::partial('print/pdf/_style') ?>
</head>
<body>
<?= View::partial('print/pdf/_kop', [
    'company' => $company,
    'docBadge' => 'Dokumen Komisi',
    'docTitle' => 'Bukti Pembayaran Komisi',
    'docNo' => (string) $payout['payout_no'],
    'docDate' => 'Tanggal bayar ' . date_id($payout['payout_date']),
    'meta' => [
        [
            'label' => 'Diterima oleh (Sales)',
            'value' => (string) $payout['sales_person_name'],
            'sub' => trim(($payout['sales_person_code'] ?? '') . (($payout['sales_person_phone'] ?? '') !== '' ? ' · ' . $payout['sales_person_phone'] : '')),
        ],
        [
            'label' => 'Total Dibayarkan',
            'value' => rupiah($payout['total_amount']),
            'sub' => count($items) . ' invoice dalam dokumen ini',
        ],
        [
            'label' => 'Dicatat Oleh',
            'value' => (string) (($payout['creator_name'] ?? '') !== '' ? $payout['creator_name'] : '-'),
            'sub' => 'Dibuat ' . date_id($payout['created_at'], true),
        ],
    ],
]) ?>

<table class="items">
  <thead>
    <tr>
      <th style="width: 4%;" class="center">No</th>
      <th style="width: 18%;">Invoice</th>
      <th style="width: 13%;">Tanggal</th>
      <th style="width: 21%;">Buyer</th>
      <th style="width: 12%;" class="num">Komisi</th>
      <th style="width: 11%;" class="num">Dibayar Sebelum</th>
      <th style="width: 11%;" class="num">Dibayar Ini</th>
      <th style="width: 10%;" class="num">Sisa</th>
    </tr>
  </thead>
  <tbody>
    <?php $no = 0; foreach ($items as $item): $no++; ?>
      <tr>
        <td class="center"><?= $no ?></td>
        <td class="mono"><?= e($item['invoice_no']) ?></td>
        <td style="white-space: nowrap;"><?= date_id($item['sale_date']) ?></td>
        <td><?= e($item['buyer_name']) ?></td>
        <td class="num"><?= rupiah($item['commission_earned']) ?></td>
        <td class="num"><?= rupiah($item['paid_before']) ?></td>
        <td class="num strong"><?= rupiah($item['amount']) ?></td>
        <td class="num"><?= rupiah($item['remaining_after']) ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr>
      <td colspan="4" class="right strong">Total komisi invoice / dibayar pada dokumen ini</td>
      <td class="num"><?= rupiah($totalEarned) ?></td>
      <td></td>
      <td class="num strong"><?= rupiah($totalAmount) ?></td>
      <td class="num"><?= rupiah($totalRemaining) ?></td>
    </tr>
  </tfoot>
</table>

<table class="totals">
  <tr><td class="muted">Jumlah invoice</td><td class="num"><?= num_id(count($items)) ?></td></tr>
  <tr class="grand"><td>Total dibayar</td><td class="num"><?= rupiah($payout['total_amount']) ?></td></tr>
  <?php if ($totalRemaining > 0.004): ?>
    <tr class="due"><td>Sisa komisi setelah pembayaran</td><td class="num"><?= rupiah($totalRemaining) ?></td></tr>
  <?php else: ?>
    <tr class="paid"><td>Status komisi invoice</td><td class="num">Lunas</td></tr>
  <?php endif; ?>
</table>

<?php if (($payout['notes'] ?? '') !== ''): ?>
  <div class="note-box">
    <div class="note-title">Catatan</div>
    <?= nl2br(e($payout['notes'])) ?>
  </div>
<?php endif; ?>

<div class="closing">
  Pembayaran ini dicatat sebagai komisi sales atas invoice yang tercantum.
  Nilai komisi mengikuti snapshot mode, rate, dan pengurangan retur pada masing-masing invoice.
  Simpan dokumen ini sebagai bukti pembayaran yang sah.
</div>

<?= View::partial('print/pdf/_signatures', ['signatures' => [
    ['label' => 'Dibayar oleh (Admin / Keuangan)', 'name' => $payout['creator_name'] ?? '................................'],
    ['label' => 'Diterima oleh (Sales Person)', 'name' => $payout['sales_person_name']],
]]) ?>
</body>
</html>
