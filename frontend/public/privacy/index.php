<?php

require __DIR__ . '/../../../backend/includes/init.php';

$updated = '2026-12-04';

$sections = [
    [
        'title' => t('What we collect'),
        'items' => [
            [t('Account details:'), t('your full name, mobile number, preferred language and password. The password is stored only as a secure hash.')],
            [t('National ID or Iqama:'), t('stored only as a one-way keyed hash, so we can stop duplicate accounts. We never store or show the number itself.')],
            [t('Shop owners:'), t('the Commercial Registration (CR) document you upload.')],
            [t('Devices:'), t('type, brand, model, serial number or IMEI, and the purchase receipt you upload.')],
            [t('Theft reports:'), t('the theft date, the region and any details you add.')],
            [t('Serial lookups:'), t('the serial entered, the result, your IP address and your browser type.')],
        ],
    ],
    [
        'title' => t('Why we use it'),
        'items' => [
            t('To run your account and keep it secure.'),
            t('To show buyers whether a serial has been reported stolen.'),
            t('To let case officers investigate theft reports.'),
            t('To stop abuse, such as too many lookups or sign-in attempts.'),
        ],
    ],
    [
        'title' => t('Who can see it'),
        'items' => [
            t('A public lookup shows only the device type and model, its status and, for a reported device, the theft date and region. It never shows your name, mobile number or ID.'),
            t('Case officers see the reports they handle, with the device and owner details they need.'),
            t('Admins manage accounts. Every staff action is recorded in an audit log.'),
            t("We don't sell your data or use it for advertising. We share it with the authorities only when the law requires it."),
        ],
    ],
    [
        'title' => t('How we protect it'),
        'items' => [
            t('Receipts and CR documents are kept outside the public website. Only you and authorised staff can open them.'),
            t("You're signed out after 15 minutes of inactivity, and an account is locked for a while after 5 failed sign-ins."),
            t('Pages are protected against other websites sending requests in your name.'),
        ],
    ],
    [
        'title' => t('How long we keep it'),
        'text' => t('We keep your account and device details while your account is active. Theft reports and audit logs are kept as long as investigations and legal obligations need them.'),
    ],
    [
        'title' => t('Cookies'),
        'text' => t('We use two cookies: one keeps you signed in, the other remembers your language. There are no tracking or advertising cookies.'),
    ],
    [
        'title' => t('Your rights'),
        'text' => t('Under the Personal Data Protection Law (PDPL) you can ask to see, correct or delete your personal data, or ask how it is used. Use the Contact page. We may ask you to prove who you are first.'),
    ],
];

$pageTitle = t('Privacy notice') . ' — CheckSerialNum';
$pagePath = '/privacy/';
$pageDescription = t('How CheckSerialNum collects, uses and protects your personal data under the Saudi Personal Data Protection Law (PDPL).');

require FRONTEND_ROOT . '/templates/header.php';
?>

  <section class="panel panel--hero" data-screen-label="Privacy">
    <?php require FRONTEND_ROOT . '/templates/nav.php'; ?>

    <div class="hero hero--compact">
      <div class="hero__badge" aria-hidden="true">
        <div class="hero__avatar"><div class="cta__ring"></div></div>
        <span class="tag hero__tag"><?= e(t('Privacy notice')) ?></span>
      </div>
      <h1 class="hero__title hero__title--sm"><?= e(t('How we handle')) ?> <span class="muted"><?= e(t('your personal data.')) ?></span></h1>
      <p class="hero__lede"><?= e(t('CheckSerialNum handles personal data under the Personal Data Protection Law (PDPL). This notice explains what we collect, why, and your rights.')) ?></p>
      <p class="doc__updated"><?= e(t('Last updated {date}', ['date' => $updated])) ?></p>
    </div>
  </section>

  <section class="panel panel--content">
<?php require FRONTEND_ROOT . '/templates/info_sections.php'; ?>
    <p class="doc__more"><?= e(t('Questions about your data?')) ?> <a href="<?= e(url('/contact')) ?>"><?= e(t('Contact us')) ?></a></p>
  </section>

<?php require FRONTEND_ROOT . '/templates/footer.php'; ?>
