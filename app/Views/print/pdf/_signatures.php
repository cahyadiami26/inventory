<?php
/**
 * Blok tanda tangan + catatan kaki dokumen PDF.
 *
 * @var array<int,array{label:string,name?:string}> $signatures
 */
$colWidth = $signatures === [] ? 100 : round(100 / count($signatures), 2);
?>
<table class="sign">
  <tr>
    <?php foreach ($signatures as $sig): ?>
      <td style="width: <?= $colWidth ?>%;">
        <div class="sign-label"><?= e($sig['label']) ?></div>
        <div class="sign-line">( <?= e($sig['name'] ?? '................................') ?> )</div>
      </td>
    <?php endforeach; ?>
  </tr>
</table>
<div class="doc-foot">
  Dokumen dicetak otomatis oleh sistem pada <?= e(date_id(date('Y-m-d')) . ' ' . date('H:i')) ?>.
  Sah tanpa tanda tangan basah selama data sesuai dengan catatan sistem.
</div>
