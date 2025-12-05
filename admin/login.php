<?php
// CORS: allow requests from local dev servers (echo Origin if provided)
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
    // Default to localhost to be safe for XAMPP usage
    header('Access-Control-Allow-Origin: http://localhost');
}
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Respond to preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

session_start();

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/config.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = isset($_POST['username']) ? trim($_POST['username']) : '';
    $pass = isset($_POST['password']) ? $_POST['password'] : '';

    if ($user === ADMIN_USERNAME && password_verify($pass, ADMIN_PASSWORD_HASH)) {
        // login success
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = ADMIN_USERNAME;
        header('Location: dashboard.php');
        exit();
    } else {
        $err = 'Invalid username or password';
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin Login - Oyewole Farms</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;background:#f5f5f5}
        .box{max-width:420px;margin:60px auto;background:#fff;padding:24px;border-radius:8px;box-shadow:0 4px 14px rgba(0,0,0,.08)}
        input{width:100%;padding:10px;margin:8px 0;border:1px solid #ddd;border-radius:4px}
        button{background:#3498db;color:#fff;padding:10px 16px;border:0;border-radius:4px;cursor:pointer}
        .error{background:#f8d7da;color:#721c24;padding:10px;border-radius:4px}
    </style>
</head>
<body>
    <div class="box">
        <h2>Admin Login</h2>
        <?php if ($err): ?>
            <div class="error"><?php echo htmlspecialchars($err); ?></div>
        <?php endif; ?>
        <form method="post" action="login.php">
            <label>Username</label>
            <input type="text" name="username" required autofocus>
            <label>Password</label>
            <input type="password" name="password" required>
            <div style="margin-top:12px">
                <button type="submit">Sign in</button>
            </div>
        </form>
        <p style="font-size:12px;color:#666;margin-top:12px">Default credentials: admin / admin123 </p>
    </div>
    <p>Go back to <a href="../index.html">the main site</a>.</p>
</body>
</html>