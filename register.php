<?php
/**
 * Public Client Profile Registration Form
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

startSecureSession();

// One-time submission token to prevent accidental duplicate form posts
if (empty($_SESSION['form_submission_token'])) {
    $_SESSION['form_submission_token'] = bin2hex(random_bytes(16));
}

$errors = $_SESSION['reg_errors'] ?? [];
$old = $_SESSION['reg_old'] ?? [];
unset($_SESSION['reg_errors'], $_SESSION['reg_old']);

$oldServices = is_array($old['services'] ?? null) ? $old['services'] : [];

$pageTitle = 'Register Profile';
$activePage = 'register';
require_once __DIR__ . '/includes/header.php';
?>

<section class="py-4 bg-light-corporate border-bottom">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div>
                <h1 class="h2 fw-bold text-navy mb-1">Client Profile Registration</h1>
                <p class="text-secondary mb-0 small">Complete all required fields (<span class="text-danger">*</span>) across the five sections below to receive your unique Profile ID.</p>
            </div>
            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill align-self-start">
                <i class="bi bi-lock-fill me-1"></i>256-Bit Encrypted Submission
            </span>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4" role="alert">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please correct the following errors:</div>
                <ul class="mb-0 ps-3 small">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form id="clientRegistrationForm" action="<?= e(baseUrl('submit.php')) ?>" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="submission_token" value="<?= e($_SESSION['form_submission_token']) ?>">

            <!-- Section 1: Personal Information -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="fw-bold text-navy mb-0"><i class="bi bi-person-badge text-accent me-2"></i>Section 1: Personal Information</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="first_name" class="form-label fw-semibold">First Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['first_name']) ? 'is-invalid' : '' ?>" id="first_name" name="first_name" value="<?= e($old['first_name'] ?? '') ?>" maxlength="80" required>
                            <div class="invalid-feedback"><?= e($errors['first_name'] ?? 'First Name is required.') ?></div>
                        </div>
                        <div class="col-md-4">
                            <label for="middle_name" class="form-label fw-semibold">Middle Name</label>
                            <input type="text" class="form-control" id="middle_name" name="middle_name" value="<?= e($old['middle_name'] ?? '') ?>" maxlength="80">
                        </div>
                        <div class="col-md-4">
                            <label for="last_name" class="form-label fw-semibold">Last Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['last_name']) ? 'is-invalid' : '' ?>" id="last_name" name="last_name" value="<?= e($old['last_name'] ?? '') ?>" maxlength="80" required>
                            <div class="invalid-feedback"><?= e($errors['last_name'] ?? 'Last Name is required.') ?></div>
                        </div>
                        <div class="col-md-4">
                            <label for="gender" class="form-label fw-semibold">Gender</label>
                            <select class="form-select <?= isset($errors['gender']) ? 'is-invalid' : '' ?>" id="gender" name="gender">
                                <option value="">Select Gender</option>
                                <?php foreach (getGenders() as $g): ?>
                                    <option value="<?= e($g) ?>" <?= ($old['gender'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= e($errors['gender'] ?? '') ?></div>
                        </div>
                        <div class="col-md-4">
                            <label for="date_of_birth" class="form-label fw-semibold">Date of Birth</label>
                            <input type="date" class="form-control <?= isset($errors['date_of_birth']) ? 'is-invalid' : '' ?>" id="date_of_birth" name="date_of_birth" value="<?= e($old['date_of_birth'] ?? '') ?>" max="<?= date('Y-m-d') ?>">
                            <div class="invalid-feedback"><?= e($errors['date_of_birth'] ?? '') ?></div>
                        </div>
                        <div class="col-md-4">
                            <label for="nationality" class="form-label fw-semibold">Nationality</label>
                            <input type="text" class="form-control" id="nationality" name="nationality" value="<?= e($old['nationality'] ?? '') ?>" maxlength="80" placeholder="e.g., American, Indian, British">
                        </div>
                        <div class="col-md-6">
                            <label for="profile_photo" class="form-label fw-semibold">Profile Photo</label>
                            <input type="file" class="form-control <?= isset($errors['profile_photo']) ? 'is-invalid' : '' ?>" id="profile_photo" name="profile_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            <div class="form-text">Optional. Allowed formats: JPG, JPEG, PNG, WEBP (Max 2 MB).</div>
                            <div class="invalid-feedback"><?= e($errors['profile_photo'] ?? '') ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 2: Contact Information -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="fw-bold text-navy mb-0"><i class="bi bi-envelope-at text-accent me-2"></i>Section 2: Contact Information</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" maxlength="150" required>
                            <div class="invalid-feedback"><?= e($errors['email'] ?? 'Please provide a valid email address.') ?></div>
                        </div>
                        <div class="col-md-6">
                            <label for="mobile" class="form-label fw-semibold">Mobile Number <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>" id="mobile" name="mobile" value="<?= e($old['mobile'] ?? '') ?>" maxlength="30" placeholder="+1 555 123 4567" required>
                            <div class="invalid-feedback"><?= e($errors['mobile'] ?? 'Please provide a valid mobile number.') ?></div>
                        </div>
                        <div class="col-md-6">
                            <label for="alternate_mobile" class="form-label fw-semibold">Alternative Mobile Number</label>
                            <input type="tel" class="form-control <?= isset($errors['alternate_mobile']) ? 'is-invalid' : '' ?>" id="alternate_mobile" name="alternate_mobile" value="<?= e($old['alternate_mobile'] ?? '') ?>" maxlength="30">
                            <div class="invalid-feedback"><?= e($errors['alternate_mobile'] ?? '') ?></div>
                        </div>
                        <div class="col-md-6">
                            <label for="whatsapp_number" class="form-label fw-semibold">WhatsApp Number</label>
                            <input type="tel" class="form-control <?= isset($errors['whatsapp_number']) ? 'is-invalid' : '' ?>" id="whatsapp_number" name="whatsapp_number" value="<?= e($old['whatsapp_number'] ?? '') ?>" maxlength="30">
                            <div class="invalid-feedback"><?= e($errors['whatsapp_number'] ?? '') ?></div>
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label fw-semibold">Street Address <span class="text-danger">*</span></label>
                            <textarea class="form-control <?= isset($errors['address']) ? 'is-invalid' : '' ?>" id="address" name="address" rows="2" required><?= e($old['address'] ?? '') ?></textarea>
                            <div class="invalid-feedback"><?= e($errors['address'] ?? 'Address is required.') ?></div>
                        </div>
                        <div class="col-md-3">
                            <label for="city" class="form-label fw-semibold">City <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['city']) ? 'is-invalid' : '' ?>" id="city" name="city" value="<?= e($old['city'] ?? '') ?>" maxlength="100" required>
                            <div class="invalid-feedback"><?= e($errors['city'] ?? 'City is required.') ?></div>
                        </div>
                        <div class="col-md-3">
                            <label for="state" class="form-label fw-semibold">State / Province <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['state']) ? 'is-invalid' : '' ?>" id="state" name="state" value="<?= e($old['state'] ?? '') ?>" maxlength="100" required>
                            <div class="invalid-feedback"><?= e($errors['state'] ?? 'State is required.') ?></div>
                        </div>
                        <div class="col-md-3">
                            <label for="country" class="form-label fw-semibold">Country <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['country']) ? 'is-invalid' : '' ?>" id="country" name="country" value="<?= e($old['country'] ?? '') ?>" maxlength="100" required>
                            <div class="invalid-feedback"><?= e($errors['country'] ?? 'Country is required.') ?></div>
                        </div>
                        <div class="col-md-3">
                            <label for="pin_code" class="form-label fw-semibold">PIN / Postal Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['pin_code']) ? 'is-invalid' : '' ?>" id="pin_code" name="pin_code" value="<?= e($old['pin_code'] ?? '') ?>" maxlength="20" required>
                            <div class="invalid-feedback"><?= e($errors['pin_code'] ?? 'PIN Code is required.') ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 3: Professional Information -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="fw-bold text-navy mb-0"><i class="bi bi-briefcase text-accent me-2"></i>Section 3: Professional Information</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="company_name" class="form-label fw-semibold">Company Name</label>
                            <input type="text" class="form-control" id="company_name" name="company_name" value="<?= e($old['company_name'] ?? '') ?>" maxlength="150">
                        </div>
                        <div class="col-md-6">
                            <label for="designation" class="form-label fw-semibold">Job Title / Designation</label>
                            <input type="text" class="form-control" id="designation" name="designation" value="<?= e($old['designation'] ?? '') ?>" maxlength="120">
                        </div>
                        <div class="col-md-4">
                            <label for="department" class="form-label fw-semibold">Department</label>
                            <input type="text" class="form-control" id="department" name="department" value="<?= e($old['department'] ?? '') ?>" maxlength="120">
                        </div>
                        <div class="col-md-4">
                            <label for="industry" class="form-label fw-semibold">Industry</label>
                            <select class="form-select" id="industry" name="industry">
                                <option value="">Select Industry</option>
                                <?php foreach (getIndustries() as $ind): ?>
                                    <option value="<?= e($ind) ?>" <?= ($old['industry'] ?? '') === $ind ? 'selected' : '' ?>><?= e($ind) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="experience" class="form-label fw-semibold">Years of Experience</label>
                            <input type="number" step="0.5" min="0" max="80" class="form-control <?= isset($errors['experience']) ? 'is-invalid' : '' ?>" id="experience" name="experience" value="<?= e((string)($old['experience'] ?? '')) ?>" placeholder="e.g., 5">
                            <div class="invalid-feedback"><?= e($errors['experience'] ?? '') ?></div>
                        </div>
                        <div class="col-md-6">
                            <label for="website" class="form-label fw-semibold">Company Website</label>
                            <input type="url" class="form-control <?= isset($errors['website']) ? 'is-invalid' : '' ?>" id="website" name="website" value="<?= e($old['website'] ?? '') ?>" placeholder="https://example.com">
                            <div class="invalid-feedback"><?= e($errors['website'] ?? '') ?></div>
                        </div>
                        <div class="col-md-6">
                            <label for="linkedin_url" class="form-label fw-semibold">LinkedIn Profile URL</label>
                            <input type="url" class="form-control <?= isset($errors['linkedin_url']) ? 'is-invalid' : '' ?>" id="linkedin_url" name="linkedin_url" value="<?= e($old['linkedin_url'] ?? '') ?>" placeholder="https://linkedin.com/in/username">
                            <div class="invalid-feedback"><?= e($errors['linkedin_url'] ?? '') ?></div>
                        </div>
                        <div class="col-12">
                            <label for="professional_description" class="form-label fw-semibold">Professional Description</label>
                            <textarea class="form-control" id="professional_description" name="professional_description" rows="3" placeholder="Brief summary of your role, expertise, or organization..."><?= e($old['professional_description'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 4: Additional Information -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="fw-bold text-navy mb-0"><i class="bi bi-sliders text-accent me-2"></i>Section 4: Additional Information</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="profile_category" class="form-label fw-semibold">Profile Category</label>
                            <select class="form-select" id="profile_category" name="profile_category">
                                <option value="">Select Category</option>
                                <?php foreach (getProfileCategories() as $cat): ?>
                                    <option value="<?= e($cat) ?>" <?= ($old['profile_category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="reference_source" class="form-label fw-semibold">Reference Source</label>
                            <select class="form-select" id="reference_source" name="reference_source">
                                <option value="">How did you hear about us?</option>
                                <?php foreach (getReferenceSources() as $ref): ?>
                                    <option value="<?= e($ref) ?>" <?= ($old['reference_source'] ?? '') === $ref ? 'selected' : '' ?>><?= e($ref) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold d-block">Services Required (Select all that apply)</label>
                            <div class="row g-2">
                                <?php foreach (getAllowedServices() as $idx => $svc): ?>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="form-check p-2 border rounded-3 bg-light-corporate">
                                            <input class="form-check-input ms-1" type="checkbox" name="services[]" value="<?= e($svc) ?>" id="svc_<?= $idx ?>" <?= in_array($svc, $oldServices, true) ? 'checked' : '' ?>>
                                            <label class="form-check-label ms-2 small fw-medium" for="svc_<?= $idx ?>">
                                                <?= e($svc) ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="additional_notes" class="form-label fw-semibold">Additional Notes</label>
                            <textarea class="form-control" id="additional_notes" name="additional_notes" rows="3" placeholder="Any specific requirements, timelines, or comments..."><?= e($old['additional_notes'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label for="documents" class="form-label fw-semibold">Supporting Documents</label>
                            <input type="file" class="form-control <?= isset($errors['documents']) ? 'is-invalid' : '' ?>" id="documents" name="documents[]" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                            <div class="form-text">Optional. Upload up to 5 files (PDF, DOC, DOCX, JPG, PNG; max 5 MB each).</div>
                            <div class="invalid-feedback"><?= e($errors['documents'] ?? '') ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 5: Consent -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="fw-bold text-navy mb-0"><i class="bi bi-check2-square text-accent me-2"></i>Section 5: Consent &amp; Submission</h5>
                </div>
                <div class="card-body p-4">
                    <div class="form-check mb-3">
                        <input class="form-check-input <?= isset($errors['privacy_consent']) ? 'is-invalid' : '' ?>" type="checkbox" value="1" id="privacy_consent" name="privacy_consent" required>
                        <label class="form-check-label" for="privacy_consent">
                            I have read and accept the <strong>Privacy Policy</strong> and confirm that the information provided is accurate. <span class="text-danger">*</span>
                        </label>
                        <div class="invalid-feedback"><?= e($errors['privacy_consent'] ?? 'You must accept the Privacy Policy.') ?></div>
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input <?= isset($errors['storage_consent']) ? 'is-invalid' : '' ?>" type="checkbox" value="1" id="storage_consent" name="storage_consent" required>
                        <label class="form-check-label" for="storage_consent">
                            I consent to ApexClient storing and processing my submitted profile information and supporting documents for onboarding and administrative review. <span class="text-danger">*</span>
                        </label>
                        <div class="invalid-feedback"><?= e($errors['storage_consent'] ?? 'Consent to store information is required.') ?></div>
                    </div>
                    <div class="d-flex flex-wrap gap-3 align-items-center">
                        <button type="submit" id="submitProfileBtn" class="btn btn-primary-corporate btn-lg px-5 py-2">
                            <i class="bi bi-send-check me-2"></i>Submit Profile Registration
                        </button>
                        <button type="reset" class="btn btn-outline-secondary btn-lg px-4 py-2">Reset Form</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
