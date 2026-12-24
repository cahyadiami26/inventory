<?php
/**
 * Navigasi tab halaman Retur.
 * @var string $active 'sale' (retur dari pembeli) | 'purchase' (retur ke supplier)
 */
$tabs = [
    'sale'     => ['label' => 'Retur dari Pembeli', 'icon' => 'assignment_return', 'route' => 'returns'],
    'purchase' => ['label' => 'Retur ke Supplier', 'icon' => 'assignment_return', 'route' => 'purchase-returns'],
];
$active = $active ?? 'sale';
?>
<div class="flex flex-wrap items-center gap-gutter-xs p-gutter-xs rounded-full bg-light-surface-container w-fit no-print">
  <?php foreach ($tabs as $key => $tab): ?>
    <a href="<?= url($tab['route']) ?>"
       class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-xs rounded-full font-label text-label-md transition-colors duration-state-change <?= $active === $key ? 'bg-light-surface-container-lowest text-light-primary shadow-sm' : 'text-light-on-surface-variant hover:text-light-on-surface' ?>">
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true"><?= e($tab['icon']) ?></span>
      <?= e($tab['label']) ?>
    </a>
  <?php endforeach; ?>
  <a href="<?= url('reports', ['tab' => 'returns']) ?>" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-xs rounded-full font-label text-label-md text-light-on-surface-variant hover:text-light-primary">
    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">bar_chart</span>
    Laporan Retur
  </a>
</div>
