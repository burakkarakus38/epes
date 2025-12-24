<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

if (!in_array($_SESSION['role'], ['admin', 'manager'])) {
    redirect('../../login.php');
}

// Fetch Employees (Similar logic to Assign Goals)
// Use (role = 'employee' OR role = 'manager') so managers can evaluate themselves/others
$empSql = "SELECT id, full_name, role FROM users WHERE (role = 'employee' OR role = 'manager')";
if ($_SESSION['role'] == 'manager') {
    $stmt = $pdo->prepare("SELECT department_id FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if ($user['department_id']) {
        $empSql .= " AND department_id = " . $user['department_id'];
    }
}
$employees = $pdo->query($empSql)->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h2 class="mb-4">Evaluate Employee Performance</h2>
            <div class="card shadow">
                <div class="card-body">
                    <form action="review_actions.php" method="POST">
                        <input type="hidden" name="action" value="save_review">
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold">Select Employee</label>
                            <select class="form-select" name="reviewee_id" required>
                                <option value="">Choose...</option>
                                <?php foreach ($employees as $emp): ?>
                                    <option value="<?php echo $emp['id']; ?>"><?php echo htmlspecialchars($emp['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <h5 class="mb-3">Skill Ratings (1-10)</h5>
                        
                        <?php 
                        $skills = [
                            'technical' => 'Technical Skills', 
                            'communication' => 'Communication', 
                            'teamwork' => 'Teamwork', 
                            'punctuality' => 'Punctuality', 
                            'problem_solving' => 'Problem Solving'
                        ]; 
                        ?>
                        
                        <?php foreach ($skills as $key => $label): ?>
                            <div class="mb-3">
                                <label class="form-label d-flex justify-content-between">
                                    <span><?php echo $label; ?></span>
                                    <span class="fw-bold text-primary" id="val_<?php echo $key; ?>">5</span>
                                </label>
                                <input type="range" class="form-range" min="1" max="10" step="1" value="5" 
                                       name="<?php echo $key; ?>" 
                                       oninput="document.getElementById('val_<?php echo $key; ?>').innerText = this.value">
                            </div>
                        <?php endforeach; ?>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Manager's Comments</label>
                            <textarea class="form-control" name="comments" rows="4" required placeholder="Write your feedback here..."></textarea>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg">Submit Evaluation</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
