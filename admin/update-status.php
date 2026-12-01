<?php
/**
 * Admin Profile Status Update Handler (POST + CSRF)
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
$newStatus = (string)($_POST['status'] ?? '');
$redirectTo = trim((string)($_POST['redirect_to'] ?? 'admin/profiles.php'));
if ($redirectTo === '' || str_contains($redirectTo, '://') || str_starts_with($redirectTo, '//')) {
    $redirectTo = 'admin/profiles.php';
}

if ($profileId <= 0 || !in_array($newStatus, getProfileStatuses(), true)) {
    setFlash('danger', 'Invalid profile or status value.');
    header('Location: ' . baseUrl($redirectTo));
    exit;
}

$pdo = getDBConnection();
$stmt = $pdo->prepare('SELECT id, profile_code, status FROM profiles WHERE id = :id AND deleted_at IS NULL LIMIT 1');
$stmt->execute([':id' => $profileId]);
$profile = $stmt->fetch();

if (!$profile) {
    setFlash('warning', 'Profile not found.');
    header('Location: ' . baseUrl($redirectTo));
    exit;
}

if ($profile['status'] !== $newStatus) {
    $upd = $pdo->prepare('UPDATE profiles SET status = :status, updated_by = :admin_id WHERE id = :id');
    $upd->execute([
        ':status'   => $newStatus,
        ':admin_id' => (int)$_SESSION['admin_id'],
        ':id'       => $profileId,
    ]);

    logActivity(
        $pdo,
        (int)$_SESSION['admin_id'],
        $profileId,
        'STATUS_CHANGED',
        sprintf('Changed status of %s from %s to %s.', $profile['profile_code'], $profile['status'], $newStatus)
    );

    setFlash('success', sprintf('Status for %s updated to %s.', $profile['profile_code'], $newStatus));
}

header('Location: ' . baseUrl($redirectTo));
exit;
