<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

$id = $_POST['id'] ?? null;
$type = $_POST['type'] ?? 'inbox'; // inbox or sent
$userId = $_SESSION['user_id'];

if (!$id) {
    http_response_code(400);
    exit('Missing ID');
}

try {
    if ($type === 'inbox') {
        // Soft delete for receiver
        $stmt = $pdo->prepare("UPDATE messages SET deleted_by_receiver = 1 WHERE id = ? AND receiver_id = ?");
        $stmt->execute([$id, $userId]);
    } elseif ($type === 'sent') {
        // Soft delete for sender
        $stmt = $pdo->prepare("UPDATE messages SET deleted_by_sender = 1 WHERE id = ? AND sender_id = ?");
        $stmt->execute([$id, $userId]);
    }

    // Optional: Physical delete if both deleted
    // Check if both flags are 1
    $checkStmt = $pdo->prepare("SELECT deleted_by_sender, deleted_by_receiver FROM messages WHERE id = ?");
    $checkStmt->execute([$id]);
    $msg = $checkStmt->fetch();

    if ($msg && $msg['deleted_by_sender'] == 1 && $msg['deleted_by_receiver'] == 1) {
        $delStmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
        $delStmt->execute([$id]);
    }

    // Redirect back to messages
    redirect('messages.php');

} catch (PDOException $e) {
    // Log error
    error_log($e->getMessage());
    redirect('messages.php');
}
