<?php
require_once('config/db.php');

echo "<h2>🧪 Login Test</h2>";

$email = 'admin@mehndimaster.com';
$password = 'password123';

// Find user
$user = $conn->query("SELECT * FROM users WHERE email = '$email'")->fetch_assoc();

if (!$user) {
    echo "❌ User not found with email: $email<br>";
} else {
    echo "✅ User found!<br>";
    echo "Name: " . $user['name'] . "<br>";
    echo "Role: " . $user['role'] . "<br>";
    echo "Password Hash: " . substr($user['password'], 0, 30) . "...<br>";
    
    // Test password
    if (password_verify($password, $user['password'])) {
        echo "✅ <strong>Password is CORRECT!</strong><br>";
        echo "You should be able to login.<br>";
    } else {
        echo "❌ <strong>Password is INCORRECT!</strong><br>";
        echo "Password being tested: $password<br>";
    }
}

?>