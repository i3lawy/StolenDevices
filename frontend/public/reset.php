<?php

require_once __DIR__ . '/../../backend/includes/init.php';

$isForgot = $isForgot ?? false;
$token = (string) ($_GET['token'] ?? '');
$reset = $isForgot ? null : find_open_reset($token);

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$pageTitle = t('Reset your password') . ' — CheckSerialNum';
$pageScripts = ['/js/api.js', '/js/auth.js'];

require FRONTEND_ROOT . '/templates/header.php';
?>

  <section class="panel panel--hero" data-screen-label="Password reset">
    <?php require FRONTEND_ROOT . '/templates/nav.php'; ?>

    <div class="hero hero--compact">
      <div class="hero__badge" aria-hidden="true">
        <div class="hero__avatar"><div class="cta__ring"></div></div>
        <span class="tag hero__tag"><?= e(t('Password reset')) ?></span>
      </div>
<?php if ($isForgot): ?>
      <h1 class="hero__title hero__title--sm"><?= e(t('Forgot your password?')) ?> <span class="muted"><?= e(t("We'll help you back in.")) ?></span></h1>
      <p class="hero__lede"><?= e(t('Contact CheckSerialNum support with your registered mobile number. After confirming your identity, an admin sends you a one-time reset link that works for 24 hours.')) ?></p>
      <div class="cta__actions">
        <a class="btn btn--dark" href="<?= e(url('/contact')) ?>"><?= e(t('Contact support')) ?></a>
        <a class="btn btn--light" href="<?= e(url('/signin.php')) ?>"><?= e(t('Back to sign in')) ?></a>
      </div>
<?php elseif ($reset === null): ?>
      <h1 class="hero__title hero__title--sm"><?= e(t('This reset link')) ?> <span class="muted"><?= e(t("can't be used.")) ?></span></h1>
      <p class="hero__lede"><?= e(t('This reset link is invalid or has expired. Ask an admin for a new one.')) ?></p>
<?php else: ?>
      <h1 class="hero__title hero__title--sm"><?= e(t('Choose a new password')) ?> <span class="muted"><?= e(t('for {name}.', ['name' => $reset['full_name']])) ?></span></h1>
      <p class="hero__lede"><?= e(t('This link works once and expires on {date}.', ['date' => substr($reset['expires_at'], 0, 16)])) ?></p>

      <div class="auth-grid auth-grid--single">
        <div class="card">
          <form class="form" id="reset-form" method="post" novalidate>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="field">
              <label class="field__label" for="reset-password"><?= e(t('New password')) ?></label>
              <input class="field__input" id="reset-password" name="password" type="password" autocomplete="new-password" placeholder="<?= e(t('8+ characters')) ?>">
            </div>
            <div class="field">
              <label class="field__label" for="reset-confirm"><?= e(t('Confirm password')) ?></label>
              <input class="field__input" id="reset-confirm" name="password_confirm" type="password" autocomplete="new-password">
            </div>
            <div class="form__error" role="alert" hidden></div>
            <button class="btn btn--dark btn--block" type="submit"><span data-label><?= e(t('Save new password')) ?></span></button>
          </form>
        </div>
      </div>
<?php endif; ?>
    </div>
  </section>

<?php require FRONTEND_ROOT . '/templates/footer.php'; ?>
