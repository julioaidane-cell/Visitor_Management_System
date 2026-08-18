<?php
session_start();

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}

$page_title = 'Login - Visitor Management System';
require_once 'includes/header.php';

$error = '';
$remember = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email address and password.';
    } elseif (!validateEmail($email)) {
        $error = 'Please enter a valid email address.';
    } elseif (!checkLoginRateLimit($pdo, $email)) {
        $error = 'Too many login attempts. Please try again in ' . (LOGIN_LOCKOUT_SECONDS / 60) . ' minutes.';
        if (isNotificationEnabled('security_alerts')) {
            logSecurityAlert($pdo, null, $email, 'account_locked', 'Account locked due to too many failed login attempts: ' . $email);
        }
    } else {
        try {
            recordLoginAttempt($pdo, $email);

            $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                if (isNotificationEnabled('security_alerts')) {
                    logSecurityAlert($pdo, null, $email, 'failed_login', 'Successful login after previous failures: ' . $email);
                }
                session_regenerate_id(true);

                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_role'] = $admin['role'];

                clearLoginAttempts($pdo, $email);
                logLogin($pdo, $admin['id'], $admin['full_name']);

                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    $expiry = time() + REMEMBER_ME_DURATION_SECONDS;
                    $stmt = $pdo->prepare("UPDATE admins SET remember_token = ? WHERE id = ?");
                    $stmt->execute([$token, $admin['id']]);
                    setcookie('remember_token', $token, $expiry, '/', '', isSecureRequest(), true);
                }

                redirectWithMessage('dashboard.php', 'Login successful! Welcome to Visitor Management System.', 'success');
            } else {
                $error = 'Invalid email address or password. Please check your credentials and try again.';
                if (isNotificationEnabled('security_alerts')) {
                    logSecurityAlert($pdo, null, $email, 'failed_login', 'Failed login attempt for: ' . $email);
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error. Please try again later.';
            error_log("Login error: " . $e->getMessage());
        }
    }
}
?>

<div class="login-container">
    <!-- Left Side - Branding -->
    <div class="login-left">
        <div class="login-branding">
            <div class="brand-logo">
                <i class="fas fa-building"></i>
            </div>
            <h1>Visitor Management System</h1>
            <p>Secure, Efficient, and Professional Visitor Tracking</p>
            
            <div class="features-list">
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Real-time visitor tracking</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Digital badge generation</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Comprehensive reporting</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Secure access control</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Right Side - Login Form -->
    <div class="login-right">
        <div class="login-form-wrapper">
            <div class="login-form-header">
                <h2>Welcome Back</h2>
                <p>Sign in to your account to continue</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger-modern">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="loginForm" class="login-form">
                <div class="form-group-modern">
                    <label for="email" class="form-label-modern">Email Address</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" class="form-control-modern" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                               required placeholder="Enter your email">
                    </div>
                </div>
                
                <div class="form-group-modern">
                    <label for="password" class="form-label-modern">Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" class="form-control-modern" id="password" name="password" 
                               required placeholder="Enter your password">
                        <button type="button" class="toggle-password" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-options">
                    <label class="checkbox-modern">
                        <input type="checkbox" id="remember" name="remember" <?php echo $remember ? 'checked' : ''; ?>>
                        <span class="checkmark"></span>
                        <span class="checkbox-label">Remember me</span>
                    </label>
                    <a href="forgot_password.php" class="forgot-link">Forgot password?</a>
                </div>
                
                <button type="submit" class="btn-login" id="loginBtn">
                    <span>Sign In</span>
                    <i class="fas fa-arrow-right"></i>
                </button>
                

            </form>
        </div>
    </div>
</div>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    overflow: hidden;
}

.login-container {
    display: flex;
    min-height: 100vh;
    width: 100%;
}

/* Left Side - Branding */
.login-left {
    flex: 1;
    background: linear-gradient(135deg, #1E2A78 0%, #283593 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 60px;
    position: relative;
    overflow: hidden;
}

.login-left::before {
    content: '';
    position: absolute;
    width: 500px;
    height: 500px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    top: -200px;
    right: -200px;
}

.login-left::after {
    content: '';
    position: absolute;
    width: 300px;
    height: 300px;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 50%;
    bottom: -100px;
    left: -100px;
}

.login-branding {
    position: relative;
    z-index: 1;
    color: white;
    max-width: 500px;
}

.brand-logo {
    width: 80px;
    height: 80px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    margin-bottom: 30px;
    backdrop-filter: blur(10px);
}

.login-branding h1 {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 15px;
    line-height: 1.2;
}

.login-branding > p {
    font-size: 1.1rem;
    opacity: 0.9;
    margin-bottom: 50px;
}

.features-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.feature-item {
    display: flex;
    align-items: center;
    gap: 15px;
    font-size: 1rem;
}

.feature-item i {
    font-size: 1.2rem;
    opacity: 0.9;
}

/* Right Side - Login Form */
.login-right {
    flex: 1;
    background: var(--bg-card);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 60px;
}

.login-form-wrapper {
    width: 100%;
    max-width: 450px;
}

.login-form-header {
    margin-bottom: 40px;
}

.login-form-header h2 {
    font-size: 2rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 10px;
}

.login-form-header p {
    color: var(--text-secondary);
    font-size: 1rem;
}

/* Alert */
.alert-danger-modern {
    background: var(--danger-light);
    border: 1px solid transparent;
    border-radius: 10px;
    padding: 15px 20px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--danger);
}

.alert-danger-modern i {
    font-size: 1.2rem;
}

/* Form Styling */
.login-form {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.form-group-modern {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-label-modern {
    font-size: 0.95rem;
    font-weight: 600;
    color: var(--text-primary);
}

.input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.input-icon {
    position: absolute;
    left: 18px;
    color: var(--text-muted);
    font-size: 1.1rem;
    z-index: 1;
}

.form-control-modern {
    width: 100%;
    padding: 15px 20px 15px 50px;
    font-size: 1rem;
    border: 2px solid var(--border-color);
    border-radius: 10px;
    transition: all 0.3s;
    background: var(--bg-body);
    color: var(--text-primary);
}

.form-control-modern:focus {
    outline: none;
    border-color: #1E2A78;
    background: var(--bg-card);
    box-shadow: 0 0 0 4px rgba(30, 42, 120, 0.1);
}

.toggle-password {
    position: absolute;
    right: 15px;
    background: none;
    border: none;
    color: var(--text-muted);
    cursor: pointer;
    padding: 5px 10px;
    transition: color 0.3s;
}

.toggle-password:hover {
    color: #1E2A78;
}

/* Form Options */
.form-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.checkbox-modern {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    user-select: none;
}

.checkbox-modern input[type="checkbox"] {
    display: none;
}

.checkmark {
    width: 20px;
    height: 20px;
    border: 2px solid var(--border-color);
    border-radius: 5px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: all 0.3s;
}

.checkbox-modern input[type="checkbox"]:checked + .checkmark {
    background: #1E2A78;
    border-color: #1E2A78;
}

.checkbox-modern input[type="checkbox"]:checked + .checkmark::after {
    content: '\f00c';
    font-family: 'Font Awesome 5 Free';
    font-weight: 900;
    position: absolute;
    color: white;
    font-size: 12px;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
}

.checkbox-label {
    font-size: 0.95rem;
    color: var(--text-secondary);
}

.forgot-link {
    color: #1E2A78;
    text-decoration: none;
    font-size: 0.95rem;
    font-weight: 500;
    transition: color 0.3s;
}

.forgot-link:hover {
    color: #141d54;
    text-decoration: underline;
}

/* Login Button */
.btn-login {
    width: 100%;
    padding: 16px 30px;
    background: #1E2A78;
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.3s;
    box-shadow: 0 4px 15px rgba(30, 42, 120, 0.3);
}

.btn-login:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(30, 42, 120, 0.4);
}

.btn-login:active {
    transform: translateY(0);
}

.btn-login i {
    transition: transform 0.3s;
}

.btn-login:hover i {
    transform: translateX(5px);
}

/* Login Footer */
.login-footer {
    margin-top: 30px;
    text-align: center;
}

.demo-credentials {
    background: var(--neutral-50);
    padding: 15px 20px;
    border-radius: 10px;
    font-size: 0.9rem;
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.demo-credentials i {
    color: #1E2A78;
}

.demo-credentials strong {
    color: var(--text-primary);
}

/* Responsive Design */
@media (max-width: 968px) {
    .login-container {
        flex-direction: column;
    }
    
    .login-left {
        min-height: 40vh;
        padding: 40px 30px;
    }
    
    .login-branding h1 {
        font-size: 2rem;
    }
    
    .features-list {
        display: none;
    }
    
    .login-right {
        padding: 40px 30px;
    }
}

@media (max-width: 480px) {
    .login-right {
        padding: 30px 20px;
    }
    
    .login-form-header h2 {
        font-size: 1.5rem;
    }
}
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

// Form validation
document.getElementById('loginForm')?.addEventListener('submit', function(e) {
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    
    // Remove previous error states
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    
    let isValid = true;
    
    // Validate email
    if (!email) {
        document.getElementById('email').classList.add('is-invalid');
        isValid = false;
    } else if (!email.includes('@')) {
        document.getElementById('email').classList.add('is-invalid');
        isValid = false;
    }
    
    // Validate password
    if (!password) {
        document.getElementById('password').classList.add('is-invalid');
        isValid = false;
    }
    
    if (!isValid) {
        e.preventDefault();
        return false;
    }
    
    // Show loading state
    const loginBtn = document.getElementById('loginBtn');
    const originalText = loginBtn.innerHTML;
    loginBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logging in...';
    loginBtn.disabled = true;
    
    // Simulate loading (remove this in production)
    setTimeout(() => {
        loginBtn.innerHTML = originalText;
        loginBtn.disabled = false;
    }, 2000);
});

// Auto-focus email field on page load
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('email').focus();
});
</script>

<?php require_once 'includes/footer.php'; ?>
