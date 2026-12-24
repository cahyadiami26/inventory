<?php
/**
 * PDF laporan tabular (A4 portrait/landscape) — dirender oleh dompdf.
 *
 * @var string $title
 * @var string $period
 * @var array<int,string> $headers
 * @var array<int,array<int,mixed>> $rows
 * @var int $rowCount
 */
use App\Core\View;

$company = company_info();

/** Format nilai sel laporan agar enak dibaca di PDF. */
$formatCell = static function (string $header, mixed $value): string {
    $raw = trim((string) $value);
    if ($raw === '' || $raw === '-') {
        return '-';
    }
    $h = strtolower($header);
    if (preg_match('/^\d{4}-\d{2}-\d{2}/', $raw)) {
        return date_id(substr($raw, 0, 10));
    }
    if (str_contains($h, '%')) {
        return is_numeric($raw) ? number_format((float) $raw, 2, ',', '.') . '%' : $raw;
    }
    $moneyWords = ['total', 'terbayar', 'sisa', 'kas', 'saldo', 'omzet', 'retur', 'dasar komisi', 'nominal', 'komisi'];
    foreach ($moneyWords as $word) {
        if (str_contains($h, $word) && is_numeric($raw)) {
            return rupiah((float) $raw);
        }
    }
    if (is_numeric($raw) && str_contains($h, 'tanggal') === false) {
        return str_contains($raw, '.') && (float) $raw !== (float) (int) $raw
            ? number_format((float) $raw, 2, ',', '.')
            : num_id((int) $raw);
    }
    return $raw;
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title><?= e($title) ?></title>
  <?= View::partial('print/pdf/_style') ?>
  <style>
    body { font-size: 8pt; }
    table.report { width: 100%; border-collapse: collapse; margin-top: 12pt; }
    table.report thead th {
      background: #0b1220; color: #fff; font-size: 6.6pt; font-weight: bold;
      text-transform: uppercase; letter-spacing: 0.3pt;
      padding: 4.5pt 5pt; text-align: left; border: 0.5pt solid #0b1220;
    }
    table.report tbody td {
      padding: 4pt 5pt; border: 0.5pt solid #e2e8f0; vertical-align: top; font-size: 7.4pt;
    }
    table.report tbody tr:nth-child(even) td { background: #f8fafc; }
    table.report td.num, table.report th.num { white-space: nowrap; }
    table.report td:first-child { white-space: nowrap; }
    table.report tfoot td {
      padding: 4.5pt 5pt; border: 0.5pt solid #e2e8f0;
      background: #f1f5f9; font-weight: bold; font-size: 7.6pt;
    }
    .report-meta { font-size: 8pt; color: #64748b; margin-top: 10pt; }
  </style>
</head>
<body>
<?= View::partial('print/pdf/_kop', [
    'company' => $company,
    'docBadge' => 'Dokumen Laporan',
    'docTitle' => $title,
    'docNo' => '',
    'docDate' => 'Periode ' . $period . ' · dicetak ' . date_id(date('Y-m-d')),
    'meta' => [
        ['label' => 'Periode laporan', 'value' => $period],
        ['label' => 'Jumlah baris', 'value' => num_id($rowCount) . ' baris'],
        ['label' => 'Sumber data', 'value' => 'Sistem StokFlow'],
    ],
]) ?>

<table class="report">
  <thead>
    <tr>
      <?php foreach ($headers as $i => $header): ?>
        <th<?= $i === 0 ? ' style="width: 4%;"' : '' ?>><?= e($header) ?></th>
      <?php endforeach; ?>
    </tr>
  </thead>
  <tbody>
    <?php if ($rows === []): ?>
      <tr><td colspan="<?= max(1, count($headers)) ?>" class="center muted">Tidak ada data pada periode ini.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <?php foreach ($row as $i => $cell): ?>
          <td<?= str_contains(strtolower($headers[$i] ?? ''), 'total') || str_contains(strtolower($headers[$i] ?? ''), 'sisa') ? ' class="num"' : '' ?>><?= e($formatCell((string) ($headers[$i] ?? ''), $cell)) ?></td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<div class="report-meta">
  Laporan ini dihasilkan otomatis dari data transaksi yang tercatat di sistem.
  Angka mengikuti format mata uang Rupiah dan periode yang dipilih pada saat pencetakan.
</div>

<?= View::partial('print/pdf/_signatures', ['signatures' => [
    ['label' => 'Dibuat oleh', 'name' => '................................'],
    ['label' => 'Diperiksa oleh', 'name' => '................................'],
    ['label' => 'Disetujui oleh', 'name' => '................................'],
]]) ?>
</body>
</html>
