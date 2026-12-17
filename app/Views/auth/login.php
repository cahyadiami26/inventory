<?php
/** @var array $errors */
$GLOBALS['__old_input'] = \App\Core\Session::takeOld();
?>
<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
  <div class="flex flex-col gap-gutter-xs">
    <h1 class="font-headline text-headline-md text-light-on-surface">Masuk ke Sistem</h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Gunakan akun yang diberikan administrator.</p>
  </div>

  <?php if (!empty($errors['login'])): ?>
    <div class="px-gutter-md py-gutter-sm rounded-md bg-light-error-container text-light-on-error-container font-body text-body-md" role="alert">
      <?= e($errors['login']) ?>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= url('login') ?>" class="flex flex-col gap-gutter-md" novalidate>
    <?= csrf_field() ?>
    <div>
      <label class="label-base" for="username">Username / Email</label>
      <input class="input-base" type="text" id="username" name="username" value="<?= old('username') ?>"
             autocomplete="username" autofocus required placeholder="mis. admin">
      <?php if (!empty($errors['username'])): ?>
        <p class="mt-1 font-body text-body-sm text-light-error"><?= e($errors['username']) ?></p>
      <?php endif; ?>
    </div>

    <div>
      <label class="label-base" for="password">Password</label>
      <input class="input-base" type="password" id="password" name="password"
             autocomplete="current-password" required placeholder="••••••••">
      <?php if (!empty($errors['password'])): ?>
        <p class="mt-1 font-body text-body-sm text-light-error"><?= e($errors['password']) ?></p>
      <?php endif; ?>
    </div>

    <button type="submit" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
      <span class="font-label text-label-lg">Masuk</span>
    </button>
  </form>

  <p class="font-body text-body-sm text-light-on-surface-variant border-t border-light-outline-variant pt-gutter-sm">
    Lupa password? Hubungi administrator / owner untuk reset.
  </p>
</section>
