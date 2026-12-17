<?php
require 'config.php';
require 'auth.php';
requireRole(['admin', 'records_officer']);

$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
$errors = [];
$old = ['type' => 'incoming', 'subject' => '', 'party' => '',
        'date' => date('Y-m-d'), 'category' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $old['type']     = $_POST['type'] ?? '';
    $old['subject']  = trim($_POST['subject'] ?? '');
    $old['party']    = trim($_POST['party'] ?? '');
    $old['date']     = $_POST['date'] ?? '';
    $old['category'] = (int) ($_POST['category'] ?? 0);

    if (!in_array($old['type'], ['incoming', 'outgoing'], true)) {
        $errors[] = 'Choose incoming or outgoing.';
    }
    if ($old['subject'] === '' || mb_strlen($old['subject']) > 255) {
        $errors[] = 'Subject is required (max 255 characters).';
    }
    if ($old['party'] === '' || mb_strlen($old['party']) > 150) {
        $errors[] = 'Sender/recipient is required (max 150 characters).';
    }
    $d = DateTime::createFromFormat('Y-m-d', $old['date']);
    if (!$d || $d->format('Y-m-d') !== $old['date']) {
        $errors[] = 'Enter a valid date.';
    } elseif ($old['date'] > date('Y-m-d')) {
        $errors[] = 'Date cannot be in the future.';
    }
    $check = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE id = ?");
    $check->execute([$old['category']]);
    if (!$check->fetchColumn()) {
        $errors[] = 'Choose a category.';
    }

    if (!$errors) {
        $year = (int) date('Y');
        try {
            $pdo->beginTransaction();

            // Reserve the next number (row stays locked until commit)
            $pdo->prepare(
                "INSERT INTO reference_counters (type, year, last_number)
                 VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE last_number = last_number + 1"
            )->execute([$old['type'], $year]);

            $sel = $pdo->prepare(
                "SELECT last_number FROM reference_counters WHERE type = ? AND year = ?"
            );
            $sel->execute([$old['type'], $year]);
            $number = (int) $sel->fetchColumn();

            $prefix = $old['type'] === 'incoming' ? 'IN' : 'OUT';
            $ref = sprintf('%s-%d-%04d', $prefix, $year, $number);

            $pdo->prepare(
                "INSERT INTO records
                   (reference_no, type, subject, sender_recipient,
                    date_received, category_id, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            )->execute([$ref, $old['type'], $old['subject'], $old['party'],
                        $old['date'], $old['category'], $_SESSION['user_id']]);

            $recordId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                "INSERT INTO record_actions (record_id, action, remarks, acted_by)
                 VALUES (?, 'Registered', 'Record created', ?)"
            )->execute([$recordId, $_SESSION['user_id']]);

            $pdo->commit();

            $_SESSION['flash'] = "Record registered: $ref";
            header('Location: records.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $errors[] = 'Could not save the record. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Register Record</title></head>
<body>
  <h1>Register a Record</h1>
  <?php foreach ($errors as $err): ?>
    <p style="color:red"><?= e($err) ?></p>
  <?php endforeach; ?>

  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

    <label>Type
      <select name="type">
        <option value="incoming" <?= $old['type'] === 'incoming' ? 'selected' : '' ?>>Incoming</option>
        <option value="outgoing" <?= $old['type'] === 'outgoing' ? 'selected' : '' ?>>Outgoing</option>
      </select>
    </label><br>

    <label>Subject <input name="subject" maxlength="255" size="60"
           value="<?= e($old['subject']) ?>" required></label><br>

    <label>Sender / Recipient <input name="party" maxlength="150" size="40"
           value="<?= e($old['party']) ?>" required></label><br>

    <label>Date <input type="date" name="date" value="<?= e($old['date']) ?>" required></label><br>

    <label>Category
      <select name="category" required>
        <option value="">-- choose --</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>"
            <?= $old['category'] === (int) $c['id'] ? 'selected' : '' ?>>
            <?= e($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label><br>

    <button type="submit">Register</button>
    <a href="records.php">Cancel</a>
  </form>
</body>
</html>