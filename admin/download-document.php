<?php
/**
 * Authenticated Document Download Endpoint
 * Serves private files from uploads/documents/ only to logged-in admins.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$docId = (int)($_GET['id'] ?? 0);
if ($docId <= 0) {
    http_response_code(400);
    exit('Invalid document request.');
}

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    'SELECT d.original_filename, d.file_path, d.file_type
     FROM profile_documents d
     INNER JOIN profiles p ON p.id = d.profile_id
     WHERE d.id = :id AND p.deleted_at IS NULL
     LIMIT 1'
);
$stmt->execute([':id' => $docId]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    exit('Document not found.');
}

$uploadsRoot = realpath(appRootPath() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'documents');
$fullPath = realpath(appRootPath() . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $doc['file_path']));

if (!$uploadsRoot || !$fullPath || !str_starts_with($fullPath, $uploadsRoot) || !is_file($fullPath)) {
    http_response_code(404);
    exit('Document file is missing.');
}

$safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $doc['original_filename']);

header('Content-Description: File Transfer');
header('Content-Type: ' . $doc['file_type']);
header('Content-Disposition: attachment; filename="' . $safeName . '"');
header('Content-Length: ' . filesize($fullPath));
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;
