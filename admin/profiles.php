<?php
/**
 * Admin All Profiles Management (Search, Sort, Filter, Paginate, Quick Status, Delete)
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

$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

$countSql = 'SELECT COUNT(*) FROM profiles p WHERE ' . $whereData['where_sql'];
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($whereData['params']);
$totalRecords = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalRecords / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$listSql = sprintf(
    'SELECT p.id, p.profile_code, p.profile_photo, p.first_name, p.last_name, p.email, p.mobile,
            p.company_name, p.status, p.created_at, p.updated_at
     FROM profiles p
     WHERE %s
     ORDER BY %s
     LIMIT :limit OFFSET :offset',
    $whereData['where_sql'],
    $filters['order_sql']
);

$listStmt = $pdo->prepare($listSql);
foreach ($whereData['params'] as $param => $val) {
    $listStmt->bindValue($param, $val);
}
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$profiles = $listStmt->fetchAll();

$adminPageTitle = match ($filters['status']) {
    'Pending'  => 'Pending Profiles',
    'Approved' => 'Approved Profiles',
    'Rejected' => 'Rejected Profiles',
    default    => 'All Profiles',
};
$adminActive = match ($filters['status']) {
    'Pending'  => 'pending',
    'Approved' => 'approved',
    'Rejected' => 'rejected',
    default    => 'profiles',
};

require_once __DIR__ . '/../includes/admin-sidebar.php';
?>

<!-- Search, Sort & Filter Toolbar -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= e(baseUrl('admin/profiles.php')) ?>" class="row g-3 align-items-end">
            <div class="col-md-6 col-lg-4">
                <label for="q" class="form-label small fw-semibold">Search</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Profile ID, name, email, mobile, company...">
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <label for="sort" class="form-label small fw-semibold">Sort By</label>
                <select class="form-select" id="sort" name="sort">
                    <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest Submitted First</option>
                    <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Oldest Submitted First</option>
                    <option value="name_asc" <?= $filters['sort'] === 'name_asc' ? 'selected' : '' ?>>Name A–Z</option>
                    <option value="name_desc" <?= $filters['sort'] === 'name_desc' ? 'selected' : '' ?>>Name Z–A</option>
                    <option value="modified_newest" <?= $filters['sort'] === 'modified_newest' ? 'selected' : '' ?>>Recently Modified First</option>
                    <option value="modified_oldest" <?= $filters['sort'] === 'modified_oldest' ? 'selected' : '' ?>>Oldest Modified First</option>
                </select>
            </div>
            <div class="col-md-4 col-lg-2">
                <label for="status" class="form-label small fw-semibold">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All Statuses</option>
                    <?php foreach (getProfileStatuses() as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 col-lg-3">
                <label for="industry" class="form-label small fw-semibold">Industry</label>
                <select class="form-select" id="industry" name="industry">
                    <option value="">All Industries</option>
                    <?php foreach (getIndustries() as $ind): ?>
                        <option value="<?= e($ind) ?>" <?= $filters['industry'] === $ind ? 'selected' : '' ?>><?= e($ind) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4 col-lg-3">
                <label for="category" class="form-label small fw-semibold">Profile Category</label>
                <select class="form-select" id="category" name="category">
                    <option value="">All Categories</option>
                    <?php foreach (getProfileCategories() as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 col-lg-2">
                <label for="reg_date" class="form-label small fw-semibold">Exact Date</label>
                <input type="date" class="form-control" id="reg_date" name="reg_date" value="<?= e($filters['reg_date']) ?>">
            </div>
            <div class="col-md-4 col-lg-2">
                <label for="date_from" class="form-label small fw-semibold">From Date</label>
                <input type="date" class="form-control" id="date_from" name="date_from" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="col-md-4 col-lg-2">
                <label for="date_to" class="form-label small fw-semibold">To Date</label>
                <input type="date" class="form-control" id="date_to" name="date_to" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="col-md-8 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary-corporate flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Apply
                </button>
                <a href="<?= e(baseUrl('admin/profiles.php')) ?>" class="btn btn-outline-secondary">Reset</a>
                <a href="<?= e(baseUrl('admin/add-profile.php')) ?>" class="btn btn-success" title="Add New Profile">
                    <i class="bi bi-plus-lg"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Profiles Data Table -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-bold text-navy">
            Showing <?= count($profiles) ?> of <?= $totalRecords ?> Profile(s)
        </span>
        <a href="<?= e(baseUrl('admin/reports.php?' . buildFilterQueryString($filters, ['export' => 'csv']))) ?>" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export Filtered CSV
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="text-nowrap">Profile ID</th>
                    <th>Photo</th>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Email</th>
                    <th class="text-nowrap">Mobile</th>
                    <th>Company</th>
                    <th class="text-nowrap">Submitted</th>
                    <th class="text-nowrap">Modified</th>
                    <th>Status</th>
                    <th class="text-end text-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($profiles)): ?>
                    <tr>
                        <td colspan="11" class="text-center py-5">
                            <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                            <div class="fw-semibold text-navy">No profiles found</div>
                            <div class="text-muted small mb-3">Try adjusting your search keywords or clearing active filters.</div>
                            <a href="<?= e(baseUrl('admin/profiles.php')) ?>" class="btn btn-sm btn-outline-primary">Clear Filters</a>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($profiles as $p): ?>
                        <tr>
                            <td class="fw-semibold text-nowrap">
                                <a href="<?= e(baseUrl('admin/view-profile.php?id=' . (int)$p['id'])) ?>" class="text-decoration-none">
                                    <?= e($p['profile_code']) ?>
                                </a>
                            </td>
                            <td>
                                <?php if (!empty($p['profile_photo'])): ?>
                                    <img src="<?= e(baseUrl($p['profile_photo'])) ?>" alt="Photo" class="rounded-circle object-fit-cover border" width="38" height="38">
                                <?php else: ?>
                                    <span class="avatar-initials rounded-circle d-inline-flex align-items-center justify-content-center bg-light border text-navy fw-bold">
                                        <?= e(strtoupper(substr($p['first_name'], 0, 1) . substr($p['last_name'], 0, 1))) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($p['first_name']) ?></td>
                            <td><?= e($p['last_name']) ?></td>
                            <td><?= e($p['email']) ?></td>
                            <td class="text-nowrap"><?= e($p['mobile']) ?></td>
                            <td><?= e($p['company_name'] ?: '—') ?></td>
                            <td class="text-nowrap text-muted"><?= e(formatDateTime($p['created_at'], 'M d, Y')) ?></td>
                            <td class="text-nowrap text-muted"><?= e(formatDateTime($p['updated_at'], 'M d, Y')) ?></td>
                            <td>
                                <form method="POST" action="<?= e(baseUrl('admin/update-status.php')) ?>" class="d-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="profile_id" value="<?= (int)$p['id'] ?>">
                                    <input type="hidden" name="redirect_to" value="<?= e('admin/profiles.php?' . buildFilterQueryString($filters, ['page' => $page])) ?>">
                                    <select name="status" class="form-select form-select-sm status-inline-select <?= e(statusBadgeClass($p['status'])) ?>" onchange="this.form.submit()" aria-label="Change profile status">
                                        <?php foreach (getProfileStatuses() as $st): ?>
                                            <option value="<?= e($st) ?>" <?= $p['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(baseUrl('admin/view-profile.php?id=' . (int)$p['id'])) ?>" class="btn btn-sm btn-outline-primary" title="View">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="<?= e(baseUrl('admin/edit-profile.php?id=' . (int)$p['id'])) ?>" class="btn btn-sm btn-outline-secondary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger delete-profile-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteProfileModal"
                                        data-profile-id="<?= (int)$p['id'] ?>"
                                        data-profile-name="<?= e($p['first_name'] . ' ' . $p['last_name'] . ' (' . $p['profile_code'] . ')') ?>"
                                        title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white border-top py-3 px-4">
            <nav aria-label="Profiles pagination">
                <ul class="pagination pagination-sm justify-content-end mb-0 flex-wrap">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e(baseUrl('admin/profiles.php?' . buildFilterQueryString($filters, ['page' => max(1, $page - 1)]))) ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(baseUrl('admin/profiles.php?' . buildFilterQueryString($filters, ['page' => $i]))) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e(baseUrl('admin/profiles.php?' . buildFilterQueryString($filters, ['page' => min($totalPages, $page + 1)]))) ?>">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteProfileModal" tabindex="-1" aria-labelledby="deleteProfileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold text-danger" id="deleteProfileModalLabel">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Confirm Profile Deletion
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= e(baseUrl('admin/delete-profile.php')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="profile_id" id="deleteProfileIdInput" value="">
                <div class="modal-body">
                    <p class="mb-1">Are you sure you want to archive/delete the profile for:</p>
                    <p class="fw-bold text-navy mb-2" id="deleteProfileNameText"></p>
                    <p class="small text-muted mb-0">This action will remove the profile from active listings and record the deletion in the activity log.</p>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Yes, Delete Profile</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
