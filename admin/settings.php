<?php
/**
 * Admin Settings Page (Change Password & Manage Admins)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();
$pdo = getDBConnection();
$adminId = (int)$_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Invalid security token.');
        header('Location: ' . baseUrl('admin/settings.php'));
        exit;
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'change_password') {
        $current = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password FROM admins WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $adminId]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($current, $row['password'])) {
            setFlash('danger', 'Current password is incorrect.');
        } elseif (strlen($newPass) < 8) {
            setFlash('danger', 'New password must be at least 8 characters long.');
        } elseif ($newPass !== $confirm) {
            setFlash('danger', 'New password and confirmation do not match.');
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE admins SET password = :pwd WHERE id = :id');
            $upd->execute([':pwd' => $hash, ':id' => $adminId]);
            logActivity($pdo, $adminId, null, 'PASSWORD_CHANGED', 'Administrator changed their account password.');
            setFlash('success', 'Password updated successfully.');
        }
        header('Location: ' . baseUrl('admin/settings.php'));
        exit;
    }

    if ($action === 'create_admin') {
        $newUsername = trim((string)($_POST['new_username'] ?? ''));
        $newEmail = strtolower(trim((string)($_POST['new_email'] ?? '')));
        $newPwd = (string)($_POST['new_admin_password'] ?? '');
        $role = ($_POST['role'] ?? 'admin') === 'superadmin' ? 'superadmin' : 'admin';

        if (!preg_match('/^[A-Za-z0-9_]{3,40}$/', $newUsername)) {
            setFlash('danger', 'Username must be 3–40 characters (letters, numbers, underscores).');
        } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            setFlash('danger', 'Please enter a valid email address.');
        } elseif (strlen($newPwd) < 8) {
            setFlash('danger', 'Password must be at least 8 characters.');
        } else {
            $chk = $pdo->prepare('SELECT id FROM admins WHERE username = :u OR email = :e LIMIT 1');
            $chk->execute([':u' => $newUsername, ':e' => $newEmail]);
            if ($chk->fetch()) {
                setFlash('danger', 'An administrator with that username or email already exists.');
            } else {
                $ins = $pdo->prepare('INSERT INTO admins (username, email, password, role) VALUES (:u, :e, :p, :r)');
                $ins->execute([
                    ':u' => $newUsername,
                    ':e' => $newEmail,
                    ':p' => password_hash($newPwd, PASSWORD_DEFAULT),
                    ':r' => $role,
                ]);
                logActivity($pdo, $adminId, null, 'ADMIN_CREATED', sprintf('Created administrator account "%s".', $newUsername));
                setFlash('success', sprintf('Administrator "%s" created successfully.', $newUsername));
            }
        }
        header('Location: ' . baseUrl('admin/settings.php'));
        exit;
    }
}

$adminsList = $pdo->query('SELECT id, username, email, role, created_at FROM admins ORDER BY created_at ASC')->fetchAll();

$adminPageTitle = 'Admin Settings';
$adminActive = 'settings';
require_once __DIR__ . '/../includes/admin-sidebar.php';
?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold text-navy mb-0"><i class="bi bi-key text-accent me-2"></i>Change Your Password</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= e(baseUrl('admin/settings.php')) ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">New Password (min 8 chars)</label>
                        <input type="password" name="new_password" class="form-control" minlength="8" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                    </div>
                    <button type="submit" class="btn btn-primary-corporate">Update Password</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold text-navy mb-0"><i class="bi bi-person-plus text-accent me-2"></i>Create New Administrator</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= e(baseUrl('admin/settings.php')) ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="create_admin">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Username</label>
                        <input type="text" name="new_username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="new_email" class="form-control" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-7">
                            <label class="form-label small fw-semibold">Password (min 8 chars)</label>
                            <input type="password" name="new_admin_password" class="form-control" minlength="8" required>
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label small fw-semibold">Role</label>
                            <select name="role" class="form-select">
                                <option value="admin">Admin</option>
                                <option value="superadmin">Superadmin</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-outline-primary">Create Admin</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold text-navy mb-0">Registered Administrators</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Created At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($adminsList as $adm): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($adm['username']) ?></td>
                                <td><?= e($adm['email']) ?></td>
                                <td><span class="badge bg-light text-navy border"><?= e(ucfirst($adm['role'])) ?></span></td>
                                <td class="text-muted"><?= e(formatDateTime($adm['created_at'], 'M d, Y')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
