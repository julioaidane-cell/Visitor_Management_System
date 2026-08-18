<?php

session_start();

if (isset($_SESSION['admin_id'])) {
    require_once 'config/db.php';
    logLogout($pdo, $_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin');
}

session_unset();
session_destroy();

if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/', '', isSecureRequest(), true);
}

session_start();
$_SESSION['message'] = 'You have been logged out successfully.';
$_SESSION['message_type'] = 'success';

header('Location: login.php');
exit();

