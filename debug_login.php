<?php
require_once('config/db.php');

echo "<h1>🔍 Login Debug</h1>";

$email = 'admin@mehndimaster.com';
$password = 'password123';

echo "<h3>Testing Login for: $email</h3>";

// Check if user exists
$result = $conn->query("SELECT * FROM users WHERE email = '$email'");

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    echo "<p style='color: green;'><strong>✅ User Found</strong></p>";
    echo "<p><strong>User ID:</strong> " . $user['user_id'] . "</p>";
    echo "<p><strong>Name:</strong> " . $user['name'] . "</p>";
    echo "<p><strong>Email:</strong> " . $user['email'] . "</p>";
    echo "<p><strong>Role:</strong> " . $user['role'] . "</p>";
    echo "<p><strong>Password Hash:</strong> " . substr($user['password'], 0, 30) . "...</p>";
    
    // Test password
    if (password_verify($password, $user['password'])) {
        echo "<p style='color: green; font-size: 1.2rem;'><strong>✅ PASSWORD CORRECT!</strong></p>";
        echo "<p>You should be able to login now.</p>";
        echo "<a href='auth/login.php' style='background: green; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login</a>";
    } else {
        echo "<p style='color: red; font-size: 1.2rem;'><strong>❌ PASSWORD INCORRECT!</strong></p>";
        echo "<p>Password being tested: $password</p>";
        echo "<p>Try resetting the password...</p>";
        
        // Reset password
        $new_pass = password_hash("password123", PASSWORD_BCRYPT);
        if ($conn->query("UPDATE users SET password = '$new_pass' WHERE user_id = " . $user['user_id'])) {
            echo "<p style='color: green;'><strong>✅ Password Reset!</strong></p>";
            echo "<a href='auth/login.php' style='background: green; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login</a>";
        }
    }
} else {
    echo "<p style='color: red;'><strong>❌ User NOT FOUND</strong></p>";
    echo "<p>Email: $email</p>";
    echo "<p>Admin account doesn't exist. Creating it now...</p>";
    
    // Create admin
    $password_hash = password_hash("password123", PASSWORD_BCRYPT);
    if ($conn->query("INSERT INTO users (name, email, phone, password, role) VALUES ('Admin User', 'admin@mehndimaster.com', '9000000001', '$password_hash', 'admin')")) {
        echo "<p style='color: green;'><strong>✅ Admin Created!</strong></p>";
        echo "<a href='auth/login.php' style='background: green; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login</a>";
    }
}

echo "<hr>";
echo "<h3>All Users:</h3>";
$all = $conn->query("SELECT user_id, name, email, role FROM users");
while ($row = $all->fetch_assoc()) {
    echo "ID: " . $row['user_id'] . " | " . $row['name'] . " | " . $row['email'] . " | " . $row['role'] . "<br>";
}

$conn->close();
?>