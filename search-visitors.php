<?php
$page_title = 'Search Visitors';
require_once 'includes/header.php';

$search = sanitizeInput($_GET['search'] ?? '');
$status = sanitizeInput($_GET['status'] ?? 'all');
$fromDate = sanitizeInput($_GET['from_date'] ?? '');
$toDate = sanitizeInput($_GET['to_date'] ?? '');
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(v.full_name LIKE ? OR v.email LIKE ? OR v.phone LIKE ? OR v.national_id LIKE ? OR v.host_name LIKE ? OR v.badge_number LIKE ?)";
    $searchParam = "%$search%";
    $params = array_fill(0, 6, $searchParam);
}

if ($status !== 'all') {
    $whereConditions[] = "v.status = ?";
    $params[] = $status;
}

if (!empty($fromDate)) {
    $whereConditions[] = "DATE(v.created_at) >= ?";
    $params[] = $fromDate;
}

if (!empty($toDate)) {
    $whereConditions[] = "DATE(v.created_at) <= ?";
    $params[] = $toDate;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

$visitors = [];
$totalVisitors = 0;
$totalPages = 0;

try {
    $countSql = "SELECT COUNT(*) as total FROM visitors v $whereClause";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalVisitors = $stmt->fetch()['total'];
    $totalPages = ceil($totalVisitors / $limit);

    $sql = "SELECT v.* FROM visitors v $whereClause ORDER BY v.created_at DESC LIMIT ? OFFSET ?";
    $searchParams = array_merge($params, [$limit, $offset]);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($searchParams);
    $visitors = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Search visitors error: " . $e->getMessage());
}
?>

<!-- Search Form -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-search"></i> Search Visitors</h3>
        <p class="text-muted mb-0">Search by name, email, phone, national ID, host name, or badge number</p>
    </div>
    <div class="card-body">
        <form method="GET" id="searchForm">
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="search" class="form-label">Search Term</label>
                        <input type="text" class="form-control search-input" id="search" name="search" 
                               value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Enter search term...">
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="form-group">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-control" id="status" name="status">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="checked_in" <?php echo $status === 'checked_in' ? 'selected' : ''; ?>>Checked In</option>
                            <option value="checked_out" <?php echo $status === 'checked_out' ? 'selected' : ''; ?>>Checked Out</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="form-group">
                        <label for="from_date" class="form-label">From Date</label>
                        <input type="date" class="form-control" id="from_date" name="from_date" 
                               value="<?php echo htmlspecialchars($fromDate); ?>">
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="form-group">
                        <label for="to_date" class="form-label">To Date</label>
                        <input type="date" class="form-control" id="to_date" name="to_date" 
                               value="<?php echo htmlspecialchars($toDate); ?>">
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="form-group">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <a href="search-visitors.php" class="btn btn-outline-secondary">
                                <i class="fas fa-redo"></i> Reset
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Search Results -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h3>Search Results</h3>
            <p class="text-muted mb-0">
                <?php if ($totalVisitors > 0): ?>
                    Found <?php echo number_format($totalVisitors); ?> visitor(s)
                <?php else: ?>
                    No visitors found
                <?php endif; ?>
            </p>
        </div>
        <?php if ($totalVisitors > 0): ?>
            <div>
                <button onclick="exportToCSV()" class="btn btn-outline-secondary">
                    <i class="fas fa-download"></i> Export CSV
                </button>
            </div>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (empty($visitors)): ?>
            <div class="text-center py-5">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No visitors found</h5>
                <p class="text-muted">Try adjusting your search criteria or <a href="visitor-form.php">add a new visitor</a></p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="table" id="searchResultsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Host</th>
                            <th>Purpose</th>
                            <th>Status</th>
                            <th>Check-in Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($visitors as $visitor): ?>
                            <tr>
                                <td><code>#<?php echo str_pad($visitor['id'], 6, '0', STR_PAD_LEFT); ?></code></td>
                                <td>
                                    <?php if ($visitor['photo']): ?>
                                        <img src="assets/images/<?php echo htmlspecialchars($visitor['photo']); ?>" 
                                             alt="Photo" class="rounded" style="width: 40px; height: 40px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="rounded d-flex align-items-center justify-content-center" 
                                             style="width: 40px; height: 40px; background: #f0f0f0; color: #666; font-size: 0.8rem; font-weight: bold;">
                                            <?php echo strtoupper(substr($visitor['full_name'], 0, 2)); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($visitor['full_name']); ?></strong>
                                        <?php if ($visitor['email']): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($visitor['email']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <a href="tel:<?php echo htmlspecialchars($visitor['phone']); ?>">
                                        <?php echo htmlspecialchars($visitor['phone']); ?>
                                    </a>
                                </td>
                                <td>
                                    <div>
                                        <?php echo htmlspecialchars($visitor['host_name']); ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($visitor['host_department']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <small><?php echo truncateText($visitor['purpose_of_visit'], 50); ?></small>
                                </td>
                                <td>
                                    <?php echo renderStatusBadge($visitor['status']); ?>
                                </td>
                                <td>
                                    <?php echo renderCheckInTime($visitor['check_in_time']); ?>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="visitor-details.php?id=<?php echo $visitor['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <?php if (canEdit()): ?>
                                        <a href="visitor-form.php?id=<?php echo $visitor['id']; ?>" class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <?php endif; ?>
                                        <?php if (($visitor['status'] === 'pending' || $visitor['status'] === 'checked_out') && canCheckin()): ?>
                                            <a href="checkin-checkout.php?search=<?php echo urlencode($visitor['full_name']); ?>" class="btn btn-sm btn-success">
                                                <i class="fas fa-sign-in-alt"></i> Check In
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($visitor['status'] === 'checked_in' && canCheckout()): ?>
                                            <a href="checkin-checkout.php?search=<?php echo urlencode($visitor['full_name']); ?>" class="btn btn-sm btn-danger">
                                                <i class="fas fa-sign-out-alt"></i> Check Out
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Search results pagination">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                    <i class="fas fa-chevron-left"></i> Previous
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                    Next <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Stats -->
<?php if (!empty($visitors)): ?>
<div class="card">
    <div class="card-header">
        <h5><i class="fas fa-chart-bar"></i> Search Statistics</h5>
    </div>
    <div class="card-body">
        <div class="row g-4">
            <div class="col-sm-6 col-lg-3">
                <div class="card text-bg-primary border-0 h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <i class="fas fa-users fs-1"></i>
                        <div>
                            <div class="stat-value fs-2 fw-bold"><?php echo number_format($totalVisitors); ?></div>
                            <div class="text-white-50">Total Results</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-sm-6 col-lg-3">
                <div class="card text-bg-success border-0 h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <i class="fas fa-user-check fs-1"></i>
                        <div>
                            <div class="stat-value fs-2 fw-bold"><?php echo number_format(count(array_filter($visitors, fn($v) => $v['status'] === 'checked_in'))); ?></div>
                            <div class="text-white-50">Checked In</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-sm-6 col-lg-3">
                <div class="card text-bg-warning border-0 h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <i class="fas fa-clock fs-1"></i>
                        <div>
                            <div class="stat-value fs-2 fw-bold"><?php echo number_format(count(array_filter($visitors, fn($v) => $v['status'] === 'pending'))); ?></div>
                            <div class="text-white-50">Pending</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-sm-6 col-lg-3">
                <div class="card text-bg-danger border-0 h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <i class="fas fa-sign-out-alt fs-1"></i>
                        <div>
                            <div class="stat-value fs-2 fw-bold"><?php echo number_format(count(array_filter($visitors, fn($v) => $v['status'] === 'checked_out'))); ?></div>
                            <div class="text-white-50">Checked Out</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>



<script>
// Real-time search filtering
document.getElementById('search')?.addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#searchResultsTable tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

// Export to CSV function
function exportToCSV() {
    const table = document.getElementById('searchResultsTable');
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    // Get headers
    const headers = Array.from(rows[0].querySelectorAll('th')).map(th => th.textContent.trim());
    csv.push(headers.join(','));
    
    // Get data rows
    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        if (row.style.display === 'none') continue;
        
        const cells = Array.from(row.querySelectorAll('td')).map(td => {
            let text = td.textContent.trim();
            // Escape commas and quotes
            text = text.replace(/"/g, '""');
            if (text.includes(',')) {
                text = `"${text}"`;
            }
            return text;
        });
        csv.push(cells.join(','));
    }
    
    // Create and download CSV file
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'visitors_search_' + new Date().toISOString().slice(0, 10) + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}

// Auto-submit form on Enter key in search field
document.getElementById('search')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        document.getElementById('searchForm').submit();
    }
});

// Set date constraints
document.addEventListener('DOMContentLoaded', function() {
    const fromDate = document.getElementById('from_date');
    const toDate = document.getElementById('to_date');
    
    if (fromDate && toDate) {
        // Set max date to today
        const today = new Date().toISOString().split('T')[0];
        fromDate.max = today;
        toDate.max = today;
        
        // Ensure to_date is not before from_date
        fromDate.addEventListener('change', function() {
            toDate.min = this.value;
        });
        
        // Ensure from_date is not after to_date
        toDate.addEventListener('change', function() {
            fromDate.max = this.value;
        });
    }
});

// Highlight search term in results (safe: regex-escaped + textContent source)
function highlightSearchTerm() {
    const searchTerm = document.getElementById('search').value;
    if (!searchTerm) return;
    
    const escaped = searchTerm.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const regex = new RegExp(`(${escaped})`, 'gi');
    const cells = document.querySelectorAll('#searchResultsTable td');
    
    cells.forEach(cell => {
        const originalText = cell.textContent;
        if (originalText.toLowerCase().includes(searchTerm.toLowerCase())) {
            cell.innerHTML = originalText.replace(regex, '<mark>$1</mark>');
        }
    });
}

// Apply highlighting after page load
document.addEventListener('DOMContentLoaded', highlightSearchTerm);
</script>

<?php require_once 'includes/footer.php'; ?>
