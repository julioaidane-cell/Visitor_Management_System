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

$page_title = 'Reset Password - Visitor Management System';
require_once 'includes/header.php';

$error = '';

if (!empty($_SESSION['message'])) {
    $error = $_SESSION['message'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<div class="login-page">
    <div class="login-card">
        <div class="login-header">
            <h2>Reset Password</h2>
            <p>Create a new strong password for your account</p>
        </div>
        <div class="login-body">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="resetForm" action="update_password.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="mb-4">
                    <label for="password" class="form-label">New Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password"
                               required placeholder="Min 8 characters"
                               minlength="8">
                        <button type="button" class="btn btn-outline-secondary toggle-pwd" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-requirements mt-2" id="passwordRequirements">
                        <div class="req-item" data-req="length">
                            <i class="fas fa-circle me-1"></i> At least 8 characters
                        </div>
                        <div class="req-item" data-req="uppercase">
                            <i class="fas fa-circle me-1"></i> One uppercase letter
                        </div>
                        <div class="req-item" data-req="lowercase">
                            <i class="fas fa-circle me-1"></i> One lowercase letter
                        </div>
                        <div class="req-item" data-req="number">
                            <i class="fas fa-circle me-1"></i> One number
                        </div>
                        <div class="req-item" data-req="special">
                            <i class="fas fa-circle me-1"></i> One special character
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-check-circle"></i></span>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                               required placeholder="Re-enter new password"
                               minlength="8">
                        <button type="button" class="btn btn-outline-secondary toggle-pwd" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="mt-2">
                        <small id="passwordMatch" class="text-muted">
                            <i class="fas fa-circle"></i> Passwords must match
                        </small>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2" id="submitBtn">
                    <span>Update Password</span>
                    <i class="fas fa-save ms-2"></i>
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
.password-requirements {
    font-size: 0.85rem;
    color: #666;
}
.password-requirements .req-item {
    padding: 2px 0;
    transition: color 0.3s;
}
.password-requirements .req-item.valid {
    color: #28a745;
}
.password-requirements .req-item.valid i::before {
    content: '\f00c';
}
.req-item i::before {
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
}
</style>

<script>
function checkPassword() {
    const pwd = document.getElementById('password').value;
    const requirements = {
        length: pwd.length >= 8,
        uppercase: /[A-Z]/.test(pwd),
        lowercase: /[a-z]/.test(pwd),
        number: /\d/.test(pwd),
        special: /[^a-zA-Z\d]/.test(pwd)
    };
    Object.keys(requirements).forEach(key => {
        const el = document.querySelector(`.req-item[data-req="${key}"]`);
        if (el) {
            el.classList.toggle('valid', requirements[key]);
        }
    });
}

document.getElementById('password')?.addEventListener('input', checkPassword);

document.getElementById('confirm_password')?.addEventListener('input', function() {
    const pwd = document.getElementById('password').value;
    const match = document.getElementById('passwordMatch');
    if (this.value.length > 0) {
        if (this.value === pwd) {
            match.innerHTML = '<i class="fas fa-check-circle text-success"></i> Passwords match';
            match.className = 'text-success';
        } else {
            match.innerHTML = '<i class="fas fa-times-circle text-danger"></i> Passwords do not match';
            match.className = 'text-danger';
        }
    } else {
        match.innerHTML = '<i class="fas fa-circle"></i> Passwords must match';
        match.className = 'text-muted';
    }
});

document.querySelectorAll('.toggle-pwd').forEach(btn => {
    btn.addEventListener('click', function() {
        const input = this.closest('.input-group').querySelector('.form-control');
        const icon = this.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    });
});

document.getElementById('resetForm')?.addEventListener('submit', function(e) {
    const btn = document.getElementById('submitBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
    btn.disabled = true;
});
</script>

<?php require_once 'includes/footer.php'; ?>
