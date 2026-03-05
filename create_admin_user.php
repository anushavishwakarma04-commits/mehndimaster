<?php
require_once('config/db.php');

echo "<h2>➕ Creating Admin User</h2>";

// Delete if exists
$conn->query("DELETE FROM users WHERE email = 'admin@mehndimaster.com'");

// Create new admin
$name = "Admin User";
$email = "admin@mehndimaster.com";
$phone = "9000000001";
$password = password_hash("password123", PASSWORD_BCRYPT);
$role = "admin";

$sql = "INSERT INTO users (name, email, phone, password, role) 
        VALUES ('$name', '$email', '$phone', '$password', '$role')";

if ($conn->query($sql)) {
    echo "✅ <strong>Admin user created successfully!</strong><br><br>";
    
    $new_admin = $conn->query("SELECT * FROM users WHERE email = 'admin@mehndimaster.com'")->fetch_assoc();
    
    echo "<h3>✓ Admin Credentials:</h3>";
    echo "<p><strong>Email:</strong> admin@mehndimaster.com</p>";
    echo "<p><strong>Password:</strong> password123</p>";
    echo "<p><strong>User ID:</strong> " . $new_admin['user_id'] . "</p>";
    echo "<p><strong>Role:</strong> " . $new_admin['role'] . "</p>";
    
    echo "<br><br>";
    echo "<a href='auth/login.php' style='padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;'>👉 Go to Login Page</a>";
} else {
    echo "❌ Error: " . $conn->error;
}

?>