<?php
/**
 * Admin Profile Soft-Deletion Handler (POST + CSRF)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . baseUrl('admin/profiles.php'));
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid security token.');
    header('Location: ' . baseUrl('admin/profiles.php'));
    exit;
}

$profileId = (int)($_POST['profile_id'] ?? 0);
if ($profileId <= 0) {
    setFlash('danger', 'Invalid profile selected.');
    header('Location: ' . baseUrl('admin/profiles.php'));
    exit;
}

$pdo = getDBConnection();
$stmt = $pdo->prepare('SELECT id, profile_code, first_name, last_name FROM profiles WHERE id = :id AND deleted_at IS NULL LIMIT 1');
$stmt->execute([':id' => $profileId]);
$profile = $stmt->fetch();

if (!$profile) {
    setFlash('warning', 'Profile not found or already deleted.');
    header('Location: ' . baseUrl('admin/profiles.php'));
    exit;
}

try {
    $pdo->beginTransaction();

    $adminId = (int)$_SESSION['admin_id'];
    $delStmt = $pdo->prepare('UPDATE profiles SET deleted_at = NOW(), updated_by = :admin_id WHERE id = :id');
    $delStmt->execute([
        ':admin_id' => $adminId,
        ':id'       => $profileId,
    ]);

    logActivity(
        $pdo,
        $adminId,
        $profileId,
        'PROFILE_DELETED',
        sprintf('Soft-deleted profile %s (%s %s).', $profile['profile_code'], $profile['first_name'], $profile['last_name'])
    );

    $pdo->commit();
    setFlash('success', sprintf('Profile %s has been deleted.', $profile['profile_code']));
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Delete profile error: ' . $e->getMessage());
    setFlash('danger', 'Failed to delete the selected profile.');
}

header('Location: ' . baseUrl('admin/profiles.php'));
exit;
