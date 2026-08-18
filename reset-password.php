<?php
$page_title = 'Reset Password - Visitor Management System';
require_once 'includes/header.php';

$token = sanitizeInput($_GET['token'] ?? '');
$tokenValid = false;
$resetAdmin = null;
$error = '';
$success = '';

// --- Token-based flow ---
if (!empty($token)) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE reset_token = ? AND reset_token_expiry > NOW()");
        $stmt->execute([$token]);
        $resetAdmin = $stmt->fetch();

        if ($resetAdmin) {
            $tokenValid = true;
        } else {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE reset_token = ?");
            $stmt->execute([$token]);
            $expiredAdmin = $stmt->fetch();
            $error = $expiredAdmin
                ? 'Reset link has expired. Please request a new password reset.'
                : 'Invalid reset link. Please request a new password reset.';
        }
    } catch (PDOException $e) {
        $error = 'Database error. Please try again later.';
        error_log("Token validation error: " . $e->getMessage());
    }
}

// --- Code-based flow: clear stale state ---
if (empty($token) && empty($_POST['action'])) {
    if (!isset($_POST['step'])) {
        // don't clear on redirect back after successful verification
    }
}

// Rate limiting for code verification
if (!isset($_SESSION['verify_attempts'])) {
    $_SESSION['verify_attempts'] = 0;
    $_SESSION['verify_lockout'] = 0;
}

// --- Handle POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- Token-based password reset ---
    if ($action === 'reset_token' && $tokenValid && $resetAdmin) {
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $errors = [];

        if (empty($password)) {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        } elseif (!preg_match(PASSWORD_PATTERN, $password)) {
            $errors[] = 'Password must contain at least one uppercase letter, one lowercase letter, and one number.';
        }

        if (empty($confirmPassword)) {
            $errors[] = 'Please confirm your password.';
        } elseif ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            try {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE admins SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
                $stmt->execute([$hashedPassword, $resetAdmin['id']]);

                logPasswordChange($pdo, $resetAdmin['id'], $resetAdmin['full_name']);

                $success = 'Password has been reset successfully! You can now login with your new password.';
                header('refresh:3;url=login.php');
            } catch (PDOException $e) {
                $errors[] = 'Database error. Please try again later.';
                error_log("Password reset error: " . $e->getMessage());
            }
        }

        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        }
    }

    // --- Code verification step ---
    if ($action === 'verify_code') {
        if ($_SESSION['verify_lockout'] > time()) {
            $remaining = ceil(($_SESSION['verify_lockout'] - time()) / 60);
            $error = "Too many failed attempts. Try again in $remaining minute(s).";
        } else {
            $email = sanitizeInput($_POST['email'] ?? '');
            $code = sanitizeInput($_POST['code'] ?? '');

            if (empty($email)) {
                $error = 'Email address is required.';
            } elseif (!validateEmail($email)) {
                $error = 'Please enter a valid email address.';
            } elseif (empty($code) || !preg_match('/^\d{6}$/', $code)) {
                $error = 'Please enter a valid 6-digit verification code.';
            } else {
                try {
                    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? AND verification_code = ? AND verification_code_expiry > NOW()");
                    $stmt->execute([$email, $code]);
                    $verifiedAdmin = $stmt->fetch();

                    if ($verifiedAdmin) {
                        $_SESSION['reset_admin_id'] = $verifiedAdmin['id'];
                        $_SESSION['reset_admin_name'] = $verifiedAdmin['full_name'];
                        $_SESSION['verify_attempts'] = 0;
                        $token = 'verified'; // signal to show password form
                    } else {
                        $_SESSION['verify_attempts']++;
                        if ($_SESSION['verify_attempts'] >= 5) {
                            $_SESSION['verify_lockout'] = time() + 900;
                            $error = 'Too many failed attempts. Please try again in 15 minutes.';
                        } else {
                            $remaining = 5 - $_SESSION['verify_attempts'];
                            $error = "Invalid email or code. $remaining attempt(s) remaining.";
                        }
                    }
                } catch (PDOException $e) {
                    $error = 'Database error. Please try again later.';
                    error_log("Code verification error: " . $e->getMessage());
                }
            }
        }
    }

    // --- Code-based password reset ---
    if ($action === 'reset_password' && isset($_SESSION['reset_admin_id'])) {
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $errors = [];

        if (empty($password)) {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        } elseif (!preg_match(PASSWORD_PATTERN, $password)) {
            $errors[] = 'Password must contain at least one uppercase letter, one lowercase letter, and one number.';
        }

        if (empty($confirmPassword)) {
            $errors[] = 'Please confirm your password.';
        } elseif ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            try {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE admins SET password = ?, verification_code = NULL, verification_code_expiry = NULL, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
                $stmt->execute([$hashedPassword, $_SESSION['reset_admin_id']]);

                logPasswordChange($pdo, $_SESSION['reset_admin_id'], $_SESSION['reset_admin_name']);

                unset($_SESSION['reset_admin_id']);
                unset($_SESSION['reset_admin_name']);

                $success = 'Password has been reset successfully! You can now login with your new password.';
                header('refresh:3;url=login.php');
            } catch (PDOException $e) {
                $errors[] = 'Database error. Please try again later.';
                error_log("Password reset error: " . $e->getMessage());
            }
        }

        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        }
    }
}

$showCodeForm = empty($token) && !isset($_SESSION['reset_admin_id']);
$showPasswordForm = $tokenValid || isset($_SESSION['reset_admin_id']) || $token === 'verified';
?>

<div class="login-card">
    <div class="login-header">
        <?php if ($showPasswordForm && empty($token) && !$tokenValid): ?>
            <h2><i class="fas fa-lock"></i> Reset Password</h2>
            <p>Enter your new password below</p>
        <?php elseif ($showCodeForm): ?>
            <h2><i class="fas fa-shield-alt"></i> Verify Identity</h2>
            <p>Enter the 6-digit verification code</p>
        <?php else: ?>
            <h2><i class="fas fa-lock"></i> Reset Password</h2>
            <p>Enter your new password below</p>
        <?php endif; ?>
    </div>

    <div class="login-body">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
            <?php if (!empty($token) && !$tokenValid): ?>
                <div class="text-center mt-3">
                    <a href="reset-password.php" class="btn btn-outline-secondary">
                        <i class="fas fa-redo"></i> Use Verification Code
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
            <div class="text-center mt-3">
                <p class="text-muted">Redirecting to login page...</p>
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Go to Login
                </a>
            </div>

        <?php elseif ($showCodeForm): ?>
            <!-- Step 1: Code entry form -->
            <form method="POST" id="codeForm">
                <input type="hidden" name="action" value="verify_code">
                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                               required placeholder="Enter your registered email">
                    </div>
                </div>
                <div class="form-group">
                    <label for="code" class="form-label">Verification Code</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-key"></i></span>
                        <input type="text" class="form-control" id="code" name="code"
                               maxlength="6" inputmode="numeric" pattern="\d{6}"
                               required placeholder="Enter 6-digit code"
                               autocomplete="off">
                    </div>
                    <div class="form-text">Enter the 6-digit code provided by your administrator.</div>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-lg w-100" id="verifyBtn">
                        <i class="fas fa-check-circle"></i> Verify Code
                    </button>
                </div>
                <div class="text-center mt-3">
                    <a href="login.php" class="text-decoration-none">
                        <i class="fas fa-arrow-left"></i> Back to Login
                    </a>
                </div>
            </form>

        <?php elseif ($showPasswordForm): ?>
            <!-- Step 2: New password form -->
            <form method="POST" id="resetPasswordForm">
                <input type="hidden" name="action" value="<?php echo $tokenValid ? 'reset_token' : 'reset_password'; ?>">
                <div class="form-group">
                    <label for="password" class="form-label">New Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password"
                               required minlength="6" placeholder="Enter new password">
                        <button type="button" class="btn btn-outline-secondary" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="form-text">
                        Must be at least 6 characters with uppercase, lowercase, and numbers
                    </div>
                    <div id="passwordStrength" class="mt-2">
                        <small class="text-muted">Password strength: </small>
                        <span id="strengthText">Weak</span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                               required minlength="6" placeholder="Confirm new password">
                        <button type="button" class="btn btn-outline-secondary" id="toggleConfirmPassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div id="passwordMatch" class="mt-2">
                        <small class="text-muted"></small>
                    </div>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-lg w-100" id="resetBtn">
                        <i class="fas fa-key"></i> Reset Password
                    </button>
                </div>

                <div class="text-center mt-3">
                    <a href="login.php" class="text-decoration-none">
                        <i class="fas fa-arrow-left"></i> Back to Login
                    </a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Password Requirements -->
<div class="card mt-4">
    <div class="card-body">
        <h5><i class="fas fa-shield-alt"></i> Password Requirements</h5>
        <ul class="mb-0">
            <li>At least 6 characters long</li>
            <li>Contains at least one uppercase letter (A-Z)</li>
            <li>Contains at least one lowercase letter (a-z)</li>
            <li>Contains at least one number (0-9)</li>
            <li>Consider using special characters for added security</li>
        </ul>
    </div>
</div>

<style>
.input-group {
    position: relative;
    display: flex;
    align-items: stretch;
    width: 100%;
}

.input-group-text {
    display: flex;
    align-items: center;
    padding: 12px 15px;
    font-size: 0.95rem;
    font-weight: 400;
    line-height: 1.6;
    color: #666;
    text-align: center;
    background-color: #f8f9fa;
    border: 1px solid #ddd;
    border-radius: 5px 0 0 5px;
}

.input-group .form-control {
    border-left: none;
    border-radius: 0 5px 5px 0;
}

.input-group .btn {
    border-left: none;
    border-radius: 0 5px 5px 0;
    background-color: #f8f9fa;
    border-color: #ddd;
    color: #666;
}

.input-group .btn:hover {
    background-color: #e9ecef;
    border-color: #ccc;
}

.card {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    margin-top: 20px;
}

.card-body {
    padding: 20px;
}

.card h5 {
    color: #1E2A78;
    margin-bottom: 15px;
}

.card ul {
    color: #666;
    font-size: 0.9rem;
}

.text-decoration-none:hover {
    text-decoration: underline;
}

.strength-weak { color: #f44336; }
.strength-fair { color: #ff9800; }
.strength-good { color: #4caf50; }
.strength-strong { color: #2196f3; }
</style>

<script>
// Toggle password visibility
document.getElementById('togglePassword')?.addEventListener('click', function() {
    const passwordInput = document.getElementById('password');
    const icon = this.querySelector('i');

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
});

document.getElementById('toggleConfirmPassword')?.addEventListener('click', function() {
    const confirmPasswordInput = document.getElementById('confirm_password');
    const icon = this.querySelector('i');

    if (confirmPasswordInput.type === 'password') {
        confirmPasswordInput.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        confirmPasswordInput.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
});

// Password strength checker
function checkPasswordStrength(password) {
    let strength = 0;

    if (password.length >= 6) strength++;
    if (password.length >= 10) strength++;
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^a-zA-Z0-9]/.test(password)) strength++;

    return strength;
}

function updatePasswordStrength(strength) {
    const strengthText = document.getElementById('strengthText');
    const strengthLevels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong', 'Very Strong'];
    const strengthClasses = ['strength-weak', 'strength-weak', 'strength-fair', 'strength-good', 'strength-strong', 'strength-strong'];

    if (strengthText) {
        strengthText.textContent = strengthLevels[strength] || 'Very Weak';
        strengthText.className = strengthClasses[strength] || 'strength-weak';
    }
}

// Password match checker
function checkPasswordMatch() {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const matchText = document.getElementById('passwordMatch').querySelector('small');

    if (confirmPassword.length === 0) {
        matchText.textContent = '';
        return;
    }

    if (password === confirmPassword) {
        matchText.textContent = 'Passwords match';
        matchText.style.color = '#4caf50';
    } else {
        matchText.textContent = 'Passwords do not match';
        matchText.style.color = '#f44336';
    }
}

// Real-time validation
document.getElementById('password')?.addEventListener('input', function() {
    const strength = checkPasswordStrength(this.value);
    updatePasswordStrength(strength);
    checkPasswordMatch();
});

document.getElementById('confirm_password')?.addEventListener('input', function() {
    checkPasswordMatch();
});

// Form validation for password reset
document.getElementById('resetPasswordForm')?.addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;

    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));

    let isValid = true;

    if (!password) {
        document.getElementById('password').classList.add('is-invalid');
        isValid = false;
    } else if (password.length < 6) {
        document.getElementById('password').classList.add('is-invalid');
        isValid = false;
    } else if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/.test(password)) {
        document.getElementById('password').classList.add('is-invalid');
        isValid = false;
    }

    if (!confirmPassword) {
        document.getElementById('confirm_password').classList.add('is-invalid');
        isValid = false;
    } else if (password !== confirmPassword) {
        document.getElementById('confirm_password').classList.add('is-invalid');
        isValid = false;
    }

    if (!isValid) {
        e.preventDefault();
        alert('Please ensure all password requirements are met and passwords match.');
        return false;
    }

    const resetBtn = document.getElementById('resetBtn');
    const originalText = resetBtn.innerHTML;
    resetBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Resetting...';
    resetBtn.disabled = true;

    setTimeout(() => {
        resetBtn.innerHTML = originalText;
        resetBtn.disabled = false;
    }, 2000);
});

// Code form: auto-submit on 6 digits
document.getElementById('code')?.addEventListener('input', function() {
    this.value = this.value.replace(/\D/g, '').slice(0, 6);
});

// Auto-focus
document.addEventListener('DOMContentLoaded', function() {
    const emailField = document.getElementById('email');
    const passwordField = document.getElementById('password');
    const codeField = document.getElementById('code');

    if (emailField) emailField.focus();
    else if (codeField) codeField.focus();
    else if (passwordField) passwordField.focus();
});

if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}
</script>

<?php require_once 'includes/footer.php'; ?>
