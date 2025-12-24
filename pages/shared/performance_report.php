<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$user_id = $_SESSION['user_id'];
$is_manager = in_array($_SESSION['role'], ['admin', 'manager']);

// If manager is viewing different user? 
// For now, let's keep it simple: Employee views OWN report.
// Manager could theoretically view others via ID parameter, but let's default to Self or Param.
if ($is_manager && isset($_GET['user_id'])) {
    $target_user = clean_input($_GET['user_id']);
} else {
    $target_user = $user_id;
}

// Fetch Latest Review
$stmt = $pdo->prepare("SELECT r.*, u.full_name as reviewer_name 
                       FROM reviews r 
                       JOIN users u ON r.reviewer_id = u.id 
                       WHERE r.reviewee_id = ? 
                       ORDER BY r.created_at DESC LIMIT 1");
$stmt->execute([$target_user]);
$review = $stmt->fetch();

// Calculate Average
$avg_score = 0;
if ($review) {
    $total = $review['technical_score'] + $review['communication_score'] + $review['teamwork_score'] + $review['punctuality_score'] + $review['problem_solving_score'];
    $avg_score = number_format($total / 5, 1);
}

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="container">
    <!-- Print-Only Header -->
    <div class="print-header text-center">
        <h2 class="fw-bold">EPES Inc.</h2>
        <p class="text-uppercase letter-spacing-2">Confidential Performance Report</p>
        <p class="small text-muted">Generated on: <?php echo date('Y-m-d H:i'); ?></p>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">Performance Report</h2>
        <button onclick="window.print()" class="btn btn-outline-secondary no-print">
            <i class="bi bi-printer-fill me-2"></i>Print Report
        </button>
    </div>

    <?php if (!$review): ?>
        <div class="alert alert-warning">
            No performance reviews found for this user yet.
        </div>
    <?php else: ?>
        <div class="row">
            <!-- Left: Radar Chart -->
            <div class="col-md-6 mb-4">
                <div class="card shadow h-100">
                    <div class="card-header bg-white fw-bold">Skill Breakdown</div>
                    <div class="card-body">
                        <canvas id="performanceRadar"></canvas>
                    </div>
                </div>
            </div>

            <!-- Right: Score & Comments -->
            <div class="col-md-6 mb-4">
                <div class="card shadow border-0 bg-primary text-white mb-3">
                    <div class="card-body text-center p-5">
                        <h6 class="text-uppercase opacity-75">Overall Rating</h6>
                        <h1 class="display-1 fw-bold"><?php echo $avg_score; ?></h1>
                        <p class="fs-5">out of 10</p>
                    </div>
                </div>

                <div class="card shadow">
                    <div class="card-header bg-white fw-bold d-flex align-items-center">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($review['reviewer_name']); ?>&background=random&color=fff&size=30" class="rounded-circle me-2" alt="Reviewer" width="30" height="30">
                        <span>Feedback from <?php echo htmlspecialchars($review['reviewer_name']); ?></span>
                        <span class="text-muted small ms-auto"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                    </div>
                    <div class="card-body">
                        <p class="card-text fst-italic">"<?php echo nl2br(htmlspecialchars($review['comments'])); ?>"</p>
                    </div>
                </div>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var ctx = document.getElementById('performanceRadar');
            if (ctx) {
                new Chart(ctx, {
                    type: 'radar',
                    data: {
                        labels: ['Technical', 'Communication', 'Teamwork', 'Punctuality', 'Problem Solving'],
                        datasets: [{
                            label: 'Performance Score',
                            data: [
                                <?php echo $review['technical_score']; ?>,
                                <?php echo $review['communication_score']; ?>,
                                <?php echo $review['teamwork_score']; ?>,
                                <?php echo $review['punctuality_score']; ?>,
                                <?php echo $review['problem_solving_score']; ?>
                            ],
                            fill: true,
                            backgroundColor: 'rgba(54, 162, 235, 0.2)',
                            borderColor: 'rgb(54, 162, 235)',
                            pointBackgroundColor: 'rgb(54, 162, 235)',
                            pointBorderColor: '#fff',
                            pointHoverBackgroundColor: '#fff',
                            pointHoverBorderColor: 'rgb(54, 162, 235)'
                        }]
                    },
                    options: {
                        elements: {
                            line: { borderWidth: 3 }
                        },
                        scales: {
                            r: {
                                angleLines: { display: false },
                                suggestedMin: 0,
                                suggestedMax: 10
                            }
                        }
                    }
                });
            }
        });
        </script>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
