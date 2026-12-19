<?php
require 'config.php';
require 'auth.php';
requireRole(['admin']);

$roles = ['admin', 'records_officer', 'staff'];
$id    = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$me    = currentUser();

$stmt = $pdo->prepare(
    "SELECT id, first_name, middle_name, last_name, suffix, username, role, is_active
     FROM users WHERE id = ?"
);
$stmt->execute([$id]);
$target = $stmt->fetch();
if (!$target) { http_response_code(404); exit('User not found.'); }

$isSelf = ((int) $target['id'] === (int) $me['id']);
$back   = 'user_edit.php?id=' . $id;

function bail(string $msg, string $back): void {
    $_SESSION['flash_error'] = $msg;
    header('Location: ' . $back);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $first  = trim($_POST['first'] ?? '');
        $middle = trim($_POST['middle'] ?? '');
        $last   = trim($_POST['last'] ?? '');
        $suffix = trim($_POST['suffix'] ?? '');

        if ($first === '' || mb_strlen($first) > 60 || $last === '' || mb_strlen($last) > 60
            || mb_strlen($middle) > 60 || mb_strlen($suffix) > 10) {
            bail('Check the name fields: first and last name are required, and length limits apply.', $back);
        }

        // An admin may not change their own role or active status
        if ($isSelf) {
            $role   = $target['role'];
            $active = (int) $target['is_active'];
        } else {
            $role   = $_POST['role'] ?? '';
            $active = isset($_POST['is_active']) ? 1 : 0;
            if (!in_array($role, $roles, true)) bail('Choose a valid role.', $back);
        }

        $changes = [];
        if ($role !== $target['role'])                  $changes[] = 'role ' . $target['role'] . ' → ' . $role;
        if ($active !== (int) $target['is_active'])     $changes[] = $active ? 'activated' : 'deactivated';
        if ($first !== $target['first_name'] || $last !== $target['last_name']
            || $middle !== (string) $target['middle_name'] || $suffix !== (string) $target['suffix']) {
            $changes[] = 'name updated';
        }

        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                "UPDATE users SET first_name = ?, middle_name = ?, last_name = ?, suffix = ?,
                                  role = ?, is_active = ? WHERE id = ?"
            )->execute([$first, $middle === '' ? null : $middle, $last,
                        $suffix === '' ? null : $suffix, $role, $active, $id]);
            if ($changes) {
                logUserAction($pdo, (int) $me['id'], $id, 'Account updated', implode(', ', $changes));
            }
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            bail('Could not save the changes. Please try again.', $back);
        }
        $_SESSION['flash'] = 'Changes saved.';
        header('Location: ' . $back);
        exit;
    }

    if ($action === 'reset') {
        if ($isSelf) bail('Use "Change password" for your own account.', $back);

        $temp = generatePassword();
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ?")
                ->execute([password_hash($temp, PASSWORD_DEFAULT), $id]);
            logUserAction($pdo, (int) $me['id'], $id, 'Password reset');
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            bail('Could not reset the password. Please try again.', $back);
        }
        $_SESSION['flash_temp'] = 'New temporary password for ' . $target['username']
            . ': ' . $temp . ' (shown once. The user must change it at next login.)';
        header('Location: users.php');
        exit;
    }

    bail('Unknown action.', $back);
}

$flash      = $_SESSION['flash'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Edit user</title></head>
<body>
  <p><a href="users.php">&larr; Back to users</a></p>
  <h1>Edit <?= e($target['username']) ?></h1>
  <?php if ($flash): ?><p style="color:green"><?= e($flash) ?></p><?php endif; ?>
  <?php if ($flashError): ?><p style="color:red"><?= e($flashError) ?></p><?php endif; ?>
  <?php if ($isSelf): ?><p>You cannot change your own role or active status.</p><?php endif; ?>

  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <input type="hidden" name="action" value="save">
    <label>First name <input name="first" maxlength="60" value="<?= e($target['first_name']) ?>" required></label><br>
    <label>Middle name <input name="middle" maxlength="60" value="<?= e((string) $target['middle_name']) ?>"></label><br>
    <label>Last name <input name="last" maxlength="60" value="<?= e($target['last_name']) ?>" required></label><br>
    <label>Suffix <input name="suffix" maxlength="10" size="5" value="<?= e((string) $target['suffix']) ?>"></label><br>
    <label>Role
      <select name="role" <?= $isSelf ? 'disabled' : '' ?>>
        <?php foreach ($roles as $r): ?>
          <option value="<?= e($r) ?>" <?= $target['role'] === $r ? 'selected' : '' ?>><?= e($r) ?></option>
        <?php endforeach; ?>
      </select>
    </label><br>
    <label><input type="checkbox" name="is_active" <?= $target['is_active'] ? 'checked' : '' ?>
           <?= $isSelf ? 'disabled' : '' ?>> Active</label><br>
    <button type="submit">Save</button>
  </form>

  <?php if (!$isSelf): ?>
  <h2>Reset password</h2>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <input type="hidden" name="action" value="reset">
    <button type="submit">Generate a temporary password</button>
  </form>
  <?php endif; ?>
</body>
</html>