<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function checkLogin()
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../auth/login.php");
        exit();
    }
}

function checkRole($allowed_roles)
{
    checkLogin();
    if (!in_array($_SESSION['user_role'], (array)$allowed_roles)) {
        header("Location: ../index.php");
        exit();
    }
}

function getBaseUrl()
{
    // Determine the base path to correctly link resources
    $current_dir = dirname($_SERVER['PHP_SELF']);
    // Normalize path separators for Windows/Laragon
    $current_dir = str_replace('\\', '/', $current_dir);

    if (
        strpos($current_dir, '/admin') !== false ||
        strpos($current_dir, '/student') !== false ||
        strpos($current_dir, '/teacher') !== false ||
        strpos($current_dir, '/auth') !== false
    ) {
        return '../';
    }
    return '';
}

function getAvatarUrl($profile_pic, $full_name)
{
    if ($profile_pic && !empty($profile_pic)) {
        return htmlspecialchars($profile_pic);
    }
    return "https://ui-avatars.com/api/?name=" . urlencode($full_name ?: 'User') . "&background=random&color=fff&size=128";
}
