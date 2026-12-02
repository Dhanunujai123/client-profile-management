<?php
/**
 * Admin Add New Profile Page
 */
/**
 * Admin Add New Profile Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();
$pdo = getDBConnection();

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['csrf'] = 'Invalid security token. Please try again.';
    } else {
        $validation = validateProfileData($_POST, false);
        $data = $validation['data'];
        $errors = $validation['errors'];
        $status = (string)($_POST['status'] ?? 'Pending');
        if (!in_array($status, getProfileStatuses(), true)) {
            $status = 'Pending';
        }

        if (!isset($errors['email']) && $data['email'] !== '') {
            $dupStmt = $pdo->prepare('SELECT id FROM profiles WHERE email = :email AND deleted_at IS NULL LIMIT 1');
            $dupStmt->execute([':email' => $data['email']]);
            if ($dupStmt->fetch()) {
                $errors['email'] = 'A profile with this email address already exists.';
            }
        }

        $photoPath = null;
        $uploadedDocs = [];

        if (empty($errors)) {
            $photoRes = handleProfilePhotoUpload($_FILES['profile_photo'] ?? null);
            if ($photoRes['error'] !== null) {
                $errors['profile_photo'] = $photoRes['error'];
            } else {
                $photoPath = $photoRes['path'];
            }

            $docsRes = handleDocumentUploads($_FILES['documents'] ?? null);
            if (!empty($docsRes['errors'])) {
                $errors['documents'] = implode(' ', $docsRes['errors']);
            } else {
                $uploadedDocs = $docsRes['files'];
            }
        }

        if (!empty($errors)) {
            if ($photoPath) {
                deleteStoredUpload($photoPath);
            }
            foreach ($uploadedDocs as $doc) {
                deleteStoredUpload($doc['file_path']);
            }
            $old = $_POST;
        } else {
            try {
                $pdo->beginTransaction();
                $profileCode = generateUniqueProfileCode($pdo);
                $adminId = (int)$_SESSION['admin_id'];

                $stmt = $pdo->prepare(
                    'INSERT INTO profiles (
                        profile_code, first_name, middle_name, last_name, gender, date_of_birth, nationality, profile_photo,
                        email, mobile, alternate_mobile, whatsapp_number, address, city, state, country, pin_code,
                        company_name, designation, department, industry, experience, website, linkedin_url, professional_description,
                        profile_category, reference_source, additional_notes, status, created_by, updated_by
                    ) VALUES (
                        :profile_code, :first_name, :middle_name, :last_name, :gender, :date_of_birth, :nationality, :profile_photo,
                        :email, :mobile, :alternate_mobile, :whatsapp_number, :address, :city, :state, :country, :pin_code,
                        :company_name, :designation, :department, :industry, :experience, :website, :linkedin_url, :professional_description,
                        :profile_category, :reference_source, :additional_notes, :status, :created_by, :updated_by
                    )'
                );
                $stmt->execute([
                    ':profile_code'             => $profileCode,
                    ':first_name'               => $data['first_name'],
                    ':middle_name'              => $data['middle_name'] !== '' ? $data['middle_name'] : null,
                    ':last_name'                => $data['last_name'],
                    ':gender'                   => $data['gender'] !== '' ? $data['gender'] : null,
                    ':date_of_birth'            => $data['date_of_birth'] !== '' ? $data['date_of_birth'] : null,
                    ':nationality'              => $data['nationality'] !== '' ? $data['nationality'] : null,
                    ':profile_photo'            => $photoPath,
                    ':email'                    => $data['email'],
                    ':mobile'                   => $data['mobile'],
                    ':alternate_mobile'         => $data['alternate_mobile'] !== '' ? $data['alternate_mobile'] : null,
                    ':whatsapp_number'          => $data['whatsapp_number'] !== '' ? $data['whatsapp_number'] : null,
                    ':address'                  => $data['address'],
                    ':city'                     => $data['city'],
                    ':state'                    => $data['state'],
                    ':country'                  => $data['country'],
                    ':pin_code'                 => $data['pin_code'],
                    ':company_name'             => $data['company_name'] !== '' ? $data['company_name'] : null,
                    ':designation'              => $data['designation'] !== '' ? $data['designation'] : null,
                    ':department'               => $data['department'] !== '' ? $data['department'] : null,
                    ':industry'                 => $data['industry'] !== '' ? $data['industry'] : null,
                    ':experience'               => $data['experience'],
                    ':website'                  => $data['website'] !== '' ? $data['website'] : null,
                    ':linkedin_url'             => $data['linkedin_url'] !== '' ? $data['linkedin_url'] : null,
                    ':professional_description' => $data['professional_description'] !== '' ? $data['professional_description'] : null,
                    ':profile_category'         => $data['profile_category'] !== '' ? $data['profile_category'] : null,
                    ':reference_source'         => $data['reference_source'] !== '' ? $data['reference_source'] : null,
                    ':additional_notes'         => $data['additional_notes'] !== '' ? $data['additional_notes'] : null,
                    ':status'                   => $status,
                    ':created_by'               => $adminId,
                    ':updated_by'               => $adminId,
                ]);

                $newId = (int)$pdo->lastInsertId();

                if (!empty($data['services'])) {
                    $svcStmt = $pdo->prepare('INSERT INTO profile_services (profile_id, service_name) VALUES (:pid, :svc)');
                    foreach ($data['services'] as $svc) {
                        $svcStmt->execute([':pid' => $newId, ':svc' => $svc]);
                    }
                }

                if (!empty($uploadedDocs)) {
                    $docStmt = $pdo->prepare(
                        'INSERT INTO profile_documents (profile_id, original_filename, stored_filename, file_path, file_type)
                         VALUES (:pid, :orig, :stored, :path, :type)'
                    );
                    foreach ($uploadedDocs as $doc) {
                        $docStmt->execute([
                            ':pid'    => $newId,
                            ':orig'   => $doc['original_filename'],
                            ':stored' => $doc['stored_filename'],
                            ':path'   => $doc['file_path'],
                            ':type'   => $doc['file_type'],
                        ]);
                    }
                }

                logActivity($pdo, $adminId, $newId, 'PROFILE_CREATED', sprintf('Admin created profile %s (%s %s).', $profileCode, $data['first_name'], $data['last_name']));
                $pdo->commit();

                setFlash('success', sprintf('Profile %s created successfully.', $profileCode));
                header('Location: ' . baseUrl('admin/view-profile.php?id=' . $newId));
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($photoPath) {
                    deleteStoredUpload($photoPath);
                }
                foreach ($uploadedDocs as $doc) {
                    deleteStoredUpload($doc['file_path']);
                }
                error_log('Admin add profile error: ' . $e->getMessage());
                $errors['system'] = 'Failed to create profile. Please try again.';
                $old = $_POST;
            }
        }
    }
}

$oldServices = is_array($old['services'] ?? null) ? $old['services'] : [];
$adminPageTitle = 'Add New Profile';
$adminActive = 'add-profile';
require_once __DIR__ . '/../includes/admin-sidebar.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger border-0 shadow-sm rounded-3">
        <div class="fw-bold mb-1">Please fix the following errors:</div>
        <ul class="mb-0 ps-3 small">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="<?= e(baseUrl('admin/add-profile.php')) ?>" enctype="multipart/form-data">
    <?= csrfField() ?>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h6 class="fw-bold text-navy mb-0">Personal Information</h6>
        </div>
        <div class="card-body p-4 row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">First Name <span class="text-danger">*</span></label>
                <input type="text" name="first_name" class="form-control" value="<?= e($old['first_name'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Middle Name</label>
                <input type="text" name="middle_name" class="form-control" value="<?= e($old['middle_name'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Last Name <span class="text-danger">*</span></label>
                <input type="text" name="last_name" class="form-control" value="<?= e($old['last_name'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Gender</label>
                <select name="gender" class="form-select">
                    <option value="">Select</option>
                    <?php foreach (getGenders() as $g): ?>
                        <option value="<?= e($g) ?>" <?= ($old['gender'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Date of Birth</label>
                <input type="date" name="date_of_birth" class="form-control" value="<?= e($old['date_of_birth'] ?? '') ?>" max="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Nationality</label>
                <input type="text" name="nationality" class="form-control" value="<?= e($old['nationality'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Initial Status</label>
                <select name="status" class="form-select">
                    <?php foreach (getProfileStatuses() as $st): ?>
                        <option value="<?= e($st) ?>" <?= ($old['status'] ?? 'Pending') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Profile Photo</label>
                <input type="file" name="profile_photo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h6 class="fw-bold text-navy mb-0">Contact Information</h6>
        </div>
        <div class="card-body p-4 row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" value="<?= e($old['email'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Mobile <span class="text-danger">*</span></label>
                <input type="tel" name="mobile" class="form-control" value="<?= e($old['mobile'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Alternative Mobile</label>
                <input type="tel" name="alternate_mobile" class="form-control" value="<?= e($old['alternate_mobile'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">WhatsApp Number</label>
                <input type="tel" name="whatsapp_number" class="form-control" value="<?= e($old['whatsapp_number'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Address <span class="text-danger">*</span></label>
                <textarea name="address" rows="2" class="form-control" required><?= e($old['address'] ?? '') ?></textarea>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">City <span class="text-danger">*</span></label>
                <input type="text" name="city" class="form-control" value="<?= e($old['city'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">State <span class="text-danger">*</span></label>
                <input type="text" name="state" class="form-control" value="<?= e($old['state'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Country <span class="text-danger">*</span></label>
                <input type="text" name="country" class="form-control" value="<?= e($old['country'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">PIN Code <span class="text-danger">*</span></label>
                <input type="text" name="pin_code" class="form-control" value="<?= e($old['pin_code'] ?? '') ?>" required>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h6 class="fw-bold text-navy mb-0">Professional &amp; Additional Information</h6>
        </div>
        <div class="card-body p-4 row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Company Name</label>
                <input type="text" name="company_name" class="form-control" value="<?= e($old['company_name'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Designation</label>
                <input type="text" name="designation" class="form-control" value="<?= e($old['designation'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Department</label>
                <input type="text" name="department" class="form-control" value="<?= e($old['department'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Industry</label>
                <select name="industry" class="form-select">
                    <option value="">Select</option>
                    <?php foreach (getIndustries() as $ind): ?>
                        <option value="<?= e($ind) ?>" <?= ($old['industry'] ?? '') === $ind ? 'selected' : '' ?>><?= e($ind) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Experience (Years)</label>
                <input type="number" step="0.5" min="0" max="80" name="experience" class="form-control" value="<?= e((string)($old['experience'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Profile Category</label>
                <select name="profile_category" class="form-select">
                    <option value="">Select</option>
                    <?php foreach (getProfileCategories() as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= ($old['profile_category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Reference Source</label>
                <select name="reference_source" class="form-select">
                    <option value="">Select</option>
                    <?php foreach (getReferenceSources() as $ref): ?>
                        <option value="<?= e($ref) ?>" <?= ($old['reference_source'] ?? '') === $ref ? 'selected' : '' ?>><?= e($ref) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Company Website</label>
                <input type="url" name="website" class="form-control" value="<?= e($old['website'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">LinkedIn URL</label>
                <input type="url" name="linkedin_url" class="form-control" value="<?= e($old['linkedin_url'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Professional Description</label>
                <textarea name="professional_description" rows="2" class="form-control"><?= e($old['professional_description'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold d-block">Services Required</label>
                <div class="row g-2">
                    <?php foreach (getAllowedServices() as $idx => $svc): ?>
                        <div class="col-md-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="services[]" value="<?= e($svc) ?>" id="add_svc_<?= $idx ?>" <?= in_array($svc, $oldServices, true) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="add_svc_<?= $idx ?>"><?= e($svc) ?></label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Additional Notes</label>
                <textarea name="additional_notes" rows="2" class="form-control"><?= e($old['additional_notes'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Supporting Documents</label>
                <input type="file" name="documents[]" multiple class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary-corporate px-4"><i class="bi bi-save me-2"></i>Create Profile</button>
        <a href="<?= e(baseUrl('admin/profiles.php')) ?>" class="btn btn-outline-secondary px-4">Cancel</a>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
