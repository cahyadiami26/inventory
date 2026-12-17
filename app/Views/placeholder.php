<?php
/**
 * Halaman placeholder untuk modul yang akan diaktifkan pada batch berikutnya.
 *
 * @var string $title
 * @var array|null $menuItem
 */
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-lg text-light-on-surface"><?= e($title) ?></h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Modul ini sedang disiapkan dan akan aktif pada batch pengerjaan berikutnya.</p>
  </div>
</div>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <div class="flex items-start gap-gutter-md">
    <span class="w-10 h-10 rounded-md bg-warning-container text-on-warning-container flex items-center justify-center shrink-0">
      <span class="material-symbols-outlined text-[22px]" aria-hidden="true">construction</span>
    </span>
    <div class="flex flex-col gap-gutter-xs">
      <h2 class="font-title text-title-lg text-light-on-surface">Dalam Pengembangan</h2>
      <p class="font-body text-body-md text-light-on-surface-variant text-pretty">
        <?php if ($menuItem): ?>
          Menu <strong><?= e($menuItem['label']) ?></strong> (grup <?= e($menuItem['group']) ?>) sudah tersedia di navigasi namun fiturnya belum diaktifkan.
        <?php else: ?>
          Fitur ini belum diaktifkan.
        <?php endif; ?>
        Rancangan lengkapnya terdokumentasi di <code class="font-mono text-mono-md">docs/rancangan-sistem.md</code> dan
        progres pengerjaan per batch ada di <code class="font-mono text-mono-md">docs/progress.md</code>.
      </p>
      <a href="<?= url('dashboard') ?>" class="font-label text-label-md text-light-primary mt-gutter-sm">← Kembali ke Dashboard</a>
    </div>
  </div>
</section>
