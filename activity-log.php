<?php
$page_title = 'Activity Log';
require_once 'includes/header.php';
require_once 'includes/audit.php';

$actionFilter = sanitizeInput($_GET['action_type'] ?? '');
$search = sanitizeInput($_GET['search'] ?? '');
$fromDate = sanitizeInput($_GET['from_date'] ?? '');
$toDate = sanitizeInput($_GET['to_date'] ?? '');
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = RECORDS_PER_PAGE_ACTIVITY;
$offset = ($page - 1) * $limit;

$where = [];
$params = [];

if (!empty($actionFilter)) {
    $where[] = "al.action_type = ?";
    $params[] = $actionFilter;
}

if (!empty($search)) {
    $where[] = "(al.description LIKE ? OR al.admin_name LIKE ? OR al.visitor_name LIKE ?)";
    $s = "%$search%";
    $params[] = $s;
    $params[] = $s;
    $params[] = $s;
}

if (!empty($fromDate)) {
    $where[] = "DATE(al.created_at) >= ?";
    $params[] = $fromDate;
}

if (!empty($toDate)) {
    $where[] = "DATE(al.created_at) <= ?";
    $params[] = $toDate;
}

$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
$logs = [];
$totalLogs = 0;
$totalPages = 0;

try {
    $countSql = "SELECT COUNT(*) as total FROM activity_log al $whereClause";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalLogs = $stmt->fetch()['total'];
    $totalPages = ceil($totalLogs / $limit);

    $sql = "SELECT al.* FROM activity_log al $whereClause ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
    $logParams = array_merge($params, [$limit, $offset]);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($logParams);
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Activity log error: " . $e->getMessage());
}
?>

<div class="page-header-actions">
    <div>
        <h2 class="page-heading"><i class="fas fa-history"></i> Activity Log</h2>
        <p class="page-subheading">Track all actions performed in the system</p>
    </div>
    <div>
        <span class="badge bg-primary fs-6">
            <i class="fas fa-list"></i> <?php echo number_format($totalLogs); ?> total entries
        </span>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" id="filterForm">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="form-label">Action Type</label>
                        <select class="form-control" name="action_type" onchange="this.form.submit()">
                            <option value="">All Actions</option>
                            <?php foreach (getActionTypes() as $at): ?>
                                <option value="<?php echo $at; ?>" <?php echo $actionFilter === $at ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $at))); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="form-label">Search</label>
                        <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search description, admin, visitor...">
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label class="form-label">From Date</label>
                        <input type="date" class="form-control" name="from_date" value="<?php echo htmlspecialchars($fromDate); ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label class="form-label">To Date</label>
                        <input type="date" class="form-control" name="to_date" value="<?php echo htmlspecialchars($toDate); ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary btn-block" style="width:100%"><i class="fas fa-search"></i> Filter</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5><i class="fas fa-stream"></i> Activity Entries</h5>
    </div>
    <div class="card-body">
        <?php if (empty($logs)): ?>
            <div class="text-center py-5">
                <i class="fas fa-history fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No activity entries found</h5>
                <p class="text-muted">Activity will be logged here as actions are performed in the system.</p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="table" id="activityLogTable">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Admin</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>Visitor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td>
                                    <small><?php echo date('M j, Y H:i:s', strtotime($log['created_at'])); ?></small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($log['admin_name'] ?? 'System'); ?></strong>
                                </td>
                                <td>
                                    <span class="badge <?php echo getActionBadgeClass($log['action_type']); ?>">
                                        <i class="fas <?php echo getActionIcon($log['action_type']); ?>"></i>
                                        <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $log['action_type']))); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($log['description']); ?></td>
                                <td>
                                    <?php if ($log['visitor_name']): ?>
                                        <?php if ($log['visitor_id']): ?>
                                            <a href="visitor-details.php?id=<?php echo $log['visitor_id']; ?>">
                                                <?php echo htmlspecialchars($log['visitor_name']); ?>
                                            </a>
                                        <?php else: ?>
                                            <?php echo htmlspecialchars($log['visitor_name']); ?>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
            <nav class="mt-4">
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
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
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



<?php require_once 'includes/footer.php'; ?>
