<?php
declare(strict_types=1);
require_once __DIR__.'/includes/auth.php';
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc>http://localhost<?= BASE_URL ?>/public/index.php</loc><changefreq>weekly</changefreq><priority>1.0</priority></url>
  <url><loc>http://localhost<?= BASE_URL ?>/login.php</loc><changefreq>monthly</changefreq><priority>0.6</priority></url>
</urlset>
