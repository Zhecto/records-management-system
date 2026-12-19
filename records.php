<?php
require 'config.php';
require 'auth.php';
require 'workflow.php';
requireLogin();

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Allowed values (must match the database ENUMs)
$types    = ['incoming', 'outgoing'];
$statuses = ['received', 'for_action', 'in_progress', 'completed', 'archived'];

// Read filters from the URL
$q        = trim($_GET['q'] ?? '');
$type     = $_GET['type'] ?? '';
$status   = $_GET['status'] ?? '';
$category = (int) ($_GET['category'] ?? 0);
$from     = $_GET['from'] ?? '';
$to       = $_GET['to'] ?? '';
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 20;

function validDate(string $d): bool {
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}

// Ignore anything that isn't a valid value
if (!in_array($type, $types, true))       $type = '';
if (!in_array($status, $statuses, true))  $status = '';
if ($from !== '' && !validDate($from))    $from = '';
if ($to !== '' && !validDate($to))        $to = '';
$q = mb_substr($q, 0, 100);

$notice = '';
if ($from !== '' && $to !== '' && $from > $to) {
    $notice = 'The "from" date is after the "to" date, so the dates were ignored.';
    $from = $to = '';
}

// Build the WHERE clause piece by piece
$where  = [];
$params = [];

if ($q !== '') {
    $like = '%' . addcslashes($q, '\\%_') . '%';
    $where[] = '(r.reference_no LIKE ? OR r.subject LIKE ? OR r.sender_recipient LIKE ?)';
    array_push($params, $like, $like, $like);
}
if ($type !== '')     { $where[] = 'r.type = ?';          $params[] = $type; }
if ($status !== '')   { $where[] = 'r.status = ?';        $params[] = $status; }
if ($category > 0)    { $where[] = 'r.category_id = ?';   $params[] = $category; }
if ($from !== '')     { $where[] = 'r.date_received >= ?'; $params[] = $from; }
if ($to !== '')       { $where[] = 'r.date_received <= ?'; $params[] = $to; }

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count, then fetch one page
$cnt = $pdo->prepare("SELECT COUNT(*) FROM records r $whereSql");
$cnt->execute($params);
$total  = (int) $cnt->fetchColumn();
$pages  = max(1, (int) ceil($total / $perPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT r.id, r.reference_no, r.type, r.subject, r.sender_recipient,
            r.date_received, r.status, c.name AS category
     FROM records r
     JOIN categories c ON c.id = r.category_id
     $whereSql
     ORDER BY r.created_at DESC, r.id DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();

// Keep the filters when moving between pages
$base = array_filter([
    'q' => $q, 'type' => $type, 'status' => $status,
    'category' => $category ?: '', 'from' => $from, 'to' => $to,
], fn($v) => $v !== '');
function pageUrl(array $base, int $p): string {
    return 'records.php?' . http_build_query($base + ['page' => $p]);
}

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
  <?php if ($notice): ?><p style="color:red"><?= e($notice) ?></p><?php endif; ?>

  <form method="get">
    <input name="q" value="<?= e($q) ?>" placeholder="Reference, subject, sender/recipient" size="35">

    <select name="type">
      <option value="">All types</option>
      <?php foreach ($types as $t): ?>
        <option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e(ucfirst($t)) ?></option>
      <?php endforeach; ?>
    </select>

    <select name="category">
      <option value="">All categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= $category === (int) $c['id'] ? 'selected' : '' ?>>
          <?= e($c['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <select name="status">
      <option value="">All statuses</option>
      <?php foreach ($statuses as $s): ?>
        <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>>
          <?= e(ucfirst(str_replace('_', ' ', $s))) ?>
        </option>
      <?php endforeach; ?>
    </select>

    From <input type="date" name="from" value="<?= e($from) ?>">
    To <input type="date" name="to" value="<?= e($to) ?>">

    <button type="submit">Search</button>
    <a href="records.php">Clear</a>
  </form>

  <p><?= $total ?> record<?= $total === 1 ? '' : 's' ?> found.</p>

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
      <td><?= e(statusLabel($r['status'])) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">No records match your search.</td></tr><?php endif; ?>
  </table>

  <?php if ($pages > 1): ?>
  <p>
    <?php if ($page > 1): ?><a href="<?= e(pageUrl($base, $page - 1)) ?>">&larr; Previous</a><?php endif; ?>
    Page <?= $page ?> of <?= $pages ?>
    <?php if ($page < $pages): ?><a href="<?= e(pageUrl($base, $page + 1)) ?>">Next &rarr;</a><?php endif; ?>
  </p>
  <?php endif; ?>
</body>
</html>