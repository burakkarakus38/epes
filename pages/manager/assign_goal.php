<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

if (!in_array($_SESSION['role'], ['admin', 'manager'])) {
    redirect('../../login.php');
}

// Fetch Employees based on Role
$empSql = "SELECT id, full_name, email, department_id FROM users WHERE role = 'employee'";
if ($_SESSION['role'] == 'manager') {
    // Get Manager's Dept
    $stmt = $pdo->prepare("SELECT department_id FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $mgr = $stmt->fetch();
    $dept_id = $mgr['department_id'];
    
    // Filter employees by this dept
    if ($dept_id) {
        $empSql .= " AND department_id = $dept_id";
    }
}
$employees = $pdo->query($empSql)->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <h2 class="mb-4">Assign New Goal</h2>
            <div class="card shadow">
                <div class="card-body">
                    <form action="goal_actions.php" method="POST">
                        <input type="hidden" name="action" value="assign_goal">
                        
                        <div class="mb-3">
                            <label class="form-label">Assign To</label>
                            <select class="form-select" name="user_id" required>
                                <option value="">Select Employee...</option>
                                <?php foreach ($employees as $emp): ?>
                                    <option value="<?php echo $emp['id']; ?>">
                                        <?php echo htmlspecialchars($emp['full_name']) . " (" . htmlspecialchars($emp['email']) . ")"; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Goal Title</label>
                            <input type="text" class="form-control" name="title" required placeholder="e.g. Complete Q3 Report">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Weight (Priority)</label>
                                <select class="form-select" name="weight">
                                    <option value="1">1 - Low</option>
                                    <option value="2">2 - Medium</option>
                                    <option value="3" selected>3 - Normal</option>
                                    <option value="4">4 - High</option>
                                    <option value="5">5 - Critical</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Due Date</label>
                                <input type="date" class="form-control" name="due_date" required>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">Assign Goal</button>
                            <a href="team_goals.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
