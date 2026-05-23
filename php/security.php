<?php

function sanitize_string(string $value, int $maxLen = 255): string {
    return substr(trim(strip_tags($value)), 0, $maxLen);
}

function sanitize_email(string $value): string {
    return filter_var(trim($value), FILTER_SANITIZE_EMAIL);
}

function validate_email(string $value): bool {
    return (bool) filter_var($value, FILTER_VALIDATE_EMAIL);
}

function sanitize_int(mixed $value): int {
    return (int) filter_var($value, FILTER_SANITIZE_NUMBER_INT);
}

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function check_rate_limit(PDO $db, string $ip, int $max = 10, int $window = 300): bool {
    $db->prepare("DELETE FROM login_attempts WHERE attempted_at < datetime('now', '-{$window} seconds')")->execute();

    $stmt = $db->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > datetime('now', '-{$window} seconds')");
    $stmt->execute([$ip]);
    return (int)$stmt->fetchColumn() < $max;
}

function record_login_attempt(PDO $db, string $ip): void {
    $db->prepare("INSERT INTO login_attempts (ip) VALUES (?)")->execute([$ip]);
}

function notify(PDO $db, int $user_id, string $type, string $title, string $message): void {
    $db->prepare("
        INSERT INTO notifications (user_id, type, title, message)
        VALUES (?, ?, ?, ?)
    ")->execute([$user_id, $type, $title, $message]);
}

function get_unread_count(PDO $db, int $user_id): int {
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return (int)$stmt->fetchColumn();
}

function get_notifications(PDO $db, int $user_id, int $limit = 20): array {
    $stmt = $db->prepare("
        SELECT * FROM notifications
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

function mark_all_read(PDO $db, int $user_id): void {
    $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$user_id]);
}

function verify_csrf(Session $session): bool {
    return isset($_POST['csrf_token']) && $_POST['csrf_token'] === $session->getCsrfToken();
}