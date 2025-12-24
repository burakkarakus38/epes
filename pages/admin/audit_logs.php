<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

// Ensure only admin
if ($_SESSION['role'] !== 'admin') {
    redirect('../../pages/employee/dashboard.php');
}

$search = $_GET['q'] ?? '';
$whereClause = "";
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE u.full_name LIKE ? OR a.action LIKE ?";
    $params = ["%$search%", "%$search%"];
}

// Fetch Logs
$sql = "SELECT a.*, u.full_name, u.email 
        FROM audit_logs a 
        LEFT JOIN users u ON a.user_id = u.id 
        $whereClause 
        ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Audit Logs</h2>
        
        <form method="GET" action="" class="d-flex">
            <input type="text" name="q" class="form-control me-2" placeholder="Search user or action..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-outline-primary">Search</button>
            <?php if (!empty($search)): ?>
                <a href="audit_logs.php" class="btn btn-outline-secondary ms-2">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">User</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th>IP Address</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($logs) > 0): ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <?php if ($log['full_name']): ?>
                                                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($log['full_name']); ?>&background=random&color=fff&size=30" 
                                                     class="rounded-circle me-2" alt="Avatar" width="30" height="30">
                                                <div>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($log['full_name']); ?></div>
                                                    <div class="text-muted small"><?php echo htmlspecialchars($log['email']); ?></div>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted">Unknown/Deleted User (ID: <?php echo $log['user_id']; ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php 
                                        $badgeClass = match($log['action']) {
                                            'LOGIN' => 'bg-success',
                                            'DELETE_USER' => 'bg-danger',
                                            'ASSIGN_GOAL' => 'bg-primary',
                                            'SEND_MESSAGE' => 'bg-info text-dark',
                                            default => 'bg-secondary'
                                        };
                                        ?>
                                        <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($log['action']); ?></span>
                                    </td>
                                    <td>
                                        <span class="text-muted"><?php echo htmlspecialchars($log['details']); ?></span>
                                    </td>
                                    <td>
                                        <span class="font-monospace small"><?php echo htmlspecialchars($log['ip_address']); ?></span>
                                    </td>
                                    <td><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    No logs found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
