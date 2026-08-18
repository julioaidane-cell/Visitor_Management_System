<?php

session_start();

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}

$page_title = 'Forgot Password - Visitor Management System';
require_once 'includes/header.php';

$error = '';
$success = '';
$email = $_POST['email'] ?? '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $error = 'Invalid request. Please try again.';
    } elseif (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!validateEmail($email)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, full_name, email FROM admins WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'No account found with that email address.';
            } else {
                $cooldownTime = date('Y-m-d H:i:s', time() - OTP_RESEND_COOLDOWN);
                $stmt = $pdo->prepare(
                    "SELECT COUNT(*) FROM password_reset_otp
                     WHERE email = ? AND created_at > ?"
                );
                $stmt->execute([$email, $cooldownTime]);
                $recentCount = $stmt->fetchColumn();

                if ($recentCount > 0) {
                    $error = 'Please wait at least 60 seconds before requesting a new OTP.';
                } else {
                    $_SESSION['reset_email'] = $user['email'];
                    $_SESSION['reset_user_id'] = $user['id'];
                    $_SESSION['reset_user_name'] = $user['full_name'];
                    header('Location: send_otp.php');
                    exit();
                }
            }
        } catch (PDOException $e) {
            $error = 'A database error occurred. Please try again later.';
            error_log("Forgot password error: " . $e->getMessage());
        }
    }
}
?>

<div class="login-page">
    <div class="login-card">
        <div class="login-header">
            <h2>Forgot Password</h2>
            <p>Enter your email to receive an OTP code</p>
        </div>
        <div class="login-body">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="forgotForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="mb-4">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?php echo htmlspecialchars($email); ?>"
                               required placeholder="Enter your registered email">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2" id="submitBtn">
                    <span>Send OTP</span>
                    <i class="fas fa-paper-plane ms-2"></i>
                </button>
            </form>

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
.login-body .input-group-text {
    background: #f8f9fa;
    border-right: none;
    color: #667eea;
}
.login-body .form-control {
    border-left: none;
}
.login-body .form-control:focus {
    box-shadow: none;
    border-color: #dee2e6;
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
</style>

<script>
document.getElementById('forgotForm')?.addEventListener('submit', function(e) {
    const btn = document.getElementById('submitBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending OTP...';
    btn.disabled = true;
});
</script>

<?php require_once 'includes/footer.php'; ?>
