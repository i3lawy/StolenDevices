<?php

declare(strict_types=1);

const SUPPORTED_LANGUAGES = ['en', 'ar'];

function lang_init(): void
{
    $code = $_SESSION['lang'] ?? $_COOKIE['lang'] ?? 'en';
    lang_use(in_array($code, SUPPORTED_LANGUAGES, true) ? $code : 'en');
}

function lang_use(string $code): void
{
    $GLOBALS['app_lang'] = $code;
    $GLOBALS['app_strings'] = $code === 'ar' ? require APP_ROOT . '/lang/ar.php' : [];
}

function lang_set(string $code): void
{
    if (!in_array($code, SUPPORTED_LANGUAGES, true)) {
        return;
    }
    lang_use($code);
    $_SESSION['lang'] = $code;
    setcookie('lang', $code, [
        'expires' => time() + 365 * 24 * 3600,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function current_lang(): string
{
    return $GLOBALS['app_lang'] ?? 'en';
}

function lang_dir(): string
{
    return current_lang() === 'ar' ? 'rtl' : 'ltr';
}

function lang_strings(): array
{
    return $GLOBALS['app_strings'] ?? [];
}

function lang_to_preference(string $code): string
{
    return $code === 'ar' ? 'Arabic' : 'English';
}

function lang_from_preference(?string $preference): string
{
    return $preference === 'Arabic' ? 'ar' : 'en';
}

function t(string $text, array $params = []): string
{
    $out = $GLOBALS['app_strings'][$text] ?? $text;
    foreach ($params as $key => $value) {
        $out = str_replace('{' . $key . '}', (string) $value, $out);
    }
    return $out;
}
