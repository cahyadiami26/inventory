<?php
/**
 * Layout pratinjau cetak (dompdf).
 *
 * Halaman ini hanya berisi toolbar + iframe PDF. Sengaja tidak memakai
 * Tailwind/Google Fonts/material icons agar tetap rapi saat offline:
 * seluruh gaya dan ikon (SVG inline) ada di file ini.
 *
 * @var string $content
 * @var string $title
 * @var string $documentTitle
 * @var string $pdfUrl
 * @var string $downloadUrl
 * @var string $backUrl
 */
$appName = (string) config('app.name');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Cetak Dokumen') ?> — <?= e($appName) ?></title>
  <style>
    :root {
      --ink: #0b1220;
      --muted: #64748b;
      --line: #e2e8f0;
      --brand: #1d4ed8;
      --brand-dark: #1e40af;
      --bg: #eef2f7;
      --surface: #ffffff;
    }
    * { box-sizing: border-box; }
    html, body { height: 100%; }
    body {
      margin: 0;
      background: var(--bg);
      color: var(--ink);
      font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }

    /* ---------- Toolbar ---------- */
    .toolbar {
      position: sticky; top: 0; z-index: 20;
      background: var(--surface);
      border-bottom: 1px solid var(--line);
      box-shadow: 0 1px 2px rgba(15, 23, 42, .06);
    }
    .toolbar-inner {
      max-width: 1120px; margin: 0 auto;
      padding: 12px 20px;
      display: flex; align-items: center; justify-content: space-between;
      gap: 16px; flex-wrap: wrap;
    }
    .toolbar-id { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .toolbar-icon {
      width: 40px; height: 40px; flex: 0 0 40px;
      border-radius: 10px;
      background: linear-gradient(135deg, #1d4ed8, #3b82f6);
      color: #fff; display: flex; align-items: center; justify-content: center;
      box-shadow: 0 4px 10px rgba(29, 78, 216, .28);
    }
    .toolbar-icon svg { width: 21px; height: 21px; }
    .toolbar-text { min-width: 0; }
    .toolbar-eyebrow {
      font-size: 10px; font-weight: 700; letter-spacing: .12em;
      text-transform: uppercase; color: var(--muted); margin: 0 0 2px;
    }
    .toolbar-title {
      margin: 0; font-size: 15px; font-weight: 700; color: var(--ink);
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .toolbar-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

    .btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 7px;
      height: 38px; padding: 0 14px;
      border-radius: 9px; border: 1px solid transparent;
      font-size: 13px; font-weight: 600; line-height: 1;
      text-decoration: none; cursor: pointer;
      transition: background-color .15s ease, border-color .15s ease, color .15s ease;
      white-space: nowrap;
    }
    .btn svg { width: 17px; height: 17px; flex: 0 0 17px; }
    .btn-primary { background: var(--brand); color: #fff; box-shadow: 0 2px 6px rgba(29,78,216,.25); }
    .btn-primary:hover { background: var(--brand-dark); }
    .btn-outline { background: #fff; color: #1e293b; border-color: #cbd5e1; }
    .btn-outline:hover { background: #f8fafc; border-color: #94a3b8; }
    .btn-ghost { background: transparent; color: #334155; }
    .btn-ghost:hover { background: #f1f5f9; }

    /* ---------- Area pratinjau ---------- */
    .preview-wrap { flex: 1 1 auto; padding: 18px 20px 28px; }
    .preview-card {
      max-width: 1120px; margin: 0 auto;
      background: var(--surface);
      border: 1px solid var(--line);
      border-radius: 14px;
      box-shadow: 0 12px 32px rgba(15, 23, 42, .08);
      overflow: hidden;
      display: flex; flex-direction: column;
      height: calc(100vh - 118px);
      min-height: 480px;
    }
    .preview-bar {
      display: flex; align-items: center; justify-content: space-between;
      gap: 10px; padding: 9px 14px;
      background: #f8fafc; border-bottom: 1px solid var(--line);
      font-size: 12px; color: var(--muted);
    }
    .preview-bar .dot {
      width: 9px; height: 9px; border-radius: 50%;
      background: #22c55e; display: inline-block; margin-right: 6px;
    }
    .preview-bar strong { color: #334155; font-weight: 600; }
    .pdf-frame { flex: 1 1 auto; width: 100%; border: 0; background: #525659; }
    .hint { max-width: 1120px; margin: 8px auto 0; font-size: 11.5px; color: var(--muted); }

    @media (max-width: 640px) {
      .toolbar-inner { padding: 10px 12px; }
      .toolbar-title { font-size: 13px; }
      .toolbar-actions { width: 100%; }
      .toolbar-actions .btn { flex: 1 1 auto; padding: 0 10px; }
      .preview-wrap { padding: 10px; }
      .preview-card { height: calc(100vh - 178px); border-radius: 10px; }
      .label-desktop { display: none; }
      .label-mobile { display: inline !important; }
    }
    @media print {
      .toolbar, .preview-bar, .hint { display: none !important; }
      body { background: #fff; }
      .preview-wrap { padding: 0; }
      .preview-card { border: 0; box-shadow: none; height: auto; }
      .pdf-frame { height: 100vh; }
    }
  </style>
</head>
<body>
  <header class="toolbar">
    <div class="toolbar-inner">
      <div class="toolbar-id">
        <span class="toolbar-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/>
          </svg>
        </span>
        <div class="toolbar-text">
          <p class="toolbar-eyebrow">Pratinjau Dokumen PDF</p>
          <h1 class="toolbar-title"><?= e($documentTitle ?? 'Dokumen') ?></h1>
        </div>
      </div>

      <div class="toolbar-actions">
        <a class="btn btn-ghost" href="<?= e($backUrl ?? url('dashboard')) ?>" title="Kembali ke halaman sebelumnya">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
          </svg>
          <span>Kembali</span>
        </a>
        <button type="button" class="btn btn-primary" id="btn-print" title="Cetak dokumen PDF">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/>
          </svg>
          <span>Cetak</span>
        </button>
        <a class="btn btn-outline" href="<?= e($downloadUrl ?? '#') ?>" title="Unduh berkas PDF">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
          </svg>
          <span class="label-desktop">Unduh PDF</span><span class="label-mobile" style="display:none">PDF</span>
        </a>
      </div>
    </div>
  </header>

  <main class="preview-wrap">
    <div class="preview-card">
      <div class="preview-bar">
        <span><span class="dot"></span><strong>PDF siap cetak</strong> · A4</span>
        <span><?= e($title ?? '') ?></span>
      </div>
      <iframe class="pdf-frame" id="pdf-frame" src="<?= e($pdfUrl ?? '') ?>" title="Pratinjau <?= e($documentTitle ?? 'dokumen') ?>"></iframe>
    </div>
    <p class="hint">Gunakan tombol <strong>Cetak</strong> untuk membuka dialog cetak PDF, atau <strong>Unduh PDF</strong> untuk menyimpan berkas. Tombol Kembali mengembalikan Anda ke halaman detail dokumen.</p>
  </main>

  <script>
    (function () {
      var pdfUrl = <?= json_encode($pdfUrl ?? '', JSON_UNESCAPED_SLASHES) ?>;
      var frame = document.getElementById('pdf-frame');

      function printPdf() {
        try {
          if (frame && frame.contentWindow) {
            frame.contentWindow.focus();
            frame.contentWindow.print();
            return;
          }
        } catch (err) {
          /* Browser membatasi print() pada PDF viewer; buka tab baru. */
        }
        var win = window.open(pdfUrl, '_blank', 'noopener');
        if (!win) window.location.href = pdfUrl;
      }

      document.getElementById('btn-print').addEventListener('click', printPdf);
      document.addEventListener('keydown', function (ev) {
        if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'p') {
          ev.preventDefault();
          printPdf();
        }
      });
    })();
  </script>
</body>
</html>
