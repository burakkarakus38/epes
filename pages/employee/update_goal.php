<?php
require_once '../../config/db.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth_check.php';

// Employees Update Progress
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_progress') {
    
    $goal_id = clean_input($_POST['goal_id']);
    $progress = clean_input($_POST['progress_percent']);
    $user_id = $_SESSION['user_id'];

    if (empty($goal_id)) {
        redirect('my_goals.php');
    }

    // Verify ownership
    $checkStmt = $pdo->prepare("SELECT id FROM goals WHERE id = ? AND user_id = ?");
    $checkStmt->execute([$goal_id, $user_id]);
    if (!$checkStmt->fetch()) {
        set_flash_message('danger', 'Unauthorized access.');
        redirect('my_goals.php');
    }

    $status = ($progress >= 100) ? 'completed' : 'in_progress';

    $sql = "UPDATE goals SET progress_percent = ?, status = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$progress, $status, $goal_id])) {
        set_flash_message('success', 'Progress updated.');
    } else {
        set_flash_message('danger', 'Error updating progress.');
    }
    
    redirect('my_goals.php');
}
?>
