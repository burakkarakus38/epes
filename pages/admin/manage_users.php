<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

// Ensure only admin
if ($_SESSION['role'] !== 'admin') {
    redirect('../../pages/employee/dashboard.php');
}

// Fetch Users with Department names
$stmt = $pdo->query("SELECT u.*, d.name as department_name 
                     FROM users u 
                     LEFT JOIN departments d ON u.department_id = d.id 
                     ORDER BY u.created_at DESC");
$users = $stmt->fetchAll();

// Fetch Departments for Dropdown
$deptStmt = $pdo->query("SELECT * FROM departments");
$departments = $deptStmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Manage Users</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetForm()">
            <i class="bi bi-person-plus-fill"></i> Add New User
        </button>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">User</th>
                            <th>Role</th>
                            <th>Department</th>
                            <th>Joined</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <a href="user_detail.php?id=<?php echo $user['id']; ?>" class="d-flex align-items-center text-decoration-none text-dark">
                                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['full_name']); ?>&background=random&color=fff&size=30" 
                                                 class="rounded-circle me-2" alt="Avatar" width="30" height="30">
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                                <div class="text-muted small"><?php echo htmlspecialchars($user['email']); ?></div>
                                            </div>
                                        </a>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    $badgeClass = match($user['role']) {
                                        'admin' => 'bg-danger',
                                        'manager' => 'bg-warning text-dark',
                                        default => 'bg-info text-dark'
                                    };
                                    ?>
                                    <span class="badge <?php echo $badgeClass; ?>"><?php echo ucfirst($user['role']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($user['department_name'] ?? '-'); ?></td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td class="text-end pe-4">
                                    <a href="user_detail.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <button class="btn btn-sm btn-outline-secondary me-1 edit-btn" 
                                            data-id="<?php echo $user['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($user['full_name']); ?>"
                                            data-email="<?php echo htmlspecialchars($user['email']); ?>"
                                            data-role="<?php echo $user['role']; ?>"
                                            data-dept="<?php echo $user['department_id']; ?>"
                                            data-bs-toggle="modal" data-bs-target="#userModal">
                                        Edit
                                    </button>
                                    <form method="POST" action="user_actions.php" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit User Modal -->
<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="user_actions.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add_user">
                    <input type="hidden" name="user_id" id="userId">
                    
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" name="full_name" id="fullName" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" id="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <span id="passHint" class="text-muted small">(Leave empty to keep current)</span></label>
                        <input type="password" class="form-control" name="password" id="password">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" id="role" required>
                                <option value="employee">Employee</option>
                                <option value="manager">Manager</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department</label>
                            <select class="form-select" name="department_id" id="department">
                                <option value="">None</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>">
                                        <?php echo htmlspecialchars($dept['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('modalTitle').innerText = 'Add New User';
    document.getElementById('formAction').value = 'add_user';
    document.getElementById('userId').value = '';
    document.getElementById('fullName').value = '';
    document.getElementById('email').value = '';
    document.getElementById('password').required = true;
    document.getElementById('passHint').style.display = 'none';
    document.getElementById('role').value = 'employee';
    document.getElementById('department').value = '';
    document.getElementById('saveBtn').innerText = 'Save User';
}

document.addEventListener('DOMContentLoaded', function() {
    var editButtons = document.querySelectorAll('.edit-btn');
    editButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.getElementById('modalTitle').innerText = 'Edit User';
            document.getElementById('formAction').value = 'edit_user';
            document.getElementById('userId').value = this.getAttribute('data-id');
            document.getElementById('fullName').value = this.getAttribute('data-name');
            document.getElementById('email').value = this.getAttribute('data-email');
            
            // Password is optional validation for Edit
            document.getElementById('password').required = false;
            document.getElementById('passHint').style.display = 'inline';
            
            document.getElementById('role').value = this.getAttribute('data-role');
            document.getElementById('department').value = this.getAttribute('data-dept');
            document.getElementById('saveBtn').innerText = 'Update User';
        });
    });
});
</script>

<?php require_once '../../includes/footer.php'; ?>
