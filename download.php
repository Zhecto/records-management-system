<?php
require 'config.php';
require 'auth.php';

$u = currentUser();
if (!$u || $u['must_change_password']) { http_response_code(401); exit('Please log in.'); }

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT id, record_id, original_name, stored_name, file_type
     FROM attachments WHERE id = ?"
);
$stmt->execute([$id]);
$file = $stmt->fetch();

if (!$file || !userCanViewRecord($_SESSION['user_id'], (int) $file['record_id'])) {
    http_response_code(403);
    exit('Access denied.');
}

$path = STORAGE_PATH . '/' . $file['stored_name'];
if (!is_file($path)) {
    error_log("Missing file: $path");
    http_response_code(404);
    exit('File not found.');
}

$pdo->prepare("INSERT INTO access_logs (user_id, attachment_id) VALUES (?, ?)")
    ->execute([$_SESSION['user_id'], $file['id']]);

$inline = in_array($file['file_type'], ['application/pdf', 'image/jpeg', 'image/png'], true);
$safeName = preg_replace('/[^\w.\- ]/u', '_', $file['original_name']);

if (ob_get_level()) ob_end_clean();
header('Content-Type: ' . $file['file_type']);
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $safeName . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;