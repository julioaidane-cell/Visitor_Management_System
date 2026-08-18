<?php
require_once 'includes/header.php';
require_once 'src/services/visitor-service.php';

$visitorId = $_GET['id'] ?? null;
$isEdit = !empty($visitorId);
$page_title = $isEdit ? 'Edit Visitor' : 'Add Visitor';

$visitor = null;
$errorMessage = '';

if ($isEdit) {
    $visitor = getVisitorById($pdo, $visitorId);
    if (!$visitor) {
        redirectWithMessage('manage-visitors.php', 'Visitor not found.', 'error');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        redirectWithMessage('visitor-form.php' . ($isEdit ? '?id=' . $visitorId : ''), 'Invalid security token. Please try again.', 'error');
    }

    $formData = [
        'full_name' => sanitizeInput($_POST['full_name'] ?? ''),
        'email' => sanitizeInput($_POST['email'] ?? ''),
        'phone' => sanitizeInput($_POST['phone'] ?? ''),
        'national_id' => sanitizeInput($_POST['national_id'] ?? ''),
        'purpose_of_visit' => sanitizeInput($_POST['purpose_of_visit'] ?? ''),
        'host_name' => sanitizeInput($_POST['host_name'] ?? ''),
        'host_department' => sanitizeInput($_POST['host_department'] ?? ''),
        'host_email' => sanitizeInput($_POST['host_email'] ?? ''),
        'expected_checkin' => sanitizeInput($_POST['expected_checkin'] ?? ''),
    ];

    $errors = validateVisitorInput($formData, $isEdit, $visitorId);

    if (!empty($formData['national_id'])) {
        if (checkDuplicateNationalId($pdo, $formData['national_id'], $isEdit ? $visitorId : null)) {
            $errors[] = 'This National ID / Passport is already registered to another visitor.';
        }
    }

    $photoFilename = null;
    if (isset($_FILES['visitor_photo']) && $_FILES['visitor_photo']['error'] === 0) {
        $uploadResult = uploadFile($_FILES['visitor_photo']);
        if ($uploadResult['success']) {
            $photoFilename = $uploadResult['filename'];
        } else {
            $errors[] = $uploadResult['message'];
        }
    }

    if (empty($errors)) {
        $data = $formData;
        $data['admin_id'] = $_SESSION['admin_id'];
        $data['admin_name'] = $_SESSION['admin_name'];
        $data['photo'] = $photoFilename;
        $data['old_photo'] = $visitor['photo'] ?? null;

        if ($isEdit) {
            $result = updateVisitor($pdo, $visitorId, $data);
            if ($result['success']) {
                redirectWithMessage('visitor-details.php?id=' . $visitorId, 'Visitor updated successfully!', 'success');
            } else {
                $errors[] = $result['message'];
            }
        } else {
            $result = createVisitor($pdo, $data);
            if ($result['success']) {
                redirectWithMessage('visitor-details.php?id=' . $result['id'], 'Visitor registered successfully! Badge Number: ' . $result['badge_number'], 'success');
            } else {
                $errors[] = $result['message'];
            }
        }
    }

    if (!empty($errors)) {
        $errorMessage = implode('<br>', $errors);
    }
}
?>

<!-- Page Header -->
<div class="page-header-actions">
    <div>
        <h2 class="page-heading">
            <i class="fas fa-<?php echo $isEdit ? 'edit' : 'user-plus'; ?>"></i> 
            <?php echo $isEdit ? 'Edit Visitor' : 'Register New Visitor'; ?>
        </h2>
        <p class="page-subheading">
            <?php echo $isEdit ? 'Update visitor information below' : 'Complete the form below to register a new visitor'; ?>
        </p>
    </div>
    <div>
        <a href="<?php echo $isEdit ? 'visitor-details.php?id=' . $visitorId : 'manage-visitors.php'; ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> <?php echo $isEdit ? 'Back to Details' : 'Back to Visitors'; ?>
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-clipboard-list"></i> Visitor Information Form</h3>
        <p class="text-muted mb-0">Fields marked with * are required</p>
    </div>
    <div class="card-body">
        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $errorMessage; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" id="visitorForm">
            <?php echo csrfField(); ?>
            <div class="row">
                <!-- Personal Information -->
                <div class="col-md-6">
                    <h5 class="mb-3"><i class="fas fa-user"></i> Personal Information</h5>
                    
                    <div class="form-group">
                        <label for="full_name" class="form-label">Full Name *</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" 
                               value="<?php echo htmlspecialchars($_POST['full_name'] ?? $visitor['full_name'] ?? ''); ?>" 
                               required placeholder="Julius">
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? $visitor['email'] ?? ''); ?>" 
                               placeholder="julius@example.com">
                        <div class="form-text">Optional - for notifications</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone" class="form-label">Phone Number *</label>
                        <input type="tel" class="form-control" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? $visitor['phone'] ?? ''); ?>" 
                               required maxlength="10" minlength="10" placeholder="0689465280">
                        <div class="form-text">Enter exactly 10 digits starting with 0 (e.g., 0689465280)</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="national_id" class="form-label">National ID / Passport</label>
                        <input type="text" class="form-control" id="national_id" name="national_id" 
                               value="<?php echo htmlspecialchars($_POST['national_id'] ?? $visitor['national_id'] ?? ''); ?>" 
                               placeholder="ID123456789">
                        <div class="form-text">Optional - for verification</div>
                        <div class="form-text text-danger" id="national_id_error" style="display:none"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="visitor_photo" class="form-label">Visitor Photo</label>
                        <div class="photo-upload" id="photoUploadArea" onclick="document.getElementById('visitor_photo').click()">
                            <i class="fas fa-camera fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Click to upload photo</p>
                            <small class="text-muted">JPG, PNG, GIF (Max 2MB)</small>
                        </div>
                        <input type="file" id="visitor_photo" name="visitor_photo" 
                               accept="image/*" style="display: none;">
                        <div id="photoPreview" class="mt-3">
                            <?php if ($isEdit && !empty($visitor['photo'])): ?>
                            <div class="text-center">
                                <img src="assets/images/<?php echo htmlspecialchars($visitor['photo']); ?>" alt="Current Photo" class="photo-preview">
                                <p class="text-muted mt-2">Current photo</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Visit Information -->
                <div class="col-md-6">
                    <h5 class="mb-3"><i class="fas fa-building"></i> Visit Information</h5>
                    
                    <div class="form-group">
                        <label for="purpose_of_visit" class="form-label">Purpose of Visit *</label>
                        <textarea class="form-control" id="purpose_of_visit" name="purpose_of_visit" 
                                  rows="3" required placeholder="Business meeting, delivery, etc."><?php echo htmlspecialchars($_POST['purpose_of_visit'] ?? $visitor['purpose_of_visit'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="host_name" class="form-label">Host Name *</label>
                        <input type="text" class="form-control" id="host_name" name="host_name" 
                               value="<?php echo htmlspecialchars($_POST['host_name'] ?? $visitor['host_name'] ?? ''); ?>" 
                               required placeholder="Jane">
                    </div>
                    
                    <div class="form-group">
                        <label for="host_email" class="form-label">Host Email</label>
                        <input type="email" class="form-control" id="host_email" name="host_email" 
                               value="<?php echo htmlspecialchars($_POST['host_email'] ?? $visitor['host_email'] ?? ''); ?>" 
                               placeholder="jane@example.com">
                        <div class="form-text">Optional - for check-in/out email notifications</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="host_department" class="form-label">Host Department *</label>
                        <select class="form-control" id="host_department" name="host_department" required>
                            <?php 
                            $selected_dept = $_POST['host_department'] ?? $visitor['host_department'] ?? '';
                            $departments = ['Administration', 'Finance', 'Human Resources', 'IT Department', 'Marketing', 'Operations', 'Sales', 'Security', 'Other'];
                            ?>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept; ?>" <?php echo ($selected_dept === $dept) ? 'selected' : ''; ?>>
                                    <?php echo $dept; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="expected_checkin" class="form-label">Expected Check-in Time *</label>
                        <?php 
                        $default_time = date('Y-m-d\TH:i');
                        if ($visitor && $visitor['expected_checkin']) {
                            $default_time = date('Y-m-d\TH:i', strtotime($visitor['expected_checkin']));
                        }
                        ?>
                        <input type="datetime-local" class="form-control" id="expected_checkin" name="expected_checkin" 
                               value="<?php echo htmlspecialchars($_POST['expected_checkin'] ?? $default_time); ?>" 
                               required>
                    </div>
                    
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6 class="card-title"><i class="fas fa-info-circle"></i> Quick Actions</h6>
                            <div class="d-flex gap-2 flex-wrap">
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="fillSampleData()">
                                    <i class="fas fa-magic"></i> Fill Sample Data
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearForm()">
                                    <i class="fas fa-eraser"></i> Clear Form
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setNow()">
                                    <i class="fas fa-clock"></i> Set Now
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="form-footer">
                <div class="form-footer-actions">
                    <button type="button" class="btn btn-warning" onclick="clearForm()">
                        <i class="fas fa-redo"></i> Reset Form
                    </button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-save"></i> <?php echo $isEdit ? 'Update Visitor' : 'Register Visitor'; ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// Photo preview
document.getElementById('visitor_photo')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('photoPreview');
    
    if (file) {
        // Check file size
        if (file.size > 2097152) {
            alert('File size must be less than 2MB');
            this.value = '';
            return;
        }
        
        // Check file type
        if (!file.type.match('image.*')) {
            alert('Please select an image file');
            this.value = '';
            return;
        }
        
        document.getElementById('photoUploadArea').style.display = 'none';
        
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `
                <div class="text-center">
                    <img src="${e.target.result}" alt="Photo Preview" class="photo-preview">
                    <p class="text-muted mt-2">
                        <i class="fas fa-check-circle text-success"></i> ${file.name}
                        <button type="button" class="btn btn-sm btn-link text-danger ms-2" onclick="removePhoto()">
                            <i class="fas fa-times"></i> Remove
                        </button>
                    </p>
                </div>
            `;
        };
        reader.readAsDataURL(file);
    }
});

function removePhoto() {
    document.getElementById('visitor_photo').value = '';
    document.getElementById('photoPreview').innerHTML = '';
    document.getElementById('photoUploadArea').style.display = '';
}

// AJAX check for duplicate national ID (inline warning only — server validates on submit)
document.getElementById('national_id')?.addEventListener('blur', function() {
    const nationalId = this.value.trim();
    const errorDiv = document.getElementById('national_id_error');

    if (!nationalId) {
        errorDiv.style.display = 'none';
        this.classList.remove('is-invalid');
        return;
    }

    const visitorId = '<?php echo $isEdit ? (int)$visitorId : ''; ?>';
    const url = 'ajax-check-national-id.php?national_id=' + encodeURIComponent(nationalId) + (visitorId ? '&visitor_id=' + visitorId : '');

    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.exists) {
                this.classList.add('is-invalid');
                errorDiv.textContent = data.message || 'This National ID / Passport is already registered.';
                errorDiv.style.display = '';
            } else {
                this.classList.remove('is-invalid');
                errorDiv.style.display = 'none';
            }
        })
        .catch(() => {});
});

document.getElementById('national_id')?.addEventListener('input', function() {
    const errorDiv = document.getElementById('national_id_error');
    errorDiv.style.display = 'none';
    this.classList.remove('is-invalid');
});

// Form validation
document.getElementById('visitorForm')?.addEventListener('submit', function(e) {
    const requiredFields = this.querySelectorAll('[required]');
    let isValid = true;
    
    // Remove previous error states
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    
    requiredFields.forEach(function(field) {
        if (!field.value.trim()) {
            field.classList.add('is-invalid');
            isValid = false;
        }
    });
    
    // Validate full name (letters, spaces, basic punctuation)
    const fullName = document.getElementById('full_name');
    if (fullName.value && !/^[a-zA-Z\s\.\'-]+$/.test(fullName.value)) {
        fullName.classList.add('is-invalid');
        isValid = false;
    }
    
    // Validate phone (must be exactly 10 digits)
    const phone = document.getElementById('phone');
    if (phone.value && !/^0[0-9]{9}$/.test(phone.value)) {
        phone.classList.add('is-invalid');
        isValid = false;
        alert('Phone number must be exactly 10 digits starting with 0 (e.g., 0689465280).');
    }
    
    // Validate email format if provided
    const email = document.getElementById('email');
    if (email.value && !email.value.includes('@')) {
        email.classList.add('is-invalid');
        isValid = false;
    }
    
    // Validate purpose of visit
    const purpose = document.getElementById('purpose_of_visit');
    if (purpose.value && !/^[a-zA-Z0-9\s\.\,\-\'\/\(\)]+$/.test(purpose.value)) {
        purpose.classList.add('is-invalid');
        isValid = false;
    }
    
    // Validate host name (letters, spaces, basic punctuation)
    const hostName = document.getElementById('host_name');
    if (hostName.value && !/^[a-zA-Z\s\.\'-]+$/.test(hostName.value)) {
        hostName.classList.add('is-invalid');
        isValid = false;
    }
    
    // Validate host email format if provided
    const hostEmail = document.getElementById('host_email');
    if (hostEmail.value && !hostEmail.value.includes('@')) {
        hostEmail.classList.add('is-invalid');
        isValid = false;
    }
    
    if (!isValid) {
        e.preventDefault();
        alert('Please fill in all required fields correctly.');
        return false;
    }
    
    // Show loading state
    const submitBtn = document.getElementById('submitBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Registering...';
    submitBtn.disabled = true;
    
    // Re-enable button after 3 seconds (in case of error)
    setTimeout(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }, 3000);
});

// Fill sample data
function fillSampleData() {
    document.getElementById('full_name').value = 'John Doe';
    document.getElementById('email').value = 'john.doe@example.com';
    document.getElementById('phone').value = '0689465280';
    document.getElementById('national_id').value = 'ID123456789';
    document.getElementById('purpose_of_visit').value = 'Business meeting with the sales team to discuss partnership opportunities.';
    document.getElementById('host_name').value = 'Jane Smith';
    document.getElementById('host_department').value = 'Sales';
    document.getElementById('expected_checkin').value = new Date().toISOString().slice(0, 16);
}

// Clear form
function clearForm() {
    if (confirm('Are you sure you want to clear all form data?')) {
        document.getElementById('visitorForm').querySelectorAll('input, textarea, select').forEach(function(el) {
            if (el.type === 'hidden' || el.type === 'submit' || el.type === 'button' || el.type === 'file') return;
            if (el.tagName === 'SELECT') {
                el.selectedIndex = 0;
            } else if (el.type === 'datetime-local') {
                el.value = '';
            } else {
                el.value = '';
            }
        });
        document.getElementById('photoPreview').innerHTML = '';
        document.getElementById('photoUploadArea').style.display = '';
        document.getElementById('visitor_photo').value = '';
        document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        const errorDiv = document.getElementById('national_id_error');
        if (errorDiv) { errorDiv.style.display = 'none'; }
    }
}

// Set current time for check-in
function setNow() {
    const now = new Date();
    const localDateTime = now.toISOString().slice(0, 16);
    document.getElementById('expected_checkin').value = localDateTime;
}

// Allow only digits for phone number, limit to 10
document.getElementById('phone')?.addEventListener('input', function(e) {
    this.value = this.value.replace(/\D/g, '').slice(0, 10);
});

// Set minimum datetime to current time
document.addEventListener('DOMContentLoaded', function() {
    const checkinInput = document.getElementById('expected_checkin');
    if (checkinInput) {
        const now = new Date();
        const localDateTime = now.toISOString().slice(0, 16);
        checkinInput.min = localDateTime;
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
