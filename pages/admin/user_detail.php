<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

// Ensure only admin
if ($_SESSION['role'] !== 'admin') {
    redirect('../../pages/employee/dashboard.php');
}

// Get User ID
$userId = $_GET['id'] ?? null;

if (!$userId) {
    redirect('manage_users.php');
}

// Fetch User Details
$stmt = $pdo->prepare("SELECT u.*, d.name as department_name 
                       FROM users u 
                       LEFT JOIN departments d ON u.department_id = d.id 
                       WHERE u.id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    redirect('manage_users.php');
}

// Fetch Goal Statistics
$goalStats = [
    'pending' => 0,
    'in_progress' => 0,
    'completed' => 0
];
$totalGoals = 0;

$stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM goals WHERE user_id = ? GROUP BY status");
$stmt->execute([$userId]);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if (isset($goalStats[$row['status']])) {
        $goalStats[$row['status']] = $row['count'];
        $totalGoals += $row['count'];
    }
}

// Fetch Recent Goals
$stmt = $pdo->prepare("SELECT * FROM goals WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$userId]);
$recentGoals = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="container">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="manage_users.php" class="btn btn-outline-secondary mb-2">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
            <h2>User Details</h2>
        </div>
    </div>

    <div class="row">
        <!-- Left Column: Profile Card -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm text-center h-100">
                <div class="card-body">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['full_name']); ?>&background=random&color=fff&size=128" 
                         class="rounded-circle mb-3" alt="Avatar" width="128" height="128">
                    
                    <h3 class="card-title"><?php echo htmlspecialchars($user['full_name']); ?></h3>
                    <p class="text-muted mb-1"><?php echo htmlspecialchars($user['email']); ?></p>
                    
                    <div class="mb-3">
                        <?php 
                        $badgeClass = match($user['role']) {
                            'admin' => 'bg-danger',
                            'manager' => 'bg-warning text-dark',
                            default => 'bg-info text-dark'
                        };
                        ?>
                        <span class="badge <?php echo $badgeClass; ?>"><?php echo ucfirst($user['role']); ?></span>
                    </div>

                    <ul class="list-group list-group-flush text-start">
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="fw-bold">Department:</span>
                            <span><?php echo htmlspecialchars($user['department_name'] ?? 'None'); ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="fw-bold">Joined:</span>
                            <span><?php echo date('M d, Y', strtotime($user['created_at'])); ?></span>
                        </li>
                    </ul>
                    
                    <div class="mt-3">
                        <a href="../shared/messages.php?compose_to=<?php echo $user['id']; ?>" class="btn btn-primary w-100">
                            <i class="bi bi-envelope-fill me-2"></i> Send Message
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Analytics -->
        <div class="col-md-8">
            
            <!-- Goal Completion Chart -->
            <div class="card shadow-sm mb-4">
                <div class="card-header">Goal Completion Status</div>
                <div class="card-body">
                    <?php if ($totalGoals > 0): ?>
                        <div style="height: 300px;">
                            <canvas id="userGoalChart"></canvas>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info text-center m-0">
                            <i class="bi bi-info-circle me-2"></i> No goal data available for this user yet.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Goals -->
            <div class="card shadow-sm">
                <div class="card-header">Recent Goals</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-3">Title</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th>Progress</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($recentGoals) > 0): ?>
                                    <?php foreach ($recentGoals as $goal): ?>
                                        <tr>
                                            <td class="ps-3 fw-bold"><?php echo htmlspecialchars($goal['title']); ?></td>
                                            <td>
                                                <?php 
                                                if (!empty($goal['due_date'])) {
                                                    $deadline = strtotime($goal['due_date']);
                                                    $isOverdue = $deadline < time() && $goal['status'] != 'completed';
                                                    ?>
                                                    <span class="<?php echo $isOverdue ? 'text-danger fw-bold' : ''; ?>">
                                                        <?php echo date('M d, Y', $deadline); ?>
                                                    </span>
                                                <?php 
                                                } else {
                                                    echo '<span class="text-muted">N/A</span>';
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <?php
                                                $statusClass = match($goal['status']) {
                                                    'pending' => 'bg-warning text-dark',
                                                    'in_progress' => 'bg-primary',
                                                    'completed' => 'bg-success',
                                                    default => 'bg-secondary'
                                                };
                                                ?>
                                                <span class="badge <?php echo $statusClass; ?>">
                                                    <?php echo ucwords(str_replace('_', ' ', $goal['status'])); ?>
                                                </span>
                                            </td>
                                            <td style="width: 25%;">
                                                <div class="progress" style="height: 6px;">
                                                    <div class="progress-bar bg-success" role="progressbar" 
                                                         style="width: <?php echo $goal['progress_percent']; ?>%"></div>
                                                </div>
                                                <small class="text-muted"><?php echo $goal['progress_percent']; ?>%</small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-3 text-muted">No recent goals found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php if ($totalGoals > 0): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var ctx = document.getElementById('userGoalChart');
    if (ctx) {
        
        function getChartTextColor() {
            return document.documentElement.classList.contains('dark-mode') ? '#e0e0e0' : '#666';
        }

        var myChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'In Progress', 'Completed'],
                datasets: [{
                    data: [
                        <?php echo $goalStats['pending']; ?>,
                        <?php echo $goalStats['in_progress']; ?>,
                        <?php echo $goalStats['completed']; ?>
                    ],
                    backgroundColor: [
                        '#ffc107', // Yellow
                        '#0d6efd', // Blue
                        '#198754'  // Green
                    ],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            color: getChartTextColor(),
                            boxWidth: 20
                        }
                    }
                }
            }
        });

        // Dark Mode Observer
        const observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                if (mutation.attributeName === 'class') {
                    if (myChart.options.plugins.legend) {
                        myChart.options.plugins.legend.labels.color = getChartTextColor();
                    }
                    myChart.update();
                }
            });
        });

        observer.observe(document.documentElement, {
            attributes: true
        });
    }
});
</script>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
