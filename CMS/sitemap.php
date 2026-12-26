<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/xml; charset=utf-8');

$urls = [
    ['public/index.php', 'weekly', '1.0', null],
];

try {
    $pages = campusDb()->query(
        'SELECT slug, updated_at FROM website_pages WHERE is_published = 1 ORDER BY slug'
    )->fetchAll();
    foreach ($pages as $page) {
        $urls[] = [
            'public/page.php?slug=' . rawurlencode($page['slug']),
            'monthly',
            '0.8',
            $page['updated_at'] ? date('Y-m-d', strtotime($page['updated_at'])) : null,
        ];
    }
} catch (Throwable $exception) {
    // Database not ready: still serve the core public URL.
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$path, $changefreq, $priority, $lastmod]) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars(absoluteUrl($path), ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
    if ($lastmod) {
        echo '    <lastmod>' . $lastmod . "</lastmod>\n";
    }
    echo "    <changefreq>{$changefreq}</changefreq>\n";
    echo "    <priority>{$priority}</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
