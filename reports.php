<?php
require 'config.php';
require 'auth.php';
require 'workflow.php';
requireRole(['admin', 'records_officer']);

const OVERDUE_DAYS = 30;

function validDate(string $d): bool {
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}
function pct(int $n, int $total): string {
    return $total > 0 ? round($n * 100 / $total, 1) . '%' : '0%';
}

// --- Filters (invalid values fall back to defaults) ---
$defaultFrom = date('Y-01-01');
$defaultTo   = date('Y-m-d');

$from = $_GET['from'] ?? $defaultFrom;
$to   = $_GET['to']   ?? $defaultTo;
$type = $_GET['type'] ?? '';

if (!validDate($from)) $from = $defaultFrom;
if (!validDate($to))   $to   = $defaultTo;
if (!in_array($type, ['incoming', 'outgoing'], true)) $type = '';

$notice = '';
if ($from > $to) {
    $notice = 'The "from" date is after the "to" date, so the default dates were used.';
    $from = $defaultFrom;
    $to   = $defaultTo;
}

// --- Shared WHERE conditions ---
$cond   = ['r.date_received >= ?', 'r.date_received <= ?'];
$params = [$from, $to];
if ($type !== '') { $cond[] = 'r.type = ?'; $params[] = $type; }
$condSql = implode(' AND ', $cond);

// --- 1. Headline totals ---
$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS total,
            SUM(r.type = 'incoming') AS incoming,
            SUM(r.type = 'outgoing') AS outgoing
     FROM records r WHERE $condSql"
);
$stmt->execute($params);
$t = $stmt->fetch();
$total    = (int) $t['total'];
$incoming = (int) $t['incoming'];
$outgoing = (int) $t['outgoing'];

// --- 2. By status (every status shown, zeros included) ---
$stmt = $pdo->prepare("SELECT r.status, COUNT(*) FROM records r WHERE $condSql GROUP BY r.status");
$stmt->execute($params);
$statusCounts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// --- 3. By category (LEFT JOIN so empty categories still appear) ---
$stmt = $pdo->prepare(
    "SELECT c.name, COUNT(r.id) AS n
     FROM categories c
     LEFT JOIN records r ON r.category_id = c.id AND $condSql
     GROUP BY c.id, c.name
     ORDER BY n DESC, c.name"
);
$stmt->execute($params);
$byCategory = $stmt->fetchAll();

// --- 4. By month ---
$stmt = $pdo->prepare(
    "SELECT DATE_FORMAT(r.date_received, '%Y-%m') AS ym, COUNT(*) AS n
     FROM records r WHERE $condSql
     GROUP BY ym ORDER BY ym"
);
$stmt->execute($params);
$byMonth = $stmt->fetchAll();

// --- 5. Open records and how long they have waited ---
$open = "r.status IN ('received', 'for_action', 'in_progress')";

$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS open_total,
            SUM(r.date_received < DATE_SUB(CURDATE(), INTERVAL " . OVERDUE_DAYS . " DAY)) AS overdue
     FROM records r WHERE $condSql AND $open"
);
$stmt->execute($params);
$o = $stmt->fetch();
$openTotal = (int) $o['open_total'];
$overdue   = (int) $o['overdue'];

$stmt = $pdo->prepare(
    "SELECT r.id, r.reference_no, r.subject, r.status, r.date_received,
            DATEDIFF(CURDATE(), r.date_received) AS days_open
     FROM records r WHERE $condSql AND $open
     ORDER BY r.date_received ASC, r.id ASC
     LIMIT 10"
);
$stmt->execute($params);
$oldestOpen = $stmt->fetchAll();

$me = currentUser();
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Records report</title>
  <style>
    table { border-collapse: collapse; margin-bottom: 1em; }
    th, td { border: 1px solid #444; padding: 6px 10px; text-align: left; }
    td.num { text-align: right; }
    @media print {
      .no-print { display: none; }
      body { font-size: 12pt; }
      a { color: black; text-decoration: none; }
    }
  </style>
</head>
<body>
  <p class="no-print"><a href="dashboard.php">Dashboard</a> | <a href="records.php">Records</a></p>

  <h1>Records report</h1>
  <p>
    Period: <?= e($from) ?> to <?= e($to) ?>
    (by date received)
    &middot; Type: <?= $type === '' ? 'All' : e(ucfirst($type)) ?><br>
    Generated <?= e(date('Y-m-d H:i')) ?> by <?= e($me['first_name'] . ' ' . $me['last_name']) ?>
  </p>

  <?php if ($notice): ?><p class="no-print" style="color:red"><?= e($notice) ?></p><?php endif; ?>

  <form method="get" class="no-print">
    From <input type="date" name="from" value="<?= e($from) ?>">
    To <input type="date" name="to" value="<?= e($to) ?>">
    <select name="type">
      <option value="">All types</option>
      <option value="incoming" <?= $type === 'incoming' ? 'selected' : '' ?>>Incoming</option>
      <option value="outgoing" <?= $type === 'outgoing' ? 'selected' : '' ?>>Outgoing</option>
    </select>
    <button type="submit">Update report</button>
    <a href="reports.php">Reset</a>
    <button type="button" onclick="window.print()">Print</button>
  </form>

  <h2>Summary</h2>
  <table>
    <tr><th>Total records</th><td class="num"><?= $total ?></td></tr>
    <tr><th>Incoming</th><td class="num"><?= $incoming ?></td></tr>
    <tr><th>Outgoing</th><td class="num"><?= $outgoing ?></td></tr>
    <tr><th>Still open (received, for action, in progress)</th><td class="num"><?= $openTotal ?></td></tr>
    <tr><th>Open and waiting more than <?= OVERDUE_DAYS ?> days</th><td class="num"><?= $overdue ?></td></tr>
  </table>

  <h2>By status</h2>
  <table>
    <tr><th>Status</th><th>Records</th><th>Share</th></tr>
    <?php foreach (STATUS_LABELS as $key => $label): $n = (int) ($statusCounts[$key] ?? 0); ?>
    <tr>
      <td><?= e($label) ?></td>
      <td class="num"><?= $n ?></td>
      <td class="num"><?= pct($n, $total) ?></td>
    </tr>
    <?php endforeach; ?>
    <tr><th>Total</th><th class="num"><?= $total ?></th><th></th></tr>
  </table>

  <h2>By category</h2>
  <table>
    <tr><th>Category</th><th>Records</th><th>Share</th></tr>
    <?php $catSum = 0; foreach ($byCategory as $c): $catSum += (int) $c['n']; ?>
    <tr>
      <td><?= e($c['name']) ?></td>
      <td class="num"><?= (int) $c['n'] ?></td>
      <td class="num"><?= pct((int) $c['n'], $total) ?></td>
    </tr>
    <?php endforeach; ?>
    <tr><th>Total</th><th class="num"><?= $catSum ?></th><th></th></tr>
  </table>

  <h2>By month received</h2>
  <table>
    <tr><th>Month</th><th>Records</th></tr>
    <?php foreach ($byMonth as $m): ?>
    <tr><td><?= e($m['ym']) ?></td><td class="num"><?= (int) $m['n'] ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$byMonth): ?><tr><td colspan="2">No records in this period.</td></tr><?php endif; ?>
  </table>

  <h2>Oldest open records</h2>
  <table>
    <tr><th>Reference</th><th>Subject</th><th>Status</th><th>Received</th><th>Days open</th></tr>
    <?php foreach ($oldestOpen as $r): ?>
    <tr>
      <td><a href="record_view.php?id=<?= (int) $r['id'] ?>"><?= e($r['reference_no']) ?></a></td>
      <td><?= e($r['subject']) ?></td>
      <td><?= e(statusLabel($r['status'])) ?></td>
      <td><?= e($r['date_received']) ?></td>
      <td class="num"><?= (int) $r['days_open'] ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$oldestOpen): ?><tr><td colspan="5">No open records in this period.</td></tr><?php endif; ?>
  </table>
</body>
</html>