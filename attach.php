<?php
require 'config.php';
require 'auth.php';
requireRole(['admin', 'records_officer']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: records.php'); exit; }
verifyCsrf();

$recordId = (int) ($_POST['record_id'] ?? 0);
$back = 'record_view.php?id=' . $recordId;

function fail(string $msg, string $back): void {
    $_SESSION['flash_error'] = $msg;
    header('Location: ' . $back);
    exit;
}

// Allowed types: extension => canonical type + what the file content may look like
$allowed = [
    'pdf'  => ['mime' => 'application/pdf',
               'detect' => ['application/pdf']],
    'doc'  => ['mime' => 'application/msword',
               'detect' => ['application/msword', 'application/vnd.ms-office', 'application/CDFV2']],
    'docx' => ['mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
               'detect' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip']],
    'xls'  => ['mime' => 'application/vnd.ms-excel',
               'detect' => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/CDFV2']],
    'xlsx' => ['mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
               'detect' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip']],
    'jpg'  => ['mime' => 'image/jpeg', 'detect' => ['image/jpeg']],
    'jpeg' => ['mime' => 'image/jpeg', 'detect' => ['image/jpeg']],
    'png'  => ['mime' => 'image/png',  'detect' => ['image/png']],
];

$chk = $pdo->prepare("SELECT status FROM records WHERE id = ?");
$chk->execute([$recordId]);
$recStatus = $chk->fetchColumn();
if ($recStatus === false) { http_response_code(404); exit('Record not found.'); }
if ($recStatus === 'archived') { fail('Archived records cannot be changed.', $back); }

$f = $_FILES['file'] ?? null;
if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
    $tooBig = $f && in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
    fail($tooBig ? 'File is too large.' : 'Upload failed. Choose a file and try again.', $back);
}
if ($f['size'] < 1 || $f['size'] > MAX_UPLOAD_BYTES) {
    fail('File must be between 1 byte and 10 MB.', $back);
}

$original = mb_substr(basename($f['name']), 0, 255);
$ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
if (!isset($allowed[$ext])) {
    fail('File type not allowed. Use PDF, Word, Excel, JPG or PNG.', $back);
}

$detected = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
if (!in_array($detected, $allowed[$ext]['detect'], true)) {
    fail('The file content does not match its type.', $back);
}

$stored = bin2hex(random_bytes(16)) . '.' . $ext;
$dest = STORAGE_PATH . '/' . $stored;

if (!move_uploaded_file($f['tmp_name'], $dest)) {
    error_log("Could not move upload to $dest");
    fail('Could not save the file. Please try again.', $back);
}

$hash = hash_file('sha256', $dest);

try {
    $pdo->beginTransaction();

    $pdo->prepare(
        "INSERT INTO attachments
           (record_id, original_name, stored_name, file_type, file_size, file_hash, uploaded_by)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    )->execute([$recordId, $original, $stored, $allowed[$ext]['mime'],
                $f['size'], $hash, $_SESSION['user_id']]);

    $pdo->prepare(
        "INSERT INTO record_actions (record_id, action, remarks, acted_by)
         VALUES (?, 'File attached', ?, ?)"
    )->execute([$recordId, $original, $_SESSION['user_id']]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    unlink($dest);                       // don't leave an orphan file behind
    error_log($e->getMessage());
    fail('Could not save the file details. Please try again.', $back);
}

$_SESSION['flash'] = 'File uploaded: ' . $original;
header('Location: ' . $back);
exit;