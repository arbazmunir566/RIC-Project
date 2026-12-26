<?php
declare(strict_types=1);

define('APP_NAME', 'CAMPUSOS');
define('APP_TAGLINE', 'One Campus. One Platform. Complete Control.');
define('INSTITUTION_NAME', 'Riphah International College');
define('CAMPUS_NAME', 'Nankana Sahib Campus');
define('BASE_URL', '/CMS');

session_name('campusos_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
