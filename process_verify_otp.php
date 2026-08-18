<?php

session_start();

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}

if (empty($_SESSION['otp_email']) || empty($_SESSION['otp_user_id'])) {
    header('Location: forgot_password.php');
    exit();
}

require_once 'config/db.php';

$error = '';
$email = $_SESSION['otp_email'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $otpCode = preg_replace('/\D/', '', $_POST['otp_code'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $error = 'Invalid request. Please try again.';
    } elseif (strlen($otpCode) !== 6) {
        $error = 'Please enter a valid 6-digit OTP code.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "SELECT * FROM password_reset_otp
                 WHERE email = ? AND otp_code = ? AND is_used = 0
                 ORDER BY id DESC LIMIT 1"
            );
            $stmt->execute([$email, $otpCode]);
            $otpRecord = $stmt->fetch();

            if (!$otpRecord) {
                $stmt = $pdo->prepare(
                    "SELECT id, attempt_count FROM password_reset_otp
                     WHERE email = ? ORDER BY id DESC LIMIT 1"
                );
                $stmt->execute([$email]);
                $latest = $stmt->fetch();

                if ($latest && $latest['attempt_count'] >= OTP_MAX_ATTEMPTS) {
                    $_SESSION['message'] = 'Maximum verification attempts reached. Please request a new OTP.';
                    $_SESSION['message_type'] = 'error';
                    header('Location: forgot_password.php');
                    exit();
                }

                if ($latest) {
                    $stmt = $pdo->prepare(
                        "UPDATE password_reset_otp SET attempt_count = attempt_count + 1 WHERE id = ?"
                    );
                    $stmt->execute([$latest['id']]);

                    $remaining = OTP_MAX_ATTEMPTS - ($latest['attempt_count'] + 1);
                    if ($remaining <= 0) {
                        $_SESSION['message'] = 'Maximum verification attempts reached. Please request a new OTP.';
                        $_SESSION['message_type'] = 'error';
                        header('Location: forgot_password.php');
                        exit();
                    } else {
                        $error = 'Invalid OTP code. ' . $remaining . ' attempt(s) remaining.';
                    }
                } else {
                    $error = 'Invalid OTP code. Please request a new OTP.';
                }

                $_SESSION['verify_error'] = $error;
                header('Location: verify_otp.php');
                exit();
            }

            if (strtotime($otpRecord['expires_at']) < time()) {
                $_SESSION['message'] = 'OTP code has expired. Please request a new one.';
                $_SESSION['message_type'] = 'error';
                header('Location: forgot_password.php');
                exit();
            }

            if ($otpRecord['attempt_count'] >= OTP_MAX_ATTEMPTS) {
                $_SESSION['message'] = 'Maximum verification attempts reached. Please request a new OTP.';
                $_SESSION['message_type'] = 'error';
                header('Location: forgot_password.php');
                exit();
            }

            $stmt = $pdo->prepare("UPDATE password_reset_otp SET is_used = 1 WHERE id = ?");
            $stmt->execute([$otpRecord['id']]);

            $_SESSION['otp_verified'] = true;
            unset($_SESSION['otp_sent'], $_SESSION['verify_error']);

            header('Location: reset_password.php');
            exit();
        } catch (PDOException $e) {
            error_log("Process verify OTP error: " . $e->getMessage());
            $_SESSION['message'] = 'A database error occurred. Please try again later.';
            $_SESSION['message_type'] = 'error';
            header('Location: forgot_password.php');
            exit();
        }
    }

    $_SESSION['verify_error'] = $error;
    header('Location: verify_otp.php');
    exit();
} else {
    header('Location: forgot_password.php');
    exit();
}
