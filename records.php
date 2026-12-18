<?php
require 'config.php';
require 'auth.php';
requireLogin();

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$rows = $pdo->query(
    "SELECT  r.id, r.reference_no, r.type, r.subject, r.sender_recipient,
            r.date_received, r.status, c.name AS category
     FROM records r
     JOIN categories c ON c.id = r.category_id
     ORDER BY r.created_at DESC
     LIMIT 50"
)->fetchAll();

$canRegister = in_array($_SESSION['role'], ['admin', 'records_officer'], true);
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Records</title></head>
<body>
  <h1>Records</h1>
  <p><a href="dashboard.php">Dashboard</a>
     <?php if ($canRegister): ?> | <a href="record_new.php">Register a record</a><?php endif; ?></p>

  <?php if ($flash): ?><p style="color:green"><?= e($flash) ?></p><?php endif; ?>

  <table border="1" cellpadding="6">
    <tr>
      <th>Reference</th><th>Type</th><th>Subject</th>
      <th>Sender / Recipient</th><th>Date</th><th>Category</th><th>Status</th>
    </tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="record_view.php?id=<?= (int) $r['id'] ?>"><?= e($r['reference_no']) ?></a></td>
      <td><?= e($r['type']) ?></td>
      <td><?= e($r['subject']) ?></td>
      <td><?= e($r['sender_recipient']) ?></td>
      <td><?= e($r['date_received']) ?></td>
      <td><?= e($r['category']) ?></td>
      <td><?= e($r['status']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">No records yet.</td></tr><?php endif; ?>
  </table>
</body>
</html>