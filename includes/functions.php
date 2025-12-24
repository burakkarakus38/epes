<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function clean_input($data) {
    if (is_array($data)) {
        return array_map('clean_input', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function set_flash_message($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message
    ];
}

function display_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_message']['type'];
        $message = $_SESSION['flash_message']['message'];
        
        echo "<div class='alert alert-$type alert-dismissible fade show' role='alert'>
                $message
                <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
              </div>";
        
        unset($_SESSION['flash_message']);
    }
}

function createNotification($pdo, $user_id, $type, $message, $link = '#') {
    $sql = "INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$user_id, $type, $message, $link]);
}

function logActivity($pdo, $user_id, $action, $details) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Check if user_id is provided, otherwise try session
    if (!$user_id && isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }

    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';

    try {
        $sql = "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $action, $details, $ip_address]);
    } catch (PDOException $e) {
        // Silently fail or log to file to avoid breaking user flow
        error_log("Audit Log Error: " . $e->getMessage());
    }
}
?>
