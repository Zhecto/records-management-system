<?php
require 'config.php';
require 'auth.php';
requireLogin();

$me = currentUser();
$role = $me['role'];
$roleLabels = [
    'admin'           => 'Administrator',
    'records_officer' => 'Records officer',
    'staff'           => 'Staff',
];
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Dashboard</title></head>
<body>
  <h1>Welcome, <?= e($me['first_name'] . ' ' . $me['last_name']) ?></h1>
  <p>Role: <?= e($roleLabels[$role] ?? $role) ?></p>

  <p><a href="records.php">View records</a></p>

  <?php if (in_array($role, ['admin', 'records_officer'], true)): ?>
    <p><a href="reports.php">Reports</a></p>
  <?php endif; ?>

  <?php if ($role === 'admin'): ?>
    <p><a href="users.php">Manage users</a></p>
  <?php endif; ?>

  <p><a href="change_password.php">Change my password</a></p>
  <a href="logout.php">Log out</a>
</body>
</html>