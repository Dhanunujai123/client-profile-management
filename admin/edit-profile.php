<?php
/**
 * Admin Edit Profile Page
 * Safely validates updates and never overwrites existing uploads until replacements succeed.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();
$pdo = getDBConnection();

$id = (int)($_GET['id'] ?? $_POST['profile_id'] ?? 0);
if ($id <= 0) {
    setFlash('danger', 'Invalid profile ID.');
    header('Location: ' . baseUrl('admin/profiles.php'));
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM profiles WHERE id = :id AND deleted_at IS NULL LIMIT 1');
$stmt->execute([':id' => $id]);
$profile = $stmt->fetch();

if (!$profile) {
    setFlash('warning', 'Profile not found.');
    header('Location: ' . baseUrl('admin/profiles.php'));
    exit;
}

$svcStmt = $pdo->prepare('SELECT service_name FROM profile_services WHERE profile_id = :id');
$svcStmt->execute([':id' => $id]);
$existingServices = $svcStmt->fetchAll(PDO::FETCH_COLUMN);

$docStmt = $pdo->prepare('SELECT id, original_filename, file_path, uploaded_at FROM profile_documents WHERE profile_id = :id ORDER BY uploaded_at DESC');
$docStmt->execute([':id' => $id]);
$existingDocs = $docStmt->fetchAll();

$errors = [];
$formValues = $profile;
$selectedServices = $existingServices;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['csrf'] = 'Invalid security token. Please try again.';
    } else {
        $validation = validateProfileData($_POST, false);
        $data = $validation['data'];
        $errors = $validation['errors'];

        $status = (string)($_POST['status'] ?? $profile['status']);
        if (!in_array($status, getProfileStatuses(), true)) {
            $errors['status'] = 'Invalid profile status.';
        }

        // Duplicate email check excluding current profile
        if (!isset($errors['email']) && $data['email'] !== '') {
            $dupStmt = $pdo->prepare('SELECT id FROM profiles WHERE email = :email AND id != :id AND deleted_at IS NULL LIMIT 1');
            $dupStmt->execute([':email' => $data['email'], ':id' => $id]);
            if ($dupStmt->fetch()) {
                $errors['email'] = 'Another active profile already uses this email address.';
            }
        }

        $newPhotoPath = null;
        $newUploadedDocs = [];

        if (empty($errors)) {
            $photoRes = handleProfilePhotoUpload($_FILES['profile_photo'] ?? null);
            if ($photoRes['error'] !== null) {
                $errors['profile_photo'] = $photoRes['error'];
            } else {
                $newPhotoPath = $photoRes['path'];
            }

            $docsRes = handleDocumentUploads($_FILES['documents'] ?? null);
            if (!empty($docsRes['errors'])) {
                $errors['documents'] = implode(' ', $docsRes['errors']);
            } else {
                $newUploadedDocs = $docsRes['files'];
            }
        }

        if (!empty($errors)) {
            // Rollback any newly uploaded files if validation failed
            if ($newPhotoPath) {
                deleteStoredUpload($newPhotoPath);
            }
            foreach ($newUploadedDocs as $doc) {
                deleteStoredUpload($doc['file_path']);
            }
            $formValues = array_merge($profile, $_POST);
            $selectedServices = is_array($_POST['services'] ?? null) ? $_POST['services'] : [];
        } else {
            try {
                $pdo->beginTransaction();
                $adminId = (int)$_SESSION['admin_id'];
                $finalPhotoPath = $newPhotoPath ?: $profile['profile_photo'];

                $updSql = 'UPDATE profiles SET
                    first_name = :first_name,
                    middle_name = :middle_name,
                    last_name = :last_name,
                    gender = :gender,
                    date_of_birth = :date_of_birth,
                    nationality = :nationality,
                    profile_photo = :profile_photo,
                    email = :email,
                    mobile = :mobile,
                    alternate_mobile = :alternate_mobile,
                    whatsapp_number = :whatsapp_number,
                    address = :address,
                    city = :city,
                    state = :state,
                    country = :country,
                    pin_code = :pin_code,
                    company_name = :company_name,
                    designation = :designation,
                    department = :department,
                    industry = :industry,
                    experience = :experience,
                    website = :website,
                    linkedin_url = :linkedin_url,
                    professional_description = :professional_description,
                    profile_category = :profile_category,
                    reference_source = :reference_source,
                    additional_notes = :additional_notes,
                    status = :status,
                    updated_by = :updated_by,
                    updated_at = NOW()
                WHERE id = :id AND deleted_at IS NULL';

                $updStmt = $pdo->prepare($updSql);
                $updStmt->execute([
                    ':first_name'               => $data['first_name'],
                    ':middle_name'              => $data['middle_name'] !== '' ? $data['middle_name'] : null,
                    ':last_name'                => $data['last_name'],
                    ':gender'                   => $data['gender'] !== '' ? $data['gender'] : null,
                    ':date_of_birth'            => $data['date_of_birth'] !== '' ? $data['date_of_birth'] : null,
                    ':nationality'              => $data['nationality'] !== '' ? $data['nationality'] : null,
                    ':profile_photo'            => $finalPhotoPath,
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
                    ':updated_by'               => $adminId,
                    ':id'                       => $id,
                ]);

                // Sync services
                $pdo->prepare('DELETE FROM profile_services WHERE profile_id = :pid')->execute([':pid' => $id]);
                if (!empty($data['services'])) {
                    $svcIns = $pdo->prepare('INSERT INTO profile_services (profile_id, service_name) VALUES (:pid, :svc)');
                    foreach ($data['services'] as $svc) {
                        $svcIns->execute([':pid' => $id, ':svc' => $svc]);
                    }
                }

                // Remove selected documents if requested
                $docsToRemove = [];
                if (!empty($_POST['remove_docs']) && is_array($_POST['remove_docs'])) {
                    $docIds = array_map('intval', $_POST['remove_docs']);
                    $docIds = array_filter($docIds, static fn(int $v): bool => $v > 0);
                    if (!empty($docIds)) {
                        $placeholders = implode(',', array_fill(0, count($docIds), '?'));
                        $fetchDel = $pdo->prepare("SELECT id, file_path FROM profile_documents WHERE profile_id = ? AND id IN ($placeholders)");
                        $fetchDel->execute(array_merge([$id], $docIds));
                        $docsToRemove = $fetchDel->fetchAll();

                        $delDoc = $pdo->prepare("DELETE FROM profile_documents WHERE profile_id = ? AND id IN ($placeholders)");
                        $delDoc->execute(array_merge([$id], $docIds));
                    }
                }

                // Insert newly uploaded documents
                if (!empty($newUploadedDocs)) {
                    $docIns = $pdo->prepare(
                        'INSERT INTO profile_documents (profile_id, original_filename, stored_filename, file_path, file_type)
                         VALUES (:pid, :orig, :stored, :path, :type)'
                    );
                    foreach ($newUploadedDocs as $doc) {
                        $docIns->execute([
                            ':pid'    => $id,
                            ':orig'   => $doc['original_filename'],
                            ':stored' => $doc['stored_filename'],
                            ':path'   => $doc['file_path'],
                            ':type'   => $doc['file_type'],
                        ]);
                    }
                }

                logActivity(
                    $pdo,
                    $adminId,
                    $id,
                    'PROFILE_UPDATED',
                    sprintf('Updated profile %s (%s %s).', $profile['profile_code'], $data['first_name'], $data['last_name'])
                );

                $pdo->commit();

                // Safely delete old photo and removed documents only after DB commit succeeds
                if ($newPhotoPath && !empty($profile['profile_photo'])) {
                    deleteStoredUpload($profile['profile_photo']);
                }
                foreach ($docsToRemove as $rem) {
                    deleteStoredUpload($rem['file_path']);
                }

                setFlash('success', sprintf('Profile %s updated successfully.', $profile['profile_code']));
                header('Location: ' . baseUrl('admin/view-profile.php?id=' . $id));
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($newPhotoPath) {
                    deleteStoredUpload($newPhotoPath);
                }
                foreach ($newUploadedDocs as $doc) {
                    deleteStoredUpload($doc['file_path']);
                }
                error_log('Profile update error: ' . $e->getMessage());
                $errors['system'] = 'An error occurred while updating the profile.';
                $formValues = array_merge($profile, $_POST);
            }
        }
    }
}

$adminPageTitle = 'Edit Profile: ' . $profile['profile_code'];
$adminActive = 'profiles';
require_once __DIR__ . '/../includes/admin-sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <a href="<?= e(baseUrl('admin/view-profile.php?id=' . $id)) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Profile
    </a>
    <span class="badge bg-light text-navy border px-3 py-2"><?= e($profile['profile_code']) ?></span>
</div>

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

<form method="POST" action="<?= e(baseUrl('admin/edit-profile.php?id=' . $id)) ?>" enctype="multipart/form-data">
    <?= csrfField() ?>
    <input type="hidden" name="profile_id" value="<?= $id ?>">

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h6 class="fw-bold text-navy mb-0">Personal Information</h6>
        </div>
        <div class="card-body p-4 row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">First Name <span class="text-danger">*</span></label>
                <input type="text" name="first_name" class="form-control" value="<?= e($formValues['first_name'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Middle Name</label>
                <input type="text" name="middle_name" class="form-control" value="<?= e($formValues['middle_name'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Last Name <span class="text-danger">*</span></label>
                <input type="text" name="last_name" class="form-control" value="<?= e($formValues['last_name'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Gender</label>
                <select name="gender" class="form-select">
                    <option value="">Select</option>
                    <?php foreach (getGenders() as $g): ?>
                        <option value="<?= e($g) ?>" <?= ($formValues['gender'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Date of Birth</label>
                <input type="date" name="date_of_birth" class="form-control" value="<?= e($formValues['date_of_birth'] ?? '') ?>" max="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Nationality</label>
                <input type="text" name="nationality" class="form-control" value="<?= e($formValues['nationality'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Profile Status</label>
                <select name="status" class="form-select">
                    <?php foreach (getProfileStatuses() as $st): ?>
                        <option value="<?= e($st) ?>" <?= ($formValues['status'] ?? '') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Replace Profile Photo</label>
                <input type="file" name="profile_photo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                <?php if (!empty($profile['profile_photo'])): ?>
                    <div class="mt-2 d-flex align-items-center gap-2 small text-muted">
                        <img src="<?= e(baseUrl($profile['profile_photo'])) ?>" alt="Current Photo" class="rounded-circle object-fit-cover border" width="36" height="36">
                        <span>Current photo will be kept unless replaced.</span>
                    </div>
                <?php endif; ?>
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
                <input type="email" name="email" class="form-control" value="<?= e($formValues['email'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Mobile <span class="text-danger">*</span></label>
                <input type="tel" name="mobile" class="form-control" value="<?= e($formValues['mobile'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Alternative Mobile</label>
                <input type="tel" name="alternate_mobile" class="form-control" value="<?= e($formValues['alternate_mobile'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">WhatsApp Number</label>
                <input type="tel" name="whatsapp_number" class="form-control" value="<?= e($formValues['whatsapp_number'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Address <span class="text-danger">*</span></label>
                <textarea name="address" rows="2" class="form-control" required><?= e($formValues['address'] ?? '') ?></textarea>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">City <span class="text-danger">*</span></label>
                <input type="text" name="city" class="form-control" value="<?= e($formValues['city'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">State <span class="text-danger">*</span></label>
                <input type="text" name="state" class="form-control" value="<?= e($formValues['state'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Country <span class="text-danger">*</span></label>
                <input type="text" name="country" class="form-control" value="<?= e($formValues['country'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">PIN Code <span class="text-danger">*</span></label>
                <input type="text" name="pin_code" class="form-control" value="<?= e($formValues['pin_code'] ?? '') ?>" required>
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
                <input type="text" name="company_name" class="form-control" value="<?= e($formValues['company_name'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Designation</label>
                <input type="text" name="designation" class="form-control" value="<?= e($formValues['designation'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Department</label>
                <input type="text" name="department" class="form-control" value="<?= e($formValues['department'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Industry</label>
                <select name="industry" class="form-select">
                    <option value="">Select</option>
                    <?php foreach (getIndustries() as $ind): ?>
                        <option value="<?= e($ind) ?>" <?= ($formValues['industry'] ?? '') === $ind ? 'selected' : '' ?>><?= e($ind) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Experience (Years)</label>
                <input type="number" step="0.5" min="0" max="80" name="experience" class="form-control" value="<?= e((string)($formValues['experience'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Profile Category</label>
                <select name="profile_category" class="form-select">
                    <option value="">Select</option>
                    <?php foreach (getProfileCategories() as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= ($formValues['profile_category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Reference Source</label>
                <select name="reference_source" class="form-select">
                    <option value="">Select</option>
                    <?php foreach (getReferenceSources() as $ref): ?>
                        <option value="<?= e($ref) ?>" <?= ($formValues['reference_source'] ?? '') === $ref ? 'selected' : '' ?>><?= e($ref) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Company Website</label>
                <input type="url" name="website" class="form-control" value="<?= e($formValues['website'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">LinkedIn URL</label>
                <input type="url" name="linkedin_url" class="form-control" value="<?= e($formValues['linkedin_url'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Professional Description</label>
                <textarea name="professional_description" rows="2" class="form-control"><?= e($formValues['professional_description'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold d-block">Services Required</label>
                <div class="row g-2">
                    <?php foreach (getAllowedServices() as $idx => $svc): ?>
                        <div class="col-md-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="services[]" value="<?= e($svc) ?>" id="edit_svc_<?= $idx ?>" <?= in_array($svc, $selectedServices, true) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="edit_svc_<?= $idx ?>"><?= e($svc) ?></label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Additional Notes</label>
                <textarea name="additional_notes" rows="2" class="form-control"><?= e($formValues['additional_notes'] ?? '') ?></textarea>
            </div>

            <?php if (!empty($existingDocs)): ?>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Existing Supporting Documents (Check to Remove)</label>
                    <div class="border rounded-3 p-3 bg-light">
                        <?php foreach ($existingDocs as $doc): ?>
                            <div class="form-check small mb-1">
                                <input class="form-check-input" type="checkbox" name="remove_docs[]" value="<?= (int)$doc['id'] ?>" id="rem_doc_<?= (int)$doc['id'] ?>">
                                <label class="form-check-label" for="rem_doc_<?= (int)$doc['id'] ?>">
                                    Remove: <strong><?= e($doc['original_filename']) ?></strong>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="col-12">
                <label class="form-label small fw-semibold">Add Supporting Documents</label>
                <input type="file" name="documents[]" multiple class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary-corporate px-4"><i class="bi bi-check-lg me-2"></i>Save Changes</button>
        <a href="<?= e(baseUrl('admin/view-profile.php?id=' . $id)) ?>" class="btn btn-outline-secondary px-4">Cancel</a>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
