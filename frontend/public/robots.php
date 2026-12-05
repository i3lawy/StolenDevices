<?php

require __DIR__ . '/../../backend/includes/init.php';

header('Content-Type: text/plain; charset=utf-8');

$private = ['/account.php', '/admin/', '/officer/', '/api/', '/invite.php', '/reset.php', '/receipt.php', '/cr-document.php', '/lang.php'];

echo "User-agent: *\n";
foreach ($private as $path) {
    echo 'Disallow: ' . url($path) . "\n";
}
echo "\nSitemap: " . absolute_url('/sitemap.xml') . "\n";
