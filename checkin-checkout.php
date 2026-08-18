<?php
$page_title = 'Check In / Check Out';
require_once 'includes/header.php';
require_once 'src/services/checkin-service.php';

$search = sanitizeInput($_GET['search'] ?? $_POST['search'] ?? '');
$visitor = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['message'] = 'Invalid security token. Please try again.';
        $_SESSION['message_type'] = 'error';
        header('Location: checkin-checkout.php');
        exit();
    }

    if (isset($_POST['checkin']) && isset($_POST['visitor_id'])) {
        $result = performCheckIn($pdo, $_POST['visitor_id'], $_SESSION['admin_id'], $_SESSION['admin_name']);
        $searchTerm = $_POST['search_term'] ?? '';
        $redirectParams = $searchTerm ? '&search=' . urlencode($searchTerm) : '';
        if ($result['success']) {
            $_SESSION['message'] = $result['message'];
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = $result['message'];
            $_SESSION['message_type'] = 'error';
        }
        header('Location: checkin-checkout.php?' . ltrim($redirectParams, '&'));
        exit();
    }

    if (isset($_POST['checkout']) && isset($_POST['visitor_id'])) {
        $result = performCheckOut($pdo, $_POST['visitor_id'], $_SESSION['admin_id'], $_SESSION['admin_name']);
        $searchTerm = $_POST['search_term'] ?? '';
        $redirectParams = $searchTerm ? '&search=' . urlencode($searchTerm) : '';
        if ($result['success']) {
            $_SESSION['message'] = $result['message'];
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = $result['message'];
            $_SESSION['message_type'] = 'error';
        }
        header('Location: checkin-checkout.php?' . ltrim($redirectParams, '&'));
        exit();
    }
}

if (!empty($search)) {
    $searchResults = searchVisitorByTerm($pdo, $search);
    if (count($searchResults) === 1) {
        $visitor = $searchResults[0];
    }
}
?>

<?php
$action = sanitizeInput($_GET['action'] ?? 'checkin');
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;
$visitors = [];
$totalVisitors = 0;
$totalPages = 0;
$checkedInVisitors = [];
$recentCheckins = [];
$recentCheckouts = [];

try {
    if ($action === 'checkin') {
        $countSql = "SELECT COUNT(*) as total FROM visitors WHERE status IN ('pending', 'checked_out')";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute();
        $totalVisitors = $stmt->fetch()['total'];
        $totalPages = ceil($totalVisitors / $limit);

        $stmt = $pdo->prepare("
            SELECT * FROM visitors 
            WHERE status IN ('pending', 'checked_out')
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        $visitors = $stmt->fetchAll();
    } else {
        $countSql = "SELECT COUNT(*) as total FROM visitors WHERE status = 'checked_in'";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute();
        $totalVisitors = $stmt->fetch()['total'];
        $totalPages = ceil($totalVisitors / $limit);

        $stmt = $pdo->prepare("
            SELECT * FROM visitors 
            WHERE status = 'checked_in' 
            ORDER BY check_in_time DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        $visitors = $stmt->fetchAll();
    }

    $checkedInVisitors = $pdo->query("SELECT id, full_name, check_in_time, badge_number FROM visitors WHERE status = 'checked_in' ORDER BY check_in_time DESC LIMIT 10")->fetchAll();
    $recentCheckins = $checkedInVisitors;
    $recentCheckouts = $pdo->query("SELECT id, full_name, check_out_time, badge_number FROM visitors WHERE status = 'checked_out' ORDER BY check_out_time DESC LIMIT 10")->fetchAll();
} catch (PDOException $e) {
    error_log("Visitors fetch error: " . $e->getMessage());
}
?>

<!-- Page Header -->
<div class="page-header-actions">
    <div>
        <h2 class="page-heading">
            <i class="fas fa-<?php echo $action === 'checkin' ? 'sign-in-alt' : 'sign-out-alt'; ?>"></i> 
            <?php echo $action === 'checkin' ? 'Check-in Management' : 'Check-out Management'; ?>
        </h2>
        <p class="page-subheading">
            <?php echo $action === 'checkin' ? 'Check in pending visitors' : 'Check out visitors who are currently checked in'; ?>
        </p>
    </div>
    <div>
        <?php if ($action === 'checkin'): ?>
            <a href="?action=checkout" class="btn btn-outline-secondary">
                <i class="fas fa-sign-out-alt"></i> Switch to Check-out
            </a>
        <?php else: ?>
            <a href="?action=checkin" class="btn btn-outline-secondary">
                <i class="fas fa-sign-in-alt"></i> Switch to Check-in
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Search -->
<div class="card">
    <div class="card-body">
        <form method="GET" id="searchForm" class="search-form">
            <div class="search-input-group">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="form-control search-input" id="search" name="search" 
                       value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Quick search by name, phone, email, badge number, or national ID..." 
                       autofocus>
                <button type="submit" class="btn btn-primary search-btn">
                    <i class="fas fa-search"></i> Search
                </button>
                <?php if (!empty($search)): ?>
                    <a href="<?php echo basename($_SERVER['PHP_SELF']); ?>?action=<?php echo $action; ?>" class="btn btn-outline-secondary search-clear">
                        <i class="fas fa-times"></i> Clear
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Visitors Table -->
<div class="card">
    <div class="card-header">
        <h5><i class="fas fa-table"></i> 
            <?php echo $action === 'checkin' ? 'Visitors Ready for Check-in' : 'Currently Checked-in Visitors'; ?>
        </h5>
        <p class="text-muted mb-0">
            <?php echo number_format($totalVisitors); ?> visitor(s) total
        </p>
    </div>
    <div class="card-body">
        <?php
        // Configure the data table
        if ($action === 'checkin') {
            $tableConfig = [
                'columns' => [
                    [
                        'key' => 'photo',
                        'label' => 'Photo',
                        'type' => 'image',
                        'image_path' => 'assets/images/'
                    ],
                    [
                        'key' => 'badge_number',
                        'label' => 'Badge #'
                    ],
                    [
                        'key' => 'full_name',
                        'label' => 'Full Name'
                    ],
                    [
                        'key' => 'phone',
                        'label' => 'Phone'
                    ],
                    [
                        'key' => 'host_name',
                        'label' => 'Host',
                        'type' => 'custom',
                        'render' => function($value, $row) {
                            return htmlspecialchars($value) . '<br><small class="text-muted">' . htmlspecialchars($row['host_department']) . '</small>';
                        }
                    ],
                    [
                        'key' => 'status',
                        'label' => 'Status',
                        'type' => 'badge',
                        'badge_classes' => [
                            'pending' => 'bg-warning text-dark',
                            'checked_in' => 'bg-success text-white',
                            'checked_out' => 'bg-secondary text-white'
                        ]
                    ],
                    [
                        'key' => 'created_at',
                        'label' => 'Registered',
                        'type' => 'datetime',
                        'datetime_format' => 'M j, H:i'
                    ]
                ],
                'data' => $visitors,
                'actions' => [
                    [
                        'url' => 'visitor-details.php',
                        'icon' => 'fas fa-eye',
                        'class' => 'btn-info',
                        'label' => 'View'
                    ],
                    'checkin'
                ],
                'bulk_actions' => false,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'total_records' => $totalVisitors
                ],
                'empty_message' => 'No visitors ready for check-in. <a href="visitor-form.php">Register a new visitor</a>',
                'table_id' => 'checkinTable'
            ];
        } else {
            $tableConfig = [
                'columns' => [
                    [
                        'key' => 'photo',
                        'label' => 'Photo',
                        'type' => 'image',
                        'image_path' => 'assets/images/'
                    ],
                    [
                        'key' => 'badge_number',
                        'label' => 'Badge #'
                    ],
                    [
                        'key' => 'full_name',
                        'label' => 'Full Name'
                    ],
                    [
                        'key' => 'phone',
                        'label' => 'Phone'
                    ],
                    [
                        'key' => 'host_name',
                        'label' => 'Host',
                        'type' => 'custom',
                        'render' => function($value, $row) {
                            return htmlspecialchars($value) . '<br><small class="text-muted">' . htmlspecialchars($row['host_department']) . '</small>';
                        }
                    ],
                    [
                        'key' => 'check_in_time',
                        'label' => 'Check-in Time',
                        'type' => 'datetime',
                        'datetime_format' => 'M j, H:i'
                    ],
                    [
                        'key' => 'created_at',
                        'label' => 'Duration',
                        'type' => 'custom',
                        'render' => function($value, $row) {
                            if ($row['check_in_time']) {
                                $iso = date('c', strtotime($row['check_in_time']));
                                $diff = max(0, time() - strtotime($row['check_in_time']));
                                $hours = floor($diff / 3600);
                                $minutes = floor(($diff % 3600) / 60);
                                return '<span class="live-duration" data-checkin="' . $iso . '">' . $hours . 'h ' . $minutes . 'm</span>';
                            }
                            return '-';
                        }
                    ]
                ],
                'data' => $visitors,
                'actions' => [
                    [
                        'url' => 'visitor-details.php',
                        'icon' => 'fas fa-eye',
                        'class' => 'btn-info',
                        'label' => 'View'
                    ],
                    'checkout'
                ],
                'bulk_actions' => false,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'total_records' => $totalVisitors
                ],
                'empty_message' => 'No visitors currently checked in.',
                'table_id' => 'checkoutTable'
            ];
        }
        
        // Include the reusable data table
        include 'includes/data-table.php';
        ?>
    </div>
</div>

<!-- Search Results -->
<?php if (!empty($search)): ?>
    <div class="card">
        <div class="card-header">
            <h5>Search Results</h5>
        </div>
        <div class="card-body">
            <?php if (isset($visitor)): ?>
                <!-- Single visitor found - show check-in/out interface -->
                <div class="row">
                    <div class="col-md-4 text-center">
                        <?php if ($visitor['photo']): ?>
                            <img src="assets/images/<?php echo htmlspecialchars($visitor['photo']); ?>"
                                 alt="Visitor Photo" class="photo-preview mb-3" style="border-radius: 50%;">
                        <?php else: ?>
                            <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                                 style="width: 150px; height: 150px; background: linear-gradient(135deg, #1E2A78 0%, #283593 100%); color: white; font-size: 2.5rem; font-weight: bold;">
                                <?php echo strtoupper(substr($visitor['full_name'], 0, 2)); ?>
                            </div>
                        <?php endif; ?>
                        
                        <span class="badge <?php 
                            switch ($visitor['status']) {
                                case 'checked_in': echo 'bg-success text-white'; break;
                                case 'checked_out': echo 'bg-danger'; break;
                                case 'pending': echo 'bg-warning text-dark'; break;
                            }
                        ?> fs-6">
                            <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $visitor['status']))); ?>
                        </span>
                    </div>
                    
                    <div class="col-md-8">
                        <h4><?php echo htmlspecialchars($visitor['full_name']); ?></h4>
                        <p class="text-muted">Badge: <code><?php echo htmlspecialchars($visitor['badge_number']); ?></code></p>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Phone:</strong></td>
                                        <td><a href="tel:<?php echo htmlspecialchars($visitor['phone']); ?>"><?php echo htmlspecialchars($visitor['phone']); ?></a></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Email:</strong></td>
                                        <td>
                                            <?php if ($visitor['email']): ?>
                                                <a href="mailto:<?php echo htmlspecialchars($visitor['email']); ?>"><?php echo htmlspecialchars($visitor['email']); ?></a>
                                            <?php else: ?>
                                                <span class="text-muted">Not provided</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Host:</strong></td>
                                        <td><?php echo htmlspecialchars($visitor['host_name']); ?> (<?php echo htmlspecialchars($visitor['host_department']); ?>)</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Purpose:</strong></td>
                                        <td><?php echo htmlspecialchars($visitor['purpose_of_visit']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Check-in:</strong></td>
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
                                        <td><strong>Check-out:</strong></td>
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
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="mt-4">
                            <?php if ($visitor['status'] === 'pending' || $visitor['status'] === 'checked_out'): ?>
                                <form method="POST" style="display: inline;" id="checkinForm">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="visitor_id" value="<?php echo $visitor['id']; ?>">
                                    <input type="hidden" name="search_term" value="<?php echo htmlspecialchars($search); ?>">
                                    <button type="submit" name="checkin" class="btn btn-success btn-lg" 
                                            onclick="return validateAndConfirmCheckIn('<?php echo htmlspecialchars($visitor['full_name']); ?>');">
                                        <i class="fas fa-sign-in-alt"></i> Check In Now
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if ($visitor['status'] === 'checked_in'): ?>
                                <form method="POST" style="display: inline;">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="visitor_id" value="<?php echo $visitor['id']; ?>">
                                    <input type="hidden" name="search_term" value="<?php echo htmlspecialchars($search); ?>">
                                    <button type="submit" name="checkout" class="btn btn-warning btn-lg"
                                            onclick="return confirm('Check out <?php echo htmlspecialchars($visitor['full_name']); ?>?');">
                                        <i class="fas fa-sign-out-alt"></i> Check Out Now
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <a href="visitor-details.php?id=<?php echo $visitor['id']; ?>" class="btn btn-outline-secondary btn-lg ms-2">
                                <i class="fas fa-info-circle"></i> Full Details
                            </a>
                        </div>
                    </div>
                </div>
                
            <?php elseif (isset($searchResults) && count($searchResults) > 1): ?>
                <!-- Multiple visitors found -->
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    Multiple visitors found. Please select one:
                </div>
                
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Host</th>
                                <th>Status</th>
                                <th>Badge</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($searchResults as $result): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($result['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($result['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($result['host_name']); ?></td>
                                    <td>
                                        <span class="badge <?php 
                                            switch ($result['status']) {
                                                case 'checked_in': echo 'bg-success text-white'; break;
                                                case 'checked_out': echo 'bg-danger'; break;
                                                case 'pending': echo 'bg-warning text-dark'; break;
                                            }
                                        ?>">
                                            <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $result['status']))); ?>
                                        </span>
                                    </td>
                                    <td><code><?php echo htmlspecialchars($result['badge_number']); ?></code></td>
                                    <td>
                                        <a href="?search=<?php echo urlencode($result['badge_number']); ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye"></i> Select
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php else: ?>
                <!-- No visitors found -->
                <div class="text-center py-4">
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No visitors found</h5>
                    <p class="text-muted">No visitors matching "<?php echo htmlspecialchars($search); ?>" were found.</p>
                    <a href="visitor-form.php" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Register New Visitor
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Quick Stats -->
<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-users"></i> Currently Checked In</h5>
            </div>
            <div class="card-body">
                <?php if (empty($checkedInVisitors)): ?>
                    <p class="text-muted">No visitors currently checked in.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Check-in Time</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($checkedInVisitors as $visitor): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($visitor['full_name']); ?></td>
                                        <td><?php echo date('H:i', strtotime($visitor['check_in_time'])); ?></td>
                                        <td>
                                            <a href="?search=<?php echo urlencode($visitor['badge_number']); ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-sign-out-alt"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-history"></i> Recent Check-ins</h5>
            </div>
            <div class="card-body">
                <?php if (empty($recentCheckins)): ?>
                    <p class="text-muted">No recent check-ins.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentCheckins as $visitor): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($visitor['full_name']); ?></td>
                                        <td><?php echo date('M j H:i', strtotime($visitor['check_in_time'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-sign-out-alt"></i> Recent Check-outs</h5>
            </div>
            <div class="card-body">
                <?php if (empty($recentCheckouts)): ?>
                    <p class="text-muted">No recent check-outs.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentCheckouts as $visitor): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($visitor['full_name']); ?></td>
                                        <td><?php echo date('M j H:i', strtotime($visitor['check_out_time'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-focus search field
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('search').focus();
});

// Real-time search suggestions
document.getElementById('search')?.addEventListener('input', function() {
    const searchTerm = this.value.trim();
    
    if (searchTerm.length >= 3) {
        // Could implement AJAX search suggestions here
        // For now, just show a loading indicator
        console.log('Searching for:', searchTerm);
    }
});

// Check-in form validation
function validateAndConfirmCheckIn(visitorName) {
    return confirm('Check in ' + visitorName + '?');
}

// Handle Enter key in search
document.getElementById('search')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        document.getElementById('searchForm').submit();
    }
});

// Auto-refresh quick stats every 30 seconds via AJAX
setInterval(function() {
    if (document.hidden) return;
    
    fetch('ajax-checkin-stats.php')
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            
            // Update quick stats cards (simple approach - just update the count badges)
            const statCards = document.querySelectorAll('.stat-value');
            if (statCards.length > 0) {
                // Find the first stat-card in the quick stats section
                const checkedInCount = document.querySelector('.row .col-md-4:first-child .stat-value');
                if (checkedInCount) checkedInCount.textContent = data.checked_in_count.toLocaleString();
            }
        })
        .catch(err => console.error('Stats refresh error:', err));
}, 30000);

// Add keyboard shortcuts
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        document.getElementById('search').focus();
    }
    
    if (e.key === 'Escape') {
        document.getElementById('search').value = '';
        document.getElementById('search').focus();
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
