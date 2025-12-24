<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

// Ensure only admin can access
if ($_SESSION['role'] !== 'admin') {
    redirect('../../pages/employee/dashboard.php');
}

// Get Stats
$userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$deptCount = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$goalCount = $pdo->query("SELECT COUNT(*) FROM goals WHERE status = 'in_progress'")->fetchColumn();

// Get Goal Stats for Pie Chart (Optimized)
$goalStats = [
    'pending' => 0,
    'in_progress' => 0,
    'completed' => 0
];
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM goals GROUP BY status");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if (isset($goalStats[$row['status']])) {
        $goalStats[$row['status']] = $row['count'];
    }
}

// Map to legacy variables if needed for display cards, or just use array
$pendingCount = $goalStats['pending'];
$progressCount = $goalStats['in_progress'];
$completedCount = $goalStats['completed'];

// Get Department Performance (Avg Goal Progress)
$deptSql = "SELECT d.name, COALESCE(AVG(g.progress_percent), 0) as avg_score 
            FROM departments d 
            LEFT JOIN users u ON d.id = u.department_id 
            LEFT JOIN goals g ON u.id = g.user_id 
            GROUP BY d.id";
$deptStats = $pdo->query($deptSql)->fetchAll(PDO::FETCH_ASSOC);

$deptLabels = [];
$deptScores = [];
foreach ($deptStats as $stat) {
    $deptLabels[] = $stat['name'];
    $deptScores[] = round($stat['avg_score'], 1);
}

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<script>
    // Pass PHP data to JS
    window.goalStats = {
        pending: <?php echo $pendingCount; ?>,
        in_progress: <?php echo $progressCount; ?>,
        completed: <?php echo $completedCount; ?>
    };

    window.deptData = {
        labels: <?php echo json_encode($deptLabels); ?>,
        scores: <?php echo json_encode($deptScores); ?>
    };
</script>

<div class="container">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <div class="d-flex align-items-center">
             <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['full_name'] ?? 'Admin'); ?>&background=random&color=fff&size=64" class="rounded-circle me-3" alt="Avatar" width="64" height="64">
             <h1 class="h2 mb-0">Admin Dashboard</h1>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-white bg-primary mb-3">
                <div class="card-header">Total Users</div>
                <div class="card-body">
                    <h5 class="card-title display-4"><?php echo $userCount; ?></h5>
                    <p class="card-text">Registered employees and managers.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-success mb-3">
                <div class="card-header">Active Goals</div>
                <div class="card-body">
                    <h5 class="card-title display-4"><?php echo $goalCount; ?></h5>
                    <p class="card-text">Goals currently in progress.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-dark mb-3">
                <div class="card-header">Departments</div>
                <div class="card-body">
                    <h5 class="card-title display-4"><?php echo $deptCount; ?></h5>
                    <p class="card-text">Functional units in the system.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row">
        <!-- Bar Chart -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header">
                    Department Performance Overview
                </div>
                <div class="card-body">
                    <canvas id="adminChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Pie Chart -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header">Goal Status Distribution</div>
                <div class="card-body">
                    <canvas id="goalPieChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
             <div class="card shadow-sm">
                <div class="card-header">Quick Actions</div>
                <div class="list-group list-group-flush list-group-horizontal-md">
                    <a href="manage_users.php" class="list-group-item list-group-item-action">Manage Users</a>
                    <a href="manage_departments.php" class="list-group-item list-group-item-action">Manage Departments</a>
                    <a href="../manager/assign_goal.php" class="list-group-item list-group-item-action">Assign Goals</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
