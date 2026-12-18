<?php
require 'config.php';
require 'auth.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT r.*, c.name AS category, u.first_name, u.last_name
     FROM records r
     JOIN categories c ON c.id = r.category_id
     JOIN users u ON u.id = r.created_by
     WHERE r.id = ?"
);
$stmt->execute([$id]);
$r = $stmt->fetch();

if (!$r || !userCanViewRecord($_SESSION['user_id'], $id)) {
    http_response_code(404);
    exit('Record not found.');
}

$files = $pdo->prepare(
    "SELECT id, original_name, file_size, uploaded_at
     FROM attachments WHERE record_id = ? ORDER BY uploaded_at"
);
$files->execute([$id]);
$files = $files->fetchAll();

$history = $pdo->prepare(
    "SELECT a.action, a.remarks, a.acted_at, u.first_name, u.last_name
     FROM record_actions a JOIN users u ON u.id = a.acted_by
     WHERE a.record_id = ? ORDER BY a.acted_at, a.id"
);
$history->execute([$id]);
$history = $history->fetchAll();

$flash = $_SESSION['flash'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_error']);

$canUpload = in_array($_SESSION['role'], ['admin', 'records_officer'], true);
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title><?= e($r['reference_no']) ?></title></head>
<body>
  <p><a href="records.php">&larr; Back to records</a></p>
  <h1><?= e($r['reference_no']) ?></h1>

  <?php if ($flash): ?><p style="color:green"><?= e($flash) ?></p><?php endif; ?>
  <?php if ($flashError): ?><p style="color:red"><?= e($flashError) ?></p><?php endif; ?>

  <table cellpadding="4">
    <tr><td><b>Type</b></td><td><?= e($r['type']) ?></td></tr>
    <tr><td><b>Subject</b></td><td><?= e($r['subject']) ?></td></tr>
    <tr><td><b>Sender / Recipient</b></td><td><?= e($r['sender_recipient']) ?></td></tr>
    <tr><td><b>Date</b></td><td><?= e($r['date_received']) ?></td></tr>
    <tr><td><b>Category</b></td><td><?= e($r['category']) ?></td></tr>
    <tr><td><b>Status</b></td><td><?= e($r['status']) ?></td></tr>
    <tr><td><b>Registered by</b></td><td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td></tr>
  </table>

  <h2>Attachments</h2>
  <?php if (!$files): ?><p>No files attached.</p><?php endif; ?>
  <ul>
    <?php foreach ($files as $f): ?>
      <li>
        <a href="download.php?id=<?= (int) $f['id'] ?>"><?= e($f['original_name']) ?></a>
        (<?= round($f['file_size'] / 1024) ?> KB, <?= e($f['uploaded_at']) ?>)
      </li>
    <?php endforeach; ?>
  </ul>

  <?php if ($canUpload): ?>
  <form method="post" action="attach.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="record_id" value="<?= (int) $id ?>">
    <input type="file" name="file" required>
    <button type="submit">Upload</button>
    <small>PDF, Word, Excel, JPG, PNG. Max 10 MB.</small>
  </form>
  <?php endif; ?>

  <h2>History</h2>
  <table border="1" cellpadding="6">
    <tr><th>When</th><th>Action</th><th>Remarks</th><th>By</th></tr>
    <?php foreach ($history as $h): ?>
    <tr>
      <td><?= e($h['acted_at']) ?></td>
      <td><?= e($h['action']) ?></td>
      <td><?= e((string) $h['remarks']) ?></td>
      <td><?= e($h['first_name'] . ' ' . $h['last_name']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</body>
</html>