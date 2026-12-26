<?php
$user = currentUser();
?>
<!doctype html>
<html lang="en" data-base="<?= htmlspecialchars(BASE_URL) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? APP_NAME) ?> | <?= e(INSTITUTION_NAME) ?></title>
    <meta name="description" content="<?= e($pageDescription ?? (APP_NAME . ' - ERP for ' . INSTITUTION_NAME . ', ' . CAMPUS_NAME)) ?>">
    <meta name="robots" content="<?= e($pageRobots ?? 'noindex,nofollow') ?>">
    <meta name="theme-color" content="#3a55a5">
    <link rel="icon" href="<?= BASE_URL ?>/assets/images/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="app-shell">
