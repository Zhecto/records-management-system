<?php
require 'config.php';
require 'auth.php';
requireRole(['admin']);

$roles  = ['admin', 'records_officer', 'staff'];
$errors = [];
$old = ['first' => '', 'middle' => '', 'last' => '', 'suffix' => '',
        'username' => '', 'role' => 'staff'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach (['first', 'middle', 'last', 'suffix', 'username'] as $k) {
        $old[$k] = trim($_POST[$k] ?? '');
    }
    $old['username'] = strtolower($old['username']);
    $old['role'] = $_POST['role'] ?? '';

    if ($old['first'] === '' || mb_strlen($old['first']) > 60) $errors[] = 'First name is required (max 60 characters).';
    if ($old['last']  === '' || mb_strlen($old['last'])  > 60) $errors[] = 'Last name is required (max 60 characters).';
    if (mb_strlen($old['middle']) > 60)  $errors[] = 'Middle name must be 60 characters or fewer.';
    if (mb_strlen($old['suffix']) > 10)  $errors[] = 'Suffix must be 10 characters or fewer.';
    if (!preg_match('/^[a-z0-9._-]{3,50}$/', $old['username'])) {
        $errors[] = 'Username must be 3 to 50 characters: letters, numbers, dot, dash or underscore.';
    }
    if (!in_array($old['role'], $roles, true)) $errors[] = 'Choose a valid role.';

    if (!$errors) {
        $temp = generatePassword();
        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                "INSERT INTO users
                   (first_name, middle_name, last_name, suffix, username,
                    password_hash, role, must_change_password)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1)"
            )->execute([
                $old['first'],
                $old['middle'] === '' ? null : $old['middle'],
                $old['last'],
                $old['suffix'] === '' ? null : $old['suffix'],
                $old['username'],
                password_hash($temp, PASSWORD_DEFAULT),
                $old['role'],
            ]);
            $newId = (int) $pdo->lastInsertId();
            logUserAction($pdo, (int) currentUser()['id'], $newId, 'Account created', 'role: ' . $old['role']);
            $pdo->commit();

            $_SESSION['flash_temp'] = 'Account created for ' . $old['username']
                . '. Temporary password: ' . $temp
                . ' (shown once. The user must change it at first login.)';
            header('Location: users.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $errors[] = 'That username is already taken.';
            } else {
                error_log($e->getMessage());
                $errors[] = 'Could not create the account. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Create user</title></head>
<body>
  <h1>Create a user</h1>
  <?php foreach ($errors as $err): ?><p style="color:red"><?= e($err) ?></p><?php endforeach; ?>

  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <label>First name <input name="first" maxlength="60" value="<?= e($old['first']) ?>" required></label><br>
    <label>Middle name <input name="middle" maxlength="60" value="<?= e($old['middle']) ?>"></label><br>
    <label>Last name <input name="last" maxlength="60" value="<?= e($old['last']) ?>" required></label><br>
    <label>Suffix <input name="suffix" maxlength="10" size="5" value="<?= e($old['suffix']) ?>"></label><br>
    <label>Username <input name="username" maxlength="50" value="<?= e($old['username']) ?>" required></label><br>
    <label>Role
      <select name="role">
        <?php foreach ($roles as $r): ?>
          <option value="<?= e($r) ?>" <?= $old['role'] === $r ? 'selected' : '' ?>><?= e($r) ?></option>
        <?php endforeach; ?>
      </select>
    </label><br>
    <button type="submit">Create</button>
    <a href="users.php">Cancel</a>
  </form>
</body>
</html>