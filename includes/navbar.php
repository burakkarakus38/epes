<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? '';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand" href="#">EPES</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto">
        <?php if ($role == 'admin'): ?>
            <li class="nav-item"><a class="nav-link" href="../../pages/admin/dashboard.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="../../pages/admin/manage_users.php">Manage Users</a></li>
            <li class="nav-item"><a class="nav-link" href="../../pages/admin/manage_departments.php">Departments</a></li>
            <li class="nav-item"><a class="nav-link" href="../../pages/manager/team_goals.php">Team Goals</a></li>
        <?php elseif ($role == 'manager'): ?>
            <li class="nav-item"><a class="nav-link" href="../../pages/employee/dashboard.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="../../pages/manager/team_goals.php">Team Goals</a></li>
            <li class="nav-item"><a class="nav-link" href="../../pages/manager/evaluate.php">Evaluate Team</a></li>
        <?php elseif ($role == 'employee'): ?>
            <li class="nav-item"><a class="nav-link" href="../../pages/employee/dashboard.php">My Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="../../pages/employee/my_goals.php">My Goals</a></li>
            <li class="nav-item"><a class="nav-link" href="../../pages/shared/performance_report.php">My Performance</a></li>
        <?php endif; ?>
      </ul>
      
      <!-- Messages -->
      <?php if ($role): 
          $unreadMsg = 0;
          if (isset($pdo) && isset($_SESSION['user_id'])) {
              try {
                  $msgQuery = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
                  $msgQuery->execute([$_SESSION['user_id']]);
                  $unreadMsg = $msgQuery->fetchColumn();
              } catch (PDOException $e) { /* Ignore if table missing */ }
          }
      ?>
      <a class="text-white me-3 position-relative" href="../../pages/shared/messages.php" title="Messages">
          <i class="bi bi-envelope" style="font-size: 1.2rem;"></i>
           <?php if ($unreadMsg > 0): ?>
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
              <?php echo $unreadMsg; ?>
          </span>
          <?php endif; ?>
      </a>
      <?php endif; ?>

      <!-- Notifications -->
      <?php if ($role): ?>
      <div class="dropdown me-3">
          <a class="text-white position-relative" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-bell" style="font-size: 1.2rem;"></i>
              <span id="notificationBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="display: none;">
                  0
              </span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown" id="notificationList" style="width: 300px; max-height: 400px; overflow-y: auto;">
              <li class="dropdown-header">Notifications</li>
              <li><hr class="dropdown-divider"></li>
              <li class="text-center p-2 text-muted">No new notifications</li>
          </ul>
      </div>
      <?php endif; ?>

      <span class="navbar-text text-white me-3 d-flex align-items-center">
        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['full_name'] ?? 'Guest'); ?>&background=random&color=fff&size=40" class="rounded-circle me-2" alt="Profile" width="40" height="40">
        <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Guest'); ?></span>
      </span>
      <button class="btn btn-link text-white me-2" id="themeToggle" title="Toggle Theme">
          <i class="bi bi-moon-fill" id="themeIcon"></i>
      </button>
      <?php if ($role): ?>
        <a href="../../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
