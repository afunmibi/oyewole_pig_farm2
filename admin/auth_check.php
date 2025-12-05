<?php
// CORS for auth_check so fetch from Live Server (port 5500) works
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
$allowed_local_origins = [
    'http://127.0.0.1:5500',
    'http://localhost:5500',
    'http://127.0.0.1',
    'http://localhost'
];
if ($origin && in_array($origin, $allowed_local_origins)) {
    header('Access-Control-Allow-Origin: ' . $origin);
} else {
    header('Access-Control-Allow-Origin: http://localhost');
}
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Simple JSON endpoint to check admin session status for frontend JS
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_only_cookies', 1);
    session_start();
}
header('Content-Type: application/json; charset=UTF-8');
$logged = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
echo json_encode(['logged_in' => $logged]);
exit();
?>