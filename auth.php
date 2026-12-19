<?php
session_start();

function currentUser(): ?array {
    static $user = false;                 // false = not loaded yet
    if ($user !== false) return $user;

    $user = null;
    if (!isset($_SESSION['user_id'])) return null;

    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT id, first_name, last_name, role, is_active, must_change_password
         FROM users WHERE id = ?"
    );
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch();

    if (!$row || !$row['is_active']) {
        $_SESSION = [];                   // account gone or disabled: end the session
        return null;
    }
    $_SESSION['role'] = $row['role'];     // keep older pages in sync with the database
    $user = $row;
    return $user;
}

function isLoggedIn(): bool {
    return currentUser() !== null;
}

function requireLogin(bool $allowPasswordChange = false): void {
    $u = currentUser();
    if (!$u) { header('Location: login.php'); exit; }
    if ($u['must_change_password'] && !$allowPasswordChange) {
        header('Location: change_password.php');
        exit;
    }
}

function requireRole(array $roles): void {
    requireLogin();
    if (!in_array(currentUser()['role'], $roles, true)) {
        http_response_code(403);
        exit('Access denied.');
    }
}

function generatePassword(int $length = 12): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';  // no look-alikes (0/O, 1/l/I)
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

function passwordProblem(string $p): ?string {
    if (strlen($p) < 8)  return 'Password must be at least 8 characters.';
    if (strlen($p) > 72) return 'Password must be 72 characters or fewer.';
    return null;
}

function logUserAction(PDO $pdo, int $actorId, ?int $targetId, string $action, string $details = ''): void {
    $pdo->prepare(
        "INSERT INTO user_audit (actor_id, target_user_id, action, details) VALUES (?, ?, ?, ?)"
    )->execute([$actorId, $targetId, $action, $details === '' ? null : $details]);
}

function fullName(array $u): string {
    $parts = [$u['first_name']];
    if (!empty($u['middle_name'])) $parts[] = mb_substr($u['middle_name'], 0, 1) . '.';
    $parts[] = $u['last_name'];
    if (!empty($u['suffix'])) $parts[] = $u['suffix'];
    return implode(' ', $parts);
}

function e(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verifyCsrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid request.');
    }
}

function userCanViewRecord(int $userId, int $recordId): bool {
    // Prototype rule: any logged-in user may view any record.
    // A real system would check the user's division or the record's confidentiality.
    return true;
}