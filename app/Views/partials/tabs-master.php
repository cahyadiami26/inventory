<?php
/**
 * Navigasi tab antar halaman master data.
 * @var string $active salah satu: products | categories | units | suppliers | buyers | users | settings
 */
$tabs = [
    'products'   => ['label' => 'Barang', 'icon' => 'warehouse', 'route' => 'products', 'perm' => 'products.view'],
    'categories' => ['label' => 'Kategori', 'icon' => 'category', 'route' => 'categories', 'perm' => 'master.manage'],
    'units'      => ['label' => 'Satuan', 'icon' => 'straighten', 'route' => 'units', 'perm' => 'master.manage'],
    'suppliers'  => ['label' => 'Supplier', 'icon' => 'storefront', 'route' => 'suppliers', 'perm' => 'master.manage'],
    'buyers'     => ['label' => 'Buyer', 'icon' => 'groups', 'route' => 'buyers', 'perm' => 'buyers.view'],
    'users'      => ['label' => 'Pengguna', 'icon' => 'manage_accounts', 'route' => 'users', 'perm' => 'users.manage'],
    'settings'   => ['label' => 'Pengaturan', 'icon' => 'settings', 'route' => 'settings', 'perm' => 'settings.manage'],
];
$active = $active ?? '';
?>
<div class="flex flex-wrap items-center gap-gutter-xs p-gutter-xs rounded-full bg-light-surface-container w-fit no-print">
  <?php foreach ($tabs as $key => $tab): ?>
    <?php if (!\App\Core\Auth::can($tab['perm'])) { continue; } ?>
    <a href="<?= url($tab['route']) ?>"
       class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-xs rounded-full font-label text-label-md transition-colors duration-state-change <?= $active === $key ? 'bg-light-surface-container-lowest text-light-primary shadow-sm' : 'text-light-on-surface-variant hover:text-light-on-surface' ?>">
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true"><?= e($tab['icon']) ?></span>
      <?= e($tab['label']) ?>
    </a>
  <?php endforeach; ?>
</div>
