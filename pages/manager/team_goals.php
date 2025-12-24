<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

// Filter access
if (!in_array($_SESSION['role'], ['admin', 'manager'])) {
    redirect('../../login.php');
}

// Logic: 
// 1. Get Manager's Department (if manager)
// 2. Fetch Goals for users in that department (or all if admin)

$my_dept_id = null;
if ($_SESSION['role'] == 'manager') {
    $stmt = $pdo->prepare("SELECT department_id FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    $my_dept_id = $user['department_id'];
}

$sql = "SELECT g.*, u.full_name, u.role, d.name as dept_name 
        FROM goals g 
        JOIN users u ON g.user_id = u.id 
        LEFT JOIN departments d ON u.department_id = d.id";

if ($my_dept_id) {
    $sql .= " WHERE u.department_id = $my_dept_id";
} else {
    // Admin sees everyone, but maybe filter by 'employee' roles only?
    // Let's keep it broad for admin.
}
$sql .= " ORDER BY g.created_at DESC";

$goals = $pdo->query($sql)->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Team Goals</h2>
        <a href="assign_goal.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Assign New Goal
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Employee</th>
                            <th>Goal Title</th>
                            <th style="width: 25%;">Progress</th>
                            <th>Due Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($goals as $goal): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                         <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($goal['full_name']); ?>&size=30&background=random" 
                                              class="rounded-circle me-2" alt="Avatar">
                                         <div>
                                             <div class="fw-bold"><?php echo htmlspecialchars($goal['full_name']); ?></div>
                                             <div class="text-muted small"><?php echo htmlspecialchars($goal['dept_name'] ?? ''); ?></div>
                                         </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($goal['title']); ?></strong>
                                    <div class="text-muted small"><?php echo htmlspecialchars($goal['description']); ?></div>
                                </td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar <?php echo ($goal['progress_percent'] == 100) ? 'bg-success' : 'bg-primary'; ?>" 
                                             role="progressbar" 
                                             style="width: <?php echo $goal['progress_percent']; ?>%;">
                                            <?php echo $goal['progress_percent']; ?>%
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($goal['due_date'])); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo ($goal['status']=='completed')?'success': (($goal['status']=='in_progress')?'info':'secondary'); ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $goal['status'])); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (count($goals) == 0): ?>
                            <tr><td colspan="5" class="text-center py-3">No active goals found for your team.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
