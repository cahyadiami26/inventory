<?php
/**
 * CSS bersama untuk seluruh dokumen PDF (dompdf).
 *
 * Hanya memakai properti yang didukung dompdf: tabel, float, border,
 * background, dan tipografi dasar — tanpa flexbox/grid agar hasil PDF
 * konsisten di semua server.
 */
?>
<style>
  @page { margin: 15mm 13mm 20mm 13mm; }
  * { box-sizing: border-box; }
  body {
    font-family: 'DejaVu Sans', sans-serif;
    font-size: 8.6pt;
    color: #0f172a;
    line-height: 1.45;
    margin: 0;
  }
  .muted { color: #64748b; }
  .strong { font-weight: bold; }
  .right { text-align: right; }
  .center { text-align: center; }
  .upper { text-transform: uppercase; letter-spacing: 0.6pt; }

  /* ---------- Kop dokumen ---------- */
  .doc-head { width: 100%; border-collapse: collapse; }
  .doc-head td { vertical-align: top; padding: 0; }
  .company-name { font-size: 16pt; font-weight: bold; color: #0b1220; letter-spacing: -0.2pt; }
  .company-line { font-size: 8pt; color: #64748b; margin-top: 2px; }
  .doc-type {
    font-size: 16pt; font-weight: bold; color: #0b1220;
    letter-spacing: 0.6pt; text-transform: uppercase; white-space: nowrap;
  }
  .doc-badge {
    display: inline-block; font-size: 7pt; font-weight: bold; letter-spacing: 1pt;
    text-transform: uppercase; color: #ffffff; background: #1d4ed8;
    padding: 2.5pt 7pt; border-radius: 8pt; margin-bottom: 5pt;
  }
  .doc-no { font-size: 9.5pt; font-weight: bold; margin-top: 3pt; }
  .head-rule { border-top: 2.2pt solid #0b1220; margin: 10pt 0 0; }

  /* ---------- Pita informasi ---------- */
  .band { width: 100%; border-collapse: collapse; margin-top: 11pt; }
  .band td {
    background: #f8fafc; border: 0.6pt solid #e2e8f0;
    padding: 7pt 9pt; vertical-align: top; width: 33.33%;
  }
  .band td + td { border-left: 0; }
  .band .label {
    display: block; font-size: 6.8pt; font-weight: bold; color: #94a3b8;
    letter-spacing: 0.8pt; text-transform: uppercase; margin-bottom: 3pt;
  }
  .band .value { font-size: 9pt; font-weight: bold; color: #0f172a; }
  .band .sub { font-size: 7.8pt; color: #64748b; margin-top: 2px; }

  /* ---------- Tabel item ---------- */
  table.items { width: 100%; border-collapse: collapse; margin-top: 12pt; }
  table.items thead th {
    background: #0b1220; color: #ffffff; font-size: 7.2pt; font-weight: bold;
    text-transform: uppercase; letter-spacing: 0.5pt;
    padding: 5pt 6pt; text-align: left; border: 0.6pt solid #0b1220;
  }
  table.items tbody td {
    padding: 5pt 6pt; border: 0.6pt solid #e2e8f0; vertical-align: top;
  }
  table.items tbody tr:nth-child(even) td { background: #f8fafc; }
  table.items tfoot td {
    padding: 5pt 6pt; border: 0.6pt solid #e2e8f0; font-size: 8.4pt;
  }
  .num { text-align: right; white-space: nowrap; }
  .mono { font-family: 'DejaVu Sans Mono', monospace; font-size: 7.8pt; }

  /* ---------- Ringkasan & total ---------- */
  table.totals { width: 46%; border-collapse: collapse; margin-top: 10pt; margin-left: 54%; }
  table.totals td { padding: 3.6pt 0; font-size: 8.4pt; }
  table.totals td.num { text-align: right; }
  table.totals tr.grand td {
    border-top: 1.2pt solid #0b1220; padding-top: 7pt;
    font-size: 10.5pt; font-weight: bold;
  }
  table.totals tr.paid td { color: #047857; }
  table.totals tr.due td { border-top: 0.6pt solid #e2e8f0; color: #b91c1c; font-weight: bold; }

  /* ---------- Catatan & tanda tangan ---------- */
  .note-box {
    margin-top: 12pt; background: #f8fafc; border-left: 3pt solid #1d4ed8;
    padding: 7pt 10pt; font-size: 8.2pt; color: #334155;
  }
  .note-title {
    font-size: 6.8pt; font-weight: bold; letter-spacing: 0.8pt;
    text-transform: uppercase; color: #94a3b8; margin-bottom: 2pt;
  }
  .closing { margin-top: 10pt; font-size: 8pt; color: #64748b; }

  table.sign { width: 100%; border-collapse: collapse; margin-top: 24pt; }
  table.sign td { text-align: center; vertical-align: bottom; padding: 0 10pt; }
  .sign-label { font-size: 8pt; color: #334155; margin-bottom: 40pt; }
  .sign-line { border-top: 0.8pt solid #0b1220; padding-top: 3pt; font-size: 7.8pt; color: #64748b; }

  .doc-foot {
    margin-top: 14pt; border-top: 0.6pt solid #e2e8f0; padding-top: 5pt;
    font-size: 6.8pt; color: #94a3b8;
  }
  .pill { display: inline-block; padding: 2pt 7pt; border-radius: 8pt; font-size: 7pt; font-weight: bold; }
  .pill-ok { background: #ecfdf5; color: #047857; }
  .pill-warn { background: #fffbeb; color: #b45309; }
  .pill-info { background: #eff6ff; color: #1d4ed8; }
  .pill-neutral { background: #f1f5f9; color: #475569; }
</style>
