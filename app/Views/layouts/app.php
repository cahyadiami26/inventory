<?php
/**
 * Layout utama aplikasi: sidebar kiri + header utilitas + konten.
 * Mengikuti struktur & token desain dari referensi dashboard.html.
 *
 * @var string $content
 * @var string $title
 * @var string $activeRoute
 */
use App\Core\Auth;
use App\Models\User;

$appName = (string) config('app.name');
$tagline = (string) config('app.tagline');
$user = Auth::user() ?? ['name' => 'Tamu', 'role' => 'sales', 'name' => 'Tamu'];
$roleLabel = Auth::roleLabel((string) ($user['role'] ?? ''));
$initials = User::initials((string) ($user['name'] ?? 'Tamu'));
$flashes = take_flashes();
$menuGroups = require ROOT_PATH . '/config/menu.php';
$company = company_info();

// Hitung badge dinamis untuk menu (hanya yang enabled).
$badgeCounts = [];
foreach ($menuGroups as $group) {
    foreach ($group['items'] as $item) {
        if (($item['enabled'] ?? false) && !empty($item['badge'])) {
            try {
                $badgeCounts[$item['badge']] = match ($item['badge']) {
                    'po_open'   => (int) db()->query("SELECT COUNT(*) FROM purchases WHERE receipt_status IN ('pending','partial')")->fetchColumn(),
                    'sale_open' => (int) db()->query("SELECT COUNT(*) FROM sales WHERE delivery_status IN ('pending','partial')")->fetchColumn(),
                    default     => 0,
                };
            } catch (\Throwable) {
                $badgeCounts[$item['badge']] = 0;
            }
        }
    }
}

$iconColorClass = static function (?string $color): string {
    return match ($color) {
        'primary'   => 'text-light-primary',
        'secondary' => 'text-light-secondary',
        'warning'   => 'text-warning',
        default     => 'text-light-on-surface-variant',
    };
};

$pageTitle = $title ?? 'Dashboard';
$pageSubtitle = $subtitle ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e($appName) ?> <?= e($tagline) ?></title>
  <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
  <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Text:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@500&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=block" rel="stylesheet">
</head>
<body class="bg-light-surface text-light-on-surface font-body antialiased">
  <div class="min-h-screen flex flex-col lg:flex-row print:block">
    <!-- Sidebar Navigasi Kiri -->
    <aside class="w-full lg:w-[264px] lg:min-h-screen shrink-0 bg-light-surface-container-lowest border-b lg:border-b-0 lg:border-r border-light-outline-variant flex flex-col justify-between p-gutter-md gap-gutter-lg no-print">
      <div class="flex flex-col gap-gutter-lg">
        <!-- Brand -->
        <div class="flex items-center justify-between gap-gutter-sm px-gutter-sm py-gutter-xs">
          <div class="flex items-center gap-gutter-sm">
            <div class="w-9 h-9 rounded-md bg-light-primary text-light-on-primary flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">inventory_2</span>
            </div>
            <div class="flex flex-col">
              <span class="font-headline text-title-md text-light-on-surface"><?= e($appName) ?></span>
              <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($tagline) ?></span>
            </div>
          </div>
          <span class="font-label text-label-sm bg-light-secondary-container text-light-on-secondary-container px-gutter-sm py-gutter-xs rounded-full">PRO</span>
        </div>

        <!-- Menu -->
        <nav aria-label="Menu utama" class="flex flex-col gap-gutter-md">
          <?php foreach ($menuGroups as $group): ?>
            <?php
              $visibleItems = array_filter($group['items'], static function (array $item): bool {
                  if (!($item['enabled'] ?? false)) {
                      return false;
                  }
                  $perm = $item['perm'] ?? '';
                  return is_array($perm) ? Auth::canAny($perm) : Auth::can((string) $perm);
              });
              if ($visibleItems === []) {
                  continue;
              }
            ?>
            <div class="flex flex-col gap-gutter-xs">
              <span class="px-gutter-sm font-label text-label-sm text-light-on-surface-variant uppercase tracking-wider"><?= e($group['group']) ?></span>
              <?php foreach ($visibleItems as $item): ?>
                <?php
                  $isActive = $activeRoute === $item['route'];
                  $badge = $badgeCounts[$item['badge'] ?? ''] ?? 0;
                ?>
                <a href="<?= url($item['route']) ?>"
                   class="flex items-center <?= !empty($item['badge']) ? 'justify-between' : '' ?> gap-gutter-sm px-gutter-sm py-gutter-sm rounded <?= $isActive ? 'bg-light-primary text-light-on-primary' : 'text-light-on-surface hover:bg-light-surface-container-low' ?> transition-colors duration-state-change">
                  <span class="flex items-center gap-gutter-sm">
                    <span class="material-symbols-outlined text-[20px] <?= $isActive ? '' : $iconColorClass($item['icon_color'] ?? null) ?>" aria-hidden="true"><?= e($item['icon']) ?></span>
                    <span class="font-body text-body-md"><?= e($item['label']) ?></span>
                  </span>
                  <?php if (!empty($item['badge'])): ?>
                    <span class="inline-flex items-center justify-center min-w-6 h-6 px-gutter-xs rounded-full <?= $isActive ? 'bg-light-surface-container-lowest text-light-primary' : 'bg-light-surface-container text-light-on-surface' ?> tabular-nums">
                      <span class="font-label text-label-sm"><?= (int) $badge ?></span>
                    </span>
                  <?php endif; ?>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </nav>
      </div>

      <!-- Footer sidebar -->
      <div class="p-gutter-sm rounded-md bg-light-surface-container-low border border-light-outline-variant flex items-center gap-gutter-sm">
        <span class="inline-block w-2.5 h-2.5 rounded-full bg-light-secondary shrink-0" role="status" aria-label="Sistem aktif"></span>
        <div class="flex flex-col">
          <span class="font-label text-label-md text-light-on-surface">Sistem Aktif</span>
          <span class="font-body text-body-sm text-light-on-surface-variant"><?= e(date('d/m/Y H:i')) ?> WIB</span>
        </div>
      </div>
    </aside>

    <!-- Area kerja utama -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Header utilitas -->
      <header class="bg-light-surface-container-lowest border-b border-light-outline-variant px-gutter-lg py-gutter-md flex flex-wrap items-center justify-between gap-gutter-md no-print">
        <form method="get" action="<?= base_url() ?>/index.php" class="flex items-center gap-gutter-md flex-1 min-w-[240px]">
          <input type="hidden" name="r" value="dashboard">
          <div class="relative flex-1 max-w-md">
            <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2" aria-hidden="true">search</span>
            <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Cari data" placeholder="Cari SKU, No. PO, Penerimaan Barang, atau Surat Jalan..."
                   class="w-full pl-9 pr-gutter-md py-gutter-xs rounded bg-light-surface-container-low border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-light-primary">
          </div>
          <div class="hidden sm:flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded bg-light-surface-container-low border border-light-outline-variant">
            <span class="material-symbols-outlined text-[18px] text-light-primary" aria-hidden="true">warehouse</span>
            <span class="font-label text-label-md text-light-on-surface"><?= e($company['name']) ?></span>
          </div>
        </form>

        <div class="flex items-center gap-gutter-sm">
          <div class="flex items-center gap-gutter-sm pl-gutter-sm border-l border-light-outline-variant">
            <div class="w-9 h-9 rounded-full bg-light-primary-container text-light-on-primary-container flex items-center justify-center font-label text-label-md" aria-hidden="true"><?= e($initials) ?></div>
            <div class="hidden md:flex flex-col">
              <span class="font-label text-label-md text-light-on-surface"><?= e($user['name'] ?? '') ?></span>
              <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($roleLabel) ?></span>
            </div>
          </div>
          <form method="post" action="<?= url('logout') ?>" class="inline-flex">
            <?= csrf_field() ?>
            <button type="submit" title="Keluar" aria-label="Keluar"
                    class="inline-flex items-center justify-center w-10 h-10 rounded bg-light-surface-container-lowest text-light-on-surface-variant border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">logout</span>
            </button>
          </form>
        </div>
      </header>

      <main class="flex-1 p-gutter-lg flex flex-col gap-gutter-lg print:p-0">
        <?php if ($flashes !== []): ?>
          <div class="flex flex-col gap-gutter-sm no-print">
            <?php foreach ($flashes as $flash): ?>
              <?php
                $tone = match ($flash['type']) {
                    'success' => 'bg-light-secondary-container text-light-on-secondary-container',
                    'error'   => 'bg-light-error-container text-light-on-error-container',
                    'warning' => 'bg-warning-container text-on-warning-container',
                    default   => 'bg-light-surface-container text-light-on-surface',
                };
              ?>
              <div class="px-gutter-md py-gutter-sm rounded-md font-body text-body-md <?= $tone ?>" role="alert">
                <?= e($flash['message']) ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?= $content ?>
      </main>
    </div>
  </div>
</body>
</html>
