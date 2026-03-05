<?php
require_once('config/db.php');

echo "<h2>🔐 Account Verification</h2>";

$accounts = [
    ['email' => 'admin@mehndimaster.com', 'role' => 'admin'],
    ['email' => 'meera@mehndimaster.com', 'role' => 'artist'],
    ['email' => 'priya@email.com', 'role' => 'client']
];

foreach ($accounts as $account) {
    $email = $account['email'];
    $role = $account['role'];
    
    $result = $conn->query("SELECT * FROM users WHERE email = '$email'");
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo "✅ <strong>$role</strong> - $email (ID: {$user['user_id']})<br>";
    } else {
        echo "❌ <strong>$role</strong> - $email NOT FOUND<br>";
    }
}

echo "<br><a href='auth/login.php' class='btn btn-primary'>Go to Login</a>";
?>