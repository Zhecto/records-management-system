<?php
require 'config.php';
require 'auth.php';
requireRole(['admin']);

$flash      = $_SESSION['flash'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
$flashTemp  = $_SESSION['flash_temp'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_error'], $_SESSION['flash_temp']);

$users = $pdo->query(
    "SELECT id, first_name, last_name, username, role, is_active
     FROM users ORDER BY is_active DESC, last_name, first_name"
)->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Users</title></head>
<body>
  <h1>User accounts</h1>
  <p><a href="dashboard.php">Dashboard</a> | <a href="user_new.php">Create a user</a></p>

  <?php if ($flash): ?><p style="color:green"><?= e($flash) ?></p><?php endif; ?>
  <?php if ($flashError): ?><p style="color:red"><?= e($flashError) ?></p><?php endif; ?>
  <?php if ($flashTemp): ?>
    <p style="background:#ffc;padding:8px"><?= e($flashTemp) ?></p>
  <?php endif; ?>

  <table border="1" cellpadding="6">
    <tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th></th></tr>
    <?php foreach ($users as $u): ?>
    <tr>
      <td><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td>
      <td><?= e($u['username']) ?></td>
      <td><?= e($u['role']) ?></td>
      <td><?= $u['is_active'] ? 'Active' : 'Deactivated' ?></td>
      <td><a href="user_edit.php?id=<?= (int) $u['id'] ?>">Edit</a></td>
    </tr>
    <?php endforeach; ?>
  </table>
</body>
</html>