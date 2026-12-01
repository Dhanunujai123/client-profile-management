<?php
/**
 * Admin View Complete Profile Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();
$pdo = getDBConnection();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    setFlash('danger', 'Invalid profile ID.');
    header('Location: ' . baseUrl('admin/profiles.php'));
    exit;
}

$stmt = $pdo->prepare(
    'SELECT p.*, a1.username AS created_by_name, a2.username AS updated_by_name
     FROM profiles p
     LEFT JOIN admins a1 ON a1.id = p.created_by
     LEFT JOIN admins a2 ON a2.id = p.updated_by
     WHERE p.id = :id AND p.deleted_at IS NULL
     LIMIT 1'
);
$stmt->execute([':id' => $id]);
$profile = $stmt->fetch();

if (!$profile) {
    setFlash('warning', 'Profile not found or has been deleted.');
    header('Location: ' . baseUrl('admin/profiles.php'));
    exit;
}

$svcStmt = $pdo->prepare('SELECT service_name FROM profile_services WHERE profile_id = :id ORDER BY service_name ASC');
$svcStmt->execute([':id' => $id]);
$services = $svcStmt->fetchAll(PDO::FETCH_COLUMN);

$docStmt = $pdo->prepare('SELECT id, original_filename, file_type, uploaded_at FROM profile_documents WHERE profile_id = :id ORDER BY uploaded_at DESC');
$docStmt->execute([':id' => $id]);
$documents = $docStmt->fetchAll();

$adminPageTitle = 'View Profile: ' . $profile['profile_code'];
$adminActive = 'profiles';
require_once __DIR__ . '/../includes/admin-sidebar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <a href="<?= e(baseUrl('admin/profiles.php')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Profiles
    </a>
    <div class="d-flex gap-2">
        <a href="<?= e(baseUrl('admin/edit-profile.php?id=' . (int)$profile['id'])) ?>" class="btn btn-primary-corporate btn-sm">
            <i class="bi bi-pencil-square me-1"></i>Edit Profile
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Left Summary Card -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 text-center p-4 mb-4">
            <?php if (!empty($profile['profile_photo'])): ?>
                <img src="<?= e(baseUrl($profile['profile_photo'])) ?>" alt="Profile Photo" class="rounded-circle object-fit-cover mx-auto mb-3 border shadow-sm" width="110" height="110">
            <?php else: ?>
                <div class="mx-auto mb-3 rounded-circle bg-navy text-white d-flex align-items-center justify-content-center fw-bold fs-2" style="width: 110px; height: 110px;">
                    <?= e(strtoupper(substr($profile['first_name'], 0, 1) . substr($profile['last_name'], 0, 1))) ?>
                </div>
            <?php endif; ?>
            <h4 class="fw-bold text-navy mb-1"><?= e(trim($profile['first_name'] . ' ' . ($profile['middle_name'] ?? '') . ' ' . $profile['last_name'])) ?></h4>
            <div class="text-muted small mb-2"><?= e($profile['designation'] ?: 'Client') ?><?= !empty($profile['company_name']) ? ' at ' . e($profile['company_name']) : '' ?></div>
            <div class="mb-3">
                <span class="badge bg-light text-navy border me-1"><?= e($profile['profile_code']) ?></span>
                <span class="badge <?= e(statusBadgeClass($profile['status'])) ?>"><?= e($profile['status']) ?></span>
            </div>

            <!-- Status Management Form -->
            <form method="POST" action="<?= e(baseUrl('admin/update-status.php')) ?>" class="border-top pt-3 text-start">
                <?= csrfField() ?>
                <input type="hidden" name="profile_id" value="<?= (int)$profile['id'] ?>">
                <input type="hidden" name="redirect_to" value="<?= e('admin/view-profile.php?id=' . (int)$profile['id']) ?>">
                <label class="form-label small fw-semibold">Update Profile Status</label>
                <div class="input-group input-group-sm">
                    <select name="status" class="form-select">
                        <?php foreach (getProfileStatuses() as $st): ?>
                            <option value="<?= e($st) ?>" <?= $profile['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary-corporate">Update</button>
                </div>
            </form>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4">
            <h6 class="fw-bold text-navy mb-3">Audit &amp; Timestamps</h6>
            <dl class="row small mb-0">
                <dt class="col-5 text-muted">Submitted</dt>
                <dd class="col-7"><?= e(formatDateTime($profile['created_at'])) ?></dd>
                <dt class="col-5 text-muted">Last Modified</dt>
                <dd class="col-7"><?= e(formatDateTime($profile['updated_at'])) ?></dd>
                <dt class="col-5 text-muted">Created By</dt>
                <dd class="col-7"><?= e($profile['created_by_name'] ?: 'Public Client') ?></dd>
                <dt class="col-5 text-muted">Updated By</dt>
                <dd class="col-7 mb-0"><?= e($profile['updated_by_name'] ?: '—') ?></dd>
            </dl>
        </div>
    </div>

    <!-- Right Detailed Sections -->
    <div class="col-lg-8">
        <!-- Personal Details -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold text-navy mb-0"><i class="bi bi-person-badge text-accent me-2"></i>Personal Information</h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 small">
                    <div class="col-sm-4"><span class="text-muted d-block">First Name</span><strong><?= e($profile['first_name']) ?></strong></div>
                    <div class="col-sm-4"><span class="text-muted d-block">Middle Name</span><strong><?= e($profile['middle_name'] ?: '—') ?></strong></div>
                    <div class="col-sm-4"><span class="text-muted d-block">Last Name</span><strong><?= e($profile['last_name']) ?></strong></div>
                    <div class="col-sm-4"><span class="text-muted d-block">Gender</span><strong><?= e($profile['gender'] ?: '—') ?></strong></div>
                    <div class="col-sm-4"><span class="text-muted d-block">Date of Birth</span><strong><?= e($profile['date_of_birth'] ?: '—') ?></strong></div>
                    <div class="col-sm-4"><span class="text-muted d-block">Nationality</span><strong><?= e($profile['nationality'] ?: '—') ?></strong></div>
                </div>
            </div>
        </div>

        <!-- Contact Details -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold text-navy mb-0"><i class="bi bi-envelope-at text-accent me-2"></i>Contact Information</h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 small">
                    <div class="col-sm-6"><span class="text-muted d-block">Email</span><strong><?= e($profile['email']) ?></strong></div>
                    <div class="col-sm-6"><span class="text-muted d-block">Mobile Number</span><strong><?= e($profile['mobile']) ?></strong></div>
                    <div class="col-sm-6"><span class="text-muted d-block">Alternative Mobile</span><strong><?= e($profile['alternate_mobile'] ?: '—') ?></strong></div>
                    <div class="col-sm-6"><span class="text-muted d-block">WhatsApp Number</span><strong><?= e($profile['whatsapp_number'] ?: '—') ?></strong></div>
                    <div class="col-12"><span class="text-muted d-block">Address</span><strong><?= e($profile['address']) ?></strong></div>
                    <div class="col-sm-3"><span class="text-muted d-block">City</span><strong><?= e($profile['city']) ?></strong></div>
                    <div class="col-sm-3"><span class="text-muted d-block">State</span><strong><?= e($profile['state']) ?></strong></div>
                    <div class="col-sm-3"><span class="text-muted d-block">Country</span><strong><?= e($profile['country']) ?></strong></div>
                    <div class="col-sm-3"><span class="text-muted d-block">PIN Code</span><strong><?= e($profile['pin_code']) ?></strong></div>
                </div>
            </div>
        </div>

        <!-- Professional Details -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold text-navy mb-0"><i class="bi bi-briefcase text-accent me-2"></i>Professional Information</h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 small">
                    <div class="col-sm-6"><span class="text-muted d-block">Company Name</span><strong><?= e($profile['company_name'] ?: '—') ?></strong></div>
                    <div class="col-sm-6"><span class="text-muted d-block">Job Title / Designation</span><strong><?= e($profile['designation'] ?: '—') ?></strong></div>
                    <div class="col-sm-4"><span class="text-muted d-block">Department</span><strong><?= e($profile['department'] ?: '—') ?></strong></div>
                    <div class="col-sm-4"><span class="text-muted d-block">Industry</span><strong><?= e($profile['industry'] ?: '—') ?></strong></div>
                    <div class="col-sm-4"><span class="text-muted d-block">Experience</span><strong><?= $profile['experience'] !== null ? e($profile['experience'] . ' yrs') : '—' ?></strong></div>
                    <div class="col-sm-6">
                        <span class="text-muted d-block">Company Website</span>
                        <?php if (!empty($profile['website'])): ?>
                            <a href="<?= e($profile['website']) ?>" target="_blank" rel="noopener noreferrer"><?= e($profile['website']) ?></a>
                        <?php else: ?>
                            <strong>—</strong>
                        <?php endif; ?>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted d-block">LinkedIn Profile</span>
                        <?php if (!empty($profile['linkedin_url'])): ?>
                            <a href="<?= e($profile['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($profile['linkedin_url']) ?></a>
                        <?php else: ?>
                            <strong>—</strong>
                        <?php endif; ?>
                    </div>
                    <div class="col-12">
                        <span class="text-muted d-block">Professional Description</span>
                        <p class="mb-0 mt-1"><?= nl2br(e($profile['professional_description'] ?: '—')) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Additional Information & Documents -->
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold text-navy mb-0"><i class="bi bi-folder2-open text-accent me-2"></i>Additional Information &amp; Documents</h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 small mb-4">
                    <div class="col-sm-6"><span class="text-muted d-block">Profile Category</span><strong><?= e($profile['profile_category'] ?: '—') ?></strong></div>
                    <div class="col-sm-6"><span class="text-muted d-block">Reference Source</span><strong><?= e($profile['reference_source'] ?: '—') ?></strong></div>
                    <div class="col-12">
                        <span class="text-muted d-block mb-1">Services Required</span>
                        <?php if (empty($services)): ?>
                            <strong>—</strong>
                        <?php else: ?>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($services as $svc): ?>
                                    <span class="badge bg-primary-subtle text-primary px-3 py-2"><?= e($svc) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-12">
                        <span class="text-muted d-block">Additional Notes</span>
                        <p class="mb-0 mt-1"><?= nl2br(e($profile['additional_notes'] ?: '—')) ?></p>
                    </div>
                </div>

                <h6 class="fw-semibold text-navy small mb-2">Uploaded Supporting Documents</h6>
                <?php if (empty($documents)): ?>
                    <div class="text-muted small">No supporting documents uploaded.</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush border rounded-3">
                        <?php foreach ($documents as $doc): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center small">
                                <div>
                                    <i class="bi bi-file-earmark-text text-accent me-2"></i>
                                    <span class="fw-medium"><?= e($doc['original_filename']) ?></span>
                                    <span class="text-muted ms-2">(<?= e(formatDateTime($doc['uploaded_at'], 'M d, Y')) ?>)</span>
                                </div>
                                <a href="<?= e(baseUrl('admin/download-document.php?id=' . (int)$doc['id'])) ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-download me-1"></i>Download
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
