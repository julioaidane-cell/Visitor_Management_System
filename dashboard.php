<?php
$page_title = 'Dashboard';
require_once 'includes/header.php';

$todayVisitors = 0;
$checkedInVisitors = 0;
$totalVisitors = 0;
$pendingVisitors = 0;
$chartData = [];
$recentVisitors = [];

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM visitors WHERE DATE(created_at) = CURDATE()");
    $stmt->execute();
    $todayVisitors = (int)$stmt->fetch()['count'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM visitors WHERE status = 'checked_in'");
    $stmt->execute();
    $checkedInVisitors = (int)$stmt->fetch()['count'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM visitors");
    $stmt->execute();
    $totalVisitors = (int)$stmt->fetch()['count'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM visitors WHERE status = 'pending'");
    $stmt->execute();
    $pendingVisitors = (int)$stmt->fetch()['count'];

    $stmt = $pdo->prepare("
        SELECT DATE(created_at) as date, COUNT(*) as count
        FROM visitors 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $stmt->execute();
    $chartData = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT id, full_name, phone, host_name, status, check_in_time, created_at
        FROM visitors
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $recentVisitors = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Dashboard data error: " . $e->getMessage());
}
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm rounded-4 h-100 stat-card">
            <div class="card-body" style="padding:24px">
                <div class="stat-icon primary mb-3">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-value" id="statToday"><?php echo number_format($todayVisitors); ?></div>
                <div class="stat-label">Visitors Today</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm rounded-4 h-100 stat-card">
            <div class="card-body" style="padding:24px">
                <div class="stat-icon success mb-3">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-value" id="statCheckedIn"><?php echo number_format($checkedInVisitors); ?></div>
                <div class="stat-label">Currently Checked In</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm rounded-4 h-100 stat-card">
            <div class="card-body" style="padding:24px">
                <div class="stat-icon info mb-3">
                    <i class="fas fa-address-book"></i>
                </div>
                <div class="stat-value" id="statTotal"><?php echo number_format($totalVisitors); ?></div>
                <div class="stat-label">Total Visitors</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm rounded-4 h-100 stat-card">
            <div class="card-body" style="padding:24px">
                <div class="stat-icon warning mb-3">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-value" id="statPending"><?php echo number_format($pendingVisitors); ?></div>
                <div class="stat-label">Pending Check-in</div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm rounded-4 border-top-success mb-4">
    <div class="card-header">
        <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
    </div>
    <div class="card-body">
        <div class="quick-actions">
            <?php if (canAdd()): ?>
            <a href="visitor-form.php" class="btn btn-primary">
                <i class="fas fa-user-plus"></i> Add Visitor
            </a>
            <?php endif; ?>
            <?php if (canCheckin() || canCheckout()): ?>
            <a href="checkin-checkout.php" class="btn btn-success">
                <i class="fas fa-sign-in-alt"></i> Check In/Out
            </a>
            <?php endif; ?>
            <a href="search-visitors.php" class="btn btn-outline-warning">
                <i class="fas fa-search"></i> Search Visitors
            </a>
            <?php if (hasAnyRole(['admin', 'receptionist'])): ?>
            <a href="manage-visitors.php" class="btn btn-outline-primary">
                <i class="fas fa-list"></i> Manage All
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card shadow-sm rounded-4 border-top-primary">
            <div class="card-header">
                <h3><i class="fas fa-chart-area"></i> Visitor Traffic (Last 7 Days)</h3>
            </div>
            <div class="card-body">
                <canvas id="visitorChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm rounded-4 border-top-primary mb-4">
    <div class="card-header">
        <h3><i class="fas fa-user-clock"></i> Recent Visitors</h3>
        <?php if (hasAnyRole(['admin', 'receptionist'])): ?>
        <a href="manage-visitors.php" class="btn btn-sm btn-outline-primary">View All</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (empty($recentVisitors)): ?>
            <div class="empty-state">
                <i class="fas fa-users"></i>
                <h5>No visitors found</h5>
                <p>Start by adding your first visitor!</p>
                <?php if (canAdd()): ?>
                <a href="visitor-form.php" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Add First Visitor
                </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Host</th>
                            <th>Status</th>
                            <th>Check-in Time</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentVisitors as $visitor): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($visitor['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($visitor['phone']); ?></td>
                                <td><?php echo htmlspecialchars($visitor['host_name']); ?></td>
                                <td>
                                    <?php
                                    $badge_class = '';
                                    switch ($visitor['status']) {
                                        case 'checked_in':
                                            $badge_class = 'bg-success';
                                            break;
                                        case 'checked_out':
                                            $badge_class = 'bg-danger';
                                            break;
                                        case 'pending':
                                            $badge_class = 'bg-warning';
                                            break;
                                        case 'approved':
                                            $badge_class = 'bg-primary';
                                            break;
                                        case 'rejected':
                                            $badge_class = 'bg-secondary';
                                            break;
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $visitor['status']))); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    if ($visitor['check_in_time']) {
                                        echo date('M j, Y H:i', strtotime($visitor['check_in_time']));
                                    } else {
                                        echo '<span class="text-muted">Not checked in</span>';
                                    }
                                    ?>
                                </td>
                                <td class="text-end">
                                    <div class="action-buttons" style="justify-content:flex-end;">
                                        <a href="visitor-details.php?id=<?php echo $visitor['id']; ?>" class="btn btn-sm btn-outline-primary" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if ($visitor['status'] === 'checked_in' && canCheckout()): ?>
                                        <a href="checkin-checkout.php?search=<?php echo urlencode($visitor['full_name']); ?>" class="btn btn-sm btn-outline-warning" title="Check Out">
                                            <i class="fas fa-sign-out-alt"></i>
                                        </a>
                                        <?php elseif (canCheckin()): ?>
                                        <a href="checkin-checkout.php?search=<?php echo urlencode($visitor['full_name']); ?>" class="btn btn-sm btn-outline-success" title="Check In">
                                            <i class="fas fa-sign-in-alt"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Visitor Traffic Chart
const chartLabels = <?php echo json_encode(array_map(function($item) { return date('M j', strtotime($item['date'])); }, $chartData)); ?>;
const chartDataValues = <?php echo json_encode(array_map(function($item) { return (int)$item['count']; }, $chartData)); ?>;

function getChartColors() {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    return {
        border: '#1E2A78',
        background: isDark ? 'rgba(30, 42, 120, 0.2)' : 'rgba(30, 42, 120, 0.1)',
        point: '#283593',
        grid: isDark ? 'rgba(148, 163, 184, 0.1)' : 'rgba(0, 0, 0, 0.05)',
        text: isDark ? '#94a3b8' : '#64748b'
    };
}

let visitorChart;

function createChart() {
    const ctx = document.getElementById('visitorChart').getContext('2d');
    const colors = getChartColors();

    visitorChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartLabels.length ? chartLabels : ['No Data'],
            datasets: [{
                label: 'Number of Visitors',
                data: chartDataValues.length ? chartDataValues : [0],
                borderColor: colors.border,
                backgroundColor: colors.background,
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: colors.point,
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.9)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: colors.border,
                    borderWidth: 1,
                    cornerRadius: 6,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return 'Visitors: ' + context.parsed.y;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        color: colors.text
                    },
                    grid: {
                        color: colors.grid
                    }
                },
                x: {
                    ticks: {
                        color: colors.text
                    },
                    grid: {
                        display: false
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });
}

// Re-create chart on theme toggle to update colors
const observer = new MutationObserver(function() {
    if (visitorChart) {
        const colors = getChartColors();
        visitorChart.data.datasets[0].borderColor = colors.border;
        visitorChart.data.datasets[0].backgroundColor = colors.background;
        visitorChart.data.datasets[0].pointBackgroundColor = colors.point;
        visitorChart.options.scales.y.ticks.color = colors.text;
        visitorChart.options.scales.y.grid.color = colors.grid;
        visitorChart.options.scales.x.ticks.color = colors.text;
        visitorChart.update();
    }
});

document.addEventListener('DOMContentLoaded', function() {
    createChart();
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
});

// Auto-refresh dashboard stats every 30 seconds via AJAX
function refreshDashboard() {
    fetch('ajax-dashboard-stats.php')
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;

            const todayEl = document.getElementById('statToday');
            const checkedInEl = document.getElementById('statCheckedIn');
            const totalEl = document.getElementById('statTotal');
            const pendingEl = document.getElementById('statPending');

            if (todayEl) todayEl.textContent = data.stats.today.toLocaleString();
            if (checkedInEl) checkedInEl.textContent = data.stats.checked_in.toLocaleString();
            if (totalEl) totalEl.textContent = data.stats.total.toLocaleString();
            if (pendingEl) pendingEl.textContent = data.stats.pending.toLocaleString();

            const qsValues = document.querySelectorAll('.qs-value');
            if (qsValues.length >= 4) {
                qsValues[0].textContent = data.stats.today.toLocaleString();
                qsValues[1].textContent = data.stats.checked_in.toLocaleString();
                qsValues[2].textContent = data.stats.pending.toLocaleString();
                qsValues[3].textContent = data.stats.total.toLocaleString();
            }

            const tbody = document.querySelector('.table tbody');
            if (tbody && data.recent) {
                tbody.innerHTML = data.recent.map(v => {
                    let badge = '';
                    switch(v.status) {
                        case 'checked_in': badge = 'bg-success'; break;
                        case 'checked_out': badge = 'bg-danger'; break;
                        case 'pending': badge = 'bg-warning'; break;
                        case 'approved': badge = 'bg-primary'; break;
                        case 'rejected': badge = 'bg-secondary'; break;
                    }
                    let checkinDisplay = v.check_in_time 
                        ? new Date(v.check_in_time).toLocaleString('en-US', {month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit'})
                        : '<span class="text-muted">Not checked in</span>';
                    return `<tr>
                        <td class="fw-semibold">${escapeHtml(v.full_name)}</td>
                        <td>${escapeHtml(v.phone)}</td>
                        <td>${escapeHtml(v.host_name)}</td>
                        <td><span class="badge ${badge}">${escapeHtml(v.status.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()))}</span></td>
                        <td>${checkinDisplay}</td>
                        <td class="text-end">
                            <div class="action-buttons" style="justify-content:flex-end;">
                                <a href="visitor-details.php?id=${v.id}" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a>
                                <a href="checkin-checkout.php?search=${encodeURIComponent(v.full_name)}" class="btn btn-sm btn-outline-success"><i class="fas fa-sign-in-alt"></i></a>
                            </div>
                        </td>
                    </tr>`;
                }).join('');
            }
        })
        .catch(err => console.error('Dashboard refresh error:', err));
}

function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

setInterval(refreshDashboard, 30000);
</script>

<?php require_once 'includes/footer.php'; ?>
