<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
try{$pageRows=campusDb()->query('SELECT slug,title,content FROM website_pages WHERE is_published=1 ORDER BY title')->fetchAll();}catch(Throwable $e){$pageRows=[];}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Riphah International College Nankana Sahib Campus - academic programs, admissions and campus information.">
    <meta name="keywords" content="Riphah International College, Nankana Sahib, college admissions, academic programs">
    <meta property="og:title" content="<?= htmlspecialchars(INSTITUTION_NAME) ?> | <?= htmlspecialchars(CAMPUS_NAME) ?>">
    <meta property="og:description" content="Explore admissions, academic programs and campus services in Nankana Sahib.">
    <meta property="og:type" content="website">
    <link rel="canonical" href="http://localhost<?= BASE_URL ?>/public/index.php">
    <title><?= htmlspecialchars(INSTITUTION_NAME) ?> | <?= htmlspecialchars(CAMPUS_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/app.css" rel="stylesheet">
</head>
<body class="login-page">
    <main class="login-layout">
        <section class="login-visual" style="justify-content:flex-start">
            <div class="login-brand"><img src="<?= BASE_URL ?>/assets/images/logo.png" alt="<?= htmlspecialchars(INSTITUTION_NAME) ?> logo"></div>
            <div class="login-visual-copy" style="margin:auto 0 12%">
                <span class="eyebrow"><?= htmlspecialchars(CAMPUS_NAME) ?></span>
                <h1>Learn with purpose.<br>Lead with confidence.</h1>
                <p>Explore academic programs and campus services from Riphah International College, Nankana Sahib.</p>
            </div>
        </section>
        <section class="login-panel">
            <div class="login-card" style="text-align:center">
                <div class="brand-mark" style="margin:0 auto 18px"><i class="fa-solid fa-graduation-cap"></i></div>
                <h2>Campus portals</h2>
                <p class="login-subtitle">Choose where you would like to continue</p>
                <a class="btn btn-primary btn-block" href="<?= BASE_URL ?>/login.php"><i class="fa-solid fa-user-shield"></i> Campus Login</a>
                <a class="btn btn-block" style="margin-top:10px;border:1px solid #dde2ec;color:var(--primary)" href="mailto:info@example.com"><i class="fa-solid fa-envelope"></i> Contact Campus</a>
                <?php if ($pageRows): ?>
                    <div style="margin-top:18px;text-align:left">
                        <?php foreach ($pageRows as $publicPage): ?>
                            <article style="padding:10px 0;border-top:1px solid #edf0f6">
                                <strong style="font-size:12px"><?= htmlspecialchars($publicPage['title']) ?></strong>
                                <p style="margin:5px 0;color:#7d8699;font-size:10px"><?= nl2br(htmlspecialchars(mb_substr($publicPage['content'], 0, 180))) ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
</body>
</html>
