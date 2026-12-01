<?php
/**
 * Admin Login Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

startSecureSession();

if (isAdminLoggedIn()) {
    header('Location: ' . baseUrl('admin/dashboard.php'));
    exit;
}

$error = null;
$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim((string)($_POST['username'] ?? ''));
    $passwordInput = (string)($_POST['password'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh the page and try again.';
    } elseif ($usernameInput === '' || $passwordInput === '') {
        $error = 'Please enter both username and password.';
    } else {
        $rate = checkLoginRateLimit($usernameInput);
        if ($rate['blocked']) {
            $minutes = (int)ceil($rate['retry_after'] / 60);
            $error = sprintf('Too many failed login attempts. Please try again in %d minute(s).', $minutes);
        } else {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare('SELECT id, username, email, password, role FROM admins WHERE username = :username LIMIT 1');
            $stmt->execute([':username' => $usernameInput]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($passwordInput, $admin['password'])) {
                clearLoginRateLimit($usernameInput);
                loginAdmin($admin);
                logActivity($pdo, (int)$admin['id'], null, 'ADMIN_LOGIN', sprintf('Administrator "%s" logged in.', $admin['username']));
                header('Location: ' . baseUrl('admin/dashboard.php'));
                exit;
            }

            recordFailedLogin($usernameInput);
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | ApexClient Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(baseUrl('assets/css/admin.css')) ?>" rel="stylesheet">
</head>
<body class="admin-login-bg d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card border-0 shadow-lg rounded-4 overflow-hidden" style="max-width: 440px; width: 100%;">
        <div class="bg-navy text-white p-4 text-center">
            <div class="d-inline-flex align-items-center justify-content-center rounded-3 bg-accent mb-2" style="width: 48px; height: 48px;">
                <i class="bi bi-shield-lock-fill fs-4"></i>
            </div>
            <h1 class="h4 fw-bold mb-1">Administrator Login</h1>
            <p class="small text-white-50 mb-0">ApexClient Profile Management System</p>
        </div>
        <div class="card-body p-4">
            <?php if ($error !== null): ?>
                <div class="alert alert-danger small border-0" role="alert">
                    <i class="bi bi-exclamation-circle-fill me-2"></i><?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(baseUrl('admin/login.php')) ?>" novalidate>
                <?= csrfField() ?>
                <div class="mb-3">
                    <label for="username" class="form-label fw-semibold small">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="username" name="username" value="<?= e($usernameInput) ?>" required autofocus autocomplete="username">
                    </div>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold small">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-key"></i></span>
                        <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                        <button class="btn btn-outline-secondary" type="button" id="togglePasswordBtn" aria-label="Show or hide password">
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary-corporate w-100 py-2 fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <a href="<?= e(baseUrl('index.php')) ?>" class="text-decoration-none small text-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Back to Public Website
                </a>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('togglePasswordBtn')?.addEventListener('click', function () {
            const pwd = document.getElementById('password');
            const icon = document.getElementById('togglePasswordIcon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.className = 'bi bi-eye-slash';
            } else {
                pwd.type = 'password';
                icon.className = 'bi bi-eye';
            }
        });
    </script>
</body>
</html>
