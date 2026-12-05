<?php

require __DIR__ . '/../../backend/includes/init.php';

$pageTitle = t('CheckSerialNum — Check a serial before you buy');
$pagePath = '/';
$pageScripts = ['/js/api.js', '/js/lookup-results.js', '/js/lookup.js'];

require FRONTEND_ROOT . '/templates/header.php';
?>

  <section class="panel panel--hero" data-screen-label="Hero">
    <?php require FRONTEND_ROOT . '/templates/nav.php'; ?>

    <div class="hero">
      <div class="hero__badge" aria-hidden="true">
        <div class="hero__avatar"><div class="hero__device"></div></div>
        <span class="tag hero__tag"><?= e(t('Public lookup')) ?></span>
      </div>
      <h1 class="hero__title"><?= e(t('Check any serial number')) ?> <span class="muted"><?= e(t('before you buy a device.')) ?></span></h1>
      <p class="hero__lede"><?= e(t("Enter a phone IMEI or a laptop or tablet serial. You'll see whether it has been reported stolen.")) ?></p>

      <form class="lookup" id="lookup-form" action="<?= e(url('/api/verify-serial.php')) ?>" method="post" novalidate>
        <input class="lookup__input" id="lookup-input" name="serial" autocomplete="off" spellcheck="false" dir="auto"
               placeholder="<?= e(t('e.g. 356789104523871')) ?>" aria-label="<?= e(t('Serial number or IMEI')) ?>" aria-describedby="lookup-error">
        <button class="lookup__submit" id="lookup-submit" type="submit"><span id="lookup-label"><?= e(t('Check')) ?></span> <span class="lookup__arrow flip-rtl" aria-hidden="true">↗</span></button>
      </form>
      <div class="lookup__hint"><?= e(t('Try')) ?> <span dir="ltr">356789104523871 · C02XK1ZJH7 · R58N91TQ2LM</span></div>

      <div class="lookup__error" id="lookup-error" role="alert" hidden></div>

      <div class="result" id="lookup-result" aria-live="polite" hidden>
        <div class="result__head">
          <span class="result__serial" data-field="serial" dir="ltr"></span>
          <span class="badge" data-field="badge"></span>
        </div>
        <div class="result__title" data-field="title"></div>
        <p class="result__body" data-field="body"></p>
        <div class="result__facts" data-field="facts" hidden>
          <div><div class="fact__label"><?= e(t('Device')) ?></div><div class="fact__value" data-field="device"></div></div>
          <div><div class="fact__label"><?= e(t('Type')) ?></div><div class="fact__value" data-field="type"></div></div>
          <div><div class="fact__label"><?= e(t('Reference')) ?></div><div class="fact__value" data-field="ref" dir="ltr"></div></div>
        </div>
        <div class="result__facts result__facts--report" data-field="report" hidden>
          <div><div class="fact__label"><?= e(t('Reported stolen on')) ?></div><div class="fact__value" data-field="theft-date"></div></div>
          <div><div class="fact__label"><?= e(t('Region')) ?></div><div class="fact__value" data-field="region"></div></div>
        </div>
        <div class="result__meta"><?= e(t('Checked')) ?> <span data-field="time"></span> · <?= e(t('This lookup has been logged.')) ?></div>
      </div>
    </div>
  </section>

  <section class="panel panel--tucked" data-screen-label="Statuses">
    <div class="legend">
      <div class="legend__item"><span class="legend__dot legend__dot--clear"></span><div><div class="legend__name"><?= e(t('Clear')) ?></div><div class="legend__desc"><?= e(t('Registered, no theft report.')) ?></div></div></div>
      <div class="legend__item"><span class="legend__dot legend__dot--stolen"></span><div><div class="legend__name"><?= e(t('Stolen')) ?></div><div class="legend__desc"><?= e(t('Active theft report on file.')) ?></div></div></div>
      <div class="legend__item"><span class="legend__dot legend__dot--flagged"></span><div><div class="legend__name"><?= e(t('Flagged')) ?></div><div class="legend__desc"><?= e(t('Under review by a case officer.')) ?></div></div></div>
      <div class="legend__item"><span class="legend__dot legend__dot--not_found"></span><div><div class="legend__name"><?= e(t('Not found')) ?></div><div class="legend__desc"><?= e(t("Serial isn't registered yet.")) ?></div></div></div>
    </div>
  </section>

  <section class="panel panel--plain" data-screen-label="Services">
    
    <h2 class="section-title"><?= e(t('Register your devices and report theft')) ?> <span class="muted"><?= e(t('so every check is accurate.')) ?></span></h2>
    
    <div class="divider"><span class="tag divider__tag"><?= e(t('How it works')) ?></span></div>
    
    <div class="steps">
      
      <div><div class="step__icon step__icon--circle"></div><div class="step__name"><?= e(t('Serial lookup')) ?></div><p class="step__desc"><?= e(t('Anyone can check a serial or IMEI. No account needed.')) ?></p></div>
      
      <div><div class="step__icon step__icon--square"></div><div class="step__name"><?= e(t('Register a device')) ?></div><p class="step__desc"><?= e(t('Add your phone, tablet or laptop with a PDF or JPG receipt.')) ?></p></div>
      
      <div><div class="step__icon step__icon--diamond"></div><div class="step__name"><?= e(t('Report stolen')) ?></div><p class="step__desc"><?= e(t('File a report and the serial is flagged platform-wide at once.')) ?></p></div>
      
      <div><div class="step__icon step__icon--solid"></div><div class="step__name"><?= e(t('Case officers')) ?></div><p class="step__desc"><?= e(t('Officers review reports, update cases and manage the blacklist.')) ?></p></div>
      
    </div>
    
  </section>

  <section class="panel panel--cta" data-screen-label="CTA">
    <div class="cta">
      <div class="cta__icon" aria-hidden="true"><div class="cta__ring"></div></div>
      <h2 class="cta__title"><?= e(t('Protect the devices')) ?> <span class="muted"><?= e(t('you own.')) ?></span></h2>
<?php if (current_user() === null): ?>
      <div class="cta__actions">
        <a class="btn btn--dark" href="<?= e(url('/register.php')) ?>"><?= e(t('Create an account')) ?></a>
        <a class="btn btn--light" href="<?= e(url('/signin.php')) ?>"><?= e(t('Sign in')) ?></a>
      </div>
<?php endif; ?>
    </div>
  </section>

<?php require FRONTEND_ROOT . '/templates/footer.php'; ?>
