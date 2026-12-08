<?php
// Every page loads this first. We start the session here and check CSRF tokens on all POST requests.

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);
session_start();

if (is_post()) {
    check_csrf();
}
