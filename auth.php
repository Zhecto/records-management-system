<?php
session_start();

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireRole(array $roles): void {
    requireLogin();
    if (!in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        exit('Access denied.');
    }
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