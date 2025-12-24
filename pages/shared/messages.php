<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$currentUserId = $_SESSION['user_id'];
$composeTo = $_GET['compose_to'] ?? null;
$success = '';
$error = '';

// Handle Sending Message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $receiverId = $_POST['receiver_id'];
    $subject = trim($_POST['subject']);
    $messageBody = trim($_POST['message_body']);

    if (empty($receiverId) || empty($subject) || empty($messageBody)) {
        $error = "Please fill in all fields (Recipient, Subject, Message).";
    } else {
        try {
            // Check if messages table exists and has correct columns by attempting insert
            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message_body) VALUES (?, ?, ?, ?)");
            $stmt->execute([$currentUserId, $receiverId, $subject, $messageBody]);
            
            // Audit Log
            logActivity($pdo, $currentUserId, 'SEND_MESSAGE', "Sent message '$subject' to user ID: $receiverId");

            $success = "Message sent successfully!";
            $composeTo = null; // Clear compose selection on success
        } catch (PDOException $e) {
            $error = "Failed to send message. System error: " . $e->getMessage();
        }
    }
}

// Fetch Users for Dropdown
try {
    $usersStmt = $pdo->prepare("SELECT id, full_name, role FROM users WHERE id != ? ORDER BY full_name");
    $usersStmt->execute([$currentUserId]);
    $users = $usersStmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
    $error = "Error loading users: " . $e->getMessage();
}

// Fetch Received Messages
$messages = [];
try {
    $msgStmt = $pdo->prepare("
        SELECT m.*, u.full_name as sender_name, u.role as sender_role 
        FROM messages m 
        JOIN users u ON m.sender_id = u.id 
        WHERE m.receiver_id = ? 
        ORDER BY m.created_at DESC
    ");
    $msgStmt->execute([$currentUserId]);
    $messages = $msgStmt->fetchAll();
} catch (PDOException $e) {
    if (!$error) $error = "Error loading messages. Table might be missing.";
}

require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Messages</h2>
        <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#composeArea" aria-expanded="<?php echo $composeTo ? 'true' : 'false'; ?>" aria-controls="composeArea">
            <i class="bi bi-pencil-square"></i> Compose New
        </button>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Compose Area -->
    <div class="collapse <?php echo $composeTo ? 'show' : ''; ?> mb-4" id="composeArea">
        <div class="card shadow-sm border-primary">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-send-fill me-2"></i> Send Message
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="receiver_id" class="form-label">Recipient</label>
                        <select name="receiver_id" id="receiver_id" class="form-select" required>
                            <option value="">Choose a user...</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>" <?php echo ($composeTo == $user['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['full_name']); ?> (<?php echo ucfirst($user['role']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="subject" class="form-label">Subject</label>
                        <input type="text" name="subject" id="subject" class="form-control" required placeholder="Message Subject">
                    </div>
                    <div class="mb-3">
                        <label for="message_body" class="form-label">Message</label>
                        <textarea name="message_body" id="message_body" rows="4" class="form-control" required placeholder="Type your message here..."></textarea>
                    </div>
                    <div class="text-end">
                        <button type="submit" name="send_message" class="btn btn-primary">
                            <i class="bi bi-paperplane-fill me-1"></i> Send
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-3" id="messageTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="inbox-tab" data-bs-toggle="tab" data-bs-target="#inbox" type="button" role="tab" aria-selected="true">
                <i class="bi bi-inbox-fill me-2"></i> Inbox
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="sent-tab" data-bs-toggle="tab" data-bs-target="#sent" type="button" role="tab" aria-selected="false">
                <i class="bi bi-send-fill me-2"></i> Sent
            </button>
        </li>
    </ul>

    <div class="tab-content" id="messageTabsContent">
        
        <!-- INBOX TAB -->
        <div class="tab-pane fade show active" id="inbox" role="tabpanel" aria-labelledby="inbox-tab">
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Sender</th>
                                    <th>Subject</th>
                                    <th>Date</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Fetch Inbox Messages
                                $inboxMsgs = [];
                                try {
                                    $stmt = $pdo->prepare("
                                        SELECT m.*, u.full_name as sender_name, u.role as sender_role 
                                        FROM messages m 
                                        JOIN users u ON m.sender_id = u.id 
                                        WHERE m.receiver_id = ? AND m.deleted_by_receiver = 0
                                        ORDER BY m.created_at DESC
                                    ");
                                    $stmt->execute([$currentUserId]);
                                    $inboxMsgs = $stmt->fetchAll();
                                } catch (PDOException $e) { /* Ignore */ }

                                if (count($inboxMsgs) > 0): 
                                    foreach ($inboxMsgs as $msg): 
                                ?>
                                    <tr class="<?php echo $msg['is_read'] ? '' : 'table-active'; ?>">
                                        <td class="ps-4" style="width: 20%;">
                                            <div class="d-flex align-items-center">
                                                <div class="fw-bold"><?php echo htmlspecialchars($msg['sender_name']); ?></div>
                                            </div>
                                            <small class="text-muted"><?php echo ucfirst($msg['sender_role'] ?? ''); ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-truncate" style="max-width: 200px;">
                                                <?php echo htmlspecialchars($msg['subject']); ?>
                                            </div>
                                            <div class="text-muted small text-truncate" style="max-width: 400px;">
                                                <?php echo htmlspecialchars($msg['message_body']); ?>
                                            </div>
                                        </td>
                                        <td style="width: 20%;">
                                            <?php echo date('M d, Y H:i', strtotime($msg['created_at'])); ?>
                                        </td>
                                        <td class="text-end pe-4" style="width: 10%;">
                                            <?php if (!$msg['is_read']): ?>
                                                <span class="badge bg-success me-2">New</span>
                                            <?php endif; ?>
                                            <form action="delete_message.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this message?');">
                                                <input type="hidden" name="id" value="<?php echo $msg['id']; ?>">
                                                <input type="hidden" name="type" value="inbox">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">
                                            <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                            Inbox is empty.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- SENT TAB -->
        <div class="tab-pane fade" id="sent" role="tabpanel" aria-labelledby="sent-tab">
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">To</th>
                                    <th>Subject</th>
                                    <th>Date</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Fetch Sent Messages
                                $sentMsgs = [];
                                try {
                                    $stmt = $pdo->prepare("
                                        SELECT m.*, u.full_name as receiver_name 
                                        FROM messages m 
                                        JOIN users u ON m.receiver_id = u.id 
                                        WHERE m.sender_id = ? AND m.deleted_by_sender = 0
                                        ORDER BY m.created_at DESC
                                    ");
                                    $stmt->execute([$currentUserId]);
                                    $sentMsgs = $stmt->fetchAll();
                                } catch (PDOException $e) { /* Ignore */ }

                                if (count($sentMsgs) > 0): 
                                    foreach ($sentMsgs as $msg): 
                                ?>
                                    <tr>
                                        <td class="ps-4" style="width: 20%;">
                                            <div class="fw-bold"><?php echo htmlspecialchars($msg['receiver_name']); ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-truncate" style="max-width: 200px;">
                                                <?php echo htmlspecialchars($msg['subject']); ?>
                                            </div>
                                            <div class="text-muted small text-truncate" style="max-width: 400px;">
                                                <?php echo htmlspecialchars($msg['message_body']); ?>
                                            </div>
                                        </td>
                                        <td style="width: 20%;">
                                            <?php echo date('M d, Y H:i', strtotime($msg['created_at'])); ?>
                                        </td>
                                        <td class="text-end pe-4" style="width: 10%;">
                                            <form action="delete_message.php" method="POST" class="d-inline" onsubmit="return confirm('Delete from sent items?');">
                                                <input type="hidden" name="id" value="<?php echo $msg['id']; ?>">
                                                <input type="hidden" name="type" value="sent">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">
                                            <i class="bi bi-send display-4 d-block mb-2"></i>
                                            No sent messages.
                                        </td>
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

<?php require_once '../../includes/footer.php'; ?>
