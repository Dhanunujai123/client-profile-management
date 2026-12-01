<?php
/**
 * Admin Logout Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

startSecureSession();

if (isAdminLoggedIn()) {
    try {
        $pdo = getDBConnection();
        logActivity($pdo, (int)$_SESSION['admin_id'], null, 'ADMIN_LOGOUT', sprintf('Administrator "%s" logged out.', $_SESSION['admin_username']));
    } catch (Throwable) {
        // Proceed with logout even if logging fails
    }
}

logoutAdmin();
header('Location: ' . baseUrl('admin/login.php'));
exit;
