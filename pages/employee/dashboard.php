<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$user_id = $_SESSION['user_id'];

// Get User's Active Goals
$stmt = $pdo->prepare("SELECT * FROM goals WHERE user_id = ? AND status != 'cancelled' ORDER BY due_date ASC");
$stmt->execute([$user_id]);
$goals = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="container">
    <div class="p-5 mb-4 bg-light rounded-3 shadow-sm">
        <div class="container-fluid py-2">
            <div class="d-flex align-items-center mb-3">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['full_name']); ?>&background=random&color=fff&size=64" class="rounded-circle me-3" alt="Avatar" width="64" height="64">
                <h1 class="display-5 fw-bold mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>
            </div>
            <p class="col-md-8 fs-4">Track your performance goals and submit your weekly reports here.</p>
            <button class="btn btn-primary btn-lg" type="button">View My Profile</button>
        </div>
    </div>

    <h3 class="mb-3">My Goals</h3>
    <div class="row">
        <?php if (count($goals) > 0): ?>
            <?php foreach ($goals as $goal): ?>
                <div class="col-md-6 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($goal['title']); ?></h5>
                            <p class="card-text text-muted small">Due: <?php echo $goal['due_date']; ?></p>
                            <p class="card-text"><?php echo htmlspecialchars($goal['description']); ?></p>
                            
                            <label class="form-label small fw-bold">Progress</label>
                            <div class="progress mb-2">
                                <div class="progress-bar 
                                    <?php echo ($goal['progress_percent'] == 100) ? 'bg-success' : 'bg-info'; ?>" 
                                    role="progressbar" 
                                    style="width: <?php echo $goal['progress_percent']; ?>%" 
                                    aria-valuenow="<?php echo $goal['progress_percent']; ?>" 
                                    aria-valuemin="0" 
                                    aria-valuemax="100">
                                    <?php echo $goal['progress_percent']; ?>%
                                </div>
                            </div>
                            <span class="badge bg-secondary"><?php echo ucfirst(str_replace('_', ' ', $goal['status'])); ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info">You have no active goals assigned yet.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
