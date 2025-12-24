<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $notification_id = $input['id'] ?? null;
    $user_id = $_SESSION['user_id'];

    if ($notification_id) {
        // Mark specific notification as read and belongs to user
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $user_id]);
    } else {
        // Mark all as read (optional feature, but good to have logic ready)
        // $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        // $stmt->execute([$user_id]);
    }

    echo json_encode(['success' => true]);
}
?>
