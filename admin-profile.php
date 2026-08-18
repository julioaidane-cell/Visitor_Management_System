<?php
$page_title = 'Admin Profile';
require_once 'includes/header.php';

try {
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();

    if (!$admin) {
        redirectWithMessage('dashboard.php', 'Admin not found.', 'error');
    }
} catch (PDOException $e) {
    error_log("Profile error: " . $e->getMessage());
    redirectWithMessage('dashboard.php', 'Database error.', 'error');
}

$profileError = '';
$pictureError = '';
$passwordError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        redirectWithMessage('admin-profile.php', 'Invalid security token. Please try again.', 'error');
    }

    if (isset($_POST['update_profile'])) {
        $fullName = sanitizeInput($_POST['full_name'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');

        if (empty($fullName)) {
            $profileError = 'Full name is required.';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE admins SET full_name = ?, phone = ? WHERE id = ?");
                $stmt->execute([$fullName, $phone, $_SESSION['admin_id']]);
                $_SESSION['admin_name'] = $fullName;
                logProfileUpdate($pdo, $_SESSION['admin_id'], $fullName);
                redirectWithMessage('admin-profile.php', 'Profile updated successfully!', 'success');
            } catch (PDOException $e) {
                $profileError = 'Error updating profile. Please try again.';
                error_log("Profile update error: " . $e->getMessage());
            }
        }
    }

    if (isset($_POST['upload_picture'])) {
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
            $uploadResult = uploadFile($_FILES['profile_picture']);
            if ($uploadResult['success']) {
                try {
                    if ($admin['profile_picture'] && file_exists(UPLOAD_DIRECTORY . $admin['profile_picture'])) {
                        unlink(UPLOAD_DIRECTORY . $admin['profile_picture']);
                    }
                    $stmt = $pdo->prepare("UPDATE admins SET profile_picture = ? WHERE id = ?");
                    $stmt->execute([$uploadResult['filename'], $_SESSION['admin_id']]);
                    redirectWithMessage('admin-profile.php', 'Profile picture updated successfully!', 'success');
                } catch (PDOException $e) {
                    $pictureError = 'Error updating profile picture.';
                    error_log("Profile picture update error: " . $e->getMessage());
                }
            } else {
                $pictureError = $uploadResult['message'];
            }
        } else {
            $pictureError = 'Please select a file to upload.';
        }
    }

    if (isset($_POST['change_password'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $passwordError = 'All password fields are required.';
        } elseif ($newPassword !== $confirmPassword) {
            $passwordError = 'New passwords do not match.';
        } elseif (strlen($newPassword) < 6) {
            $passwordError = 'New password must be at least 6 characters long.';
        } else {
            try {
                if (password_verify($currentPassword, $admin['password'])) {
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
                    $stmt->execute([$hashedPassword, $_SESSION['admin_id']]);
                    logPasswordChange($pdo, $_SESSION['admin_id'], $admin['full_name']);
                    redirectWithMessage('admin-profile.php', 'Password changed successfully!', 'success');
                } else {
                    $passwordError = 'Current password is incorrect.';
                }
            } catch (PDOException $e) {
                $passwordError = 'Error changing password. Please try again.';
                error_log("Password change error: " . $e->getMessage());
            }
        }
    }
}
?>

<!-- Profile Information -->
<div class="card">
    <div class="card-header">
        <h3>Profile Information</h3>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4 text-center">
                <div class="mb-3">
                    <?php if ($admin['profile_picture']): ?>
                        <img src="assets/images/<?php echo htmlspecialchars($admin['profile_picture']); ?>" 
                             alt="Profile Picture" class="img-fluid rounded-circle" style="max-width: 200px; max-height: 200px; object-fit: cover;">
                    <?php else: ?>
                        <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                             style="width: 200px; height: 200px; background: linear-gradient(135deg, #1E2A78 0%, #283593 100%); color: white; font-size: 3rem; font-weight: bold;">
                            <?php echo strtoupper(substr($admin['full_name'], 0, 2)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <?php echo csrfField(); ?>
                    <div class="form-group">
                        <input type="file" name="profile_picture" id="profile_picture" class="form-control" accept="image/*" style="display: none;">
                        <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('profile_picture').click()">
                            <i class="fas fa-camera"></i> Change Picture
                        </button>
                        <button type="submit" name="upload_picture" class="btn btn-primary ms-2" style="display: none;" id="uploadBtn">
                            <i class="fas fa-upload"></i> Upload
                        </button>
                    </div>
                </form>
                <?php if (!empty($pictureError)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($pictureError); ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="col-md-8">
                <form method="POST">
                    <?php echo csrfField(); ?>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($admin['full_name']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($admin['email']); ?>" readonly>
                                <div class="form-text">Email cannot be changed</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($admin['phone'] ?? ''); ?>" 
                               placeholder="+1234567890">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Account Created</label>
                        <input type="text" class="form-control" value="<?php echo date('M j, Y H:i', strtotime($admin['created_at'])); ?>" readonly>
                    </div>
                    
                    <?php if (!empty($profileError)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo htmlspecialchars($profileError); ?>
                        </div>
                    <?php endif; ?>
                    
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Change Password -->
<div class="card">
    <div class="card-header">
        <h3>Change Password</h3>
    </div>
    <div class="card-body">
        <form method="POST">
            <?php echo csrfField(); ?>
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
                        <div class="form-text">Minimum 6 characters</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                    </div>
                </div>
            </div>
            
            <?php if (!empty($passwordError)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($passwordError); ?>
                </div>
            <?php endif; ?>
            
            <button type="submit" name="change_password" class="btn btn-warning" data-confirm="Are you sure you want to change your password?">
                <i class="fas fa-key"></i> Change Password
            </button>
        </form>
    </div>
</div>

<!-- Account Statistics -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title mb-0">Account Statistics</h3>
    </div>
    <div class="card-body">
        <div class="row g-4">
            <div class="col-sm-6 col-lg-3">
                <div class="card text-bg-primary border-0 h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <i class="fas fa-calendar fs-1"></i>
                        <div>
                            <div class="stat-value fs-2 fw-bold"><?php echo date('Y', strtotime($admin['created_at'])); ?></div>
                            <div class="text-white-50">Member Since</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card text-bg-success border-0 h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <i class="fas fa-clock fs-1"></i>
                        <div>
                            <div class="stat-value fs-2 fw-bold"><?php echo floor((time() - strtotime($admin['created_at'])) / (60 * 60 * 24)); ?> days</div>
                            <div class="text-white-50">Days Active</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card text-bg-warning border-0 h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <i class="fas fa-shield-alt fs-1"></i>
                        <div>
                            <div class="stat-value fs-2 fw-bold"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $admin['role']))); ?></div>
                            <div class="text-white-50">Role</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card text-bg-info border-0 h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <i class="fas fa-check-circle fs-1"></i>
                        <div>
                            <div class="stat-value fs-2 fw-bold">Active</div>
                            <div class="text-white-50">Account Status</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Show upload button when file is selected
document.getElementById('profile_picture')?.addEventListener('change', function() {
    const uploadBtn = document.getElementById('uploadBtn');
    if (this.files.length > 0) {
        uploadBtn.style.display = 'inline-block';
    } else {
        uploadBtn.style.display = 'none';
    }
});

// Password strength indicator
document.getElementById('new_password')?.addEventListener('input', function() {
    const password = this.value;
    const strength = checkPasswordStrength(password);
    updatePasswordStrength(strength);
});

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
    const strengthText = document.getElementById('password_strength');
    if (!strengthText) return;
    
    const strengthLevels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong', 'Very Strong'];
    const strengthColors = ['#f44336', '#ff9800', '#ff9800', '#4caf50', '#4caf50', '#2196f3'];
    
    strengthText.textContent = strengthLevels[strength] || 'Very Weak';
    strengthText.style.color = strengthColors[strength] || '#f44336';
}

// Confirm password validation
document.getElementById('confirm_password')?.addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    
    if (confirmPassword && newPassword !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
    } else {
        this.setCustomValidity('');
    }
});

// Add password strength indicator
const newPasswordInput = document.getElementById('new_password');
if (newPasswordInput) {
    const strengthDiv = document.createElement('div');
    strengthDiv.id = 'password_strength';
    strengthDiv.className = 'form-text mt-1';
    strengthDiv.textContent = 'Password strength: Very Weak';
    strengthDiv.style.color = '#f44336';
    newPasswordInput.parentNode.appendChild(strengthDiv);
}
</script>

<?php require_once 'includes/footer.php'; ?>
