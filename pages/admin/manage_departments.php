<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

// Ensure only admin
if ($_SESSION['role'] !== 'admin') {
    redirect('../../pages/employee/dashboard.php');
}

// Fetch Departments with Employee Count
// LEFT JOIN ensures we get departments even if count is 0
$sql = "SELECT d.id, d.name, COUNT(u.id) as emp_count 
        FROM departments d 
        LEFT JOIN users u ON d.id = u.department_id 
        GROUP BY d.id 
        ORDER BY d.name ASC";
$departments = $pdo->query($sql)->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Manage Departments</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#deptModal" onclick="resetForm()">
            <i class="bi bi-plus-lg"></i> Add Department
        </button>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">ID</th>
                            <th>Department Name</th>
                            <th class="text-center">Employees</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($departments as $dept): ?>
                            <tr>
                                <td class="ps-4">#<?php echo $dept['id']; ?></td>
                                <td class="fw-bold"><?php echo htmlspecialchars($dept['name']); ?></td>
                                <td class="text-center">
                                    <span class="badge bg-secondary rounded-pill">
                                        <?php echo $dept['emp_count']; ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-outline-secondary me-1 edit-btn" 
                                            data-id="<?php echo $dept['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($dept['name']); ?>"
                                            data-bs-toggle="modal" data-bs-target="#deptModal">
                                        Edit
                                    </button>
                                    <form method="POST" action="dept_actions.php" class="d-inline" onsubmit="return confirm('Delete this department?');">
                                        <input type="hidden" name="action" value="delete_dept">
                                        <input type="hidden" name="dept_id" value="<?php echo $dept['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (count($departments) == 0): ?>
                            <tr><td colspan="4" class="text-center py-3">No departments found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Department Modal -->
<div class="modal fade" id="deptModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Add New Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="dept_actions.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add_dept">
                    <input type="hidden" name="dept_id" id="deptId">
                    
                    <div class="mb-3">
                        <label class="form-label">Department Name</label>
                        <input type="text" class="form-control" name="name" id="deptName" required placeholder="e.g., Marketing">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('modalTitle').innerText = 'Add New Department';
    document.getElementById('formAction').value = 'add_dept';
    document.getElementById('deptId').value = '';
    document.getElementById('deptName').value = '';
    document.getElementById('saveBtn').innerText = 'Save Department';
}

document.addEventListener('DOMContentLoaded', function() {
    var editButtons = document.querySelectorAll('.edit-btn');
    editButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.getElementById('modalTitle').innerText = 'Edit Department';
            document.getElementById('formAction').value = 'edit_dept';
            document.getElementById('deptId').value = this.getAttribute('data-id');
            document.getElementById('deptName').value = this.getAttribute('data-name');
            document.getElementById('saveBtn').innerText = 'Update Department';
        });
    });
});
</script>

<?php require_once '../../includes/footer.php'; ?>
