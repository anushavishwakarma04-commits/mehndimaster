<?php
require_once('config/db.php');

echo "<h1>🔧 Create Admin Account</h1>";

// Delete if exists
$conn->query("DELETE FROM users WHERE email = 'admin@mehndimaster.com'");

// Create new admin with proper hash
$password = password_hash("password123", PASSWORD_BCRYPT);

$sql = "INSERT INTO users (name, email, phone, password, role) 
        VALUES ('Admin User', 'admin@mehndimaster.com', '9000000001', '$password', 'admin')";

if ($conn->query($sql)) {
    echo "<p style='color: green; font-size: 1.2rem;'><strong>✅ Admin Account Created!</strong></p>";
    echo "<p><strong>Email:</strong> admin@mehndimaster.com</p>";
    echo "<p><strong>Password:</strong> password123</p>";
    echo "<br><br>";
    echo "<a href='auth/login.php' style='background: #667eea; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login</a>";
} else {
    echo "<p style='color: red;'><strong>❌ Error:</strong> " . $conn->error . "</p>";
}

// Show all users
echo "<hr>";
echo "<h3>All Users in Database:</h3>";
$result = $conn->query("SELECT user_id, name, email, role FROM users");
echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr><td>" . $row['user_id'] . "</td><td>" . $row['name'] . "</td><td>" . $row['email'] . "</td><td>" . $row['role'] . "</td></tr>";
}
echo "</table>";

$conn->close();
?>