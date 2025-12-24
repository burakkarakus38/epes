<?php
require_once 'config/db.php';

$email = 'admin@sirket.com';
$password = '123456';
$new_hash = password_hash($password, PASSWORD_BCRYPT);

try {
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
    $stmt->execute([$new_hash, $email]);
    echo "Password updated successfully for $email.\n";
    echo "New Hash: $new_hash\n";
} catch (PDOException $e) {
    echo "Error updating password: " . $e->getMessage();
}
?>
