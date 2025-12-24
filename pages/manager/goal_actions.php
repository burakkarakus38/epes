<?php
require_once '../../config/db.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth_check.php';

// Allow Admin and Manager
if (!in_array($_SESSION['role'], ['admin', 'manager'])) {
    redirect('../../pages/employee/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'assign_goal') {
    
    $user_id = clean_input($_POST['user_id']);
    $title = clean_input($_POST['title']);
    $description = clean_input($_POST['description']);
    $weight = clean_input($_POST['weight']);
    $due_date = clean_input($_POST['due_date']);

    if (empty($user_id) || empty($title) || empty($weight) || empty($due_date)) {
        set_flash_message('danger', 'Please fill in all required fields.');
        redirect('assign_goal.php');
    }

    $sql = "INSERT INTO goals (user_id, title, description, weight, due_date, progress_percent, status) 
            VALUES (?, ?, ?, ?, ?, 0, 'pending')";
    
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$user_id, $title, $description, $weight, $due_date])) {
        // Trigger Notification
        createNotification($pdo, $user_id, 'goal_assigned', "New Goal Assigned: $title", '../../pages/employee/my_goals.php');
        
        // Audit Log
        logActivity($pdo, $_SESSION['user_id'], 'ASSIGN_GOAL', "Assigned goal '$title' to user ID: $user_id");

        set_flash_message('success', 'Goal assigned successfully.');
        redirect('team_goals.php');
    } else {
        set_flash_message('danger', 'Error assigning goal.');
        redirect('assign_goal.php');
    }
}
?>
