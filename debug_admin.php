<?php
require_once('config/db.php');

echo "<h2>🔍 Admin Debug Check</h2>";

// Check if admin exists in database
$admin = $conn->query("SELECT * FROM users WHERE email = 'admin@mehndimaster.com'");

if ($admin->num_rows > 0) {
    $user = $admin->fetch_assoc();
    echo "✅ <strong>Admin user found in database!</strong><br>";
    echo "User ID: " . $user['user_id'] . "<br>";
    echo "Name: " . $user['name'] . "<br>";
    echo "Email: " . $user['email'] . "<br>";
    echo "Role: " . $user['role'] . "<br>";
    echo "Password Hash: " . substr($user['password'], 0, 20) . "...<br>";
} else {
    echo "❌ <strong>Admin user NOT FOUND!</strong><br>";
    echo "We need to create it.<br>";
}

// Check all users
echo "<hr>";
echo "<h3>📋 All Users in Database:</h3>";

$all_users = $conn->query("SELECT user_id, name, email, role FROM users");

if ($all_users->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
    
    while ($row = $all_users->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td><strong>" . $row['role'] . "</strong></td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "❌ No users in database!";
}

?>