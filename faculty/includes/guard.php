<?php
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../api/db.php';

// Asa i-redirect ang wala naka-login (ang React login page).
// Local: ang Vite dev server. Sa deploy, ilisi sa address sa imong site, pananglitan '/login'.
if (!defined('FRONTEND_LOGIN_URL')) {
    define('FRONTEND_LOGIN_URL', 'http://localhost:5173/login');
}

$facultyUser = current_user();
if (!$facultyUser || ($facultyUser['role'] ?? '') !== 'faculty') {
    header('Location: ' . FRONTEND_LOGIN_URL);
    exit;
}