<?php
require 'config.php';
require 'auth.php';
require 'workflow.php';
requireRole(['admin', 'records_officer']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: records.php'); exit; }
verifyCsrf();

$recordId = (int) ($_POST['record_id'] ?? 0);
$back     = 'record_view.php?id=' . $recordId;
$action   = $_POST['action'] ?? '';
$remarks  = trim($_POST['remarks'] ?? '');

function abort(PDO $pdo, string $msg, string $back): void {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $_SESSION['flash_error'] = $msg;
    header('Location: ' . $back);
    exit;
}

if (!in_array($action, ['status', 'remark'], true)) {
    abort($pdo, 'Unknown action.', $back);
}
if (mb_strlen($remarks) > 1000) {
    abort($pdo, 'Remarks must be 1000 characters or fewer.', $back);
}

try {
    $pdo->beginTransaction();

    // Lock this record's row so two people can't change it at the same moment
    $stmt = $pdo->prepare("SELECT status FROM records WHERE id = ? FOR UPDATE");
    $stmt->execute([$recordId]);
    $current = $stmt->fetchColumn();

    if ($current === false) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Record not found.');
    }
    if ($current === 'archived') {
        abort($pdo, 'Archived records cannot be changed.', $back);
    }

    if ($action === 'remark') {
        if ($remarks === '') abort($pdo, 'Write a remark first.', $back);

        $pdo->prepare(
            "INSERT INTO record_actions (record_id, action, remarks, acted_by)
             VALUES (?, 'Remark', ?, ?)"
        )->execute([$recordId, $remarks, $_SESSION['user_id']]);

        $msg = 'Remark added.';
    } else {
        $new      = $_POST['new_status'] ?? '';
        $expected = $_POST['current_status'] ?? '';

        if ($expected !== $current) {
            abort($pdo, 'This record was changed by someone else. Review it and try again.', $back);
        }
        if (!in_array($new, TRANSITIONS[$current], true)) {
            abort($pdo, 'That status change is not allowed.', $back);
        }

        $pdo->prepare("UPDATE records SET status = ? WHERE id = ?")
            ->execute([$new, $recordId]);

        $pdo->prepare(
            "INSERT INTO record_actions (record_id, action, remarks, acted_by)
             VALUES (?, ?, ?, ?)"
        )->execute([
            $recordId,
            'Status changed: ' . $current . ' → ' . $new,
            $remarks === '' ? null : $remarks,
            $_SESSION['user_id'],
        ]);

        $msg = 'Status updated to ' . statusLabel($new) . '.';
    }

    $pdo->commit();
} catch (PDOException $e) {
    error_log($e->getMessage());
    abort($pdo, 'Could not save the change. Please try again.', $back);
}

$_SESSION['flash'] = $msg;
header('Location: ' . $back);
exit;