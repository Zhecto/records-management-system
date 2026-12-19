<?php
require 'config.php';
require 'auth.php';
requireLogin(true);

$me = currentUser();
$forced = (bool) $me['must_change_password'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $cur     = $_POST['current'] ?? '';
    $new     = $_POST['new'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$me['id']]);
    $hash = $stmt->fetchColumn();

    if (!password_verify($cur, $hash)) {
        $errors[] = 'Current password is incorrect.';
    } elseif ($new !== $confirm) {
        $errors[] = 'The new passwords do not match.';
    } elseif (($problem = passwordProblem($new)) !== null) {
        $errors[] = $problem;
    } elseif ($new === $cur) {
        $errors[] = 'The new password must be different from the current one.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?")
                ->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            logUserAction($pdo, (int) $me['id'], (int) $me['id'], 'Password changed');
            $pdo->commit();

            session_regenerate_id(true);
            header('Location: dashboard.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $errors[] = 'Could not change the password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Change password</title></head>
<body>
  <h1>Change password</h1>
  <?php if ($forced): ?><p><b>You must set a new password before continuing.</b></p><?php endif; ?>
  <?php foreach ($errors as $err): ?><p style="color:red"><?= e($err) ?></p><?php endforeach; ?>

  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <label>Current password <input type="password" name="current" required></label><br>
    <label>New password <input type="password" name="new" required minlength="8" maxlength="72"></label><br>
    <label>Confirm new password <input type="password" name="confirm" required></label><br>
    <button type="submit">Change password</button>
  </form>
  <p><a href="logout.php">Log out</a>
     <?php if (!$forced): ?> | <a href="dashboard.php">Cancel</a><?php endif; ?></p>
</body>
</html>