<?php
/**
 * Admin Dashboard Overview
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();
$pdo = getDBConnection();

// Real MySQL statistics queries (excluding soft-deleted records)
$stats = [
    'total'             => (int)$pdo->query('SELECT COUNT(*) FROM profiles WHERE deleted_at IS NULL')->fetchColumn(),
    'today'             => (int)$pdo->query('SELECT COUNT(*) FROM profiles WHERE deleted_at IS NULL AND DATE(created_at) = CURDATE()')->fetchColumn(),
    'this_month'        => (int)$pdo->query('SELECT COUNT(*) FROM profiles WHERE deleted_at IS NULL AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())')->fetchColumn(),
    'pending'           => (int)$pdo->query("SELECT COUNT(*) FROM profiles WHERE deleted_at IS NULL AND status = 'Pending'")->fetchColumn(),
    'approved'          => (int)$pdo->query("SELECT COUNT(*) FROM profiles WHERE deleted_at IS NULL AND status = 'Approved'")->fetchColumn(),
    'rejected'          => (int)$pdo->query("SELECT COUNT(*) FROM profiles WHERE deleted_at IS NULL AND status = 'Rejected'")->fetchColumn(),
    'recently_modified' => (int)$pdo->query('SELECT COUNT(*) FROM profiles WHERE deleted_at IS NULL AND updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND updated_at > created_at')->fetchColumn(),
];

// Monthly registration counts for the last 6 months
// Monthly registration counts for the last 6 months
$monthlyStmt = $pdo->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, DATE_FORMAT(created_at, '%b %Y') AS label, COUNT(*) AS total
     FROM profiles
     WHERE deleted_at IS NULL AND created_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
     GROUP BY ym, label
     ORDER BY ym ASC"
);
$monthlyRows = $monthlyStmt->fetchAll();

// Build continuous 6-month series
$monthMap = [];
foreach ($monthlyRows as $r) {
    $monthMap[$r['ym']] = (int)$r['total'];
}
$chartLabels = [];
$chartValues = [];
for ($i = 5; $i >= 0; $i--) {
    $dt = new DateTimeImmutable("first day of -{$i} months");
    $ym = $dt->format('Y-m');
    $chartLabels[] = $dt->format('M Y');
    $chartValues[] = $monthMap[$ym] ?? 0;
}

// Recent registrations
$recentProfiles = $pdo->query(
    'SELECT id, profile_code, first_name, last_name, email, company_name, status, created_at
     FROM profiles
     WHERE deleted_at IS NULL
     ORDER BY created_at DESC
     LIMIT 6'
)->fetchAll();

// Recent activity logs
$recentActivity = $pdo->query(
    'SELECT l.action, l.description, l.created_at, a.username AS admin_username
     FROM activity_logs l
     LEFT JOIN admins a ON a.id = l.admin_id
     ORDER BY l.created_at DESC
     LIMIT 8'
)->fetchAll();

$adminPageTitle = 'Dashboard';
$adminActive = 'dashboard';
require_once __DIR__ . '/../includes/admin-sidebar.php';
?>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Total Profiles</div>
                    <div class="fs-2 fw-bold text-navy"><?= $stats['total'] ?></div>
                </div>
                <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-people-fill"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Today's Submissions</div>
                    <div class="fs-2 fw-bold text-navy"><?= $stats['today'] ?></div>
                </div>
                <div class="stat-icon bg-info-subtle text-info"><i class="bi bi-calendar-day-fill"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">This Month's Submissions</div>
                    <div class="fs-2 fw-bold text-navy"><?= $stats['this_month'] ?></div>
                </div>
                <div class="stat-icon bg-secondary-subtle text-secondary"><i class="bi bi-calendar-month-fill"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Pending Profiles</div>
                    <div class="fs-2 fw-bold text-warning-emphasis"><?= $stats['pending'] ?></div>
                </div>
                <div class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Approved Profiles</div>
                    <div class="fs-2 fw-bold text-success"><?= $stats['approved'] ?></div>
                </div>
                <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-check-circle-fill"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 p-3 stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Recently Modified (7d)</div>
                    <div class="fs-2 fw-bold text-navy"><?= $stats['recently_modified'] ?></div>
                </div>
                <div class="stat-icon bg-primary-subtle text-accent"><i class="bi bi-pencil-square"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Chart & Status Summary -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-navy mb-0"><i class="bi bi-bar-chart-fill text-accent me-2"></i>Monthly Registrations (Last 6 Months)</h6>
                <a href="<?= e(baseUrl('admin/reports.php')) ?>" class="small text-decoration-none">View Reports</a>
            </div>
            <div class="card-body p-4">
                <canvas id="monthlyChart" height="110"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold text-navy mb-0"><i class="bi bi-pie-chart-fill text-accent me-2"></i>Profile Status Summary</h6>
            </div>
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <?php
                $totalForPct = max(1, $stats['total']);
                $pctPending = round(($stats['pending'] / $totalForPct) * 100);
                $pctApproved = round(($stats['approved'] / $totalForPct) * 100);
                $pctRejected = round(($stats['rejected'] / $totalForPct) * 100);
                ?>
                <div class="d-grid gap-3">
                    <div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">Approved</span>
                            <span><?= $stats['approved'] ?> (<?= $pctApproved ?>%)</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-success" style="width: <?= $pctApproved ?>%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">Pending</span>
                            <span><?= $stats['pending'] ?> (<?= $pctPending ?>%)</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-warning" style="width: <?= $pctPending ?>%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">Rejected</span>
                            <span><?= $stats['rejected'] ?> (<?= $pctRejected ?>%)</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-danger" style="width: <?= $pctRejected ?>%"></div>
                        </div>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-top d-flex gap-2">
                    <a href="<?= e(baseUrl('admin/profiles.php?status=Pending')) ?>" class="btn btn-sm btn-outline-primary flex-grow-1">Review Pending</a>
                    <a href="<?= e(baseUrl('admin/add-profile.php')) ?>" class="btn btn-sm btn-primary-corporate flex-grow-1">Add Profile</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Registrations & Recent Activity -->
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-navy mb-0">Recent Registrations</h6>
                <a href="<?= e(baseUrl('admin/profiles.php')) ?>" class="small text-decoration-none">All Profiles</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Profile ID</th>
                            <th>Client</th>
                            <th>Company</th>
                            <th>Status</th>
                            <th>Submitted</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php if (empty($recentProfiles)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No client profiles registered yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentProfiles as $rp): ?>
                                <tr>
                                    <td>
                                        <a href="<?= e(baseUrl('admin/view-profile.php?id=' . (int)$rp['id'])) ?>" class="fw-semibold text-decoration-none">
                                            <?= e($rp['profile_code']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="fw-medium"><?= e($rp['first_name'] . ' ' . $rp['last_name']) ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;"><?= e($rp['email']) ?></div>
                                    </td>
                                    <td><?= e($rp['company_name'] ?: '—') ?></td>
                                    <td><span class="badge <?= e(statusBadgeClass($rp['status'])) ?>"><?= e($rp['status']) ?></span></td>
                                    <td class="text-muted"><?= e(formatDateTime($rp['created_at'], 'M d, Y')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold text-navy mb-0">Recent Activity</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentActivity)): ?>
                    <div class="text-center text-muted py-4 small">No activity recorded yet.</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($recentActivity as $act): ?>
                            <li class="list-group-item px-4 py-3">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <span class="badge bg-light text-navy border mb-1"><?= e($act['action']) ?></span>
                                        <div class="small text-dark"><?= e($act['description']) ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            By: <?= e($act['admin_username'] ?: 'Public Client') ?>
                                        </div>
                                    </div>
                                    <small class="text-muted text-nowrap"><?= e(formatDateTime($act['created_at'], 'M d, H:i')) ?></small>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('monthlyChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'Registered Profiles',
                data: <?= json_encode($chartValues) ?>,
                backgroundColor: '#2563EB',
                borderRadius: 6,
                maxBarThickness: 42
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
