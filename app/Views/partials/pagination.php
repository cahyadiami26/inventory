<?php
/**
 * Partial pagination.
 *
 * @var array $pagination ['page','perPage','total','pages']
 * @var string $route
 * @var array $query parameter tambahan (q, category_id, dst) yang dipertahankan
 */
$query = $query ?? [];
$pageUrl = static function (int $p) use ($route, $query): string {
    return url($route, array_merge($query, ['page' => $p]));
};
$page = (int) $pagination['page'];
$pages = (int) $pagination['pages'];
$total = (int) $pagination['total'];
$perPage = (int) $pagination['perPage'];
$from = $total === 0 ? 0 : (($page - 1) * $perPage) + 1;
$to = min($total, $page * $perPage);

$start = max(1, $page - 2);
$end = min($pages, $page + 2);
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-sm px-gutter-md py-gutter-sm border-t border-light-outline-variant">
  <span class="font-body text-body-sm text-light-on-surface-variant">
    Menampilkan <?= $from ?>–<?= $to ?> dari <?= num_id($total) ?> data
  </span>
  <?php if ($pages > 1): ?>
    <nav aria-label="Navigasi halaman" class="flex items-center gap-gutter-xs">
      <?php if ($page > 1): ?>
        <a href="<?= e($pageUrl($page - 1)) ?>" class="inline-flex items-center justify-center h-8 px-gutter-sm rounded border border-light-outline-variant bg-light-surface-container-lowest text-light-on-surface hover:bg-light-surface-container-low transition-colors duration-state-change" aria-label="Sebelumnya">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_left</span>
        </a>
      <?php endif; ?>

      <?php if ($start > 1): ?>
        <a href="<?= e($pageUrl(1)) ?>" class="inline-flex items-center justify-center min-w-8 h-8 px-gutter-xs rounded font-label text-label-md text-light-on-surface-variant hover:bg-light-surface-container-low">1</a>
        <?php if ($start > 2): ?><span class="px-1 text-light-on-surface-variant">…</span><?php endif; ?>
      <?php endif; ?>

      <?php for ($p = $start; $p <= $end; $p++): ?>
        <?php if ($p === $page): ?>
          <span class="inline-flex items-center justify-center min-w-8 h-8 px-gutter-xs rounded font-label text-label-md bg-light-primary text-light-on-primary" aria-current="page"><?= $p ?></span>
        <?php else: ?>
          <a href="<?= e($pageUrl($p)) ?>" class="inline-flex items-center justify-center min-w-8 h-8 px-gutter-xs rounded font-label text-label-md text-light-on-surface-variant hover:bg-light-surface-container-low"><?= $p ?></a>
        <?php endif; ?>
      <?php endfor; ?>

      <?php if ($end < $pages): ?>
        <?php if ($end < $pages - 1): ?><span class="px-1 text-light-on-surface-variant">…</span><?php endif; ?>
        <a href="<?= e($pageUrl($pages)) ?>" class="inline-flex items-center justify-center min-w-8 h-8 px-gutter-xs rounded font-label text-label-md text-light-on-surface-variant hover:bg-light-surface-container-low"><?= $pages ?></a>
      <?php endif; ?>

      <?php if ($page < $pages): ?>
        <a href="<?= e($pageUrl($page + 1)) ?>" class="inline-flex items-center justify-center h-8 px-gutter-sm rounded border border-light-outline-variant bg-light-surface-container-lowest text-light-on-surface hover:bg-light-surface-container-low transition-colors duration-state-change" aria-label="Berikutnya">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span>
        </a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</div>
