<?php

require __DIR__ . '/../../backend/includes/init.php';

header('Content-Type: application/xml; charset=utf-8');

// Public pages only; keep in step with the pages that set $pagePath.
$pages = [
    '/' => ['index.php', '1.0'],
    '/signin.php' => ['signin.php', '0.6'],
    '/privacy/' => ['privacy/index.php', '0.3'],
    '/terms/' => ['terms/index.php', '0.3'],
    '/contact/' => ['contact/index.php', '0.4'],
];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($pages as $path => [$file, $priority]) {
    $modified = date('Y-m-d', (int) filemtime(__DIR__ . '/' . $file));
    echo "  <url>\n";
    echo '    <loc>' . e(absolute_url($path)) . "</loc>\n";
    echo "    <lastmod>$modified</lastmod>\n";
    echo "    <priority>$priority</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
