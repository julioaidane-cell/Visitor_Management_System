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

$page_title = 'Verify OTP - Visitor Management System';
require_once 'includes/header.php';

$error = '';

if (!empty($_SESSION['verify_error'])) {
    $error = $_SESSION['verify_error'];
    unset($_SESSION['verify_error']);
}

$email = $_SESSION['otp_email'];
$maskedEmail = substr($email, 0, 3) . '***' . substr($email, strpos($email, '@'));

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
                    $error = 'Maximum verification attempts reached. Please request a new OTP.';
                } else {
                    if ($latest) {
                        $stmt = $pdo->prepare(
                            "UPDATE password_reset_otp SET attempt_count = attempt_count + 1 WHERE id = ?"
                        );
                        $stmt->execute([$latest['id']]);

                        $remaining = OTP_MAX_ATTEMPTS - ($latest['attempt_count'] + 1);
                        if ($remaining <= 0) {
                            $error = 'Maximum verification attempts reached. Please request a new OTP.';
                        } else {
                            $error = 'Invalid OTP code. ' . $remaining . ' attempt(s) remaining.';
                        }
                    } else {
                        $error = 'Invalid OTP code. Please request a new OTP.';
                    }
                }
            } elseif (strtotime($otpRecord['expires_at']) < time()) {
                $error = 'OTP code has expired. Please request a new one.';
            } elseif ($otpRecord['attempt_count'] >= OTP_MAX_ATTEMPTS) {
                $error = 'Maximum verification attempts reached. Please request a new OTP.';
            } else {
                $stmt = $pdo->prepare("UPDATE password_reset_otp SET is_used = 1 WHERE id = ?");
                $stmt->execute([$otpRecord['id']]);

                $_SESSION['otp_verified'] = true;
                unset($_SESSION['otp_sent']);

                header('Location: reset_password.php');
                exit();
            }
        } catch (PDOException $e) {
            $error = 'A database error occurred. Please try again later.';
            error_log("Verify OTP error: " . $e->getMessage());
        }
    }
}
?>

<div class="login-page">
    <div class="login-card">
        <div class="login-header">
            <h2>Verify OTP</h2>
            <p>Enter the 6-digit code sent to</p>
            <p class="mb-0"><strong><?php echo htmlspecialchars($maskedEmail); ?></strong></p>
        </div>
        <div class="login-body">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="otpForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="mb-4">
                    <label for="otp_code" class="form-label">OTP Code</label>
                    <input type="text" class="form-control form-control-lg text-center letter-spacing-3"
                           id="otp_code" name="otp_code"
                           maxlength="6" pattern="\d{6}"
                           inputmode="numeric" autocomplete="one-time-code"
                           required placeholder="000000"
                           style="font-size: 1.5rem; font-weight: 700; letter-spacing: 12px;">
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2" id="submitBtn">
                    <span>Verify OTP</span>
                    <i class="fas fa-check-circle ms-2"></i>
                </button>
            </form>

            <div class="text-center mt-4">
                <p class="text-muted mb-2">Didn't receive the code?</p>
                <a href="forgot_password.php" class="btn btn-outline-secondary">
                    <i class="fas fa-redo"></i> Request New OTP
                </a>
            </div>

            <div class="text-center mt-3">
                <a href="login.php" class="text-decoration-none">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>
    </div>
</div>

<style>
.login-page {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}
.login-card {
    max-width: 450px;
    width: 100%;
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.2);
    overflow: hidden;
}
.login-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    padding: 40px 30px;
    text-align: center;
}
.login-header h2 {
    margin-bottom: 10px;
    font-size: 1.8rem;
}
.login-header p {
    opacity: 0.9;
    margin: 0;
    font-size: 1rem;
}
.login-body {
    padding: 40px 30px;
}
.login-body .form-label {
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
}
.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    border-radius: 10px;
    font-weight: 600;
    transition: all 0.3s;
}
.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
}
.btn-outline-secondary {
    border-radius: 8px;
}
.letter-spacing-3 {
    letter-spacing: 12px;
}
</style>

<script>
document.getElementById('otpForm')?.addEventListener('submit', function(e) {
    const btn = document.getElementById('submitBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
    btn.disabled = true;
});
</script>

<?php require_once 'includes/footer.php'; ?>
