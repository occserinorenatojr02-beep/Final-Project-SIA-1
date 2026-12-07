<?php
require_once __DIR__ . '/helpers.php';
apply_cors();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

$input = get_json_input();
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

if ($email === '' || $password === '') {
    json_response(['error' => 'Email and password are required'], 400);
}

$stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role, student_id, department FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    json_response(['error' => 'Invalid email or password'], 401);
}

unset($user['password_hash']);
session_regenerate_id(true);
$_SESSION['user'] = $user;

// Tibuok nga address sa faculty dashboard (mugana sa local ug sa deploy, walay kinahanglan nga .env)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$scheme  = $isHttps ? 'https' : 'http';
$port    = (int)($_SERVER['SERVER_PORT'] ?? 80);
$host    = ($_SERVER['SERVER_NAME'] ?? 'localhost') . (in_array($port, [80, 443], true) ? '' : ':' . $port);
$base    = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/'); // pananglitan /it304-3d-serino-renato
$facultyUrl = "{$scheme}://{$host}{$base}/faculty/dashboard.php";

json_response([
    'message' => 'Login successful',
    'user' => $user,
    'redirect' => $user['role'] === 'faculty' ? $facultyUrl : '/student/dashboard',
]);