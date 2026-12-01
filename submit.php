<?php
/**
 * Public Client Profile Registration Submission Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

startSecureSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . baseUrl('register.php'));
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Security token expired or invalid. Please submit the form again.');
    header('Location: ' . baseUrl('register.php'));
    exit;
}

// Prevent duplicate form submission using one-time submission token
$submittedToken = (string)($_POST['submission_token'] ?? '');
$expectedToken = (string)($_SESSION['form_submission_token'] ?? '');
if ($submittedToken === '' || $expectedToken === '' || !hash_equals($expectedToken, $submittedToken)) {
    setFlash('warning', 'This form was already submitted or expired. Please start a new registration if needed.');
    header('Location: ' . baseUrl('register.php'));
    exit;
}

$validation = validateProfileData($_POST, true);
$data = $validation['data'];
$errors = $validation['errors'];

$pdo = getDBConnection();

// Check duplicate active email in database
if (!isset($errors['email']) && $data['email'] !== '') {
    $dupStmt = $pdo->prepare('SELECT id FROM profiles WHERE email = :email AND deleted_at IS NULL LIMIT 1');
    $dupStmt->execute([':email' => $data['email']]);
    if ($dupStmt->fetch()) {
        $errors['email'] = 'A profile with this email address is already registered.';
    }
}

$photoPath = null;
$uploadedDocs = [];

if (empty($errors)) {
    $photoResult = handleProfilePhotoUpload($_FILES['profile_photo'] ?? null);
    if ($photoResult['error'] !== null) {
        $errors['profile_photo'] = $photoResult['error'];
    } else {
        $photoPath = $photoResult['path'];
    }

    $docsResult = handleDocumentUploads($_FILES['documents'] ?? null);
    if (!empty($docsResult['errors'])) {
        $errors['documents'] = implode(' ', $docsResult['errors']);
    } else {
        $uploadedDocs = $docsResult['files'];
    }
}

if (!empty($errors)) {
    // Clean up any newly uploaded files if validation failed
    if ($photoPath) {
        deleteStoredUpload($photoPath);
    }
    foreach ($uploadedDocs as $doc) {
        deleteStoredUpload($doc['file_path']);
    }

    $_SESSION['reg_errors'] = $errors;
    $_SESSION['reg_old'] = $_POST;
    header('Location: ' . baseUrl('register.php'));
    exit;
}

try {
    $pdo->beginTransaction();

    $profileCode = generateUniqueProfileCode($pdo);

    $insertSql = 'INSERT INTO profiles (
        profile_code, first_name, middle_name, last_name, gender, date_of_birth, nationality, profile_photo,
        email, mobile, alternate_mobile, whatsapp_number, address, city, state, country, pin_code,
        company_name, designation, department, industry, experience, website, linkedin_url, professional_description,
        profile_category, reference_source, additional_notes, status
    ) VALUES (
        :profile_code, :first_name, :middle_name, :last_name, :gender, :date_of_birth, :nationality, :profile_photo,
        :email, :mobile, :alternate_mobile, :whatsapp_number, :address, :city, :state, :country, :pin_code,
        :company_name, :designation, :department, :industry, :experience, :website, :linkedin_url, :professional_description,
        :profile_category, :reference_source, :additional_notes, :status
    )';

    $stmt = $pdo->prepare($insertSql);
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
        ':status'                   => 'Pending',
    ]);

    $profileId = (int)$pdo->lastInsertId();

    if (!empty($data['services'])) {
        $svcStmt = $pdo->prepare('INSERT INTO profile_services (profile_id, service_name) VALUES (:profile_id, :service_name)');
        foreach ($data['services'] as $svc) {
            $svcStmt->execute([
                ':profile_id'   => $profileId,
                ':service_name' => $svc,
            ]);
        }
    }

    if (!empty($uploadedDocs)) {
        $docStmt = $pdo->prepare(
            'INSERT INTO profile_documents (profile_id, original_filename, stored_filename, file_path, file_type)
             VALUES (:profile_id, :original_filename, :stored_filename, :file_path, :file_type)'
        );
        foreach ($uploadedDocs as $doc) {
            $docStmt->execute([
                ':profile_id'        => $profileId,
                ':original_filename' => $doc['original_filename'],
                ':stored_filename'   => $doc['stored_filename'],
                ':file_path'         => $doc['file_path'],
                ':file_type'         => $doc['file_type'],
            ]);
        }
    }

    logActivity(
        $pdo,
        null,
        $profileId,
        'PROFILE_SUBMITTED',
        sprintf('Public registration submitted for %s %s (%s).', $data['first_name'], $data['last_name'], $profileCode)
    );

    $pdo->commit();

    // Rotate submission token so form cannot be re-submitted on back/refresh
    $_SESSION['form_submission_token'] = bin2hex(random_bytes(16));
    $_SESSION['registration_success'] = [
        'profile_code' => $profileCode,
        'submitted_at' => date('M d, Y h:i A'),
    ];

    header('Location: ' . baseUrl('success.php'));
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

    error_log('Profile submission failed: ' . $e->getMessage());
    $_SESSION['reg_errors'] = ['system' => 'An unexpected error occurred while saving your profile. Please try again.'];
    $_SESSION['reg_old'] = $_POST;
    header('Location: ' . baseUrl('register.php'));
    exit;
}
