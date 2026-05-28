<?php
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../utils/security.php';

header('Content-Type: application/json');

$session = new Session();

if (!$session->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $session->getId();
$action  = sanitize_string($_GET['action'] ?? $_POST['action'] ?? 'list');

if ($action === 'list') {
    $notifications = get_notifications($db, $user_id, 15);
    $unread        = get_unread_count($db, $user_id);
    echo json_encode(['notifications' => $notifications, 'unread' => $unread]);

} elseif ($action === 'mark_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($session)) {
        http_response_code(403);
        echo json_encode(['error' => 'CSRF mismatch']);
        exit;
    }
    mark_all_read($db, $user_id);
    echo json_encode(['ok' => true]);

} elseif ($action === 'count') {
    echo json_encode(['unread' => get_unread_count($db, $user_id)]);

} else {
    http_response_code(400);
    echo json_encode(['error' => 'Unknown action']);
}