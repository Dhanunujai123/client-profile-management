<?php
/**
 * Shared Application Helpers, Validation, File Uploads, and Logging
 */

declare(strict_types=1);

/**
 * Escapes output safely for HTML context.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Returns the application root directory on disk.
 */
function appRootPath(): string
{
    return dirname(__DIR__);
}

/**
 * Computes a relative or root-anchored URL path that works both in XAMPP subfolders
 * (e.g. /profile-management/) and virtual host roots (/).
 */
function baseUrl(string $path = ''): string
{
    static $base = null;

    if ($base === null) {
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        $appRoot = realpath(appRootPath());

        if ($docRoot && $appRoot) {
            $docRootNorm = str_replace('\\', '/', rtrim($docRoot, '/\\'));
            $appRootNorm = str_replace('\\', '/', rtrim($appRoot, '/\\'));

            if (stripos($appRootNorm, $docRootNorm) === 0) {
                $rel = substr($appRootNorm, strlen($docRootNorm));
                $base = '/' . trim($rel, '/');
                if ($base === '/') {
                    $base = '';
                }
            } else {
                $base = '';
            }
        } else {
            $base = '';
        }
    }

    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $cleanPath;
}

/**
 * Stores a one-time flash notification in the session.
 */
function setFlash(string $type, string $message): void
{
    startSecureSession();
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieves and clears the current flash notification.
 */
function getFlash(): ?array
{
    startSecureSession();
    if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Option lists used across registration, editing, and filtering.
 */
function getGenders(): array
{
    return ['Male', 'Female', 'Other', 'Prefer not to say'];
}

function getProfileCategories(): array
{
    return [
        'Individual Client',
        'Startup / Founder',
        'SME / Corporate',
        'Enterprise Partner',
        'Consultant / Freelancer',
        'Government / Non-Profit',
    ];
}

function getIndustries(): array
{
    return [
        'Information Technology',
        'Finance & Banking',
        'Healthcare & Life Sciences',
        'Manufacturing & Engineering',
        'Retail & E-Commerce',
        'Education & Training',
        'Real Estate & Construction',
        'Media & Marketing',
        'Legal & Advisory',
        'Logistics & Supply Chain',
        'Other',
    ];
}

function getAllowedServices(): array
{
    return [
        'Business Consulting',
        'Digital Transformation',
        'Software & Web Development',
        'Cloud & Infrastructure',
        'Financial & Tax Advisory',
        'Legal & Compliance',
        'Brand & Marketing Strategy',
        'HR & Talent Solutions',
        'Managed Support',
    ];
}

function getReferenceSources(): array
{
    return [
        'Google / Search Engine',
        'LinkedIn',
        'Client Referral',
        'Industry Event / Conference',
        'Social Media',
        'Direct Outreach',
        'Other',
    ];
}

function getProfileStatuses(): array
{
    return ['Pending', 'Approved', 'Rejected'];
}

/**
 * Returns Bootstrap badge classes for a profile status.
 */
function statusBadgeClass(string $status): string
{
    return match ($status) {
        'Approved' => 'badge-status-approved',
        'Rejected' => 'badge-status-rejected',
        default    => 'badge-status-pending',
    };
}

/**
 * Generates a unique Profile ID such as PRF-2026-84921.
 */
function generateUniqueProfileCode(PDO $pdo): string
{
    $year = date('Y');
    $stmt = $pdo->prepare('SELECT id FROM profiles WHERE profile_code = :code LIMIT 1');

    for ($i = 0; $i < 15; $i++) {
        $random = strtoupper(bin2hex(random_bytes(3)));
        $code = sprintf('PRF-%s-%s', $year, substr($random, 0, 5));
        $stmt->execute([':code' => $code]);
        if (!$stmt->fetch()) {
            return $code;
        }
    }

    return sprintf('PRF-%s-%s', $year, strtoupper(substr(bin2hex(random_bytes(4)), 0, 7)));
}

/**
 * Validates and normalizes profile form input.
 * Returns ['data' => array, 'errors' => array].
 */
function validateProfileData(array $input, bool $isPublicSubmission = true): array
{
    $errors = [];

    $clean = static fn(string $key, int $maxLen = 255): string =>
        mb_substr(trim((string)($input[$key] ?? '')), 0, $maxLen);

    $data = [
        'first_name'               => $clean('first_name', 80),
        'middle_name'              => $clean('middle_name', 80),
        'last_name'                => $clean('last_name', 80),
        'gender'                   => $clean('gender', 30),
        'date_of_birth'            => $clean('date_of_birth', 20),
        'nationality'              => $clean('nationality', 80),
        'email'                    => strtolower($clean('email', 150)),
        'mobile'                   => $clean('mobile', 30),
        'alternate_mobile'         => $clean('alternate_mobile', 30),
        'whatsapp_number'          => $clean('whatsapp_number', 30),
        'address'                  => $clean('address', 1000),
        'city'                     => $clean('city', 100),
        'state'                    => $clean('state', 100),
        'country'                  => $clean('country', 100),
        'pin_code'                 => $clean('pin_code', 20),
        'company_name'             => $clean('company_name', 150),
        'designation'              => $clean('designation', 120),
        'department'               => $clean('department', 120),
        'industry'                 => $clean('industry', 120),
        'experience'               => $clean('experience', 10),
        'website'                  => $clean('website', 255),
        'linkedin_url'             => $clean('linkedin_url', 255),
        'professional_description' => $clean('professional_description', 2000),
        'profile_category'         => $clean('profile_category', 100),
        'reference_source'         => $clean('reference_source', 100),
        'additional_notes'         => $clean('additional_notes', 2000),
        'services'                 => [],
    ];

    // Required personal & contact fields
    $requiredFields = [
        'first_name' => 'First Name',
        'last_name'  => 'Last Name',
        'email'      => 'Email Address',
        'mobile'     => 'Mobile Number',
        'address'    => 'Address',
        'city'       => 'City',
        'state'      => 'State',
        'country'    => 'Country',
        'pin_code'   => 'PIN / Postal Code',
    ];

    foreach ($requiredFields as $field => $label) {
        if ($data[$field] === '') {
            $errors[$field] = $label . ' is required.';
        }
    }

    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    $phoneRegex = '/^\+?[0-9\s\-()]{7,20}$/';
    if ($data['mobile'] !== '' && !preg_match($phoneRegex, $data['mobile'])) {
        $errors['mobile'] = 'Please enter a valid mobile number (7–20 digits).';
    }
    if ($data['alternate_mobile'] !== '' && !preg_match($phoneRegex, $data['alternate_mobile'])) {
        $errors['alternate_mobile'] = 'Please enter a valid alternative mobile number.';
    }
    if ($data['whatsapp_number'] !== '' && !preg_match($phoneRegex, $data['whatsapp_number'])) {
        $errors['whatsapp_number'] = 'Please enter a valid WhatsApp number.';
    }

    if ($data['gender'] !== '' && !in_array($data['gender'], getGenders(), true)) {
        $errors['gender'] = 'Please select a valid gender option.';
    }

    if ($data['date_of_birth'] !== '') {
        $dob = DateTimeImmutable::createFromFormat('Y-m-d', $data['date_of_birth']);
        if (!$dob || $dob->format('Y-m-d') !== $data['date_of_birth']) {
            $errors['date_of_birth'] = 'Please enter a valid Date of Birth.';
        } elseif ($dob > new DateTimeImmutable('today')) {
            $errors['date_of_birth'] = 'Date of Birth cannot be in the future.';
        }
    }

    if ($data['experience'] !== '') {
        if (!is_numeric($data['experience']) || (float)$data['experience'] < 0 || (float)$data['experience'] > 80) {
            $errors['experience'] = 'Years of experience must be between 0 and 80.';
        } else {
            $data['experience'] = number_format((float)$data['experience'], 1, '.', '');
        }
    } else {
        $data['experience'] = null;
    }

    foreach (['website' => 'Company Website', 'linkedin_url' => 'LinkedIn Profile URL'] as $urlField => $urlLabel) {
        if ($data[$urlField] !== '') {
            if (!filter_var($data[$urlField], FILTER_VALIDATE_URL)) {
                $errors[$urlField] = $urlLabel . ' must be a valid URL (including https://).';
            } else {
                $scheme = strtolower((string)parse_url($data[$urlField], PHP_URL_SCHEME));
                if (!in_array($scheme, ['http', 'https'], true)) {
                    $errors[$urlField] = $urlLabel . ' must start with http:// or https://.';
                }
            }
        }
    }

    // Validate multi-select services against allowlist
    if (!empty($input['services']) && is_array($input['services'])) {
        $allowedServices = getAllowedServices();
        foreach ($input['services'] as $service) {
            $service = trim((string)$service);
            if (in_array($service, $allowedServices, true)) {
                $data['services'][] = $service;
            }
        }
        $data['services'] = array_values(array_unique($data['services']));
    }

    if ($isPublicSubmission) {
        if (empty($input['privacy_consent'])) {
            $errors['privacy_consent'] = 'You must accept the Privacy Policy to continue.';
        }
        if (empty($input['storage_consent'])) {
            $errors['storage_consent'] = 'You must consent to storing your submitted information.';
        }
    }

    return [
        'data'   => $data,
        'errors' => $errors,
    ];
}

/**
 * Validates and safely stores a profile photo upload.
 * Returns ['path' => ?string, 'error' => ?string].
 */
function handleProfilePhotoUpload(?array $file): array
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['path' => null, 'error' => 'Profile photo upload failed. Please try again.'];
    }

    $maxBytes = 2 * 1024 * 1024; // 2 MB
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['path' => null, 'error' => 'Profile photo must not exceed 2 MB.'];
    }

    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowedExts, true)) {
        return ['path' => null, 'error' => 'Profile photo must be a JPG, JPEG, PNG, or WEBP image.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['path' => null, 'error' => 'Invalid image file content detected for profile photo.'];
    }

    $uploadDir = appRootPath() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profiles';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return ['path' => null, 'error' => 'Unable to prepare profile photo storage directory.'];
    }

    $storedName = bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime];
    $destPath = $uploadDir . DIRECTORY_SEPARATOR . $storedName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['path' => null, 'error' => 'Failed to save uploaded profile photo.'];
    }

    return ['path' => 'uploads/profiles/' . $storedName, 'error' => null];
}

/**
 * Validates and safely stores supporting document uploads (up to 5 files, 5 MB each).
 * Returns ['files' => array, 'errors' => array].
 */
function handleDocumentUploads(?array $files): array
{
    $savedFiles = [];
    $errors = [];

    if (!$files || empty($files['name'])) {
        return ['files' => [], 'errors' => []];
    }

    $names = is_array($files['name']) ? $files['name'] : [$files['name']];
    $tmpNames = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
    $errCodes = is_array($files['error']) ? $files['error'] : [$files['error']];
    $sizes = is_array($files['size']) ? $files['size'] : [$files['size']];

    $nonEmptyCount = 0;
    foreach ($errCodes as $code) {
        if ((int)$code !== UPLOAD_ERR_NO_FILE) {
            $nonEmptyCount++;
        }
    }

    if ($nonEmptyCount === 0) {
        return ['files' => [], 'errors' => []];
    }

    if ($nonEmptyCount > 5) {
        return ['files' => [], 'errors' => ['You can upload a maximum of 5 supporting documents at once.']];
    }

    $maxBytes = 5 * 1024 * 1024; // 5 MB
    $allowedExts = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
    $allowedMimes = [
        'application/pdf'                                                         => 'pdf',
        'application/msword'                                                      => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'image/jpeg'                                                              => 'jpg',
        'image/png'                                                               => 'png',
    ];

    $uploadDir = appRootPath() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'documents';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return ['files' => [], 'errors' => ['Unable to prepare document storage directory.']];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    foreach ($names as $idx => $origName) {
        $errCode = (int)($errCodes[$idx] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $safeOrigName = basename((string)$origName);
        if ($errCode !== UPLOAD_ERR_OK) {
            $errors[] = sprintf('Document "%s" failed to upload.', $safeOrigName);
            continue;
        }

        if ((int)($sizes[$idx] ?? 0) > $maxBytes) {
            $errors[] = sprintf('Document "%s" exceeds the 5 MB size limit.', $safeOrigName);
            continue;
        }

        $ext = strtolower(pathinfo($safeOrigName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            $errors[] = sprintf('Document "%s" has an unsupported file extension. Allowed: PDF, DOC, DOCX, JPG, PNG.', $safeOrigName);
            continue;
        }

        $mime = $finfo->file($tmpNames[$idx]);
        if (!isset($allowedMimes[$mime])) {
            $errors[] = sprintf('Document "%s" failed MIME type verification.', $safeOrigName);
            continue;
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $uploadDir . DIRECTORY_SEPARATOR . $storedName;

        if (!move_uploaded_file($tmpNames[$idx], $destPath)) {
            $errors[] = sprintf('Failed to store document "%s".', $safeOrigName);
            continue;
        }

        $savedFiles[] = [
            'original_filename' => mb_substr($safeOrigName, 0, 255),
            'stored_filename'   => $storedName,
            'file_path'         => 'uploads/documents/' . $storedName,
            'file_type'         => $mime,
        ];
    }

    // Roll back saved files in this batch if any validation error occurred
    if (!empty($errors)) {
        foreach ($savedFiles as $saved) {
            $full = appRootPath() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $saved['file_path']);
            if (is_file($full)) {
                @unlink($full);
            }
        }
        $savedFiles = [];
    }

    return ['files' => $savedFiles, 'errors' => $errors];
}

/**
 * Deletes a stored file safely if it resides inside the uploads directory.
 */
function deleteStoredUpload(?string $relativePath): void
{
    if (!$relativePath) {
        return;
    }
    $uploadsRoot = realpath(appRootPath() . DIRECTORY_SEPARATOR . 'uploads');
    $target = realpath(appRootPath() . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath));

    if ($uploadsRoot && $target && str_starts_with($target, $uploadsRoot) && is_file($target)) {
        @unlink($target);
    }
}

/**
 * Writes an entry to the activity_logs table.
 */
function logActivity(PDO $pdo, ?int $adminId, ?int $profileId, string $action, string $description): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs (admin_id, profile_id, action, description)
         VALUES (:admin_id, :profile_id, :action, :description)'
    );
    $stmt->execute([
        ':admin_id'    => $adminId,
        ':profile_id'  => $profileId,
        ':action'      => mb_substr($action, 0, 80),
        ':description' => $description,
    ]);
}

/**
 * Formats a MySQL DATETIME string for human display.
 */
function formatDateTime(?string $dt, string $format = 'M d, Y h:i A'): string
{
    if (!$dt) {
        return '—';
    }
    try {
        return (new DateTimeImmutable($dt))->format($format);
    } catch (Exception) {
        return $dt;
    }
}

/**
 * Neutralizes CSV formula injection for spreadsheet safety.
 */
function csvSafeCell(?string $value): string
{
    $val = (string)$value;
    if ($val !== '' && preg_match('/^[=+\-@\t\r]/', $val)) {
        return "'" . $val;
    }
    return $val;
}
