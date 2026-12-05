<?php

$navUser = current_user();

$back = $_SERVER['REQUEST_URI'] ?? '/';
$englishLink = url('/lang.php?') . http_build_query(['to' => 'en', 'back' => $back]);
$arabicLink = url('/lang.php?') . http_build_query(['to' => 'ar', 'back' => $back]);
?>
<nav class="topbar" aria-label="<?= e(t('Main')) ?>">
  <div class="topbar__left">
    <a class="brand" href="<?= e(url('/')) ?>">CheckSerialNum</a>
<?php if ($navUser === null): ?>
    <a class="pill" href="<?= e(url('/signin.php')) ?>"><?= e(t('Sign in')) ?></a>
    <a class="pill" href="<?= e(url('/register.php')) ?>"><?= e(t('Register')) ?></a>
<?php else: ?>
    <a class="pill" href="<?= e(home_for_role($navUser['role'])) ?>"><?= e(t('Dashboard')) ?></a>
    <span class="pill pill--quiet"><?= e($navUser['name']) ?></span>
    <form class="inline-form" action="<?= e(url('/api/logout.php')) ?>" method="post">
      <button class="pill" type="submit"><?= e(t('Sign out')) ?></button>
    </form>
<?php endif; ?>
  </div>
  <div class="lang">
<?php if (current_lang() === 'ar'): ?>
    <a href="<?= e($englishLink) ?>" lang="en">English</a><span aria-hidden="true">/</span><span class="lang__current" lang="ar">العربية</span>
<?php else: ?>
    <span class="lang__current">English</span><span aria-hidden="true">/</span><a href="<?= e($arabicLink) ?>" lang="ar">العربية</a>
<?php endif; ?>
  </div>
</nav>
