<?php
/**
 * Admin Reports & CSV Export Module
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/profile-query.php';

requireAdmin();
$pdo = getDBConnection();

$filters = parseProfileFilters($_GET);
$whereData = buildProfileWhereClause($filters);

// Handle CSV Export respecting active filters
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exportSql = sprintf(
        'SELECT p.profile_code, p.first_name, p.middle_name, p.last_name, p.gender, p.date_of_birth,
                p.nationality, p.email, p.mobile, p.alternate_mobile, p.whatsapp_number,
                p.address, p.city, p.state, p.country, p.pin_code,
                p.company_name, p.designation, p.department, p.industry, p.experience,
                p.profile_category, p.reference_source, p.status, p.created_at, p.updated_at
         FROM profiles p
         WHERE %s
         ORDER BY %s',
        $whereData['where_sql'],
        $filters['order_sql']
    );
    $stmt = $pdo->prepare($exportSql);
    $stmt->execute($whereData['params']);
    $rows = $stmt->fetchAll();

    logActivity($pdo, (int)$_SESSION['admin_id'], null, 'REPORT_EXPORT_CSV', sprintf('Exported %d profile(s) to CSV.', count($rows)));

    $filename = 'client_profiles_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'wb');
    // UTF-8 BOM for Excel compatibility
    fwrite($out, "\xEF\xBB\xBF");

    fputcsv($out, [
        'Profile ID', 'First Name', 'Middle Name', 'Last Name', 'Gender', 'Date of Birth',
        'Nationality', 'Email', 'Mobile', 'Alternative Mobile', 'WhatsApp',
        'Address', 'City', 'State', 'Country', 'PIN Code',
        'Company Name', 'Designation', 'Department', 'Industry', 'Experience (Years)',
        'Profile Category', 'Reference Source', 'Status', 'Submitted At', 'Last Modified'
    ]);

    foreach ($rows as $r) {
        fputcsv($out, [
            csvSafeCell($r['profile_code']),
            csvSafeCell($r['first_name']),
            csvSafeCell($r['middle_name']),
            csvSafeCell($r['last_name']),
            csvSafeCell($r['gender']),
            csvSafeCell($r['date_of_birth']),
            csvSafeCell($r['nationality']),
            csvSafeCell($r['email']),
            csvSafeCell($r['mobile']),
            csvSafeCell($r['alternate_mobile']),
            csvSafeCell($r['whatsapp_number']),
            csvSafeCell($r['address']),
            csvSafeCell($r['city']),
            csvSafeCell($r['state']),
            csvSafeCell($r['country']),
            csvSafeCell($r['pin_code']),
            csvSafeCell($r['company_name']),
            csvSafeCell($r['designation']),
            csvSafeCell($r['department']),
            csvSafeCell($r['industry']),
            csvSafeCell((string)$r['experience']),
            csvSafeCell($r['profile_category']),
            csvSafeCell($r['reference_source']),
            csvSafeCell($r['status']),
            csvSafeCell($r['created_at']),
            csvSafeCell($r['updated_at']),
        ]);
    }
    fclose($out);
    exit;
}

// Summary statistics for the filtered dataset
$summarySql = 'SELECT
    COUNT(*) AS total,
    SUM(CASE WHEN p.status = "Approved" THEN 1 ELSE 0 END) AS approved,
    SUM(CASE WHEN p.status = "Pending" THEN 1 ELSE 0 END) AS pending,
    SUM(CASE WHEN p.status = "Rejected" THEN 1 ELSE 0 END) AS rejected
    FROM profiles p WHERE ' . $whereData['where_sql'];
$sumStmt = $pdo->prepare($summarySql);
$sumStmt->execute($whereData['params']);
$summary = $sumStmt->fetch() ?: ['total' => 0, 'approved' => 0, 'pending' => 0, 'rejected' => 0];

// Monthly breakdown for filtered dataset
$monthlySql = "SELECT DATE_FORMAT(p.created_at, '%Y-%m') AS ym, DATE_FORMAT(p.created_at, '%M %Y') AS month_label,
    COUNT(*) AS total,
    SUM(CASE WHEN p.status = 'Approved' THEN 1 ELSE 0 END) AS approved,
    SUM(CASE WHEN p.status = 'Pending' THEN 1 ELSE 0 END) AS pending,
    SUM(CASE WHEN p.status = 'Rejected' THEN 1 ELSE 0 END) AS rejected
    FROM profiles p
    WHERE {$whereData['where_sql']}
    GROUP BY ym, month_label
    ORDER BY ym DESC";
$mStmt = $pdo->prepare($monthlySql);
$mStmt->execute($whereData['params']);
$monthlyStats = $mStmt->fetchAll();

// Filtered records preview for printable report
$reportSql = sprintf(
    'SELECT p.id, p.profile_code, p.first_name, p.last_name, p.email, p.mobile, p.company_name, p.industry, p.status, p.created_at
     FROM profiles p
     WHERE %s
     ORDER BY %s
     LIMIT 200',
    $whereData['where_sql'],
    $filters['order_sql']
);
$repStmt = $pdo->prepare($reportSql);
$repStmt->execute($whereData['params']);
$reportRows = $repStmt->fetchAll();

$adminPageTitle = 'Reports & Exports';
$adminActive = 'reports';
require_once __DIR__ . '/../includes/admin-sidebar.php';
?>

<!-- Filter Controls (Hidden on Print) -->
<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body p-4">
        <form method="GET" action="<?= e(baseUrl('admin/reports.php')) ?>" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">From Date</label>
                <input type="date" name="date_from" class="form-control" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">To Date</label>
                <input type="date" name="date_to" class="form-control" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <?php foreach (getProfileStatuses() as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2 flex-wrap">
                <button type="submit" class="btn btn-primary-corporate">
                    <i class="bi bi-funnel me-1"></i>Filter Report
                </button>
                <a href="<?= e(baseUrl('admin/reports.php')) ?>" class="btn btn-outline-secondary">Reset</a>
                <a href="<?= e(baseUrl('admin/reports.php?' . buildFilterQueryString($filters, ['export' => 'csv']))) ?>" class="btn btn-success">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV
                </a>
                <button type="button" onclick="window.print()" class="btn btn-outline-dark">
                    <i class="bi bi-printer me-1"></i>Print
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 p-3">
            <div class="text-muted small fw-semibold">Total Matching</div>
            <div class="fs-3 fw-bold text-navy"><?= (int)$summary['total'] ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 p-3">
            <div class="text-muted small fw-semibold">Approved</div>
            <div class="fs-3 fw-bold text-success"><?= (int)$summary['approved'] ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 p-3">
            <div class="text-muted small fw-semibold">Pending</div>
            <div class="fs-3 fw-bold text-warning-emphasis"><?= (int)$summary['pending'] ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 p-3">
            <div class="text-muted small fw-semibold">Rejected</div>
            <div class="fs-3 fw-bold text-danger"><?= (int)$summary['rejected'] ?></div>
        </div>
    </div>
</div>

<!-- Monthly Breakdown -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white border-bottom py-3 px-4">
        <h6 class="fw-bold text-navy mb-0">Monthly Registration Statistics</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Month</th>
                    <th>Total Registrations</th>
                    <th>Approved</th>
                    <th>Pending</th>
                    <th>Rejected</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($monthlyStats)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No registration data for the selected criteria.</td></tr>
                <?php else: ?>
                    <?php foreach ($monthlyStats as $ms): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($ms['month_label']) ?></td>
                            <td><?= (int)$ms['total'] ?></td>
                            <td class="text-success fw-medium"><?= (int)$ms['approved'] ?></td>
                            <td class="text-warning-emphasis fw-medium"><?= (int)$ms['pending'] ?></td>
                            <td class="text-danger fw-medium"><?= (int)$ms['rejected'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Printable Profile Report Table -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold text-navy mb-0">Filtered Profile Report</h6>
        <span class="small text-muted">Generated <?= date('M d, Y H:i') ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Profile ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Mobile</th>
                    <th>Company</th>
                    <th>Industry</th>
                    <th>Status</th>
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reportRows)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No matching records.</td></tr>
                <?php else: ?>
                    <?php foreach ($reportRows as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($row['profile_code']) ?></td>
                            <td><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                            <td><?= e($row['email']) ?></td>
                            <td><?= e($row['mobile']) ?></td>
                            <td><?= e($row['company_name'] ?: '—') ?></td>
                            <td><?= e($row['industry'] ?: '—') ?></td>
                            <td><span class="badge <?= e(statusBadgeClass($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                            <td><?= e(formatDateTime($row['created_at'], 'M d, Y')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
