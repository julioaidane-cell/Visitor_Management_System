<?php
$page_title = 'Visitor Details';
require_once 'includes/header.php';
require_once 'src/services/visitor-service.php';
require_once 'src/services/checkin-service.php';

$visitorId = $_GET['id'] ?? null;

if (!$visitorId || !is_numeric($visitorId)) {
    redirectWithMessage('manage-visitors.php', 'Invalid visitor ID.', 'error');
}

$visitor = getVisitorById($pdo, $visitorId);

if (!$visitor) {
    redirectWithMessage('manage-visitors.php', 'Visitor not found.', 'error');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['checkin'])) {
        $result = performCheckIn($pdo, $visitorId, $_SESSION['admin_id'], $_SESSION['admin_name']);
        if ($result['success']) {
            redirectWithMessage('visitor-details.php?id=' . $visitorId, 'Visitor checked in successfully!', 'success');
        }
        $error = $result['message'];
    }

    if (isset($_POST['checkout'])) {
        $result = performCheckOut($pdo, $visitorId, $_SESSION['admin_id'], $_SESSION['admin_name']);
        if ($result['success']) {
            redirectWithMessage('visitor-details.php?id=' . $visitorId, 'Visitor checked out successfully!', 'success');
        }
        $error = $result['message'];
    }

    if (isset($_POST['delete'])) {
        if (!canDelete()) {
            $error = 'You do not have permission to delete visitors.';
        } else {
            $deleteResult = deleteVisitor($pdo, $visitorId);
            if ($deleteResult['success']) {
                logVisitorDelete($pdo, $_SESSION['admin_id'], $_SESSION['admin_name'], $visitorId, $deleteResult['visitor_name']);
                redirectWithMessage('manage-visitors.php', 'Visitor deleted successfully!', 'success');
            }
            $error = $deleteResult['message'] ?? 'Error deleting visitor.';
        }
    }
}

// Re-fetch visitor after any updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($error)) {
    $visitor = getVisitorById($pdo, $visitorId);
}

$statusBadgeClass = getStatusBadgeClass($visitor['status']);
?>

<!-- Visitor Details Header -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-user"></i> Visitor Details</h3>
            <p class="text-muted mb-0">Badge Number: <strong><?php echo htmlspecialchars($visitor['badge_number']); ?></strong></p>
        </div>
        <div>
            <span class="badge <?php echo $statusBadgeClass; ?> fs-6">
                <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $visitor['status']))); ?>
            </span>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4 text-center">
                <?php if (!empty($visitor['photo']) && file_exists('assets/images/' . $visitor['photo'])): ?>
                    <div class="text-center mb-3">
                        <img src="assets/images/<?php echo htmlspecialchars($visitor['photo']); ?>"
                             alt="Visitor Photo" class="photo-preview" style="border-radius: 50%;">
                    </div>
                <?php else: ?>
                <div class="visitor-avatar mx-auto mb-3">
                    <?php echo strtoupper(substr($visitor['full_name'], 0, 2)); ?>
                </div>
                <?php endif; ?>
                <h4 class="mb-1"><?php echo htmlspecialchars($visitor['full_name']); ?></h4>
                <p class="text-muted mb-0">
                    <i class="fas fa-id-badge"></i> <?php echo htmlspecialchars($visitor['badge_number']); ?>
                </p>
            </div>
            
            <div class="col-md-8">
                
                <div class="row">
                    <div class="col-md-6">
                        <h5><i class="fas fa-user"></i> Personal Information</h5>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Full Name:</strong></td>
                                <td><?php echo htmlspecialchars($visitor['full_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Email:</strong></td>
                                <td>
                                    <?php if ($visitor['email']): ?>
                                        <a href="mailto:<?php echo htmlspecialchars($visitor['email']); ?>">
                                            <?php echo htmlspecialchars($visitor['email']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">Not provided</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Phone:</strong></td>
                                <td>
                                    <a href="tel:<?php echo htmlspecialchars($visitor['phone']); ?>">
                                        <?php echo htmlspecialchars($visitor['phone']); ?>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>National ID:</strong></td>
                                <td>
                                    <?php if ($visitor['national_id']): ?>
                                        <?php echo htmlspecialchars($visitor['national_id']); ?>
                                    <?php else: ?>
                                        <span class="text-muted">Not provided</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="col-md-6">
                        <h5><i class="fas fa-building"></i> Visit Information</h5>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Purpose of Visit:</strong></td>
                                <td><?php echo htmlspecialchars($visitor['purpose_of_visit']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Host Name:</strong></td>
                                <td><?php echo htmlspecialchars($visitor['host_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Host Department:</strong></td>
                                <td><?php echo htmlspecialchars($visitor['host_department']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Host Email:</strong></td>
                                <td>
                                    <?php if ($visitor['host_email']): ?>
                                        <a href="mailto:<?php echo htmlspecialchars($visitor['host_email']); ?>">
                                            <?php echo htmlspecialchars($visitor['host_email']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">Not provided</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Badge Number:</strong></td>
                                <td><code><?php echo htmlspecialchars($visitor['badge_number']); ?></code></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <div class="row mt-4">
                    <div class="col-md-6">
                        <h5><i class="fas fa-clock"></i> Time Information</h5>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Registration Time:</strong></td>
                                <td><?php echo date('M j, Y H:i:s', strtotime($visitor['created_at'])); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Check-in Time:</strong></td>
                                <td>
                                    <?php 
                                    if ($visitor['check_in_time']) {
                                        echo date('M j, Y H:i:s', strtotime($visitor['check_in_time']));
                                    } else {
                                        echo '<span class="text-muted">Not checked in</span>';
                                    }
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Check-out Time:</strong></td>
                                <td>
                                    <?php 
                                    if ($visitor['check_out_time']) {
                                        echo date('M j, Y H:i:s', strtotime($visitor['check_out_time']));
                                    } else {
                                        echo '<span class="text-muted">Not checked out</span>';
                                    }
                                    ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="col-md-6">
                        <h5><i class="fas fa-info-circle"></i> Additional Information</h5>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Visitor ID:</strong></td>
                                <td><code>#<?php echo str_pad($visitor['id'], 6, '0', STR_PAD_LEFT); ?></code></td>
                            </tr>
                            <tr>
                                <td><strong>Current Status:</strong></td>
                                <td>
                                    <span class="badge <?php echo $statusBadgeClass; ?>">
                                        <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $visitor['status']))); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Visit Duration:</strong></td>
                                <td>
                                    <?php
                                    if ($visitor['check_in_time'] && $visitor['check_out_time']) {
                                        echo formatDuration($visitor['check_in_time'], $visitor['check_out_time']);
                                    } elseif ($visitor['check_in_time']) {
                                        $iso = date('c', strtotime($visitor['check_in_time']));
                                        echo '<span class="live-duration" data-checkin="' . $iso . '"></span> (ongoing)';
                                    } else {
                                        echo '<span class="text-muted">Not started</span>';
                                    }
                                    ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Action Buttons -->
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <a href="manage-visitors.php" class="btn btn-outline-secondary btn-lg">
                    <i class="fas fa-arrow-left"></i> Back to Visitors
                </a>
            </div>
            <div class="col-md-6 text-end">
                <div class="btn-group" role="group">
                    <?php if (($visitor['status'] === 'pending' || $visitor['status'] === 'checked_out') && canCheckin()): ?>
                        <button type="button" onclick="showCheckinModal()" class="btn btn-success">
                            <i class="fas fa-sign-in-alt"></i> Check In
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($visitor['status'] === 'checked_in' && canCheckout()): ?>
                        <button type="button" onclick="showCheckoutModal()" class="btn btn-warning">
                            <i class="fas fa-sign-out-alt"></i> Check Out
                        </button>
                    <?php endif; ?>
                    
                    <button onclick="window.print()" class="btn btn-outline-secondary">
                        <i class="fas fa-print"></i> Print
                    </button>
                    <?php if (canEdit()): ?>
                    <a href="visitor-form.php?id=<?php echo $visitor['id']; ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <?php endif; ?>
                    <?php if (canDelete()): ?>
                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this visitor? This action cannot be undone.');">
                        <button type="submit" name="delete" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5><i class="fas fa-history"></i> Recent Activity</h5>
    </div>
    <div class="card-body">
        <div class="timeline">
            <div class="timeline-item">
                <div class="timeline-marker bg-primary"></div>
                <div class="timeline-content">
                    <h6>Visitor Registered</h6>
                    <p class="text-muted mb-0">
                        <?php echo date('M j, Y H:i:s', strtotime($visitor['created_at'])); ?>
                    </p>
                </div>
            </div>
            
            <?php if ($visitor['check_in_time']): ?>
                <div class="timeline-item">
                    <div class="timeline-marker bg-success"></div>
                    <div class="timeline-content">
                        <h6>Checked In</h6>
                        <p class="text-muted mb-0">
                            <?php echo date('M j, Y H:i:s', strtotime($visitor['check_in_time'])); ?>
                        </p>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($visitor['check_out_time']): ?>
                <div class="timeline-item">
                    <div class="timeline-marker bg-danger"></div>
                    <div class="timeline-content">
                        <h6>Checked Out</h6>
                        <p class="text-muted mb-0">
                            <?php echo date('M j, Y H:i:s', strtotime($visitor['check_out_time'])); ?>
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
@media print {
    .btn, .d-grid { display: none !important; }
    .card { box-shadow: none; border: 1px solid #ddd; break-inside: avoid; }
}
</style>

<!-- Check-in Modal -->
<div id="checkinModal" class="custom-modal">
    <div class="modal-content-custom">
        <div class="modal-header-custom">
            <div class="modal-icon success">
                <i class="fas fa-sign-in-alt"></i>
            </div>
            <div class="modal-title-custom">
                <h3>Check In Visitor</h3>
                <p>Confirm visitor entry to premises</p>
            </div>
        </div>
        <div class="modal-body-custom">
            <div class="visitor-info">
                <div class="visitor-info-item">
                    <span class="visitor-info-label">Visitor Name:</span>
                    <span class="visitor-info-value"><?php echo htmlspecialchars($visitor['full_name']); ?></span>
                </div>
                <div class="visitor-info-item">
                    <span class="visitor-info-label">Badge Number:</span>
                    <span class="visitor-info-value"><?php echo htmlspecialchars($visitor['badge_number']); ?></span>
                </div>
                <div class="visitor-info-item">
                    <span class="visitor-info-label">Host:</span>
                    <span class="visitor-info-value"><?php echo htmlspecialchars($visitor['host_name']); ?></span>
                </div>
                <div class="visitor-info-item">
                    <span class="visitor-info-label">Purpose:</span>
                    <span class="visitor-info-value"><?php echo htmlspecialchars($visitor['purpose_of_visit']); ?></span>
                </div>
            </div>
            <p style="margin-bottom: 10px; font-weight: 600; color: #333;">This action will:</p>
            <ul class="action-list">
                <li>Change visitor status to <strong>CHECKED IN</strong></li>
                <li>Record current time as check-in time</li>
                <li>Allow visitor to enter the premises</li>
            </ul>
        </div>
        <div class="modal-footer-custom">
            <button type="button" class="modal-btn modal-btn-cancel" onclick="closeCheckinModal()">
                <i class="fas fa-times"></i> Cancel
            </button>
            <form method="POST" style="display: inline;">
                <button type="submit" name="checkin" class="modal-btn modal-btn-confirm">
                    <i class="fas fa-check"></i> Confirm Check In
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Check-out Modal -->
<div id="checkoutModal" class="custom-modal">
    <div class="modal-content-custom">
        <div class="modal-header-custom">
            <div class="modal-icon warning">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            <div class="modal-title-custom">
                <h3>Check Out Visitor</h3>
                <p>Confirm visitor departure from premises</p>
            </div>
        </div>
        <div class="modal-body-custom">
            <div class="visitor-info">
                <div class="visitor-info-item">
                    <span class="visitor-info-label">Visitor Name:</span>
                    <span class="visitor-info-value"><?php echo htmlspecialchars($visitor['full_name']); ?></span>
                </div>
                <div class="visitor-info-item">
                    <span class="visitor-info-label">Badge Number:</span>
                    <span class="visitor-info-value"><?php echo htmlspecialchars($visitor['badge_number']); ?></span>
                </div>
                <?php if ($visitor['check_in_time']): ?>
                <div class="visitor-info-item">
                    <span class="visitor-info-label">Checked In At:</span>
                    <span class="visitor-info-value"><?php echo date('M j, Y H:i', strtotime($visitor['check_in_time'])); ?></span>
                </div>
                <div class="visitor-info-item">
                    <span class="visitor-info-label">Duration:</span>
                    <span class="visitor-info-value">
                        <?php
                        $iso = date('c', strtotime($visitor['check_in_time']));
                        ?>
                        <span class="live-duration" data-checkin="<?php echo $iso; ?>"></span>
                    </span>
                </div>
                <?php endif; ?>
            </div>
            <p style="margin-bottom: 10px; font-weight: 600; color: #333;">This action will:</p>
            <ul class="action-list">
                <li>Change visitor status to <strong>CHECKED OUT</strong></li>
                <li>Record current time as check-out time</li>
                <li>Mark visitor as having left the premises</li>
            </ul>
        </div>
        <div class="modal-footer-custom">
            <button type="button" class="modal-btn modal-btn-cancel" onclick="closeCheckoutModal()">
                <i class="fas fa-times"></i> Cancel
            </button>
            <form method="POST" style="display: inline;">
                <button type="submit" name="checkout" class="modal-btn modal-btn-checkout">
                    <i class="fas fa-check"></i> Confirm Check Out
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function showCheckinModal() {
    document.getElementById('checkinModal').style.display = 'block';
}

function closeCheckinModal() {
    document.getElementById('checkinModal').style.display = 'none';
}

function showCheckoutModal() {
    document.getElementById('checkoutModal').style.display = 'block';
}

function closeCheckoutModal() {
    document.getElementById('checkoutModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const checkinModal = document.getElementById('checkinModal');
    const checkoutModal = document.getElementById('checkoutModal');
    if (event.target == checkinModal) {
        closeCheckinModal();
    }
    if (event.target == checkoutModal) {
        closeCheckoutModal();
    }
}

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeCheckinModal();
        closeCheckoutModal();
    }
});

// Live duration tick
function tickDurations() {
    document.querySelectorAll('.live-duration').forEach(function(el) {
        var checkin = el.getAttribute('data-checkin');
        if (!checkin) return;
        var diff = Math.max(0, Math.floor((Date.now() - new Date(checkin).getTime()) / 1000));
        var hours = Math.floor(diff / 3600);
        var minutes = Math.floor((diff % 3600) / 60);
        el.textContent = hours + 'h ' + minutes + 'm';
    });
}
document.addEventListener('DOMContentLoaded', tickDurations);
setInterval(tickDurations, 60000);
</script>

<?php require_once 'includes/footer.php'; ?>
