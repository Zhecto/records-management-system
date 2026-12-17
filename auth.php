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