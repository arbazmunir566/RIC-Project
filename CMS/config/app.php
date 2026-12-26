<?php
declare(strict_types=1);

define('APP_NAME', 'CAMPUSOS');
define('APP_TAGLINE', 'One Campus. One Platform. Complete Control.');
define('INSTITUTION_NAME', 'Riphah International College');
define('CAMPUS_NAME', 'Nankana Sahib Campus');
define('BASE_URL', '/CMS');

// Public site address used for canonical links, sitemap and Open Graph tags.
// Set APP_URL in production, e.g. https://campus.example.edu.pk (no trailing slash).
define('APP_URL', rtrim((string)(getenv('APP_URL') ?: ''), '/'));
define('CAMPUS_EMAIL', (string)(getenv('CAMPUS_EMAIL') ?: ''));

function isHttps(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

/** Absolute base URL of the application, e.g. https://host/CMS */
function appBaseUrl(): string
{
    if (APP_URL !== '') {
        return APP_URL . BASE_URL;
    }
    $host = preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return (isHttps() ? 'https' : 'http') . '://' . $host . BASE_URL;
}

/** Absolute URL for an application-relative path such as 'public/index.php'. */
function absoluteUrl(string $path = ''): string
{
    return appBaseUrl() . '/' . ltrim($path, '/');
}

session_name('campusos_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isHttps(),
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
