<?php
/**
 * Layout khusus dokumen cetak A4 (tanpa sidebar & header aplikasi).
 *
 * @var string $content
 * @var string $title
 * @var string $backRoute
 * @var int $backId
 */
$appName = (string) config('app.name');
$backUrl = isset($backRoute) ? url($backRoute, ['id' => (int) ($backId ?? 0)]) : url('dashboard');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Cetak Dokumen') ?> — <?= e($appName) ?></title>
  <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
  <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Text:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@500&display=swap" rel="stylesheet">
  <style>
    body { background: #EDEDF9; }
    .sheet { max-width: 210mm; margin: 0 auto; }
    @media print {
      body { background: #fff !important; }
      .sheet { max-width: none; margin: 0; }
    }
  </style>
</head>
<body class="text-light-on-surface font-body antialiased">
  <div class="no-print sticky top-0 z-10 bg-light-surface-container-lowest border-b border-light-outline-variant">
    <div class="sheet flex flex-wrap items-center justify-between gap-gutter-sm px-gutter-lg py-gutter-md">
      <div class="flex items-center gap-gutter-sm">
        <span class="material-symbols-outlined text-[20px] text-light-primary" aria-hidden="true">print</span>
        <span class="font-title text-title-md text-light-on-surface">Pratinjau Cetak A4</span>
      </div>
      <div class="flex flex-wrap items-center gap-gutter-sm">
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
          <span class="font-label text-label-lg">Cetak / Simpan PDF</span>
        </button>
        <a href="<?= e($backUrl) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
          <span class="font-label text-label-md">Kembali</span>
        </a>
      </div>
    </div>
  </div>

  <div class="p-gutter-lg print:p-0">
    <div class="sheet">
      <?= $content ?>
    </div>
  </div>
</body>
</html>
