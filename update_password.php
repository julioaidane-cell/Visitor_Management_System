<?php

session_start();

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}

if (empty($_SESSION['otp_verified']) || empty($_SESSION['otp_user_id'])) {
    header('Location: forgot_password.php');
    exit();
}

require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forgot_password.php');
    exit();
}

$csrfToken = $_POST['csrf_token'] ?? '';
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
    $_SESSION['message'] = 'Invalid request. Please try again.';
    $_SESSION['message_type'] = 'error';
    header('Location: forgot_password.php');
    exit();
}

if (empty($password) || empty($confirmPassword)) {
    $_SESSION['message'] = 'Please fill in all fields.';
    $_SESSION['message_type'] = 'error';
    header('Location: reset_password.php');
    exit();
}

if ($password !== $confirmPassword) {
    $_SESSION['message'] = 'Passwords do not match.';
    $_SESSION['message_type'] = 'error';
    header('Location: reset_password.php');
    exit();
}

if (!preg_match(PASSWORD_PATTERN, $password)) {
    $_SESSION['message'] = 'Password must be at least 8 characters with uppercase, lowercase, number, and special character.';
    $_SESSION['message_type'] = 'error';
    header('Location: reset_password.php');
    exit();
}

try {
    $userId = $_SESSION['otp_user_id'];
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
    $stmt->execute([$hashedPassword, $userId]);

    if ($stmt->rowCount() === 0) {
        $pdo->rollBack();
        $_SESSION['message'] = 'Account not found. Please try again.';
        $_SESSION['message_type'] = 'error';
        header('Location: forgot_password.php');
        exit();
    }

    $stmt = $pdo->prepare(
        "UPDATE password_reset_otp SET is_used = 1
         WHERE user_id = ? AND is_used = 0"
    );
    $stmt->execute([$userId]);

    $pdo->commit();

    logPasswordChange($pdo, $userId, $_SESSION['otp_user_name'] ?? 'User');

    $stmt = $pdo->prepare("SELECT id, email, full_name, role FROM admins WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['message'] = 'Password updated but account not found. Please login manually.';
        $_SESSION['message_type'] = 'info';
        header('Location: login.php');
        exit();
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_email'] = $user['email'];
    $_SESSION['admin_name'] = $user['full_name'];
    $_SESSION['admin_role'] = $user['role'];

    unset($_SESSION['otp_verified']);
    unset($_SESSION['otp_email']);
    unset($_SESSION['otp_user_id']);
    unset($_SESSION['otp_user_name']);
    unset($_SESSION['otp_sent']);
    unset($_SESSION['csrf_token']);

    $_SESSION['message'] = 'Password has been reset successfully. You are now logged in.';
    $_SESSION['message_type'] = 'success';

    header('Location: dashboard.php');
    exit();
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Update password error: " . $e->getMessage());
    $_SESSION['message'] = 'A database error occurred. Please try again later.';
    $_SESSION['message_type'] = 'error';
    header('Location: forgot_password.php');
    exit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Update password unexpected error: " . $e->getMessage());
    $_SESSION['message'] = 'An unexpected error occurred. Please try again.';
    $_SESSION['message_type'] = 'error';
    header('Location: forgot_password.php');
    exit();
}
