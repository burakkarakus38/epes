<?php
require_once '../../config/db.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth_check.php';

// Ensure only admin
if ($_SESSION['role'] !== 'admin') {
    redirect('../../pages/employee/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // ADD DEPARTMENT
    if (isset($_POST['action']) && $_POST['action'] == 'add_dept') {
        $name = clean_input($_POST['name']);

        if (empty($name)) {
            set_flash_message('danger', 'Department name is required.');
            redirect('manage_departments.php');
        }

        // Check duplicate
        $stmt = $pdo->prepare("SELECT id FROM departments WHERE name = ?");
        $stmt->execute([$name]);
        if ($stmt->fetch()) {
            set_flash_message('danger', 'Department already exists.');
            redirect('manage_departments.php');
        }

        $stmt = $pdo->prepare("INSERT INTO departments (name) VALUES (?)");
        if ($stmt->execute([$name])) {
            set_flash_message('success', 'Department added successfully.');
        } else {
            set_flash_message('danger', 'Error adding department.');
        }
        redirect('manage_departments.php');
    }

    // EDIT DEPARTMENT
    if (isset($_POST['action']) && $_POST['action'] == 'edit_dept') {
        $id = clean_input($_POST['dept_id']);
        $name = clean_input($_POST['name']);

        if (empty($name)) {
            set_flash_message('danger', 'Department name is required.');
            redirect('manage_departments.php');
        }

        $stmt = $pdo->prepare("UPDATE departments SET name = ? WHERE id = ?");
        if ($stmt->execute([$name, $id])) {
             set_flash_message('success', 'Department updated successfully.');
        } else {
             set_flash_message('danger', 'Error updating department.');
        }
        redirect('manage_departments.php');
    }

    // DELETE DEPARTMENT
    if (isset($_POST['action']) && $_POST['action'] == 'delete_dept') {
        $id = clean_input($_POST['dept_id']);

        // Check if users exist in this department
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE department_id = ?");
        $checkStmt->execute([$id]);
        $userCount = $checkStmt->fetchColumn();

        if ($userCount > 0) {
            set_flash_message('danger', 'Cannot delete department. It has ' . $userCount . ' active users. Please move them first.');
            redirect('manage_departments.php');
        }

        $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
        if ($stmt->execute([$id])) {
            set_flash_message('success', 'Department deleted successfully.');
        } else {
            set_flash_message('danger', 'Error deleting department.');
        }
        redirect('manage_departments.php');
    }
}
?>
