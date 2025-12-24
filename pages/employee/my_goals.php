<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$user_id = $_SESSION['user_id'];

// Get User's Goals
$stmt = $pdo->prepare("SELECT * FROM goals WHERE user_id = ? ORDER BY status ASC, due_date ASC");
$stmt->execute([$user_id]);
$goals = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="container">
    <h2 class="mb-4">My Performance Goals</h2>

    <div class="row">
        <?php foreach ($goals as $goal): ?>
            <div class="col-md-6 mb-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <span class="badge bg-<?php 
                            echo match($goal['status']) {
                                'completed' => 'success',
                                'in_progress' => 'info',
                                'cancelled' => 'danger',
                                default => 'secondary'
                            };
                        ?>"><?php echo ucfirst(str_replace('_', ' ', $goal['status'])); ?></span>
                        <small class="text-muted">Due: <?php echo date('M d', strtotime($goal['due_date'])); ?></small>
                    </div>
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($goal['title']); ?></h5>
                        <p class="card-text text-muted"><?php echo htmlspecialchars($goal['description']); ?></p>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span>Progress</span>
                                <span><?php echo $goal['progress_percent']; ?>%</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar bg-success" role="progressbar" 
                                     style="width: <?php echo $goal['progress_percent']; ?>%"></div>
                            </div>
                        </div>

                        <?php if ($goal['status'] != 'completed' && $goal['status'] != 'cancelled'): ?>
                            <button class="btn btn-outline-primary w-100 update-btn" 
                                    data-id="<?php echo $goal['id']; ?>"
                                    data-current="<?php echo $goal['progress_percent']; ?>"
                                    data-bs-toggle="modal" data-bs-target="#progressModal">
                                Update Progress
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (count($goals) == 0): ?>
            <div class="col-12"><div class="alert alert-warning">No goals assigned yet.</div></div>
        <?php endif; ?>
    </div>
</div>

<!-- Update Progress Modal -->
<div class="modal fade" id="progressModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Progress</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="update_goal.php" method="POST">
                <div class="modal-body text-center">
                    <input type="hidden" name="action" value="update_progress">
                    <input type="hidden" name="goal_id" id="modalGoalId">
                    
                    <h4 class="mb-4"><span id="sliderVal">0</span>%</h4>
                    <input type="range" class="form-range" min="0" max="100" step="5" 
                           name="progress_percent" id="progressSlider" 
                           oninput="document.getElementById('sliderVal').innerText = this.value">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success">Save Progress</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var updateButtons = document.querySelectorAll('.update-btn');
    updateButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            var id = this.getAttribute('data-id');
            var current = this.getAttribute('data-current');
            
            document.getElementById('modalGoalId').value = id;
            document.getElementById('progressSlider').value = current;
            document.getElementById('sliderVal').innerText = current;
        });
    });
});
</script>

<?php require_once '../../includes/footer.php'; ?>
