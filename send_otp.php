<?php

session_start();

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}

if (empty($_SESSION['reset_email']) || empty($_SESSION['reset_user_id'])) {
    header('Location: forgot_password.php');
    exit();
}

require_once 'config/db.php';
require_once 'mailer.php';

$email = $_SESSION['reset_email'];
$userId = $_SESSION['reset_user_id'];
$userName = $_SESSION['reset_user_name'] ?? 'User';

try {
    $pdo->beginTransaction();

    $otpCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiresAt = date('Y-m-d H:i:s', time() + OTP_EXPIRY_SECONDS);

    $stmt = $pdo->prepare(
        "INSERT INTO password_reset_otp (user_id, email, otp_code, expires_at)
         VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$userId, $email, $otpCode, $expiresAt]);

    $pdo->commit();

    $emailSent = sendOtpEmail($email, $userName, $otpCode);

    if ($emailSent) {
        $_SESSION['otp_sent'] = true;
        $_SESSION['otp_email'] = $email;
        $_SESSION['otp_user_id'] = $userId;

        session_regenerate_id(true);

        header('Location: verify_otp.php');
        exit();
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("DELETE FROM password_reset_otp WHERE email = ? AND otp_code = ?");
    $stmt->execute([$email, $otpCode]);
    $pdo->commit();

    $_SESSION['message'] = 'Failed to send OTP email. Please check your SMTP configuration in the .env file and try again.';
    $_SESSION['message_type'] = 'error';
    header('Location: forgot_password.php');
    exit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Send OTP database error: " . $e->getMessage());
    $_SESSION['message'] = 'A database error occurred. Please try again later.';
    $_SESSION['message_type'] = 'error';
    header('Location: forgot_password.php');
    exit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Send OTP error: " . $e->getMessage());
    $_SESSION['message'] = 'An unexpected error occurred. Please try again.';
    $_SESSION['message_type'] = 'error';
    header('Location: forgot_password.php');
    exit();
}
