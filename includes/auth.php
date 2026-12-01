<?php
/**
 * Authentication, Secure Session Management, and Login Rate Limiting
 */

declare(strict_types=1);

/**
 * Starts a hardened PHP session if not already active.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Returns true if an authenticated admin is logged in.
 */
function isAdminLoggedIn(): bool
{
    startSecureSession();
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

/**
 * Redirects unauthenticated visitors to the admin login page.
 */
function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        $loginUrl = function_exists('baseUrl') ? baseUrl('admin/login.php') : 'login.php';
        header('Location: ' . $loginUrl);
        exit;
    }
}

/**
 * Logs in an admin user and regenerates the session ID to prevent fixation.
 */
function loginAdmin(array $admin): void
{
    startSecureSession();
    session_regenerate_id(true);

    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['admin_username'] = (string)$admin['username'];
    $_SESSION['admin_email'] = (string)$admin['email'];
    $_SESSION['admin_role'] = (string)$admin['role'];
    $_SESSION['logged_in_at'] = time();
}

/**
 * Logs out the current admin and destroys the session cleanly.
 */
function logoutAdmin(): void
{
    startSecureSession();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Builds the rate-limit tracking file path for an IP + username pair.
 */
function getRateLimitFile(string $username): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $key = hash('sha256', $ip . '|' . strtolower(trim($username)));
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cpm_rl_' . $key . '.json';
}

/**
 * Checks if the client is currently rate-limited for login attempts.
 * Returns ['blocked' => bool, 'retry_after' => int].
 */
function checkLoginRateLimit(string $username, int $maxAttempts = 5, int $windowSeconds = 900): array
{
    $file = getRateLimitFile($username);
    if (!is_file($file)) {
        return ['blocked' => false, 'retry_after' => 0];
    }

    $raw = @file_get_contents($file);
    $data = $raw ? json_decode($raw, true) : null;
    if (!is_array($data) || empty($data['attempts'])) {
        return ['blocked' => false, 'retry_after' => 0];
    }

    $now = time();
    $recent = array_values(array_filter(
        $data['attempts'],
        static fn($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds
    ));

    if (count($recent) >= $maxAttempts) {
        $oldest = min($recent);
        $retryAfter = max(1, $windowSeconds - ($now - $oldest));
        return ['blocked' => true, 'retry_after' => $retryAfter];
    }

    return ['blocked' => false, 'retry_after' => 0];
}

/**
 * Records a failed login attempt for rate limiting.
 */
function recordFailedLogin(string $username, int $windowSeconds = 900): void
{
    $file = getRateLimitFile($username);
    $now = time();
    $attempts = [];

    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $data = $raw ? json_decode($raw, true) : null;
        if (is_array($data) && !empty($data['attempts'])) {
            $attempts = array_values(array_filter(
                $data['attempts'],
                static fn($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds
            ));
        }
    }

    $attempts[] = $now;
    @file_put_contents($file, json_encode(['attempts' => $attempts]), LOCK_EX);
}

/**
 * Clears recorded failed login attempts upon successful authentication.
 */
function clearLoginRateLimit(string $username): void
{
    $file = getRateLimitFile($username);
    if (is_file($file)) {
        @unlink($file);
    }
}
