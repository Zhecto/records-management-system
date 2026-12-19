<?php // dashboard.php
require 'config.php';
require 'auth.php';
requireLogin();
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Dashboard</title></head>
<body>
  <h1>Welcome, <?= e($_SESSION['name']) ?></h1>
  <p>Role: <?= e($_SESSION['role']) ?></p>
  <p><a href="change_password.php">Change my password</a></p>
  <?php if ($_SESSION['role'] === 'admin'): ?>
    <p><a href="users.php">Manage users</a></p>
    <p><a href="records.php">View records</a></p>
  <?php endif; ?>
  <a href="logout.php">Log out</a>
</body>
</html>