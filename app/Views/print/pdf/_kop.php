<?php
/**
 * Kop dokumen PDF: identitas perusahaan + jenis/nomor dokumen.
 *
 * @var array  $company
 * @var string $docTitle
 * @var string $docBadge
 * @var string $docNo
 * @var string $docDate
 * @var array<int,array{label:string,value:string,sub?:string}> $meta
 */
$contact = array_filter([
    $company['phone'] ?? '',
    $company['email'] ?? '',
], static fn ($v) => trim((string) $v) !== '');
?>
<table class="doc-head">
  <tr>
    <td style="width: 56%;">
      <div class="company-name"><?= e($company['name']) ?></div>
      <?php if (($company['address'] ?? '') !== ''): ?>
        <div class="company-line"><?= nl2br(e($company['address'])) ?></div>
      <?php endif; ?>
      <div class="company-line"><?= e(implode('  ·  ', $contact)) ?></div>
    </td>
    <td style="width: 44%; text-align: right;">
      <span class="doc-badge"><?= e($docBadge) ?></span>
      <div class="doc-type"><?= e($docTitle) ?></div>
      <?php if (($docNo ?? '') !== ''): ?>
        <div class="doc-no">No. <?= e($docNo) ?></div>
      <?php endif; ?>
      <div class="company-line" style="font-size: 8.4pt; color: #334155;"><?= e($docDate) ?></div>
    </td>
  </tr>
</table>
<div class="head-rule"></div>

<table class="band">
  <tr>
    <?php foreach ($meta as $cell): ?>
      <td>
        <span class="label"><?= e($cell['label']) ?></span>
        <span class="value"><?= e($cell['value']) ?></span>
        <?php if (!empty($cell['sub'])): ?>
          <div class="sub"><?= e($cell['sub']) ?></div>
        <?php endif; ?>
      </td>
    <?php endforeach; ?>
  </tr>
</table>
