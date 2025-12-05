<?php
// Include this at the top of admin pages to require login
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    // Redirect to login page
    $base = dirname($_SERVER['SCRIPT_NAME']);
    header('Location: login.php');
    exit();
}
?>