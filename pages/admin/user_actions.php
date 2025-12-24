<?php
require_once '../../config/db.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth_check.php';

// Ensure only admin
if ($_SESSION['role'] !== 'admin') {
    redirect('../../pages/employee/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // ADD NEW USER
    if (isset($_POST['action']) && $_POST['action'] == 'add_user') {
        $full_name = clean_input($_POST['full_name']);
        $email = clean_input($_POST['email']);
        $password = $_POST['password'];
        $role = clean_input($_POST['role']);
        $department_id = clean_input($_POST['department_id']);

        // Basic Validation
        if (empty($full_name) || empty($email) || empty($password)) {
            set_flash_message('danger', 'Please fill in all required fields.');
            redirect('manage_users.php');
        }

        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            set_flash_message('danger', 'Email already exists.');
            redirect('manage_users.php');
        }

        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        
        $sql = "INSERT INTO users (full_name, email, password_hash, role, department_id) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute([$full_name, $email, $password_hash, $role, $department_id])) {
            set_flash_message('success', 'User added successfully.');
        } else {
            set_flash_message('danger', 'Error adding user.');
        }
        redirect('manage_users.php');
    }

    // EDIT USER
    if (isset($_POST['action']) && $_POST['action'] == 'edit_user') {
        $id = clean_input($_POST['user_id']);
        $full_name = clean_input($_POST['full_name']);
        $email = clean_input($_POST['email']);
        $role = clean_input($_POST['role']);
        $department_id = clean_input($_POST['department_id']);
        $password = $_POST['password']; // Optional

        $sql = "UPDATE users SET full_name = ?, email = ?, role = ?, department_id = ? WHERE id = ?";
        $params = [$full_name, $email, $role, $department_id, $id];

        // Update password only if provided
        if (!empty($password)) {
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            $sql = "UPDATE users SET full_name = ?, email = ?, role = ?, department_id = ?, password_hash = ? WHERE id = ?";
            $params = [$full_name, $email, $role, $department_id, $password_hash, $id];
        }

        $stmt = $pdo->prepare($sql);
        if ($stmt->execute($params)) {
             set_flash_message('success', 'User updated successfully.');
        } else {
             set_flash_message('danger', 'Error updating user.');
        }
        redirect('manage_users.php');
    }

    // DELETE USER
    if (isset($_POST['action']) && $_POST['action'] == 'delete_user') {
        $id = clean_input($_POST['user_id']);

        // Prevent Self-Deletion
        if ($id == $_SESSION['user_id']) {
            set_flash_message('danger', 'You cannot delete your own account!');
            redirect('manage_users.php');
        }

        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        if ($stmt->execute([$id])) {
            logActivity($pdo, $_SESSION['user_id'], 'DELETE_USER', "Deleted user with ID: $id");
            set_flash_message('success', 'User deleted successfully.');
        } else {
            set_flash_message('danger', 'Error deleting user.');
        }
        redirect('manage_users.php');
    }
}
?>
