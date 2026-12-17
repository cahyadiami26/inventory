<?php
/** @var string $content */
/** @var string $title */
$appName = (string) config('app.name');
$tagline = (string) config('app.tagline');
$flashes = take_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> — <?= e($appName) ?></title>
  <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body class="bg-light-surface text-light-on-surface font-body antialiased min-h-screen">
  <main class="min-h-screen flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-md flex flex-col gap-gutter-md">
      <div class="flex items-center justify-center gap-gutter-sm">
        <div class="w-10 h-10 rounded-md bg-light-primary text-light-on-primary flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-[22px]" aria-hidden="true">inventory_2</span>
        </div>
        <div class="flex flex-col">
          <span class="font-headline text-title-lg text-light-on-surface"><?= e($appName) ?></span>
          <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($tagline) ?></span>
        </div>
      </div>

      <?php if ($flashes !== []): ?>
        <div class="flex flex-col gap-gutter-sm">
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
    </div>
  </main>
</body>
</html>
