<?php
/**
 * Database Connection Configuration (PHP PDO)
 *
 * Uses environment variables when available, with safe local XAMPP defaults.
 * Never exposes database credentials or internal error messages to end users.
 */

declare(strict_types=1);

/**
 * Returns a shared PDO instance connected to the profile_management database.
 */
function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $dbname = getenv('DB_NAME') ?: 'profile_management';
    $username = getenv('DB_USER') ?: 'root';
    $password = getenv('DB_PASS');
    if ($password === false) {
        $password = '';
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $dbname);

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $username, $password, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        http_response_code(500);
        exit('A temporary system error occurred. Please try again later.');
    }
}
