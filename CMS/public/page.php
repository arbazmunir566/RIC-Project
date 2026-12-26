<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['slug'] ?? '')));
$page = false;
try {
    $stmt = campusDb()->prepare(
        'SELECT slug, title, content, updated_at FROM website_pages WHERE slug = :slug AND is_published = 1 LIMIT 1'
    );
    $stmt->execute(['slug' => $slug]);
    $page = $stmt->fetch();
} catch (Throwable $exception) {
    $page = false;
}

if (!$page) {
    http_response_code(404);
    $title = 'Page not found';
    $description = 'The page you requested is not available.';
    $robots = 'noindex,nofollow';
    $canonical = absoluteUrl('public/index.php');
} else {
    $title = $page['title'];
    $description = textExcerpt($page['content'], 160);
    $robots = 'index,follow';
    $canonical = absoluteUrl('public/page.php?slug=' . rawurlencode($page['slug']));
}

$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'WebPage',
    'name' => $title,
    'url' => $canonical,
    'description' => $description,
    'isPartOf' => ['@type' => 'WebSite', 'name' => INSTITUTION_NAME . ' - ' . CAMPUS_NAME, 'url' => absoluteUrl('public/index.php')],
];
if ($page && !empty($page['updated_at'])) {
    $schema['dateModified'] = date('c', strtotime($page['updated_at']));
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e(INSTITUTION_NAME) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <meta name="robots" content="<?= e($robots) ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta property="og:type" content="article">
    <meta property="og:site_name" content="<?= e(INSTITUTION_NAME) ?>">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
    <link rel="icon" href="<?= BASE_URL ?>/assets/images/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/app.css" rel="stylesheet">
</head>
<body class="login-page">
    <main class="login-layout">
        <section class="login-panel" style="grid-column:1/-1">
            <article class="login-card" style="max-width:760px;text-align:left">
                <nav aria-label="Breadcrumb" style="font-size:12px;margin-bottom:12px">
                    <a href="<?= BASE_URL ?>/public/index.php">Home</a> / <span><?= e($title) ?></span>
                </nav>
                <?php if ($page): ?>
                    <h1 style="font-size:26px"><?= e($page['title']) ?></h1>
                    <div style="line-height:1.7"><?= nl2br(e($page['content'])) ?></div>
                <?php else: ?>
                    <h1 style="font-size:26px">Page not found</h1>
                    <p>This page does not exist or is not published yet.</p>
                <?php endif; ?>
                <p style="margin-top:24px"><a class="btn btn-primary" href="<?= BASE_URL ?>/public/index.php">Back to campus home</a></p>
            </article>
        </section>
    </main>
</body>
</html>
