<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$pageRows = [];
try {
    $pageRows = campusDb()->query(
        'SELECT slug, title, content FROM website_pages WHERE is_published = 1 ORDER BY title'
    )->fetchAll();
} catch (Throwable $exception) {
    $pageRows = [];
}

$canonical = absoluteUrl('public/index.php');
$description = 'Explore academic programs, admissions and campus services at ' . INSTITUTION_NAME . ', ' . CAMPUS_NAME . ', Punjab, Pakistan.';
$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'CollegeOrUniversity',
    'name' => INSTITUTION_NAME . ' - ' . CAMPUS_NAME,
    'url' => $canonical,
    'address' => [
        '@type' => 'PostalAddress',
        'addressLocality' => 'Nankana Sahib',
        'addressRegion' => 'Punjab',
        'addressCountry' => 'PK',
    ],
];
if (CAMPUS_EMAIL !== '') {
    $schema['email'] = CAMPUS_EMAIL;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(INSTITUTION_NAME) ?> | <?= e(CAMPUS_NAME) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <meta name="robots" content="index,follow">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e(INSTITUTION_NAME) ?>">
    <meta property="og:title" content="<?= e(INSTITUTION_NAME . ' | ' . CAMPUS_NAME) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e(absoluteUrl('assets/images/logo.png')) ?>">
    <meta name="twitter:card" content="summary">
    <script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
    <link rel="icon" href="<?= BASE_URL ?>/assets/images/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/app.css" rel="stylesheet">
</head>
<body class="login-page">
    <main class="login-layout">
        <section class="login-visual" style="justify-content:flex-start">
            <div class="login-brand"><img src="<?= BASE_URL ?>/assets/images/logo.png" alt="<?= e(INSTITUTION_NAME) ?> logo" width="150" height="150"></div>
            <div class="login-visual-copy" style="margin:auto 0 12%">
                <span class="eyebrow"><?= e(CAMPUS_NAME) ?></span>
                <h1>Learn with purpose.<br>Lead with confidence.</h1>
                <p>Explore academic programs and campus services from <?= e(INSTITUTION_NAME) ?>, Nankana Sahib.</p>
            </div>
        </section>
        <section class="login-panel">
            <div class="login-card" style="text-align:center">
                <div class="brand-mark" style="margin:0 auto 18px"><i class="fa-solid fa-graduation-cap"></i></div>
                <h2>Campus portals</h2>
                <p class="login-subtitle">Choose where you would like to continue</p>
                <a class="btn btn-primary btn-block" href="<?= BASE_URL ?>/login.php"><i class="fa-solid fa-user-shield"></i> Campus Login</a>
                <?php if (CAMPUS_EMAIL !== ''): ?>
                    <a class="btn btn-block" style="margin-top:10px;border:1px solid #dde2ec;color:var(--primary)" href="mailto:<?= e(CAMPUS_EMAIL) ?>"><i class="fa-solid fa-envelope"></i> Contact Campus</a>
                <?php endif; ?>
                <?php if ($pageRows): ?>
                    <nav aria-label="Campus information" style="margin-top:18px;text-align:left">
                        <?php foreach ($pageRows as $publicPage): ?>
                            <article style="padding:10px 0;border-top:1px solid #edf0f6">
                                <h3 style="margin:0;font-size:12px"><a href="<?= BASE_URL ?>/public/page.php?slug=<?= rawurlencode($publicPage['slug']) ?>"><?= e($publicPage['title']) ?></a></h3>
                                <p style="margin:5px 0;color:#7d8699;font-size:10px"><?= e(textExcerpt($publicPage['content'], 180)) ?></p>
                            </article>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </section>
    </main>
</body>
</html>
