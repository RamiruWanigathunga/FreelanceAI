<?php
require __DIR__ . '/../src/bootstrap.php';

if (is_post()) {
    $_SESSION = [];
    session_destroy();
}
redirect('/');
