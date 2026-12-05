<?php

require __DIR__ . '/../../../backend/includes/init.php';

$updated = '2026-12-04';

$sections = [
    [
        'title' => t('What the service does'),
        'text' => t("CheckSerialNum lets anyone check whether a device serial or IMEI has been reported stolen, and lets owners register devices and report theft. A lookup shows what our records say at that moment. It doesn't guarantee that a device is or isn't stolen, so check the seller and the device too."),
    ],
    [
        'title' => t('Your account'),
        'items' => [
            t('Give true, current details, including your own National ID or Iqama and mobile number.'),
            t('One person, one account. Keep your password private: you are responsible for what happens in your account.'),
            t('Shop owners must upload a valid Commercial Registration (CR) document.'),
        ],
    ],
    [
        'title' => t('Registering devices and reporting theft'),
        'items' => [
            t('Register only devices you own, with a genuine purchase receipt.'),
            t('Theft reports must be true. Report the theft to the police as well.'),
            t('False reports or fake documents can get an account suspended and may be passed to the authorities.'),
        ],
    ],
    [
        'title' => t('Fair use'),
        'items' => [
            t("Don't use automated tools for bulk lookups. Lookups are limited to 30 a minute from one connection."),
            t("Don't try to get into other people's accounts or interfere with the service."),
        ],
    ],
    [
        'title' => t('Case decisions'),
        'text' => t('Case officers may change a device status, ask for more evidence or close a report. Admins may suspend accounts that break these terms.'),
    ],
    [
        'title' => t('Responsibility'),
        'text' => t("We work to keep our records accurate, but the service is provided as it is. We aren't responsible for a purchase you make based on a lookup."),
    ],
    [
        'title' => t('Changes and law'),
        'text' => t('We may update these terms. The date at the top shows the current version. These terms are governed by the laws of the Kingdom of Saudi Arabia.'),
    ],
];

$pageTitle = t('Terms of use') . ' — CheckSerialNum';
$pagePath = '/terms/';
$pageDescription = t('The rules for using CheckSerialNum to check serial numbers, register devices and report thefts.');

require FRONTEND_ROOT . '/templates/header.php';
?>

  <section class="panel panel--hero" data-screen-label="Terms">
    <?php require FRONTEND_ROOT . '/templates/nav.php'; ?>

    <div class="hero hero--compact">
      <div class="hero__badge" aria-hidden="true">
        <div class="hero__avatar"><div class="cta__ring"></div></div>
        <span class="tag hero__tag"><?= e(t('Terms of use')) ?></span>
      </div>
      <h1 class="hero__title hero__title--sm"><?= e(t('The rules for')) ?> <span class="muted"><?= e(t('using CheckSerialNum.')) ?></span></h1>
      <p class="hero__lede"><?= e(t('By using CheckSerialNum or creating an account, you agree to these terms.')) ?></p>
      <p class="doc__updated"><?= e(t('Last updated {date}', ['date' => $updated])) ?></p>
    </div>
  </section>

  <section class="panel panel--content">
<?php require FRONTEND_ROOT . '/templates/info_sections.php'; ?>
    <p class="doc__more"><?= e(t('Questions about these terms?')) ?> <a href="<?= e(url('/contact')) ?>"><?= e(t('Contact us')) ?></a></p>
  </section>

<?php require FRONTEND_ROOT . '/templates/footer.php'; ?>
