<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

start_secure_session();

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool) $params['secure'],
        (bool) $params['httponly']
    );
}

session_destroy();

// Mulai sesi bersih hanya untuk menyampaikan flash message logout.
start_secure_session();
set_flash('info', 'Anda telah keluar dari sistem PPDB SMK Nusantara.');
redirect_to('login.php');
