<?php
require_once __DIR__ . '/../api/auth.php';

// I-clear ang session data
$_SESSION = [];

// I-delete ang session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// I-destroy ang session
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

// Redirect padulong sa React login page
$loginUrl = 'http://localhost:5173/login';
header("Location: $loginUrl");
exit;