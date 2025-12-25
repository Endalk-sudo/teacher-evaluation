<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../auth/login.php");
        exit();
    }
}

function checkRole($allowed_roles) {
    checkLogin();
    if (!in_array($_SESSION['user_role'], (array)$allowed_roles)) {
        header("Location: ../index.php");
        exit();
    }
}

function getBaseUrl() {
    // Determine the base path to correctly link resources
    $current_dir = dirname($_SERVER['PHP_SELF']);
    if (strpos($current_dir, '/admin') !== false || strpos($current_dir, '/student') !== false || strpos($current_dir, '/teacher') !== false || strpos($current_dir, '/auth') !== false) {
        return '../';
    }
    return '';
}
?>
