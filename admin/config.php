<?php
// Admin configuration - change the username/password immediately for production
// Password stored as a bcrypt hash. Default credentials: admin / admin123

// Start session with secure settings
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);      // JS cannot access the cookie
    ini_set('session.cookie_samesite', 'Lax');   // CSRF protection
    ini_set('session.use_only_cookies', 1);      // No URL-based session ID
    session_start();
}

// Change these values before deploying
define('ADMIN_USERNAME', 'admin');
// Generated hash for 'admin123' - replace using: php -r "echo password_hash('YOUR_PASS', PASSWORD_DEFAULT);"
define('ADMIN_PASSWORD_HASH', '$2y$10$Ds6hlfyGwA92xY3w1mlc/eS.b4akcw2Lu5B9ykE3cM2VYMn5/CRau');

// Base URL to the project (used for redirects)
$projectBase = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
?>