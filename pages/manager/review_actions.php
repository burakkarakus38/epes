<?php
require_once '../../config/db.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth_check.php';

// Only Managers/Admins can evaluate
if (!in_array($_SESSION['role'], ['admin', 'manager'])) {
    redirect('../../login.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'save_review') {
    
    $reviewer_id = $_SESSION['user_id'];
    $reviewee_id = clean_input($_POST['reviewee_id']);
    $period = date('Y') . ' Q' . ceil(date('n')/3); // Auto-calc quarter e.g 2024 Q4
    $comments = clean_input($_POST['comments']);
    
    // Scores
    $tech = (int)$_POST['technical'];
    $comm = (int)$_POST['communication'];
    $team = (int)$_POST['teamwork'];
    $punct = (int)$_POST['punctuality'];
    $prob = (int)$_POST['problem_solving'];

    if (empty($reviewee_id) || empty($comments)) {
        set_flash_message('danger', 'Please select an employee and write a comment.');
        redirect('evaluate.php');
    }

    $sql = "INSERT INTO reviews 
            (reviewer_id, reviewee_id, period, comments, 
             technical_score, communication_score, teamwork_score, punctuality_score, problem_solving_score) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$reviewer_id, $reviewee_id, $period, $comments, $tech, $comm, $team, $punct, $prob])) {
        // Trigger Notification
        createNotification($pdo, $reviewee_id, 'review_received', 'You have a new performance review.', '../../pages/shared/performance_report.php');

        set_flash_message('success', 'Evaluation submitted successfully.');
        redirect('team_goals.php'); // Redirect to dashboard or goals list
    } else {
        set_flash_message('danger', 'Error saving evaluation.');
        redirect('evaluate.php');
    }
}
?>
