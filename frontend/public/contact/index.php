<?php

require __DIR__ . '/../../../backend/includes/init.php';

$me = current_user();

$pageTitle = t('Contact') . ' — CheckSerialNum';
$pagePath = '/contact/';
$pageDescription = t('Contact the CheckSerialNum team for help with serial lookups, accounts or theft reports.');

require FRONTEND_ROOT . '/templates/header.php';
?>

  <section class="panel panel--hero" data-screen-label="Contact">
    <?php require FRONTEND_ROOT . '/templates/nav.php'; ?>

    <div class="hero hero--compact">
      <div class="hero__badge" aria-hidden="true">
        <div class="hero__avatar"><div class="cta__ring"></div></div>
        <span class="tag hero__tag"><?= e(t('Contact')) ?></span>
      </div>
      <h1 class="hero__title hero__title--sm"><?= e(t('Talk to')) ?> <span class="muted"><?= e(t('the CheckSerialNum team.')) ?></span></h1>
      <p class="hero__lede"><?= e(t("Questions about your account, a theft report or your data? Here's how to reach us.")) ?></p>

<?php require FRONTEND_ROOT . '/templates/contact-cards.php'; ?>
    </div>
  </section>

<?php require FRONTEND_ROOT . '/templates/footer.php'; ?>
