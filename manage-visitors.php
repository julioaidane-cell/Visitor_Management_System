<?php
$page_title = 'Manage Visitors';
require_once 'includes/header.php';
require_once 'includes/audit.php';
require_once 'src/services/visitor-service.php';
?>
<style>
#visitorsTable:not(.bulk-mode) .row-checkbox,
#visitorsTable:not(.bulk-mode) #selectAll {
    display: none;
}
#visitorsTable:not(.bulk-mode) td:has(.row-checkbox),
#visitorsTable:not(.bulk-mode) th:has(#selectAll) {
    display: none;
}
.filter-select-auto {
    width: auto;
    min-width: 150px;
}
</style>
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        redirectWithMessage('manage-visitors.php', 'Invalid security token. Please try again.', 'error');
    }

    $bulkIds = $_POST['selected_visitors'] ?? $_POST['selected_items'] ?? [];

    if (isset($_POST['bulk_delete']) && !empty($bulkIds)) {
        $selectedIds = is_array($bulkIds) ? $bulkIds : [$bulkIds];
        $result = bulkDeleteVisitors($pdo, $selectedIds);
        if ($result['success']) {
            logBulkDelete($pdo, $_SESSION['admin_id'], $_SESSION['admin_name'], $result['count']);
            redirectWithMessage('manage-visitors.php', $result['count'] . ' visitor(s) deleted successfully!', 'success');
        }
        redirectWithMessage('manage-visitors.php', 'Error deleting visitors.', 'error');
    }

    if (isset($_POST['delete_visitor']) && isset($_POST['visitor_id'])) {
        $visitorId = $_POST['visitor_id'];
        $deleteResult = deleteVisitor($pdo, $visitorId);
        if ($deleteResult['success']) {
            logVisitorDelete($pdo, $_SESSION['admin_id'], $_SESSION['admin_name'], $visitorId, $deleteResult['visitor_name']);
            redirectWithMessage('manage-visitors.php', 'Visitor deleted successfully!', 'success');
        }
        redirectWithMessage('manage-visitors.php', 'Error deleting visitor.', 'error');
    }
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;
$sort = sanitizeInput($_GET['sort'] ?? 'created_at');
$order = sanitizeInput($_GET['order'] ?? 'desc');
$statusFilter = sanitizeInput($_GET['status'] ?? 'all');

$allowedSorts = ['full_name', 'email', 'phone', 'host_name', 'status', 'check_in_time', 'created_at'];
if (!in_array($sort, $allowedSorts)) {
    $sort = 'created_at';
}
$order = ($order === 'asc') ? 'asc' : 'desc';

$whereConditions = [];
$params = [];

if ($statusFilter !== 'all') {
    $whereConditions[] = "status = ?";
    $params[] = $statusFilter;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

try {
    $countSql = "SELECT COUNT(*) as total FROM visitors $whereClause";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalVisitors = $stmt->fetch()['total'];
    $totalPages = ceil($totalVisitors / $limit);

    $sql = "SELECT * FROM visitors $whereClause ORDER BY $sort $order LIMIT ? OFFSET ?";
    $visitorParams = array_merge($params, [$limit, $offset]);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($visitorParams);
    $visitors = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Manage visitors error: " . $e->getMessage());
    $visitors = [];
    $totalVisitors = 0;
    $totalPages = 0;
}
?>

<!-- Header with Register Button -->
<div class="page-header-actions">
    <div>
        <h2 class="page-heading"><i class="fas fa-users"></i> Visitor Management</h2>
        <p class="page-subheading">View and manage all registered visitors</p>
    </div>
    <div>
        <?php if (canAdd()): ?>
        <a href="visitor-form.php" class="btn btn-primary btn-lg">
            <i class="fas fa-user-plus"></i> Register New Visitor
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Search -->
<div class="card">
    <div class="card-body">
        <form method="GET" action="search-visitors.php" class="search-form">
            <div class="search-input-group">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="form-control search-input" name="search" 
                       placeholder="Quick search by name, phone, email, badge number, or national ID..." 
                       autofocus>
                <button type="submit" class="btn btn-primary search-btn">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Filter and Actions -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-filter"></i> Filter & Actions</h3>
    </div>
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div class="d-flex gap-2 align-items-center flex-wrap">
                <label for="status_filter" class="form-label mb-0">Status:</label>
                <select class="form-control filter-select-auto" id="status_filter" onchange="window.location.href='?status=' + this.value">
                    <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Visitors</option>
                    <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="checked_in" <?php echo $statusFilter === 'checked_in' ? 'selected' : ''; ?>>Checked In</option>
                    <option value="checked_out" <?php echo $statusFilter === 'checked_out' ? 'selected' : ''; ?>>Checked Out</option>
                </select>
            </div>
            
            <div class="d-flex gap-2 flex-wrap">
                <button onclick="exportToCSV()" class="btn btn-outline-secondary">
                    <i class="fas fa-download"></i> Export CSV
                </button>
                
                <?php if (canDelete()): ?>
                <button onclick="toggleBulkActions()" class="btn btn-outline-secondary" id="bulkActionsBtn">
                    <i class="fas fa-check-square"></i> Bulk Actions
                </button>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Bulk Actions Panel -->
        <div id="bulkActionsPanel" style="display: none;" class="mt-3">
            <div class="card bg-light">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <button type="button" onclick="selectAll()" class="btn btn-sm btn-outline-secondary">Select All</button>
                            <button type="button" onclick="deselectAll()" class="btn btn-sm btn-outline-secondary">Deselect All</button>
                            <span class="ms-3 text-muted">
                                <span id="selectedCount">0</span> visitors selected
                            </span>
                        </div>
                        <button type="button" onclick="confirmBulkDelete()" class="btn btn-danger btn-sm" id="bulkDeleteBtn" disabled>
                            <i class="fas fa-trash"></i> Delete Selected
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Visitors Table -->
<div class="card">
    <div class="card-header">
        <h5><i class="fas fa-table"></i> All Visitors</h5>
        <p class="text-muted mb-0">
            <?php echo number_format($totalVisitors); ?> visitor(s) total
        </p>
    </div>
    <div class="card-body">
        <form method="POST" id="bulkActionsForm">
            <?php echo csrfField(); ?>
            <?php
            // Configure the data table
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
                        'label' => 'Badge #',
                        'sortable' => true
                    ],
                    [
                        'key' => 'full_name',
                        'label' => 'Full Name',
                        'sortable' => true
                    ],
                    [
                        'key' => 'phone',
                        'label' => 'Phone',
                        'type' => 'custom',
                        'render' => function($value, $row) {
                            return '<a href="tel:' . htmlspecialchars($value) . '">' . htmlspecialchars($value) . '</a>';
                        }
                    ],
                    [
                        'key' => 'host_name',
                        'label' => 'Host',
                        'type' => 'custom',
                        'render' => function($value, $row) {
                            return htmlspecialchars($value) . '<br><small class="text-muted">' . htmlspecialchars($row['host_department']) . '</small>';
                        },
                        'sortable' => true
                    ],
                    [
                        'key' => 'status',
                        'label' => 'Status',
                        'type' => 'badge',
                        'td_class' => 'bg-white',
                        'badge_classes' => [
                            'pending' => 'bg-warning text-dark',
                            'checked_in' => 'bg-success text-white',
                            'checked_out' => 'bg-secondary text-white'
                        ],
                        'sortable' => true
                    ],
                    [
                        'key' => 'check_in_time',
                        'label' => 'Check-in',
                        'type' => 'datetime',
                        'datetime_format' => 'M j, H:i',
                        'sortable' => true
                    ],
                    [
                        'key' => 'check_out_time',
                        'label' => 'Check-out',
                        'type' => 'datetime',
                        'datetime_format' => 'M j, H:i'
                    ]
                ],
                'data' => $visitors,
                'actions' => array_merge(['view'], canEdit() ? ['edit'] : [], canDelete() ? ['delete'] : []),
                'bulk_actions' => true,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'total_records' => $totalVisitors
                ],
                'empty_message' => $statusFilter !== 'all' 
                    ? 'No visitors with status "' . htmlspecialchars($statusFilter) . '" found. <a href="manage-visitors.php?status=all">View all visitors</a>'
                    : 'No visitors in the system yet. <a href="visitor-form.php">Add your first visitor</a>',
                'table_id' => 'visitorsTable'
            ];
            
            // Include the reusable data table
            include 'includes/data-table.php';
            ?>
        </form>
    </div>
</div>

<script>
// Toggle bulk actions panel
function toggleBulkActions() {
    const panel = document.getElementById('bulkActionsPanel');
    const bulkActionsBtn = document.getElementById('bulkActionsBtn');
    const table = document.getElementById('visitorsTable');
    
    if (!panel || panel.style.display === 'none') {
        if (panel) panel.style.display = 'block';
        table.classList.add('bulk-mode');
        bulkActionsBtn.innerHTML = '<i class="fas fa-times"></i> Cancel Bulk Actions';
    } else {
        panel.style.display = 'none';
        table.classList.remove('bulk-mode');
        document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = false);
        if (document.getElementById('selectAll')) document.getElementById('selectAll').checked = false;
        bulkActionsBtn.innerHTML = '<i class="fas fa-check-square"></i> Bulk Actions';
        updateSelectedCount();
    }
}

// Select all checkboxes
function selectAll() {
    const checkboxes = document.querySelectorAll('.row-checkbox');
    checkboxes.forEach(cb => cb.checked = true);
    updateSelectedCount();
}

// Deselect all checkboxes
function deselectAll() {
    const checkboxes = document.querySelectorAll('.row-checkbox');
    checkboxes.forEach(cb => cb.checked = false);
    updateSelectedCount();
}

// Update selected count
function updateSelectedCount() {
    const checkboxes = document.querySelectorAll('.row-checkbox:checked');
    const count = checkboxes.length;
    const selectedCount = document.getElementById('selectedCount');
    const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
    
    if (selectedCount) selectedCount.textContent = count;
    if (bulkDeleteBtn) bulkDeleteBtn.disabled = count === 0;
}

// Confirm and submit bulk delete
function confirmBulkDelete() {
    if (!confirm('Are you sure you want to delete the selected visitors? This action cannot be undone.')) return;
    
    const form = document.getElementById('bulkActionsForm');
    const btn = document.getElementById('bulkDeleteBtn');
    // Ensure all checked checkboxes have the name 'selected_items[]'
    const checkboxes = document.querySelectorAll('.row-checkbox:checked');
    checkboxes.forEach(cb => cb.name = 'selected_items[]');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
    form.submit();
}

// Export to CSV function
function exportToCSV() {
    const table = document.getElementById('visitorsTable');
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    if (rows.length === 0) return;
    
    // Get headers (excluding checkbox column + actions column)
    const headers = Array.from(rows[0].querySelectorAll('th'));
    const lastIsActions = headers.length > 1 && headers[headers.length - 1].textContent.trim() === 'Actions';
    const dataHeaders = headers.slice(1, lastIsActions ? headers.length - 1 : headers.length)
        .map(th => th.textContent.trim());
    csv.push(dataHeaders.join(','));
    
    // Get data rows
    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const cells = Array.from(row.querySelectorAll('td'));
        if (cells.length === 0) continue;
        const dataCells = cells.slice(1, lastIsActions ? cells.length - 1 : cells.length);
        
        const rowData = dataCells.map(td => {
            let text = td.textContent.trim();
            text = text.replace(/"/g, '""');
            if (text.includes(',')) {
                text = `"${text}"`;
            }
            return text;
        });
        
        csv.push(rowData.join(','));
    }
    
    const csvContent = '\uFEFF' + csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'visitors_' + new Date().toISOString().slice(0, 10) + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);


</script>

<?php require_once 'includes/footer.php'; ?>
