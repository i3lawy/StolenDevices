<?php

$pageTitle = $pageTitle ?? 'CheckSerialNum';
$pageStyles = $pageStyles ?? [];
$pageDescription = $pageDescription ?? t('Check whether a phone, tablet or laptop has been reported stolen before you buy it. Free serial and IMEI lookup in Saudi Arabia.');
// Only pages that set $pagePath are public: they get a canonical link and are indexed.
$pagePath = $pagePath ?? null;
$pageUrl = absolute_url($pagePath ?? '/');
$ogImage = absolute_url('/img/og-image.png');
$isArabicPage = current_lang() === 'ar';

$fonts = 'family=Manrope:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500';
if (current_lang() === 'ar') {
    $fonts .= '&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700';
}
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>" dir="<?= e(lang_dir()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDescription) ?>">
<?php if ($pagePath !== null): ?>
<meta name="robots" content="index, follow">
<link rel="canonical" href="<?= e($pageUrl) ?>">
<?php else: ?>
<meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<meta name="theme-color" content="#ECECEA">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('/img/favicon.svg')) ?>">

<meta property="og:type" content="website">
<meta property="og:site_name" content="CheckSerialNum">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDescription) ?>">
<meta property="og:url" content="<?= e($pageUrl) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="<?= e(t('CheckSerialNum: check any serial number before you buy a device.')) ?>">
<meta property="og:locale" content="<?= $isArabicPage ? 'ar_SA' : 'en_US' ?>">
<meta property="og:locale:alternate" content="<?= $isArabicPage ? 'en_US' : 'ar_SA' ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($pageTitle) ?>">
<meta name="twitter:description" content="<?= e($pageDescription) ?>">
<meta name="twitter:image" content="<?= e($ogImage) ?>">

<meta name="base-url" content="<?= e(base_url()) ?>">
<?php $viewer = current_user(); /* role only steers the help chatbot; every API still checks it on the server */ ?>
<meta name="viewer-role" content="<?= e($viewer['role'] ?? 'guest') ?>">
<meta name="viewer-name" content="<?= e($viewer !== null ? strtok($viewer['name'], ' ') : '') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?<?= $fonts ?>&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('/css/base.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/css/components.css')) ?>">
<?php foreach ($pageStyles as $href): ?>
<link rel="stylesheet" href="<?= e(asset($href)) ?>">
<?php endforeach; ?>

<script type="application/json" id="i18n"><?= json_encode(lang_strings(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_FORCE_OBJECT) ?></script>
</head>
<body>
<div class="page">
<div class="frame">
