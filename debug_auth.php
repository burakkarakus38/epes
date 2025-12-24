<?php
require_once 'config/db.php';

$email = 'admin@sirket.com';
$password = '123456';

echo "Testing login for: $email / $password\n";

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    echo "User NOT FOUND in database.\n";
} else {
    echo "User found: " . $user['email'] . "\n";
    echo "Stored Hash: " . $user['password_hash'] . "\n";
    
    if (password_verify($password, $user['password_hash'])) {
        echo "SUCCESS: Password matches hash.\n";
    } else {
        echo "FAILURE: Password does NOT match hash.\n";
        echo "Re-generating hash for '123456':\n";
        $new_hash = password_hash('123456', PASSWORD_BCRYPT);
        echo "New Hash: $new_hash\n";
    }
}
?>
