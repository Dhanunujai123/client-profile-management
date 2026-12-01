<?php
/**
 * Secure Initial Admin Creation Script
 *
 * Usage (CLI - Recommended):
 *   php scripts/create-admin.php <username> <email> <password>
 *
 * Usage (Browser - First-Time Setup Only):
 *   Allowed ONLY when the `admins` table has 0 rows. Once an admin exists,
 *   browser access is automatically locked.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDBConnection();

// CLI Execution
if (PHP_SAPI === 'cli') {
    global $argv;
    if (count($argv) < 4) {
        fwrite(STDERR, "Usage: php scripts/create-admin.php <username> <email> <password>\n");
        exit(1);
    }

    $username = trim((string)$argv[1]);
    $email = strtolower(trim((string)$argv[2]));
    $password = (string)$argv[3];

    if (!preg_match('/^[A-Za-z0-9_]{3,40}$/', $username)) {
        fwrite(STDERR, "Error: Username must be 3-40 alphanumeric/underscore characters.\n");
        exit(1);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fwrite(STDERR, "Error: Invalid email address.\n");
        exit(1);
    }
    if (strlen($password) < 8) {
        fwrite(STDERR, "Error: Password must be at least 8 characters.\n");
        exit(1);
    }

    $chk = $pdo->prepare('SELECT id FROM admins WHERE username = :u OR email = :e LIMIT 1');
    $chk->execute([':u' => $username, ':e' => $email]);
    if ($chk->fetch()) {
        fwrite(STDERR, "Error: Username or email already exists.\n");
        exit(1);
    }

    $stmt = $pdo->prepare('INSERT INTO admins (username, email, password, role) VALUES (:u, :e, :p, :r)');
    $stmt->execute([
        ':u' => $username,
        ':e' => $email,
        ':p' => password_hash($password, PASSWORD_DEFAULT),
        ':r' => 'superadmin',
    ]);

    fwrite(STDOUT, "Success: Superadmin '{$username}' created.\n");
    exit(0);
}

// Browser Execution: Only allowed when 0 admins exist in the database
startSecureSession();
$adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();

if ($adminCount > 0) {
    http_response_code(403);
    exit('Initial setup is already complete. Use the Admin Dashboard or CLI to manage administrators.');
}

$error = null;
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if (!preg_match('/^[A-Za-z0-9_]{3,40}$/', $username)) {
            $error = 'Username must be 3–40 characters (letters, numbers, underscores).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO admins (username, email, password, role) VALUES (:u, :e, :p, :r)');
            $stmt->execute([
                ':u' => $username,
                ':e' => $email,
                ':p' => password_hash($password, PASSWORD_DEFAULT),
                ':r' => 'superadmin',
            ]);
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Initial Admin Setup | ApexClient Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card border-0 shadow-lg rounded-4" style="max-width: 460px; width: 100%;">
        <div class="card-header bg-dark text-white p-4 rounded-top-4">
            <h1 class="h5 fw-bold mb-1">Initial Administrator Setup</h1>
            <p class="small text-white-50 mb-0">Create the first superadmin account for ApexClient Portal.</p>
        </div>
        <div class="card-body p-4">
            <?php if ($success): ?>
                <div class="alert alert-success">
                    Administrator account created successfully! This setup page is now locked.
                </div>
                <a href="<?= e(baseUrl('admin/login.php')) ?>" class="btn btn-primary w-100">Go to Admin Login</a>
            <?php else: ?>
                <?php if ($error !== null): ?>
                    <div class="alert alert-danger small"><?= e($error) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email Address</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password (min 8 characters)</label>
                        <input type="password" name="password" class="form-control" minlength="8" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">Create Superadmin</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
